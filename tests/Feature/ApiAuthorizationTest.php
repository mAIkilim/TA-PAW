<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PesananService;
use App\Support\AdminAbilities;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesBookingFixtures;
use Tests\TestCase;

class ApiAuthorizationTest extends TestCase
{
    use RefreshDatabase, CreatesBookingFixtures;

    public static function operations(): array
    {
        return [
            ['GET', '/api/admin/pesanan', 'pesanan:baca', 200],
            ['GET', '/api/admin/laporan', 'laporan:baca', 200],
            ['POST', '/api/konser', 'konser:buat', 201],
            ['PUT', '/api/konser/CONCERT', 'konser:ubah', 200],
            ['DELETE', '/api/konser/EMPTY', 'konser:hapus', 204],
            ['PATCH', '/api/pesanan/ORDER/bayar', 'pesanan:bayar', 200],
            ['PATCH', '/api/pesanan/ORDER/batal', 'pesanan:batal', 200],
        ];
    }

    #[DataProvider('operations')]
    public function test_real_bearer_authorization_matrix(string $method, string $path, string $ability, int $success): void
    {
        [$concert, $category] = $this->concert();
        [$empty] = $this->concert();
        $order = app(PesananService::class)->buat($concert, $this->payload($category, 1));
        $path = str_replace(['CONCERT', 'EMPTY', 'ORDER'], [$concert->id, $empty->id, $order->id], $path);
        $body = ['promotor_id' => $concert->promotor_id, 'nama' => 'Authorized fixture', 'kota' => 'Bandung', 'harga' => 1, 'tanggal' => '2027-01-01'];
        $user = User::factory()->create();
        $this->json($method, $path, $body)->assertUnauthorized();
        foreach ([[], ['unrelated'], ['pesanan:baca']] as $abilities) {
            $token = $user->createToken('fixture', $abilities)->plainTextToken;
            $expected = in_array($ability, $abilities, true) ? 200 : 403;
            $this->json($method, $path, $body, ['Authorization' => 'Bearer '.$token])->assertStatus($expected);
        }
        $token = $user->createToken('fixture', [$ability])->plainTextToken;
        $this->json($method, $path, $body, ['Authorization' => 'Bearer '.$token])->assertStatus($success);
        $this->assertSame($method === 'PATCH' && $ability === 'pesanan:batal' ? 'batal' : ($ability === 'pesanan:bayar' ? 'lunas' : 'menunggu_bayar'), $order->fresh()->status);
    }

    public function test_expired_revoked_logout_and_self_profile(): void
    {
        $user = User::factory()->create();
        $expired = $user->createToken('fixture', AdminAbilities::ALL, now()->subMinute());
        $this->getJson('/api/user', ['Authorization' => 'Bearer '.$expired->plainTextToken])->assertUnauthorized();
        $revoked = $user->createToken('fixture', AdminAbilities::ALL);
        $revoked->accessToken->delete();
        $this->getJson('/api/user', ['Authorization' => 'Bearer '.$revoked->plainTextToken])->assertUnauthorized();
        $token = $user->createToken('fixture', [])->plainTextToken;
        $headers = ['Authorization' => 'Bearer '.$token];
        $this->getJson('/api/user', $headers)->assertOk()->assertJsonMissingPath('password')->assertJsonMissingPath('remember_token');
        $this->postJson('/api/logout', [], $headers)->assertOk();
        $this->getJson('/api/user', $headers)->assertUnauthorized();
    }

    public function test_explicit_read_only_bearer_cannot_inherit_admin_session(): void
    {
        [$concert, $category] = $this->concert();
        $order = app(PesananService::class)->buat($concert, $this->payload($category, 1));
        $user = User::factory()->create();
        $this->actingAs($user, 'web');
        $token = $user->createToken('fixture', ['pesanan:baca'])->plainTextToken;
        $this->patchJson('/api/pesanan/'.$order->id.'/bayar', [], ['Authorization' => 'Bearer '.$token, 'Origin' => 'http://localhost'])->assertForbidden();
        $this->assertSame('menunggu_bayar', $order->fresh()->status);
    }

    public function test_trusted_admin_session_read_and_logout(): void
    {
        config(['sanctum.stateful' => ['localhost']]);
        $this->actingAs(User::factory()->create(), 'web');
        $this->getJson('/api/admin/laporan', ['Origin' => 'http://localhost'])->assertOk();
        $this->postJson('/api/logout', [], ['Origin' => 'http://localhost'])->assertOk();
        $this->assertGuest('web');
        Auth::forgetGuards();
        $this->getJson('/api/admin/laporan')->assertUnauthorized();
    }
}
