<?php

namespace App\Console\Commands;

use App\Support\PortfolioBackup;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use JsonException;
use RuntimeException;

#[Signature('portfolio:restore {archive : Backup filename} {--execute : Actually overwrite the configured database and media} {--confirm= : Must equal RESTORE: followed by the configured database name}')]
#[Description('Verify a backup by default; explicitly confirmed execution requires maintenance mode')]
class PortfolioRestoreCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(PortfolioBackup $backup): int
    {
        try {
            if (! $this->option('execute')) {
                $backup->verify($this->argument('archive'));
                $this->info('Backup verified only. Nothing restored. Actual restore requires maintenance mode, --execute and --confirm=RESTORE:<configured-database>.');

                return self::SUCCESS;
            }
            $database = (string) DB::connection()->getDatabaseName();
            if (! app()->isDownForMaintenance() || $this->option('confirm') !== 'RESTORE:'.$database) {
                $this->error('Restore refused. Enable maintenance mode and supply the exact --confirm=RESTORE:<configured-database> with --execute.');

                return self::FAILURE;
            }
            $backup->restore($this->argument('archive'), $database, false);
            $this->info('Database and media restored. Maintenance mode remains enabled; review before bringing the application online.');

            return self::SUCCESS;
        } catch (RuntimeException|JsonException) {
            $this->error('Restore failed. Keep maintenance mode enabled; database/media may be partially restored. Check archive integrity, password, space and MySQL privileges. No sensitive diagnostics are emitted.');

            return self::FAILURE;
        }
    }
}
