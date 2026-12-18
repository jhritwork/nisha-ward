<?php

namespace App\Console\Commands;

use App\Support\PortfolioBackup;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use JsonException;
use RuntimeException;

#[Signature('portfolio:backup {--verify= : Verify an existing backup filename without restoring it} {--require-maintenance : Refuse creation outside maintenance mode; pause all writers for an exact SQL/media snapshot}')]
#[Description('Create an encrypted MySQL and media backup, or verify its checksums')]
class PortfolioBackupCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(PortfolioBackup $backup): int
    {
        try {
            if ($this->option('verify') !== null || $this->input->hasParameterOption('--verify')) {
                $filename = $this->option('verify');
                if (! is_string($filename) || $filename === '') {
                    throw new RuntimeException('Verification requires a backup filename.');
                }
                $result = $backup->verify($filename);
                $this->info("Backup verified: {$result['files']} files, {$result['bytes']} bytes; all SHA-256 checksums match.");
            } else {
                if (! app()->isDownForMaintenance()) {
                    $this->warn('Online SQL/media backups are not an atomic snapshot. For exact consistency, enable maintenance, pause all writers and use --require-maintenance.');
                }
                $filename = $backup->create((bool) $this->option('require-maintenance'));
                $this->info('Encrypted backup created and verified: '.$filename);
            }

            return self::SUCCESS;
        } catch (RuntimeException|JsonException) {
            $this->error('Backup failed. Check enablement, maintenance, password, retention, disk space, MySQL and archive integrity. An existing .operations.lock requires operator review; never unlock an active operation. No sensitive diagnostics are emitted.');

            return self::FAILURE;
        }
    }
}
