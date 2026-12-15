<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use App\Models\TicketType;
use App\Services\PesananService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesBookingFixtures;
use Tests\TestCase;

class BookingIdempotencyTest extends TestCase
{
    use RefreshDatabase, CreatesBookingFixtures;

    public function test_keyless_and_invalid_keys_are_explicitly_rejected(): void
    {
        [$concert, $category] = $this->concert();
        $payload = $this->payload($category);
        unset($payload['action_key']);
        $this->postJson("/api/konser/$concert->id/pesanan", $payload)->assertUnprocessable()->assertJsonValidationErrors('action_key');
        $payload['action_key'] = 'not-a-uuid';
        $this->postJson("/api/konser/$concert->id/pesanan", $payload)->assertUnprocessable();
        $this->assertDatabaseCount('pesanans', 0);
        $this->assertSame(10, $category->fresh()->sisa);
    }

    public function test_normal_booking_and_equivalent_retry_have_identical_public_result(): void
    {
        [$concert, $category] = $this->concert();
        $payload = $this->payload($category);
        $payload['email'] = 'BUYER@EXAMPLE.TEST';
        $first = $this->postJson("/api/konser/$concert->id/pesanan", $payload)->assertCreated();
        $payload['email'] = 'buyer@example.test';
        $payload['jumlah'] = '2';
        $payload['nama_pemesan'] = ' Fixture buyer ';
        $second = $this->postJson("/api/konser/$concert->id/pesanan", $payload)->assertCreated();
        $this->assertSame($first->json(), $second->json());
        $this->assertDatabaseCount('pesanans', 1);
        $this->assertSame(8, $category->fresh()->sisa);
        $this->assertSame(8, $concert->fresh()->sisa);
        $this->assertSame(400000, $first->json('data.total'));
        $this->assertArrayNotHasKey('email', $first->json('data'));
        $this->assertArrayNotHasKey('id', $first->json('data'));
    }

    public function test_header_contract_is_supported_and_disagreement_is_rejected(): void
    {
        [$concert, $category] = $this->concert();
        $payload = $this->payload($category);
        $key = $payload['action_key'];
        unset($payload['action_key']);
        $this->postJson("/api/konser/$concert->id/pesanan", $payload, ['Idempotency-Key' => $key])->assertCreated();
        $payload['action_key'] = (string) \Illuminate\Support\Str::uuid();
        $this->postJson("/api/konser/$concert->id/pesanan", $payload, ['Idempotency-Key' => $key])->assertUnprocessable()->assertJsonValidationErrors('action_key');
        $this->assertDatabaseCount('pesanans', 1);
    }

    public function test_payload_conflict_does_not_expose_original_code_or_deduct_stock(): void
    {
        [$concert, $category] = $this->concert();
        $payload = $this->payload($category);
        $first = $this->postJson("/api/konser/$concert->id/pesanan", $payload)->assertCreated();
        $payload['jumlah'] = 1;
        $this->postJson("/api/konser/$concert->id/pesanan", $payload)->assertStatus(409)->assertDontSee($first->json('data.kode_pesanan'));
        $this->assertDatabaseCount('pesanans', 1);
        $this->assertSame(8, $category->fresh()->sisa);
    }

    public function test_different_keys_allow_intentional_identical_purchases(): void
    {
        [$concert, $category] = $this->concert();
        $first = $this->postJson("/api/konser/$concert->id/pesanan", $this->payload($category))->assertCreated();
        $second = $this->postJson("/api/konser/$concert->id/pesanan", $this->payload($category))->assertCreated();
        $this->assertNotSame($first->json('data.kode_pesanan'), $second->json('data.kode_pesanan'));
        $this->assertDatabaseCount('pesanans', 2);
        $this->assertSame(6, $category->fresh()->sisa);
    }

    public function test_lost_response_retry_works_after_stock_price_status_and_policy_change(): void
    {
        [$concert, $category] = $this->concert(5);
        $payload = $this->payload($category, 5);
        // Service committed successfully, but the caller lost the HTTP response.
        $order = app(PesananService::class)->buat($concert, $payload);
        $snapshot = $order->booking_response;
        app(PesananService::class)->bayar($order);
        $category->update(['harga' => 900000]);
        config(['tiketwar.batas_pembelian_per_pesanan' => 2]);
        $this->postJson("/api/konser/$concert->id/pesanan", $payload)->assertCreated()->assertExactJson(['data' => $snapshot]);
        $this->assertSame(0, $category->fresh()->sisa);
        $this->assertDatabaseCount('pesanans', 1);
        $this->getJson('/api/pesanan/cek/'.$order->kode_pesanan)->assertOk()->assertJsonPath('data.status', 'lunas');
    }

    public function test_failed_transaction_rolls_back_order_key_and_both_stock_values(): void
    {
        [$concert, $category] = $this->concert();
        $payload = $this->payload($category);
        $fail = true;
        Pesanan::saving(function (Pesanan $order) use (&$fail) {
            if ($fail && $order->booking_response !== null) {
                throw new \RuntimeException('Fixture failure after stock deduction');
            }
        });
        try {
            app(PesananService::class)->buat($concert, $payload);
            $this->fail('Expected transaction failure');
        } catch (\RuntimeException $error) {
            $this->assertSame('Fixture failure after stock deduction', $error->getMessage());
        } finally {
            $fail = false;
        }
        $this->assertDatabaseCount('pesanans', 0);
        $this->assertSame(10, $category->fresh()->sisa);
        $this->assertSame(10, $concert->fresh()->sisa);
        $this->postJson("/api/konser/$concert->id/pesanan", $payload)->assertCreated();
        $this->assertDatabaseCount('pesanans', 1);
    }

    public function test_same_key_cannot_be_reused_on_another_concert(): void
    {
        [$concert, $category] = $this->concert();
        [$other, $otherCategory] = $this->concert();
        $payload = $this->payload($category);
        $this->postJson("/api/konser/$concert->id/pesanan", $payload)->assertCreated();
        $payload['ticket_type_id'] = $otherCategory->id;
        $this->postJson("/api/konser/$other->id/pesanan", $payload)->assertStatus(409);
        $this->assertSame(10, $otherCategory->fresh()->sisa);
    }

    public function test_invalid_quantities_never_reserve_an_action_or_stock(): void
    {
        [$concert, $category] = $this->concert();
        foreach ([0, -1, 1.5, 'invalid', ['unexpected'], 6] as $quantity) {
            $payload = $this->payload($category);
            $payload['jumlah'] = $quantity;
            $this->postJson("/api/konser/$concert->id/pesanan", $payload)->assertUnprocessable()->assertJsonValidationErrors('jumlah');
        }
        $this->assertDatabaseCount('pesanans', 0);
        $this->assertSame(10, $category->fresh()->sisa);
        $this->assertSame(10, $concert->fresh()->sisa);
    }

    public function test_database_unique_constraint_rejects_duplicate_action_hash(): void
    {
        [$concert, $category] = $this->concert();
        $order = app(PesananService::class)->buat($concert, $this->payload($category));
        $row = $order->getAttributes();
        unset($row['id']);
        $row['kode_pesanan'] = 'ZZZZZZZZZZZZ';
        $this->expectException(\Illuminate\Database\QueryException::class);
        \Illuminate\Support\Facades\DB::table('pesanans')->insert($row);
    }
}
