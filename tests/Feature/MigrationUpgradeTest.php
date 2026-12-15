<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CreatesBookingFixtures;
use Tests\TestCase;

class MigrationUpgradeTest extends TestCase
{
    use CreatesBookingFixtures;

    private function legacySchema(): void
    {
        $paths = array_map(fn ($path) => 'database/migrations/'.basename($path), array_filter(
            glob(base_path('database/migrations/*.php')), fn ($path) => ! str_starts_with(basename($path), '2026_12_14_')
        ));
        Artisan::call('migrate', ['--path' => $paths, '--force' => true]);
    }

    protected function tearDown(): void
    {
        // This class intentionally exercises schema changes outside RefreshDatabase.
        // MySQL target has already passed DatabaseSafety before any helper runs.
        if ($this->app) {
            \Tests\Support\DatabaseSafety::assertSafe($this->app);
            Artisan::call('migrate:fresh', ['--force' => true]);
            \Illuminate\Foundation\Testing\RefreshDatabaseState::$migrated = false;
        }
        parent::tearDown();
    }

    public function test_existing_schema_upgrades_without_changing_historical_order_data(): void
    {
        // A prior class may have created the latest schema on the disposable MySQL DB.
        \Tests\Support\DatabaseSafety::assertSafe($this->app);
        Artisan::call('db:wipe', ['--force' => true]);
        $this->legacySchema();
        [$concert, $category] = $this->concert();
        $order = Pesanan::create(['konser_id' => $concert->id, 'ticket_type_id' => $category->id,
            'nama_pemesan' => 'Historical fixture', 'email' => 'history@example.test', 'jumlah' => 1,
            'harga_satuan' => 200000, 'total' => 200000, 'status' => Pesanan::LUNAS]);
        $before = $order->getAttributes();
        Artisan::call('migrate', ['--force' => true]);
        $after = $order->fresh();
        foreach ($before as $key => $value) {
            $this->assertEquals($value, $after->getRawOriginal($key), $key);
        }
        $this->assertTrue(Schema::hasColumn('pesanans', 'booking_key_hash'));
        $this->assertNull($after->booking_key_hash);
        $this->getJson('/api/pesanan/cek/'.$order->kode_pesanan)->assertOk()->assertJsonPath('data.status', 'lunas');
    }

    public function test_constraint_preflight_stops_on_unresolved_history_without_rewriting_it(): void
    {
        \Tests\Support\DatabaseSafety::assertSafe($this->app);
        Artisan::call('db:wipe', ['--force' => true]);
        $this->legacySchema();
        [$concert] = $this->concert();
        $order = Pesanan::create(['konser_id' => $concert->id, 'nama_pemesan' => 'Historical fixture',
            'email' => 'history@example.test', 'jumlah' => 1, 'harga_satuan' => 1, 'total' => 1, 'status' => Pesanan::MENUNGGU_BAYAR]);
        $migration = require database_path('migrations/2026_12_14_000002_restrict_order_ticket_category_deletion.php');
        try {
            $migration->up();
            $this->fail('Expected historical-data preflight to fail');
        } catch (\RuntimeException $error) {
            $this->assertStringContainsString('historical orders', $error->getMessage());
        }
        $this->assertNull($order->fresh()->ticket_type_id);
        $this->assertDatabaseCount('pesanans', 1);
        // Deliberately unresolved history is removed ONLY in this disposable fixture
        // so that tearDown can rebuild an empty schema without failing preflight.
        DB::table('pesanans')->where('id', $order->id)->delete();
    }

    public function test_preflight_rejects_a_category_from_a_different_historical_concert(): void
    {
        \Tests\Support\DatabaseSafety::assertSafe($this->app);
        Artisan::call('db:wipe', ['--force' => true]);
        $this->legacySchema();
        [$concert] = $this->concert();
        [, $otherCategory] = $this->concert();
        $order = Pesanan::create(['konser_id' => $concert->id, 'ticket_type_id' => $otherCategory->id,
            'nama_pemesan' => 'Historical fixture', 'email' => 'history@example.test', 'jumlah' => 1,
            'harga_satuan' => 1, 'total' => 1, 'status' => Pesanan::MENUNGGU_BAYAR]);
        $migration = require database_path('migrations/2026_12_14_000002_restrict_order_ticket_category_deletion.php');
        try {
            $migration->up();
            $this->fail('Expected mismatched history to block migration');
        } catch (\RuntimeException $error) {
            $this->assertStringContainsString('historical orders', $error->getMessage());
        }
        $this->assertSame($otherCategory->id, $order->fresh()->ticket_type_id);
        $this->assertSame($concert->id, $order->fresh()->konser_id);
    }

    public function test_preflight_rejects_an_imported_orphan_without_rewriting_order(): void
    {
        \Tests\Support\DatabaseSafety::assertSafe($this->app);
        Artisan::call('db:wipe', ['--force' => true]);
        $this->legacySchema();
        [$concert] = $this->concert();
        // Simulate a corrupt legacy import ONLY in the verified disposable schema.
        Schema::disableForeignKeyConstraints();
        try {
            $order = Pesanan::create(['konser_id' => $concert->id, 'ticket_type_id' => 999999,
                'nama_pemesan' => 'Orphan fixture', 'email' => 'orphan@example.test', 'jumlah' => 1,
                'harga_satuan' => 1, 'total' => 1, 'status' => Pesanan::MENUNGGU_BAYAR]);
        } finally {
            Schema::enableForeignKeyConstraints();
        }
        $before = $order->getAttributes();
        $migration = require database_path('migrations/2026_12_14_000002_restrict_order_ticket_category_deletion.php');
        try {
            $migration->up();
            $this->fail('Expected imported orphan to block migration');
        } catch (\RuntimeException $error) {
            $this->assertStringContainsString('historical orders', $error->getMessage());
        }
        $after = $order->fresh()->getAttributes();
        ksort($before);
        ksort($after);
        $this->assertSame($before, $after);
    }
}
