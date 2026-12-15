<?php

namespace Tests\Feature;

use App\Models\Konser;
use App\Models\Promotor;
use App\Models\User;
use App\Services\PesananService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesBookingFixtures;
use Tests\TestCase;

class ExistingFlowsRegressionTest extends TestCase
{
    use RefreshDatabase, CreatesBookingFixtures;

    public function test_admin_authentication_hash_and_logout_still_work(): void
    {
        $user = User::factory()->create(['password' => 'Fixture-only-password-123']);
        $this->get('/login')->assertOk();
        $before = session()->getId();
        $this->post('/login', ['email' => $user->email, 'password' => 'Fixture-only-password-123'])->assertRedirect('/pesanan');
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($before, session()->getId());
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Fixture-only-password-123', $user->fresh()->password));
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_promoter_concert_and_category_crud_preserve_referential_rules(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/promotor', ['nama' => 'CRUD fixture', 'kontak' => 'crud@example.test'])->assertRedirect('/promotor');
        $promoter = Promotor::firstOrFail();
        $this->put('/promotor/'.$promoter->id, ['nama' => 'Edited fixture', 'kontak' => 'crud@example.test'])->assertRedirect('/promotor');
        $data = ['promotor_id' => $promoter->id, 'nama' => 'CRUD concert', 'kota' => 'Bandung', 'harga' => 100000, 'tanggal' => '2027-08-01'];
        $this->post('/konser', $data)->assertRedirect('/konser');
        $concert = Konser::firstOrFail();
        $this->put('/konser/'.$concert->id, array_replace($data, ['nama' => 'Edited concert']))->assertRedirect('/konser');
        $this->from('/konser/'.$concert->id.'/jenis')->post(route('jenis-tiket.store', $concert), ['nama' => 'Reguler', 'harga' => 100000, 'sisa' => 8])->assertSessionHas('success');
        $category = $concert->ticketTypes()->firstOrFail();
        $this->put(route('jenis-tiket.update', $category), ['nama' => 'Reguler', 'harga' => 120000, 'sisa' => 6])->assertSessionHas('success');
        $this->assertSame(6, $concert->fresh()->sisa);
        $this->delete('/promotor/'.$promoter->id)->assertSessionHas('error');
        $this->delete(route('jenis-tiket.destroy', $category))->assertSessionHas('success');
        $this->assertSame(0, $concert->fresh()->sisa);
        $this->delete('/konser/'.$concert->id)->assertRedirect('/konser');
        $this->delete('/promotor/'.$promoter->id)->assertSessionHas('success');
        $this->assertDatabaseCount('konsers', 0);
        $this->assertDatabaseCount('promotors', 0);
    }

    public function test_payment_cancellation_reports_and_pdf_use_financial_snapshots(): void
    {
        [$concert, $category] = $this->concert();
        $service = app(PesananService::class);
        $paid = $service->buat($concert, $this->payload($category));
        $cancelled = $service->buat($concert, $this->payload($category));
        $this->actingAs(User::factory()->create());
        $this->patch(route('pesanan.bayar', $paid))->assertSessionHas('success');
        $this->patch(route('pesanan.batal', $cancelled))->assertSessionHas('success');
        $this->patch(route('pesanan.batal', $paid))->assertSessionHas('error');
        $category->update(['harga' => 999999]);
        $report = $this->get('/laporan?status=lunas')->assertOk();
        $this->assertSame(400000, (int) $report->viewData('pendapatan'));
        $this->assertCount(1, $report->viewData('daftarPesanan'));
        $this->get('/pesanan')->assertOk()->assertSee($paid->kode_pesanan)->assertSee('VIP');
        $pdf = $this->get('/laporan/pdf?status=lunas')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->assertSame(8, $category->fresh()->sisa);
        $this->assertSame(8, $concert->fresh()->sisa);
    }
}
