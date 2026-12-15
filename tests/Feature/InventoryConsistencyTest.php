<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use App\Models\TicketType;
use App\Models\User;
use App\Services\PesananService;
use App\Services\TicketInventoryService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesBookingFixtures;
use Tests\TestCase;

class InventoryConsistencyTest extends TestCase
{
    use RefreshDatabase, CreatesBookingFixtures;

    public function test_stale_admin_instance_no_longer_corrupts_aggregate(): void
    {
        [$concert, $category] = $this->concert(17);
        $stale = $category->fresh();
        app(PesananService::class)->buat($concert, $this->payload($category));
        app(TicketInventoryService::class)->update($stale, ['sisa' => 16]);
        $this->assertSame(16, $category->fresh()->sisa);
        $this->assertSame(16, $concert->fresh()->sisa);
    }

    public function test_admin_category_create_update_delete_and_cancel_keep_sum(): void
    {
        [$concert, $category] = $this->concert();
        $inventory = app(TicketInventoryService::class);
        $other = $inventory->create($concert, ['nama' => 'Reguler', 'harga' => 100000, 'sisa' => 4]);
        $order = app(PesananService::class)->buat($concert, $this->payload($category));
        $this->assertSame(12, $concert->fresh()->sisa);
        $inventory->update($other, ['sisa' => 8]);
        $this->assertSame(16, $concert->fresh()->sisa);
        $this->assertTrue(app(PesananService::class)->batal($order));
        $this->assertFalse(app(PesananService::class)->batal($order));
        $this->assertSame(18, $concert->fresh()->sisa);
        $this->assertSame(8, $other->fresh()->sisa);
        $this->assertFalse($inventory->delete($category));
        $this->assertTrue($inventory->delete($other));
        $this->assertSame(10, $concert->fresh()->sisa);
    }

    public function test_foreign_key_restricts_raw_deletion_of_referenced_category(): void
    {
        [$concert, $category] = $this->concert();
        app(PesananService::class)->buat($concert, $this->payload($category));
        $this->expectException(QueryException::class);
        \Illuminate\Support\Facades\DB::table('ticket_types')->where('id', $category->id)->delete();
    }

    public function test_negative_model_stock_is_rejected(): void
    {
        [, $category] = $this->concert();
        $this->expectException(ValidationException::class);
        app(TicketInventoryService::class)->update($category, ['sisa' => -1]);
    }

    public function test_failed_admin_update_rolls_back_category_and_aggregate(): void
    {
        [$concert, $category] = $this->concert();
        $fail = true;
        TicketType::updated(function () use (&$fail) {
            if ($fail) {
                throw new \RuntimeException('Fixture failure after aggregate synchronization');
            }
        });
        try {
            app(TicketInventoryService::class)->update($category, ['sisa' => 4]);
            $this->fail('Expected admin transaction failure');
        } catch (\RuntimeException $error) {
            $this->assertSame('Fixture failure after aggregate synchronization', $error->getMessage());
        } finally {
            $fail = false;
        }
        $this->assertSame(10, $category->fresh()->sisa);
        $this->assertSame(10, $concert->fresh()->sisa);
    }

    public function test_no_categories_and_cross_concert_are_rejected_without_orders(): void
    {
        [$target, $emptyCategory] = $this->concert();
        app(TicketInventoryService::class)->delete($emptyCategory);
        [, $other] = $this->concert();
        $this->postJson("/api/konser/$target->id/pesanan", $this->payload($other))->assertUnprocessable()
            ->assertJsonValidationErrors(['ticket_type_id' => 'Konser ini belum memiliki jenis tiket.']);
        $this->assertDatabaseCount('pesanans', 0);
        $this->assertSame(0, $target->fresh()->sisa);
    }

    public function test_category_edit_validation_preserves_only_the_target_form_values(): void
    {
        [$concert, $category] = $this->concert();
        $other = app(TicketInventoryService::class)->create($concert, ['nama' => 'Other category', 'harga' => 100000, 'sisa' => 3]);
        $this->actingAs(User::factory()->create())->from(route('jenis-tiket.index', $concert))
            ->put(route('jenis-tiket.update', $category), ['nama' => 'Submitted new label', 'harga' => -1, 'sisa' => 7])
            ->assertSessionHasErrors('harga')->assertSessionHasInput('editing_ticket_type_id', (string) $category->id);
        $this->get(route('jenis-tiket.index', $concert))->assertOk()->assertSee('value="Submitted new label"', false)->assertSee('value="Other category"', false);
        $this->assertSame('VIP', $category->fresh()->nama);
        $this->assertSame(13, $concert->fresh()->sisa);
    }

    public function test_catalogue_price_uses_available_categories_then_all_when_sold_out(): void
    {
        [$concert, $category] = $this->concert();
        $other = app(TicketInventoryService::class)->create($concert, ['nama' => 'Reguler', 'harga' => 100000, 'sisa' => 0]);
        $this->getJson("/api/konser/$concert->id")->assertOk()->assertJsonPath('data.harga', 200000)->assertJsonPath('data.batas_pembelian', 5);
        app(TicketInventoryService::class)->update($category, ['sisa' => 0]);
        $this->getJson("/api/konser/$concert->id")->assertOk()->assertJsonPath('data.harga', 100000)->assertJsonPath('data.sisa', 0);
        app(TicketInventoryService::class)->delete($category);
        app(TicketInventoryService::class)->delete($other);
        $this->getJson("/api/konser/$concert->id")->assertOk()->assertJsonPath('data.harga', null)->assertJsonCount(0, 'data.ticket_types');
    }
}
