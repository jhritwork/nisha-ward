<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use ZipArchive;

class PortfolioBackup
{
    private bool $preserveWorkspace = false;

    public function directory(): string
    {
        return storage_path('app/private/backups');
    }

    public function create(bool $requireMaintenance = false): string
    {
        $this->password();
        if (! config('backup.enabled')) {
            throw new RuntimeException('Backups are disabled.');
        }
        if ($requireMaintenance && ! app()->isDownForMaintenance()) {
            throw new RuntimeException('An exact snapshot requires maintenance mode and paused writers.');
        }
        $this->retentionDays();

        return $this->workspace(function (string $work): string {
            $connection = $this->connection();
            $sql = $work.'/database.sql';
            $this->runMysql('mysqldump', $connection, [
                '--no-tablespaces', '--single-transaction', '--skip-comments',
                '--hex-blob', '--result-file='.$sql,
                $connection['database'],
            ]);
            if (! is_file($sql) || filesize($sql) === 0) {
                throw new RuntimeException('Database dump was empty.');
            }
            chmod($sql, 0600);

            $archive = $work.'/archive.zip';
            $zip = new ZipArchive;
            if ($zip->open($archive, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
                throw new RuntimeException('Cannot create backup archive.');
            }
            $manifest = ['version' => 1, 'files' => []];
            try {
                $this->addFile($zip, $manifest, $sql, 'database.sql');
                foreach ($this->mediaRoots() as $name => $root) {
                    if (is_link($root)) {
                        throw new RuntimeException('Media symlinks are not supported.');
                    }
                    if (! is_dir($root)) {
                        continue;
                    }
                    $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
                    foreach ($iterator as $file) {
                        if ($file->isLink() || ! $file->isFile()) {
                            throw new RuntimeException('Unsupported media entry.');
                        }
                        $relative = substr($file->getPathname(), strlen($root) + 1);
                        if (str_starts_with($file->getFilename(), '.')) {
                            continue;
                        }
                        $this->addFile($zip, $manifest, $file->getPathname(), 'media/'.$name.'/'.$relative);
                    }
                }
                $this->check($zip->addFromString('manifest.json', json_encode($manifest, JSON_THROW_ON_ERROR)));
                $this->check($zip->setEncryptionName('manifest.json', ZipArchive::EM_AES_256, $this->password()));
            } finally {
                $this->check($zip->close());
            }
            chmod($archive, 0600);
            $this->extractVerified($archive, $work.'/verified');
            $filename = 'portfolio-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(6)).'.zip';
            $this->check(rename($archive, $this->directory().'/'.$filename));
            $this->prune();

            return $filename;
        });
    }

    /**
     * Verification alone never writes to the database or live media.
     *
     * @return array{files: int, bytes: int}
     */
    public function verify(string $filename): array
    {
        return $this->workspace(fn (string $work): array => $this->extractVerified($this->archivePath($filename), $work.'/verified'));
    }

    public function restore(string $filename, string $database, bool $testing): void
    {
        $connection = $this->connection();
        if ($testing) {
            if ($database !== 'ward_portfolio_testing') {
                throw new RuntimeException('Restore-check accepts ward_portfolio_testing only.');
            }
            if ($connection['database'] === 'ward_portfolio_testing' && ! app()->environment('testing')) {
                throw new RuntimeException('The live connection must not use the restore-check database.');
            }
        } elseif ($database !== $connection['database'] || ! app()->isDownForMaintenance()) {
            throw new RuntimeException('Live restore requires maintenance mode and the configured database.');
        }
        $connection['database'] = $database;

        $this->workspace(function (string $work) use ($filename, $connection, $testing): void {
            $extracted = $work.'/restored';
            $this->extractVerified($this->archivePath($filename), $extracted);
            $this->assertIsolatedSql($extracted.'/database.sql');
            if (! $testing) {
                $this->prepareMediaRestore($extracted, $work);
            }
            $input = fopen($extracted.'/database.sql', 'rb');
            try {
                $this->runMysql('mysql', $connection, [
                    '--binary-mode', '--local-infile=0', '--one-database', $connection['database'],
                ], $input);
            } finally {
                fclose($input);
            }
            // A second pass verifies the staged media after SQL has actually restored.
            $this->verifyExtracted($extracted);
            if (! $testing) {
                foreach ($this->mediaRoots() as $name => $root) {
                    $staged = $extracted.'/media/'.$name;
                    if (is_dir($root)) {
                        $this->check(rename($root, $work.'/previous-'.$name));
                    }
                    if (! rename($staged, $root)) {
                        if (is_dir($work.'/previous-'.$name)) {
                            if (! rename($work.'/previous-'.$name, $root)) {
                                $this->preserveWorkspace = true;
                                throw new RuntimeException('Media rollback failed; workspace and lock retained for recovery.');
                            }
                        }
                        throw new RuntimeException('Media replacement failed.');
                    }
                }
            }
        });
    }

    private function prepareMediaRestore(string $extracted, string $work): void
    {
        foreach ($this->mediaRoots() as $name => $root) {
            $parent = dirname($root);
            if (is_link($root) || is_link($parent)
                || ! is_dir($parent) || ! is_writable($parent) || ! is_executable($parent)
                || (file_exists($root) && (! is_dir($root) || ! is_readable($root) || ! is_writable($root) || ! is_executable($root)))
                || stat($parent)['dev'] !== stat($work)['dev']) {
                throw new RuntimeException('Restore media roots require writable real directories on the backup filesystem.');
            }
            $staged = $extracted.'/media/'.$name;
            File::ensureDirectoryExists($staged, 0700);
            if ($name === 'public') {
                $this->check(chmod($staged, 0755));
                $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($staged, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::SELF_FIRST);
                foreach ($iterator as $entry) {
                    $this->check(chmod($entry->getPathname(), $entry->isDir() ? 0755 : 0644));
                }
            }
        }
    }

    public function retentionDays(): ?int
    {
        $settings = $this->privacySettings();
        if (! ($settings['privacy_approved'] ?? false)) {
            return null;
        }
        $days = $settings['backup_retention_days'] ?? null;
        if ($days === null || $days === '') {
            return null;
        }
        if (filter_var($days, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            throw new RuntimeException('Retention must be an explicitly approved positive day count.');
        }

        return (int) $days;
    }

    /** @return array<string, mixed> */
    protected function privacySettings(): array
    {
        return Privacy::settings();
    }

    private function password(): string
    {
        $password = config('backup.password');
        if (! is_string($password) || strlen($password) < 16 || ! extension_loaded('zip') || ! ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256)) {
            throw new RuntimeException('AES-256 ZIP support and BACKUP_PASSWORD of at least 16 characters are required.');
        }

        return $password;
    }

    private function workspace(Closure $operation): mixed
    {
        $this->password();
        $root = $this->directory();
        if (is_link($root) || is_link(dirname($root)) || is_link($root.'/.operations.lock')) {
            throw new RuntimeException('Backup directory must not be a symlink.');
        }
        File::ensureDirectoryExists($root, 0700);
        chmod($root, 0700);
        $lock = $root.'/.operations.lock';
        if (! @mkdir($lock, 0700)) {
            throw new RuntimeException('Backup operation locked; stop active operations before manual stale-lock recovery.');
        }
        $this->preserveWorkspace = false;
        $work = $root.'/.work-'.bin2hex(random_bytes(12));
        $created = false;
        try {
            $this->check(mkdir($work, 0700));
            $created = true;

            return $operation($work);
        } finally {
            if ($this->preserveWorkspace) {
                throw new RuntimeException('Recovery required; private workspace and operation lock retained.');
            }
            $cleaned = ! $created || (File::deleteDirectory($work) && ! file_exists($work));
            if (! $cleaned) {
                throw new RuntimeException('Private work directory cleanup failed; operator attention required.');
            }
            $this->check(rmdir($lock));
        }
    }

    /** @return array<string, string> */
    private function mediaRoots(): array
    {
        return [
            'public' => storage_path('app/public'),
            'private' => storage_path('app/private/citizen-attachments'),
        ];
    }

    /** @return array<string, mixed> */
    private function connection(): array
    {
        $connection = DB::connection()->getConfig();
        if (($connection['driver'] ?? null) !== 'mysql' || ! preg_match('/\A[a-zA-Z0-9_]+\z/', $connection['database'] ?? '')) {
            throw new RuntimeException('A MySQL connection with a simple database name is required.');
        }

        return $connection;
    }

    /** @param array<string, mixed> $connection
     * @param  list<string>  $arguments
     * @param  resource|null  $input
     */
    private function runMysql(string $binary, array $connection, array $arguments, mixed $input = null): void
    {
        $command = [$binary, '--no-defaults', '--host='.$connection['host'], '--port='.$connection['port'], '--user='.$connection['username']];
        if (! empty($connection['unix_socket'])) {
            $command[] = '--socket='.$connection['unix_socket'];
        }
        $process = Process::timeout((int) config('backup.timeout', 3600))
            ->env(['MYSQL_PWD' => (string) $connection['password']])
            ->quietly();
        if ($input !== null) {
            $process->input($input);
        }
        if (! $process->run(array_merge($command, $arguments))->successful()) {
            throw new RuntimeException('MySQL operation failed; check connectivity, privileges and client compatibility.');
        }
    }

    /** @param array{version: int, files: array<string, array{sha256: string, bytes: int}>} $manifest */
    private function addFile(ZipArchive $zip, array &$manifest, string $path, string $name): void
    {
        $this->assertEntryName($name);
        $manifest['files'][$name] = ['sha256' => hash_file('sha256', $path), 'bytes' => filesize($path)];
        $this->assertBounds($manifest['files']);
        $this->check($zip->addFile($path, $name));
        $this->check($zip->setEncryptionName($name, ZipArchive::EM_AES_256, $this->password()));
    }

    /** @return array{files: int, bytes: int} */
    private function extractVerified(string $archive, string $destination): array
    {
        File::ensureDirectoryExists($destination, 0700);
        $zip = new ZipArchive;
        if ($zip->open($archive, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('Cannot open backup archive.');
        }
        try {
            $this->check($zip->setPassword($this->password()));
            $entries = [];
            if ($zip->numFiles > (int) config('backup.max_files') + 1) {
                throw new RuntimeException('Backup file count exceeds the configured bound.');
            }
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $stat = $zip->statIndex($index);
                $name = $stat['name'];
                $this->assertEntryName($name);
                if (isset($entries[$name]) || ($stat['encryption_method'] ?? null) !== ZipArchive::EM_AES_256) {
                    throw new RuntimeException('Backup contains duplicate or unencrypted entries.');
                }
                $entries[$name] = ['bytes' => $stat['size']];
                $this->assertBounds($entries, true);
                $target = $destination.'/'.$name;
                File::ensureDirectoryExists(dirname($target), 0700);
                $stream = $zip->getStream($name);
                if ($stream === false) {
                    throw new RuntimeException('Backup decryption failed.');
                }
                $output = fopen($target, 'xb');
                try {
                    chmod($target, 0600);
                    $copied = stream_copy_to_stream($stream, $output, $stat['size'] + 1);
                    if ($copied !== $stat['size']) {
                        throw new RuntimeException('Backup entry length mismatch.');
                    }
                } finally {
                    fclose($stream);
                    fclose($output);
                }
            }
        } finally {
            $zip->close();
        }

        return $this->verifyExtracted($destination);
    }

    /** @return array{files: int, bytes: int} */
    private function verifyExtracted(string $directory): array
    {
        $manifest = json_decode(File::get($directory.'/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
        if (($manifest['version'] ?? null) !== 1 || ! is_array($manifest['files'] ?? null) || ! isset($manifest['files']['database.sql'])) {
            throw new RuntimeException('Invalid backup manifest.');
        }
        $this->assertBounds($manifest['files']);
        $bytes = 0;
        foreach ($manifest['files'] as $name => $expected) {
            $this->assertEntryName($name);
            $path = $directory.'/'.$name;
            if ($name === 'manifest.json' || ! is_file($path) || filesize($path) !== $expected['bytes'] || ! hash_equals($expected['sha256'], hash_file('sha256', $path))) {
                throw new RuntimeException('Backup checksum verification failed.');
            }
            $bytes += $expected['bytes'];
        }
        if (count(File::allFiles($directory, true)) !== count($manifest['files']) + 1) {
            throw new RuntimeException('Backup contains unlisted files.');
        }

        return ['files' => count($manifest['files']), 'bytes' => $bytes];
    }

    private function assertEntryName(string $name): void
    {
        if ($name !== 'manifest.json' && $name !== 'database.sql' && ! preg_match('#\Amedia/(public|private)/[^\\\\\x00-\x1f]+\z#', $name)) {
            throw new RuntimeException('Unexpected backup entry.');
        }
        foreach (explode('/', $name) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..' || str_starts_with($segment, '.')) {
                throw new RuntimeException('Unsafe backup entry.');
            }
        }
    }

    /** @param array<string, array{bytes: int, sha256?: string}> $files */
    private function assertBounds(array $files, bool $withManifest = false): void
    {
        if (count($files) > (int) config('backup.max_files') + (int) $withManifest || array_sum(array_column($files, 'bytes')) > (int) config('backup.max_bytes')) {
            throw new RuntimeException('Backup exceeds configured size or file-count bounds.');
        }
    }

    private function assertIsolatedSql(string $path): void
    {
        $stream = fopen($path, 'rb');
        $tail = '';
        try {
            while (($chunk = fgets($stream, 65536)) !== false) {
                $line = $tail.$chunk;
                // Dumps with database selection, cross-schema objects, or file I/O cannot be restored safely.
                if (preg_match('/(?:^|;|\n)\s*USE\s+|\b(?:CREATE|DROP|ALTER)\s+DATABASE\b|\bINTO\s+(?:OUTFILE|DUMPFILE)\b|\bLOAD\s+DATA\b|`[^`]+`\s*\.\s*`/i', $line)) {
                    throw new RuntimeException('SQL contains database-qualified or unsafe statements; restore refused.');
                }
                $tail = substr($line, -1024);
            }
        } finally {
            fclose($stream);
        }
    }

    private function archivePath(string $filename): string
    {
        if (! preg_match('/\Aportfolio-\d{8}-\d{6}-[a-f0-9]{12}\.zip\z/', $filename)) {
            throw new RuntimeException('Supply a backup filename, not a path.');
        }
        $path = $this->directory().'/'.$filename;
        if (! is_file($path) || is_link($path)) {
            throw new RuntimeException('Backup archive does not exist.');
        }

        return $path;
    }

    private function prune(): void
    {
        $days = $this->retentionDays();
        if ($days === null) {
            return;
        }
        foreach (glob($this->directory().'/portfolio-*.zip') as $path) {
            if (preg_match('/\Aportfolio-\d{8}-\d{6}-[a-f0-9]{12}\.zip\z/', basename($path)) && ! is_link($path) && filemtime($path) < time() - $days * 86400) {
                $this->check(unlink($path));
            }
        }
    }

    private function check(bool $successful): void
    {
        if (! $successful) {
            throw new RuntimeException('Backup filesystem operation failed.');
        }
    }
}
