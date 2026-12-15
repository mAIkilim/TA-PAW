<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PesananService;
use App\Services\SalesReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesBookingFixtures;
use Tests\TestCase;

class ReportConsistencyTest extends TestCase
{
    use RefreshDatabase, CreatesBookingFixtures;

    private function fixture(): array
    {
        [$concert, $category] = $this->concert(50);
        $service = app(PesananService::class);
        $orders = [];
        foreach (['lunas', 'batal', 'menunggu_bayar'] as $i => $status) {
            $order = $service->buat($concert, $this->payload($category, 1));
            if ($status === 'lunas') $service->bayar($order);
            if ($status === 'batal') $service->batal($order);
            $order->forceFill(['created_at' => '2027-01-0'.($i + 1).' 12:00:00'])->save();
            $orders[] = $order;
        }
        $category->update(['harga' => 999999]);
        $this->actingAs(User::factory()->create());
        return $orders;
    }

    public static function filters(): array
    {
        return [[[], 3, 200000], [['status' => 'lunas'], 1, 200000], [['status' => 'batal'], 1, 0],
            [['status' => 'menunggu_bayar'], 1, 0], [['dari' => '2027-01-02'], 2, 0],
            [['sampai' => '2027-01-01'], 1, 200000], [['dari' => '2027-01-01', 'sampai' => '2027-01-01', 'status' => 'lunas'], 1, 200000],
            [['dari' => '2028-01-01'], 0, 0]];
    }

    #[DataProvider('filters')]
    public function test_filtered_web_pdf_and_api_share_historical_totals(array $filters, int $count, int $revenue): void
    {
        $orders = $this->fixture();
        $query = http_build_query($filters);
        $web = $this->get('/laporan?'.$query)->assertOk();
        $this->assertSame($count, $web->viewData('totalPesanan'));
        $this->assertSame($revenue, $web->viewData('pendapatan'));
        $this->assertEquals($filters, $web->viewData('filters'));
        if ($count === 0) $web->assertSee('Tidak ada transaksi');
        else $web->assertSee('VIP');
        $data = app(SalesReport::class)->data($filters);
        $html = view('laporan-pdf', $data)->render();
        $this->assertStringContainsString('Rp'.number_format($revenue, 0, ',', '.'), $html);
        foreach ($data['daftarPesanan'] as $order) $this->assertSame(200000, (int) $order->harga_satuan);
        $this->get('/laporan/pdf?'.$query)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $token = auth()->user()->createToken('fixture', ['laporan:baca'])->plainTextToken;
        $this->getJson('/api/admin/laporan?'.$query, ['Authorization' => 'Bearer '.$token])->assertOk()
            ->assertJsonPath('data.jumlah_pesanan', $count)->assertJsonPath('data.total_pendapatan', $revenue);
    }

    public static function invalid(): array
    {
        return [[['status' => 'unknown']], [['status' => ['lunas']]], [['dari' => 'yesterday']], [['dari' => '2027-02-30']],
            [['sampai' => []]], [['dari' => '2027-03-01', 'sampai' => '2027-01-01']]];
    }

    #[DataProvider('invalid')]
    public function test_invalid_filters_redirect_cleanly_or_return_422(array $filters): void
    {
        $this->fixture();
        // JSON preserves malformed types including empty arrays.
        $this->json('GET', '/laporan', $filters)->assertUnprocessable();
        $query = http_build_query($filters);
        if ($query !== '') {
            $this->get('/laporan?'.$query)->assertRedirect('/laporan')->assertSessionHasErrors();
            $this->get('/laporan/pdf?'.$query)->assertRedirect('/laporan')->assertSessionHasErrors();
        }
    }
}
