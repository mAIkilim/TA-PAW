<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\{ActivityLogService, AdminCatalogService};
use Illuminate\Database\DeadlockException;
use Illuminate\Support\Facades\{Artisan, DB, Schema};
use Tests\Support\{CreatesBookingFixtures, DatabaseSafety};
use Tests\TestCase;

class ActivityMigrationTest extends TestCase
{
    use CreatesBookingFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        DatabaseSafety::assertSafe($this->app);
        Artisan::call('migrate:fresh', ['--force' => true]);
    }

    protected function tearDown(): void
    {
        // Existing legacy down() migrations are not SQLite-compatible; do not rewrite them.
        // Rebuild ONLY this already-verified disposable target, as MigrationUpgradeTest does.
        if ($this->app) {
            DatabaseSafety::assertSafe($this->app);
            Artisan::call('migrate:fresh', ['--force' => true]);
            \Illuminate\Foundation\Testing\RefreshDatabaseState::$migrated = false;
        }
        parent::tearDown();
    }

    public function test_upgrade_from_thirteen_migrations_preserves_existing_rows_and_creates_no_history(): void
    {
        DatabaseSafety::assertSafe($this->app);
        $migration = require database_path('migrations/2026_12_14_000003_create_activity_logs_table.php');
        $migration->down();
        DB::table('migrations')->where('migration', '2026_12_14_000003_create_activity_logs_table')->delete();
        [$concert, $category] = $this->concert();
        $order = app(\App\Services\PesananService::class)->buat($concert, $this->payload($category));
        User::factory()->create();
        $before = [];
        foreach (['users', 'promotors', 'konsers', 'ticket_types', 'pesanans', 'personal_access_tokens'] as $table) {
            $before[$table] = DB::table($table)->orderBy('id')->get()->toJson();
        }
        $this->assertSame(13, DB::table('migrations')->count());
        Artisan::call('migrate', ['--path' => 'database/migrations/2026_12_14_000003_create_activity_logs_table.php', '--force' => true]);
        foreach ($before as $table => $json) $this->assertSame($json, DB::table($table)->orderBy('id')->get()->toJson(), $table);
        $this->assertSame(14, DB::table('migrations')->count());
        $this->assertTrue(Schema::hasTable('activity_logs'));
        $this->assertFalse(Schema::hasColumn('activity_logs', 'updated_at'));
        $this->assertSame(0, ActivityLog::count());
        $this->assertSame($order->kode_pesanan, $order->fresh()->kode_pesanan);
    }

    public function test_transaction_retry_rolls_back_first_log_and_commits_only_once(): void
    {
        [$concert] = $this->concert();
        $this->actingAs(User::factory()->create(), 'web');
        $real = new ActivityLogService; $attempts = 0;
        $mock = $this->mock(ActivityLogService::class);
        $mock->shouldReceive('record')->andReturnUsing(function (...$args) use ($real, &$attempts) {
            $real->record(...$args);
            if (++$attempts === 1) throw new DeadlockException('Deadlock found when trying to get lock; synthetic fixture');
        });
        $mock->shouldReceive('snapshot')->andReturnUsing(fn ($subject) => $real->snapshot($subject));
        app(AdminCatalogService::class)->update($concert, ['nama' => 'Retry committed']);
        $this->assertSame(2, $attempts);
        $this->assertSame('Retry committed', $concert->fresh()->nama);
        $this->assertSame(1, ActivityLog::count());
        $this->assertSame('concert.updated', ActivityLog::sole()->action);
    }
}
