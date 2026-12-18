<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PortfolioBackup;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BackupMysqlRoundTripTest extends TestCase
{
    use DatabaseMigrations;

    public function test_real_mysql_restore_check_round_trips_committed_data_without_changing_live_media(): void
    {
        $this->assertSame('ward_portfolio_testing', DB::connection()->getDatabaseName());
        $this->assertSame(0, DB::connection()->transactionLevel());
        $originalStorage = storage_path();
        $fixtureStorage = storage_path('framework/backup-round-trip-'.bin2hex(random_bytes(8)));
        File::ensureDirectoryExists($fixtureStorage.'/framework', 0700);
        $this->app->useStoragePath($fixtureStorage);
        try {
            config()->set([
                'backup.enabled' => true,
                'backup.password' => 'synthetic-only-round-trip-password',
                'portfolio.privacy_approved' => false,
                'portfolio.backup_retention_days' => null,
            ]);
            File::put(storage_path('framework/down'), json_encode(['time' => time()], JSON_THROW_ON_ERROR));
            File::ensureDirectoryExists(storage_path('app/public/portfolio'), 0700);
            File::ensureDirectoryExists(storage_path('app/private/citizen-attachments'), 0700);
            $publicFile = storage_path('app/public/portfolio/fixture.txt');
            $privateFile = storage_path('app/private/citizen-attachments/fixture.txt');
            File::put($publicFile, 'backed-up-public-fixture');
            File::put($privateFile, 'backed-up-private-fixture');
            $user = User::factory()->create([
                'name' => 'Committed backup fixture',
                'email' => 'backup-round-trip@example.test',
            ]);
            $backup = app(PortfolioBackup::class);
            $filename = $backup->create(requireMaintenance: true);
            $this->assertSame(3, $backup->verify($filename)['files']);
            $user->update(['name' => 'Modified after backup']);
            File::put($publicFile, 'unchanged-live-public-fixture');
            File::put($privateFile, 'unchanged-live-private-fixture');

            $this->artisan('portfolio:restore-check', [
                'archive' => $filename,
                '--database' => 'ward_portfolio_testing',
                '--confirm-testing-overwrite' => true,
            ])->expectsOutputToContain('Restore-check succeeded')->assertSuccessful();

            DB::purge();
            $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Committed backup fixture']);
            $this->assertDatabaseMissing('users', ['id' => $user->id, 'name' => 'Modified after backup']);
            $this->assertSame('unchanged-live-public-fixture', File::get($publicFile));
            $this->assertSame('unchanged-live-private-fixture', File::get($privateFile));
            $this->assertSame([], glob($backup->directory().'/.work-*'));
            $this->assertDirectoryDoesNotExist($backup->directory().'/.operations.lock');
        } finally {
            $this->app->useStoragePath($originalStorage);
            File::deleteDirectory($fixtureStorage);
        }
    }
}
