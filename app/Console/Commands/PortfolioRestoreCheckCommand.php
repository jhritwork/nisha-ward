<?php

namespace App\Console\Commands;

use App\Support\PortfolioBackup;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use JsonException;
use RuntimeException;

#[Signature('portfolio:restore-check {archive : Backup filename} {--database=ward_portfolio_testing : Only ward_portfolio_testing is permitted} {--confirm-testing-overwrite : Acknowledge destructive replacement of the isolated testing database}')]
#[Description('Actually restore SQL into ward_portfolio_testing and verify media in an isolated private work directory')]
class PortfolioRestoreCheckCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(PortfolioBackup $backup): int
    {
        if ($this->option('database') !== 'ward_portfolio_testing' || ! $this->option('confirm-testing-overwrite')) {
            $this->error('Restore-check refused. Only ward_portfolio_testing is allowed; --confirm-testing-overwrite is required. Stop test runners first.');

            return self::FAILURE;
        }
        try {
            $backup->restore($this->argument('archive'), 'ward_portfolio_testing', true);
            $this->info('Restore-check succeeded: SQL restored into ward_portfolio_testing; isolated media SHA-256 verification passed. Live media unchanged. Testing database retained; private work files removed.');

            return self::SUCCESS;
        } catch (RuntimeException|JsonException) {
            $this->error('Restore-check failed. Check archive integrity, password, isolated database grants and MySQL connectivity. Testing database may be partially restored. No sensitive diagnostics are emitted.');

            return self::FAILURE;
        }
    }
}
