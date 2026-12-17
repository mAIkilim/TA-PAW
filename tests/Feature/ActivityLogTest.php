<?php

namespace Tests\Feature;

use App\Models\{ActivityLog, Konser, Pesanan, Promotor, User};
use App\Services\{ActivityLogService, AdminCatalogService, PesananService, TicketInventoryService};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Auth, DB, Route};
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesBookingFixtures;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase, CreatesBookingFixtures;

    private function admin(): User
    {
        $user = User::factory()->create(['name' => 'Audit fixture admin']);
        $this->actingAs($user, 'web');
        return $user;
    }

    private function concertData(Konser $concert): array
    {
        return ['promotor_id' => $concert->promotor_id, 'nama' => 'Audit concert', 'kota' => 'Bandung', 'harga' => 120000, 'tanggal' => '2027-08-01'];
    }

    public function test_blade_concert_creation_uses_authenticated_identity_and_timestamp(): void
    {
        [$concert] = $this->concert();
        $admin = $this->admin();
        $this->travelTo(now()->startOfSecond());
        $this->post('/konser', $this->concertData($concert) + ['user_id' => 999, 'actor_name' => 'forged'])->assertRedirect('/konser');
        $log = ActivityLog::sole();
        $this->assertSame('concert.created', $log->action);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame($admin->name, $log->actor_name);
        $this->assertTrue($log->created_at->equalTo(now()));
        $this->assertSame('Audit concert', $log->metadata['subject']['nama']);
        $this->assertNotNull(Konser::find($log->subject_id));
    }

    public function test_update_records_allowed_changed_fields_and_skips_noop(): void
    {
        [$concert] = $this->concert(); $this->admin();
        $data = $this->concertData($concert);
        $this->put('/konser/'.$concert->id, $data)->assertRedirect();
        $log = ActivityLog::sole();
        $this->assertSame('concert.updated', $log->action);
        $this->assertSame(['before' => $concert->nama, 'after' => 'Audit concert'], $log->metadata['changes']['nama']);
        $this->put('/konser/'.$concert->id, $data)->assertRedirect();
        $this->assertDatabaseCount('activity_logs', 1);
        $this->put('/konser/'.$concert->id, $data + ['deskripsi' => 'private-free-text-marker'])->assertRedirect();
        $new = ActivityLog::latest('id')->first();
        $this->assertSame(['deskripsi'], $new->metadata['redacted_changed_fields']);
        $this->assertStringNotContainsString('private-free-text-marker', $new->toJson());
    }

    public function test_deleted_concert_history_survives_deleted_subject_and_promoter(): void
    {
        [$concert] = $this->concert(); $this->admin();
        $name = $concert->nama; $id = $concert->id;
        $this->delete('/konser/'.$id)->assertRedirect();
        $this->assertNull(Konser::find($id));
        $log = ActivityLog::sole();
        $this->assertSame('concert.deleted', $log->action);
        $this->assertSame($id, $log->subject_id);
        $this->assertStringContainsString($name, $log->description);
        $this->delete('/promotor/'.$concert->promotor_id)->assertRedirect();
        $this->assertNotNull($log->fresh());
    }

    public static function transitions(): array { return [['bayar', 'order.paid', 'lunas'], ['batal', 'order.cancelled', 'batal']]; }

    #[DataProvider('transitions')]
    public function test_order_transition_is_logged_once_without_secret_code(string $route, string $action, string $status): void
    {
        [$concert, $category] = $this->concert();
        $order = app(PesananService::class)->buat($concert, $this->payload($category));
        $this->admin();
        $this->patch('/pesanan/'.$order->id.'/'.$route)->assertRedirect();
        $this->patch('/pesanan/'.$order->id.'/'.$route)->assertSessionHas('error');
        $log = ActivityLog::sole();
        $this->assertSame($action, $log->action);
        $this->assertSame($order->id, $log->subject_id);
        $this->assertSame(['before' => 'menunggu_bayar', 'after' => $status], $log->metadata['changes']['status']);
        $this->assertStringNotContainsString($order->kode_pesanan, $log->toJson());
        $this->assertSame($route === 'batal' ? 10 : 8, $category->fresh()->sisa);
        $this->assertSame($category->fresh()->sisa, $concert->fresh()->sisa);
    }

    public function test_api_authorized_concert_and_status_actions_are_logged(): void
    {
        [$concert, $category] = $this->concert();
        $order = app(PesananService::class)->buat($concert, $this->payload($category));
        $cancelOrder = app(PesananService::class)->buat($concert, $this->payload($category));
        $user = User::factory()->create();
        $headers = ['Authorization' => 'Bearer '.$user->createToken('fixture', \App\Support\AdminAbilities::ALL)->plainTextToken];
        $created = $this->postJson('/api/konser', $this->concertData($concert), $headers)->assertCreated()->json('data.id');
        $this->putJson('/api/konser/'.$created, array_replace($this->concertData($concert), ['nama' => 'Updated via API']), $headers)->assertOk();
        $this->deleteJson('/api/konser/'.$created, [], $headers)->assertNoContent();
        $this->patchJson('/api/pesanan/'.$order->id.'/bayar', [], $headers)->assertOk();
        $this->patchJson('/api/pesanan/'.$cancelOrder->id.'/batal', [], $headers)->assertOk();
        $this->assertSame(['concert.created', 'concert.updated', 'concert.deleted', 'order.paid', 'order.cancelled'], ActivityLog::orderBy('id')->pluck('action')->all());
        $this->assertSame([$user->id], ActivityLog::pluck('user_id')->unique()->values()->all());
    }

    public function test_unauthorized_invalid_and_rejected_operations_have_no_success_log(): void
    {
        [$concert, $category] = $this->concert();
        $order = app(PesananService::class)->buat($concert, $this->payload($category));
        $this->postJson('/api/konser', [])->assertUnauthorized();
        $user = User::factory()->create();
        $headers = ['Authorization' => 'Bearer '.$user->createToken('fixture', ['pesanan:baca'])->plainTextToken];
        $this->patchJson('/api/pesanan/'.$order->id.'/bayar', [], $headers)->assertForbidden();
        $this->actingAs($user, 'web');
        $this->post('/konser', [])->assertSessionHasErrors();
        $this->delete('/konser/'.$concert->id)->assertSessionHas('error');
        $this->delete('/promotor/'.$concert->promotor_id)->assertSessionHas('error');
        $this->delete('/jenis-tiket/'.$category->id)->assertSessionHas('error');
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_ticket_type_and_promoter_events_use_same_service(): void
    {
        [$concert] = $this->concert(); $this->admin();
        $this->post('/promotor', ['nama' => 'Audit promoter', 'kontak' => 'private-contact-marker'])->assertRedirect();
        $promoter = Promotor::latest('id')->first();
        $this->put('/promotor/'.$promoter->id, ['nama' => 'Audit promoter', 'kontak' => 'different-private-contact'])->assertRedirect();
        $this->delete('/promotor/'.$promoter->id)->assertRedirect();
        $this->post('/konser/'.$concert->id.'/jenis', ['nama' => 'Audit category', 'harga' => 5000, 'sisa' => 3])->assertRedirect();
        $category = $concert->ticketTypes()->latest('id')->first();
        $this->put('/jenis-tiket/'.$category->id, ['nama' => 'Edited category', 'harga' => 6000, 'sisa' => 4])->assertRedirect();
        $this->delete('/jenis-tiket/'.$category->id)->assertRedirect();
        $this->assertSame(['promoter.created', 'promoter.updated', 'promoter.deleted', 'ticket_type.created', 'ticket_type.updated', 'ticket_type.deleted'], ActivityLog::orderBy('id')->pluck('action')->all());
        $this->assertStringNotContainsString('private-contact', ActivityLog::all()->toJson());
    }

    public function test_guest_booking_and_seeding_do_not_fabricate_admin_activity(): void
    {
        [$concert, $category] = $this->concert();
        $this->postJson('/api/konser/'.$concert->id.'/pesanan', $this->payload($category))->assertCreated();
        config(['admin.email' => null, 'admin.password' => null]);
        $this->seed();
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_activity_data_allowlist_excludes_all_request_secrets(): void
    {
        [$concert, $category] = $this->concert();
        $payload = $this->payload($category);
        $order = app(PesananService::class)->buat($concert, $payload);
        $user = $this->admin();
        $secret = 'secret-sentinel-for-request';
        $this->patch('/pesanan/'.$order->id.'/bayar', array_fill_keys(['password', 'token', '_token', 'APP_KEY', 'email', 'nama_pemesan', 'action_key'], $secret))->assertRedirect();
        $json = ActivityLog::sole()->toJson();
        foreach ([$secret, $order->kode_pesanan, $order->email, $order->nama_pemesan, $payload['action_key'], $user->password] as $value) $this->assertStringNotContainsString($value, $json);
        $this->assertSame(['subject', 'changes', 'redacted_changed_fields'], array_keys(ActivityLog::sole()->metadata));
    }

    public function test_actor_name_snapshot_survives_account_rename_and_deletion(): void
    {
        [$concert] = $this->concert(); $user = $this->admin();
        $this->post('/konser', $this->concertData($concert));
        $log = ActivityLog::sole();
        $user->update(['name' => 'New name']);
        $this->assertSame('Audit fixture admin', $log->fresh()->actor_name);
        $user->delete();
        $this->assertNull($log->fresh()->user_id);
        $this->assertSame('Audit fixture admin', $log->fresh()->actor_name);
    }

    private function history(): void
    {
        [$concert] = $this->concert(); $this->admin();
        foreach (['2027-01-01 00:00:00', '2027-01-02 16:59:59', '2027-01-02 17:00:00'] as $i => $date) {
            $this->travelTo(\Carbon\Carbon::parse($date));
            app(AdminCatalogService::class)->update($concert, ['nama' => 'Search fixture '.($i + 1)]);
        }
        $this->travelBack();
    }

    public function test_activity_page_auth_empty_state_and_latest_deterministic_order(): void
    {
        $this->get('/admin/activity-logs')->assertRedirect('/login');
        $this->admin(); $this->get('/admin/activity-logs')->assertOk()->assertSee('Belum ada aktivitas');
        $this->history();
        $expectedIds = ActivityLog::orderBy('id')->pluck('id')->reverse()->values()->all();
        $response = $this->get('/admin/activity-logs')->assertOk()->assertSee('Log Aktivitas');
        $this->assertSame($expectedIds, $response->viewData('logs')->pluck('id')->all());
        DB::table('activity_logs')->update(['created_at' => '2027-01-04 00:00:00']);
        $this->assertSame($expectedIds, $this->get('/admin/activity-logs')->viewData('logs')->pluck('id')->all());
    }

    public static function dateFilters(): array
    {
        return [[['dari' => '2027-01-02'], 2], [['sampai' => '2027-01-02'], 2], [['dari' => '2027-01-02', 'sampai' => '2027-01-02'], 1], [['dari' => '2028-01-01'], 0]];
    }

    #[DataProvider('dateFilters')]
    public function test_date_filter_boundaries(array $filters, int $expected): void
    {
        $this->history();
        $response = $this->get('/admin/activity-logs?'.http_build_query($filters))->assertOk();
        $this->assertSame($expected, $response->viewData('logs')->total());
    }

    public function test_activity_timestamp_displays_wib_without_changing_utc_storage_or_global_timezone(): void
    {
        $this->admin();
        $id = DB::table('activity_logs')->insertGetId([
            'actor_name' => 'WIB fixture', 'action' => 'concert.updated', 'subject_type' => 'konser',
            'subject_id' => 1, 'description' => 'WIB fixture', 'created_at' => '2026-12-14 23:48:10',
        ]);
        $this->get('/admin/activity-logs')->assertOk()
            ->assertSee('15-12-2026 06:48:10 WIB')
            ->assertSee('datetime="2026-12-15T06:48:10+07:00"', false);
        $this->assertSame('2026-12-14 23:48:10', ActivityLog::findOrFail($id)->getRawOriginal('created_at'));
        $this->assertSame('UTC', config('app.timezone'));
        $this->assertSame('UTC', date_default_timezone_get());
    }

    public static function wibDateFilters(): array
    {
        return [
            'start inclusive' => [['dari' => '2026-12-15'], [4, 3, 2]],
            'end exclusive next midnight' => [['sampai' => '2026-12-15'], [3, 2, 1]],
            'one local day' => [['dari' => '2026-12-15', 'sampai' => '2026-12-15'], [3, 2]],
            'previous local day' => [['dari' => '2026-12-14', 'sampai' => '2026-12-14'], [1]],
            'empty range' => [['dari' => '2026-12-17', 'sampai' => '2026-12-18'], []],
        ];
    }

    #[DataProvider('wibDateFilters')]
    public function test_wib_midnight_range_includes_only_expected_records(array $filters, array $subjects): void
    {
        $this->admin();
        foreach (['2026-12-14 16:59:59', '2026-12-14 17:00:00', '2026-12-15 16:59:59', '2026-12-15 17:00:00'] as $i => $utc) {
            DB::table('activity_logs')->insert([
                'actor_name' => 'WIB fixture', 'action' => 'concert.updated', 'subject_type' => 'konser',
                'subject_id' => $i + 1, 'description' => 'WIB fixture', 'created_at' => $utc,
            ]);
        }
        $response = $this->get('/admin/activity-logs?'.http_build_query($filters))->assertOk();
        $this->assertSame($subjects, $response->viewData('logs')->pluck('subject_id')->all());
    }

    public function test_wib_date_action_search_and_pagination_keep_filters_and_id_tiebreak_order(): void
    {
        $this->admin();
        for ($i = 1; $i <= 24; $i++) {
            DB::table('activity_logs')->insert([
                'actor_name' => 'WIB fixture', 'action' => $i === 24 ? 'concert.created' : 'concert.updated',
                'subject_type' => 'konser', 'subject_id' => $i,
                'description' => $i === 23 ? 'Other fixture' : 'WIB fixture',
                'created_at' => '2026-12-14 17:00:00',
            ]);
        }
        DB::table('activity_logs')->insert([
            'actor_name' => 'WIB fixture', 'action' => 'concert.updated', 'subject_type' => 'konser',
            'subject_id' => 25, 'description' => 'WIB fixture', 'created_at' => '2026-12-14 16:59:59',
        ]);
        $filters = ['dari' => '2026-12-15', 'sampai' => '2026-12-15', 'action' => 'concert.updated', 'q' => 'WIB fixture'];
        $logs = $this->get('/admin/activity-logs?'.http_build_query($filters))->assertOk()->viewData('logs');
        $this->assertSame(22, $logs->total());
        $this->assertSame(range(22, 3), $logs->pluck('subject_id')->all());
        parse_str(parse_url($logs->nextPageUrl(), PHP_URL_QUERY), $nextFilters);
        $this->assertSame($filters + ['page' => '2'], $nextFilters);
        $next = $this->get($logs->nextPageUrl())->assertOk()->viewData('logs');
        $this->assertSame([2, 1], $next->pluck('subject_id')->all());
    }

    public static function invalidFilters(): array
    {
        return [[['dari' => 'yesterday']], [['sampai' => '2027-02-30']], [['dari' => '2027-02-01', 'sampai' => '2027-01-01']], [['q' => ['array']]], [['action' => 'unknown']], [['page' => -1]]];
    }

    #[DataProvider('invalidFilters')]
    public function test_invalid_filters_are_safe(array $filters): void
    {
        $this->admin();
        $this->get('/admin/activity-logs?'.http_build_query($filters))->assertRedirect('/admin/activity-logs')->assertSessionHasErrors();
        $this->json('GET', '/admin/activity-logs', $filters)->assertUnprocessable();
    }

    public function test_action_search_literal_wildcards_and_pagination_preserve_filters(): void
    {
        [$concert] = $this->concert(); $this->admin();
        for ($i = 0; $i < 23; $i++) app(AdminCatalogService::class)->update($concert, ['nama' => 'Search fixture '.($i + 1)]);
        $url = '/admin/activity-logs?action=concert.updated&q=Search&dari=2020-01-01';
        $response = $this->get($url)->assertOk(); $logs = $response->viewData('logs');
        $this->assertSame(23, $logs->total()); $this->assertCount(20, $logs->items());
        parse_str(parse_url($logs->nextPageUrl(), PHP_URL_QUERY), $next);
        $this->assertEquals(['action' => 'concert.updated', 'q' => 'Search', 'dari' => '2020-01-01', 'page' => '2'], $next);
        $this->assertCount(3, $this->get($logs->nextPageUrl())->viewData('logs')->items());
        $this->assertSame(0, $this->get('/admin/activity-logs?q=%25')->viewData('logs')->total());
        $this->assertSame(0, $this->get('/admin/activity-logs?action=order.paid')->viewData('logs')->total());
    }

    public function test_stored_description_and_actor_are_escaped(): void
    {
        [$concert] = $this->concert(); $this->admin()->update(['name' => '<script>actor()</script>']);
        app(AdminCatalogService::class)->update($concert, ['nama' => '<script>subject()</script>']);
        $this->get('/admin/activity-logs')->assertOk()->assertDontSee('<script>subject()</script>', false)->assertSee('&lt;script&gt;subject()&lt;/script&gt;', false)
            ->assertDontSee('<script>actor()</script>', false)->assertSee('&lt;script&gt;actor()&lt;/script&gt;', false);
    }

    public function test_no_mutation_or_public_api_routes_and_model_is_read_only(): void
    {
        [$concert] = $this->concert(); $this->admin();
        app(AdminCatalogService::class)->update($concert, ['nama' => 'Read only']);
        foreach (Route::getRoutes() as $route) {
            if (str_contains($route->uri(), 'activity-log')) $this->assertSame(['GET', 'HEAD'], $route->methods());
        }
        foreach (['POST', 'PUT', 'PATCH', 'DELETE'] as $method) $this->json($method, '/admin/activity-logs', [])->assertStatus(405);
        $this->getJson('/api/activity-logs')->assertNotFound();
        $log = ActivityLog::sole();
        try { $log->forceFill(['description' => 'tamper'])->save(); $this->fail('Expected read-only rejection'); } catch (\LogicException) {}
        try { $log->delete(); $this->fail('Expected read-only rejection'); } catch (\LogicException) {}
        $this->assertSame(1, ActivityLog::count());
        $this->assertNotSame('tamper', $log->fresh()->description);
    }

    public static function rollbackOperations(): array { return [['concert'], ['promoter'], ['category'], ['pay'], ['cancel']]; }

    #[DataProvider('rollbackOperations')]
    public function test_log_write_failure_rolls_back_domain_and_inventory(string $operation): void
    {
        [$concert, $category] = $this->concert();
        $order = app(PesananService::class)->buat($concert, $this->payload($category)); $this->admin();
        $real = new ActivityLogService;
        $this->mock(ActivityLogService::class)->shouldReceive('record')->andReturnUsing(function (...$args) use ($real) {
            $real->record(...$args); // Insert log first, then fail: neither insertion nor domain write may survive.
            throw new \RuntimeException('Synthetic audit failure');
        })->shouldReceive('snapshot')->andReturnUsing(fn ($subject) => $real->snapshot($subject));
        try {
            match ($operation) {
                'concert' => app(AdminCatalogService::class)->update($concert, ['nama' => 'Must rollback']),
                'promoter' => app(AdminCatalogService::class)->create(Promotor::class, ['nama' => 'Must rollback', 'kontak' => 'fixture']),
                'category' => app(TicketInventoryService::class)->update($category, ['sisa' => 50]),
                'pay' => app(PesananService::class)->bayar($order),
                'cancel' => app(PesananService::class)->batal($order),
            };
            $this->fail('Expected synthetic transaction failure');
        } catch (\RuntimeException $error) { $this->assertSame('Synthetic audit failure', $error->getMessage()); }
        $this->assertDatabaseCount('activity_logs', 0);
        $this->assertDatabaseCount('promotors', 1);
        $this->assertNotSame('Must rollback', $concert->fresh()->nama);
        $this->assertSame('menunggu_bayar', $order->fresh()->status);
        $this->assertSame(8, $category->fresh()->sisa);
        $this->assertSame(8, $concert->fresh()->sisa);
    }
}
