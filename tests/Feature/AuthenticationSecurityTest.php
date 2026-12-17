<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AdminAbilities;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationSecurityTest extends TestCase
{
    use RefreshDatabase;

    public static function malformed(): array
    {
        return [[[]], [['nested' => 'value']], [123], [null], [str_repeat('x', 300)], ["bad\0input"]];
    }

    #[DataProvider('malformed')]
    public function test_invalid_login_types_are_validation_errors($value): void
    {
        foreach (['/api/login', '/login'] as $url) {
            $this->postJson($url, ['email' => 'fixture@example.test', 'password' => $value])->assertUnprocessable()->assertJsonValidationErrors('password');
            $this->postJson($url, ['email' => $value, 'password' => 'fixture-password'])->assertUnprocessable()->assertJsonValidationErrors('email');
        }
    }

    public function test_generic_failure_and_successful_token_issuance(): void
    {
        $user = User::factory()->create(['password' => 'Fixture-password-123']);
        $this->postJson('/api/login', [])->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
        $wrong = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])->assertUnauthorized()->json('message');
        $missing = $this->postJson('/api/login', ['email' => 'absent@example.test', 'password' => 'wrong'])->assertUnauthorized()->json('message');
        $this->assertSame($wrong, $missing);
        $response = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'Fixture-password-123'])->assertOk();
        $this->getJson('/api/admin/laporan', ['Authorization' => 'Bearer '.$response->json('token')])->assertOk();
        $token = $user->tokens()->firstOrFail();
        $this->assertSame(AdminAbilities::ALL, $token->abilities);
        $this->assertTrue($token->expires_at->between(now()->addMinutes(59), now()->addMinutes(61)));
        $this->assertNotSame($response->json('token'), $token->token);
    }

    public function test_malformed_web_login_redirect_does_not_poison_old_input(): void
    {
        $this->from('/login')->post('/login', ['email' => ['malformed'], 'password' => ['malformed']])
            ->assertRedirect('/login')->assertSessionHasErrors(['email', 'password']);
        $this->assertSame('', session()->getOldInput('email'));
        $this->assertNull(session()->getOldInput('password'));
        $this->get('/login')->assertOk();
    }

    public function test_login_throttle_normalizes_identity_and_handles_arrays(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => $i % 2 ? 'FIXTURE@example.test' : 'fixture@example.test', 'password' => 'wrong'])->assertUnauthorized();
        }
        $this->postJson('/api/login', ['email' => 'fixture@example.test', 'password' => 'wrong'])->assertTooManyRequests();
        $this->postJson('/api/login', ['email' => [], 'password' => []])->assertUnprocessable();
    }

    public function test_password_change_revokes_tokens_rotates_session_and_preserves_hashing(): void
    {
        $user = User::factory()->create(['password' => 'Fixture-password-123']);
        $token = $user->createToken('fixture', AdminAbilities::ALL)->plainTextToken;
        $this->actingAs($user);
        $this->putJson('/akun/password', ['current_password' => [], 'password' => 123, 'password_confirmation' => []])->assertUnprocessable();
        $before = session()->getId();
        $csrf = session()->token();
        $this->put('/akun/password', ['current_password' => 'Fixture-password-123', 'password' => 'New-fixture-password-123', 'password_confirmation' => 'New-fixture-password-123'])->assertRedirect('/pesanan');
        $this->assertTrue(Hash::check('New-fixture-password-123', $user->fresh()->password));
        $this->assertNotSame($before, session()->getId());
        $this->assertNotSame($csrf, session()->token());
        $this->assertSame(0, $user->tokens()->count());
        $this->get('/pesanan')->assertOk();
        $this->getJson('/api/user', ['Authorization' => 'Bearer '.$token])->assertUnauthorized();
    }

    public function test_old_password_session_is_invalidated(): void
    {
        $user = User::factory()->create();
        $oldHash = $user->password;
        $user->update(['password' => 'New-fixture-password-123']);
        $this->actingAs($user)->withSession(['password_hash_web' => $oldHash])->get('/pesanan')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_real_csrf_middleware_blocks_missing_and_accepts_matching_tokens(): void
    {
        config(['sanctum.stateful' => ['localhost']]);
        $this->app->bind(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Tests\Support\EnforcedCsrf::class);
        $this->app->bind(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class, \Tests\Support\EnforcedCsrf::class);
        $this->post('/login', [])->assertStatus(419);
        $this->withSession(['_token' => 'fixture-csrf'])->post('/login', ['_token' => 'fixture-csrf'])->assertSessionHasErrors(['email', 'password']);
        $this->actingAs(User::factory()->create());
        $this->postJson('/api/logout', [], ['Origin' => 'http://localhost'])->assertStatus(419);
        $this->withSession(['_token' => 'fixture-csrf'])->postJson('/api/logout', [], ['Origin' => 'http://localhost', 'X-CSRF-TOKEN' => 'fixture-csrf'])->assertOk();
    }
}
