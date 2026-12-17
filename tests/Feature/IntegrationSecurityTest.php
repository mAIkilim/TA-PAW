<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\CreatesBookingFixtures;
use Tests\TestCase;

class IntegrationSecurityTest extends TestCase
{
    use RefreshDatabase, CreatesBookingFixtures;

    public function test_booking_limit_preserves_matching_retries_but_not_changed_payloads(): void
    {
        [$concert, $category] = $this->concert(100);
        $body = $this->payload($category, 1);
        $url = '/api/konser/'.$concert->id.'/pesanan';
        $first = $this->postJson($url, $body)->assertCreated()->json('data');
        for ($i = 0; $i < 20; $i++) RateLimiter::hit('booking:new:127.0.0.1', 60);
        $this->postJson($url, $body)->assertCreated()->assertJsonPath('data', $first);
        $this->postJson($url, array_replace($body, ['jumlah' => 2]))->assertTooManyRequests();
        $this->postJson($url, $this->payload($category, 1))->assertTooManyRequests();
        $this->assertDatabaseCount('pesanans', 1);
        $this->assertSame(99, $category->fresh()->sisa);
        for ($i = 0; $i < 60; $i++) RateLimiter::hit('booking:replay:127.0.0.1', 60);
        $this->postJson($url, $body)->assertTooManyRequests();
    }

    public function test_cors_allowlist_and_custom_booking_header(): void
    {
        config(['cors.allowed_origins' => ['http://localhost:5173', 'http://localhost:4173']]);
        $headers = ['Origin' => 'http://localhost:5173', 'Access-Control-Request-Method' => 'POST', 'Access-Control-Request-Headers' => 'content-type,idempotency-key'];
        $this->options('/api/konser/1/pesanan', [], $headers)->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173')
            ->assertHeader('Access-Control-Allow-Credentials', 'true');
        $headers['Origin'] = 'https://untrusted.example';
        $this->options('/api/konser/1/pesanan', [], $headers)->assertHeaderMissing('Access-Control-Allow-Origin');
        $this->getJson('/api/konser', ['Origin' => 'http://localhost:4173'])->assertOk()->assertHeader('Access-Control-Allow-Origin', 'http://localhost:4173');
    }

    public function test_cross_application_link_uses_config_and_tracking_stays_native(): void
    {
        config(['tiketwar.customer_url' => 'http://localhost:55173']);
        $this->actingAs(User::factory()->create())->get('/pesanan')->assertOk()->assertSee('http://localhost:55173');
        $this->get('/cek-pesanan')->assertOk();
    }

    public function test_empty_fresh_schema_seeds_without_real_credentials(): void
    {
        config(['admin.email' => 'seed-fixture@example.test', 'admin.password' => 'Fixture-seed-only-123', 'admin.name' => 'Fixture admin']);
        $this->seed();
        $this->assertDatabaseCount('promotors', 3);
        $this->assertDatabaseCount('konsers', 5);
        $this->assertDatabaseCount('ticket_types', 10);
        $this->assertDatabaseCount('users', 1);
        $this->assertSame(14, \Illuminate\Support\Facades\DB::table('migrations')->count());
    }

    public function test_synthetic_multi_page_pdf_export(): void
    {
        [$concert, $category] = $this->concert(200);
        for ($i = 0; $i < 90; $i++) {
            \App\Models\Pesanan::create(['konser_id' => $concert->id, 'ticket_type_id' => $category->id,
                'nama_pemesan' => 'Synthetic customer '.($i + 1), 'email' => 'fixture@example.test',
                'jumlah' => 1, 'harga_satuan' => 200000, 'total' => 200000, 'status' => 'lunas']);
        }
        $this->actingAs(User::factory()->create());
        $response = $this->get('/laporan/pdf?status=lunas')->assertOk();
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        // Optional QA artifact contains ONLY disposable synthetic fixtures.
        if ($output = getenv('TIKETWAR_PDF_QA_OUTPUT')) {
            file_put_contents($output, $response->getContent());
        }
    }
}
