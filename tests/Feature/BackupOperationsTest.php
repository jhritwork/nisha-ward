<?php

namespace Tests\Feature;

use App\Support\PortfolioBackup;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Mockery;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class BackupOperationsTest extends TestCase
{
    private string $originalStorage;

    private string $fixtureStorage;

    private PortfolioBackup $backup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalStorage = storage_path();
        $this->fixtureStorage = storage_path('framework/backup-test-'.bin2hex(random_bytes(8)));
        File::ensureDirectoryExists($this->fixtureStorage, 0700);
        $this->app->useStoragePath($this->fixtureStorage);
        config()->set([
            'backup.enabled' => true,
            'backup.password' => 'a-test-only-strong-backup-password',
            'portfolio.privacy_approved' => true,
            'portfolio.backup_retention_days' => null,
        ]);
        $connection = Mockery::mock();
        $connection->shouldReceive('getConfig')->andReturn([
            'driver' => 'mysql', 'host' => 'mysql', 'port' => 3306,
            'database' => 'ward_portfolio', 'username' => 'ward',
            'password' => 'test-only-database-password',
        ]);
        $connection->shouldReceive('getDatabaseName')->andReturn('ward_portfolio');
        DB::shouldReceive('connection')->andReturn($connection);
        $this->backup = new class extends PortfolioBackup
        {
            protected function privacySettings(): array
            {
                return config('portfolio');
            }
        };
        $this->app->instance(PortfolioBackup::class, $this->backup);
        Process::preventStrayProcesses();
        $this->fakeMysql();
        $this->writeMedia('public/portfolio/photo.txt', 'public-media-fixture');
        $this->writeMedia('private/citizen-attachments/attachment.txt', 'private-citizen-fixture');
        $this->writeMedia('private/not-for-backup.txt', 'excluded-private-file');
    }

    protected function tearDown(): void
    {
        $this->app->useStoragePath($this->originalStorage);
        File::deleteDirectory($this->fixtureStorage);
        parent::tearDown();
    }

    public function test_backup_is_encrypted_verified_and_does_not_recursively_archive_backups_or_other_private_files(): void
    {
        $filename = $this->backup->create();
        $archive = $this->backup->directory().'/'.$filename;
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($archive, ZipArchive::RDONLY));
        $this->assertFalse($zip->getFromName('manifest.json'));
        $zip->setPassword(config('backup.password'));
        $manifest = json_decode($zip->getFromName('manifest.json'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(
            ['database.sql', 'media/public/portfolio/photo.txt', 'media/private/attachment.txt'],
            array_keys($manifest['files']),
        );
        foreach (array_keys($manifest['files']) as $name) {
            $this->assertSame(ZipArchive::EM_AES_256, $zip->statName($name)['encryption_method']);
        }
        $zip->close();
        $this->assertSame(3, $this->backup->verify($filename)['files']);
        $this->assertSame(0600, fileperms($archive) & 0777);
        $this->backup->create();
        $this->assertCount(2, glob($this->backup->directory().'/portfolio-*.zip'));
        $this->assertSame([], glob($this->backup->directory().'/.work-*'));
        Process::assertRan(function (PendingProcess $process): bool {
            $arguments = implode(' ', $process->command);

            return $process->command[0] === 'mysqldump'
                && in_array('--no-tablespaces', $process->command, true)
                && in_array('--single-transaction', $process->command, true)
                && $process->environment['MYSQL_PWD'] === 'test-only-database-password'
                && ! str_contains($arguments, 'test-only-database-password')
                && ! str_contains($arguments, config('backup.password'));
        });
    }

    public function test_wrong_password_and_checksum_mismatch_are_rejected_and_workspaces_removed(): void
    {
        $filename = $this->backup->create();
        config()->set('backup.password', 'another-test-only-backup-password');
        $this->artisan('portfolio:backup', ['--verify' => $filename])->assertFailed();
        config()->set('backup.password', 'a-test-only-strong-backup-password');
        $zip = new ZipArchive;
        $zip->open($this->backup->directory().'/'.$filename);
        $zip->addFromString('media/private/attachment.txt', 'tampered-content');
        $zip->setEncryptionName('media/private/attachment.txt', ZipArchive::EM_AES_256, config('backup.password'));
        $zip->close();
        $this->artisan('portfolio:backup', ['--verify' => $filename])->assertFailed();
        $this->assertSame([], glob($this->backup->directory().'/.work-*'));
    }

    public function test_archive_paths_and_non_testing_restore_targets_are_refused_without_running_mysql(): void
    {
        $this->artisan('portfolio:backup', ['--verify' => '../../.env'])->assertFailed();
        $this->artisan('portfolio:backup', ['--verify' => ''])->assertFailed();
        $this->artisan('portfolio:restore-check', [
            'archive' => 'unused.zip', '--database' => 'ward_portfolio',
            '--confirm-testing-overwrite' => true,
        ])->assertFailed();
        $this->artisan('portfolio:restore-check', ['archive' => 'unused.zip'])->assertFailed();
        try {
            $this->backup->restore('unused.zip', 'ward_portfolio', true);
            $this->fail('Non-testing target was accepted.');
        } catch (RuntimeException) {
            Process::assertNothingRan();
        }
    }

    public function test_restore_check_runs_mysql_with_testing_target_and_never_changes_live_media(): void
    {
        $filename = $this->backup->create();
        $this->writeMedia('public/portfolio/photo.txt', 'current-live-public');
        $this->writeMedia('private/citizen-attachments/attachment.txt', 'current-live-private');
        $this->artisan('portfolio:restore-check', [
            'archive' => $filename, '--confirm-testing-overwrite' => true,
        ])->expectsOutputToContain('Restore-check succeeded')->assertSuccessful();
        Process::assertRan(function (PendingProcess $process): bool {
            return $process->command[0] === 'mysql'
                && end($process->command) === 'ward_portfolio_testing'
                && in_array('--binary-mode', $process->command, true);
        });
        $this->assertSame('current-live-public', File::get(storage_path('app/public/portfolio/photo.txt')));
        $this->assertSame('current-live-private', File::get(storage_path('app/private/citizen-attachments/attachment.txt')));
        $this->assertSame([], glob($this->backup->directory().'/.work-*'));
    }

    public function test_failed_sql_restore_never_reports_success_or_leaks_process_output(): void
    {
        $filename = $this->backup->create();
        Process::fake(fn () => Process::result(errorOutput: 'sensitive citizen data and secret', exitCode: 1));
        $this->artisan('portfolio:restore-check', [
            'archive' => $filename, '--confirm-testing-overwrite' => true,
        ])->doesntExpectOutputToContain('sensitive citizen')->doesntExpectOutputToContain('succeeded')->assertFailed();
        $this->assertSame([], glob($this->backup->directory().'/.work-*'));
    }

    public function test_live_restore_defaults_to_verification_and_execution_requires_maintenance(): void
    {
        $filename = $this->backup->create();
        $this->artisan('portfolio:restore', ['archive' => $filename])
            ->expectsOutputToContain('Nothing restored')->assertSuccessful();
        $this->artisan('portfolio:restore', [
            'archive' => $filename, '--execute' => true, '--confirm' => 'RESTORE:ward_portfolio',
        ])->assertFailed();
        Process::assertRanTimes(fn (PendingProcess $process): bool => $process->command[0] === 'mysql', 0);
    }

    public function test_confirmed_maintenance_restore_replaces_media_after_sql_succeeds(): void
    {
        $filename = $this->backup->create();
        $this->writeMedia('public/portfolio/photo.txt', 'newer-live-public');
        $this->writeMedia('public/obsolete.txt', 'will-be-replaced');
        $this->writeMedia('private/citizen-attachments/attachment.txt', 'newer-live-private');
        File::ensureDirectoryExists(storage_path('framework'), 0700);
        File::put(storage_path('framework/down'), json_encode(['time' => time()], JSON_THROW_ON_ERROR));
        $this->assertTrue(app()->isDownForMaintenance());
        $this->artisan('portfolio:restore', [
            'archive' => $filename, '--execute' => true, '--confirm' => 'RESTORE:ward_portfolio',
        ])->expectsOutputToContain('Database and media restored')->assertSuccessful();
        $this->assertSame('public-media-fixture', File::get(storage_path('app/public/portfolio/photo.txt')));
        $this->assertSame('private-citizen-fixture', File::get(storage_path('app/private/citizen-attachments/attachment.txt')));
        $this->assertFileDoesNotExist(storage_path('app/public/obsolete.txt'));
        $this->assertTrue(app()->isDownForMaintenance());
        $this->assertSame([], glob($this->backup->directory().'/.work-*'));
        Process::assertRan(fn (PendingProcess $process): bool => $process->command[0] === 'mysql' && end($process->command) === 'ward_portfolio');
    }

    public function test_cross_database_sql_is_refused_before_any_restore_process(): void
    {
        $this->fakeMysql('USE ward_portfolio;');
        $filename = $this->backup->create();
        $this->artisan('portfolio:restore-check', [
            'archive' => $filename, '--confirm-testing-overwrite' => true,
        ])->assertFailed();
        Process::assertRanTimes(fn (PendingProcess $process): bool => $process->command[0] === 'mysql', 0);
    }

    public function test_unsafe_zip_paths_are_refused_without_writing_outside_the_workspace(): void
    {
        $filename = $this->backup->create();
        $zip = new ZipArchive;
        $zip->open($this->backup->directory().'/'.$filename);
        $zip->addFromString('media/private/../../escaped.txt', 'must-not-be-written');
        $zip->setEncryptionName('media/private/../../escaped.txt', ZipArchive::EM_AES_256, config('backup.password'));
        $zip->close();
        $this->artisan('portfolio:backup', ['--verify' => $filename])->assertFailed();
        $this->assertFileDoesNotExist($this->backup->directory().'/escaped.txt');
        $this->assertSame([], glob($this->backup->directory().'/.work-*'));
    }

    public function test_size_bounds_fail_without_publishing_a_partial_archive(): void
    {
        config()->set('backup.max_bytes', 1);
        $this->artisan('portfolio:backup')->assertFailed();
        $this->assertSame([], glob($this->backup->directory().'/portfolio-*.zip'));
        $this->assertSame([], glob($this->backup->directory().'/.work-*'));
    }

    public function test_pruning_requires_positive_explicit_retention_and_only_deletes_expired_named_archives(): void
    {
        $filename = $this->backup->create();
        $path = $this->backup->directory().'/'.$filename;
        touch($path, time() - 3 * 86400);
        $this->backup->create();
        $this->assertFileExists($path);
        config()->set('portfolio.backup_retention_days', 0);
        $this->artisan('portfolio:backup')->assertFailed();
        $this->assertFileExists($path);
        config()->set('portfolio.backup_retention_days', 2);
        config()->set('portfolio.privacy_approved', false);
        $this->backup->create();
        $this->assertFileExists($path);
        config()->set('portfolio.privacy_approved', true);
        File::put($this->backup->directory().'/do-not-delete.zip', 'unrelated');
        touch($this->backup->directory().'/do-not-delete.zip', time() - 3 * 86400);
        $this->backup->create();
        $this->assertFileDoesNotExist($path);
        $this->assertFileExists($this->backup->directory().'/do-not-delete.zip');
    }

    public function test_concurrent_operations_and_disabled_backups_are_refused(): void
    {
        config()->set('backup.enabled', false);
        $this->artisan('portfolio:backup')->assertFailed();
        Process::assertNothingRan();
        config()->set('backup.enabled', true);
        config()->set('backup.password', '');
        $this->artisan('portfolio:backup')->assertFailed();
        Process::assertNothingRan();
        config()->set('backup.password', 'a-test-only-strong-backup-password');
        File::ensureDirectoryExists($this->backup->directory(), 0700);
        $lock = $this->backup->directory().'/.operations.lock';
        mkdir($lock, 0700);
        try {
            $this->artisan('portfolio:backup')->assertFailed();
            Process::assertNothingRan();
            $this->assertDirectoryExists($lock);
        } finally {
            rmdir($lock);
        }
    }

    public function test_exact_backup_refuses_creation_without_maintenance(): void
    {
        $this->artisan('portfolio:backup', ['--require-maintenance' => true])->assertFailed();
        Process::assertNothingRan();
    }

    public function test_live_restore_checks_media_targets_before_modifying_database(): void
    {
        $filename = $this->backup->create();
        File::deleteDirectory(storage_path('app/public'));
        File::put(storage_path('app/public'), 'not-a-directory');
        File::ensureDirectoryExists(storage_path('framework'), 0700);
        File::put(storage_path('framework/down'), json_encode(['time' => time()], JSON_THROW_ON_ERROR));
        $this->artisan('portfolio:restore', [
            'archive' => $filename, '--execute' => true, '--confirm' => 'RESTORE:ward_portfolio',
        ])->assertFailed();
        Process::assertRanTimes(fn (PendingProcess $process): bool => $process->command[0] === 'mysql', 0);
        $this->assertSame('not-a-directory', File::get(storage_path('app/public')));
    }

    private function writeMedia(string $relative, string $contents): void
    {
        $path = storage_path('app/'.$relative);
        File::ensureDirectoryExists(dirname($path), 0700);
        File::put($path, $contents);
    }

    private function fakeMysql(string $sql = "CREATE TABLE `backup_probe` (`id` int);\nINSERT INTO `backup_probe` VALUES (1);\n"): void
    {
        Process::fake(function (PendingProcess $process) use ($sql) {
            if ($process->command[0] === 'mysqldump') {
                foreach ($process->command as $argument) {
                    if (str_starts_with($argument, '--result-file=')) {
                        File::put(substr($argument, strlen('--result-file=')), $sql);
                    }
                }
            } else {
                $this->assertIsResource($process->input);
                $this->assertSame($sql, stream_get_contents($process->input));
            }

            return Process::result();
        });
    }
}
