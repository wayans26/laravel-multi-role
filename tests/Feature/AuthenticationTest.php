<?php

namespace Tests\Feature;

use App\Models\user;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    private user $account;

    protected function setUp(): void
    {
        parent::setUp();
        // Every connection used by this legacy application is isolated from real MySQL.
        config(['database.default' => 'mysql', 'database.connections.mysql' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ], 'session.driver' => 'array', 'cache.default' => 'array', 'mail.default' => 'array']);
        DB::purge('mysql');
        Artisan::call('migrate', ['--force' => true]);
        $this->account = user::where('username', 'admin')->firstOrFail();
        $this->account->update(['allow_mobile' => true]);
    }

    private function token(string $channel = 'web', ?user $account = null, $expires = null): string
    {
        return ($account ?? $this->account)->createToken($channel, ['channel:'.$channel], $expires ?? now()->addHour())->plainTextToken;
    }

    private function webSession(?user $account = null): self
    {
        $account ??= $this->account;

        return $this->actingAs($account, 'web')->withSession(['auth_password_hash' => $account->password]);
    }

    public function test_web_requires_both_credentials_and_rejects_legacy_tokens(): void
    {
        $token = $this->token();
        $this->postJson('/api/v1/web/auth/login/check', [], ['Authorization' => 'Bearer '.$token])->assertUnauthorized();
        $this->webSession();
        $this->postJson('/api/v1/web/auth/login/check')->assertUnauthorized();
        $this->postJson('/api/v1/web/auth/login/check?token='.$token, ['token' => $token], ['token' => $token])->assertUnauthorized();
        $this->postJson('/api/v1/web/auth/login/check', [], ['Authorization' => 'Bearer '.$token])->assertOk()->assertJson(['status' => 1]);
    }

    public function test_web_rejects_different_user_and_mobile_tokens(): void
    {
        $other = $this->account->replicate();
        $other->id = 'other-user';
        $other->username = 'other';
        $other->email = 'other@example.test';
        $other->save();
        $this->webSession();
        $this->postJson('/api/v1/web/auth/login/check', [], ['Authorization' => 'Bearer '.$this->token('web', $other)])->assertUnauthorized();
        $this->postJson('/api/v1/web/auth/login/check', [], ['Authorization' => 'Bearer '.$this->token('mobile')])->assertForbidden();
    }

    public function test_mobile_uses_only_bearer_and_does_not_start_a_session(): void
    {
        $this->app->instance('env', 'production'); // CSRF really enabled for web, but not mobile.
        $response = $this->withHeaders(['Origin' => 'http://localhost', 'Referer' => 'http://localhost/'])
            ->postJson('/api/v1/mobile/auth/login', ['username' => 'admin', 'password' => 'admin']);
        $response->assertOk()->assertCookieMissing(config('session.cookie'));
        $token = $response->json('data.token');
        $this->postJson('/api/v1/mobile/auth/login/check', [], ['Authorization' => 'Bearer '.$token])->assertOk();
        $this->webSession();
        $this->postJson('/api/v1/mobile/auth/login/check')->assertUnauthorized();
        $this->postJson('/api/v1/mobile/auth/login/check', [], ['Authorization' => 'Bearer '.$this->token('web')])->assertForbidden();
    }

    public function test_mobile_ignores_an_unrelated_web_identity(): void
    {
        $other = $this->account->replicate();
        $other->id = 'other-user';
        $other->username = 'other';
        $other->save();
        $this->webSession($other);
        $token = $this->token('mobile');
        $this->postJson('/api/v1/mobile/auth/logout', [], ['Authorization' => 'Bearer '.$token])->assertOk();
        $this->assertSame(0, $this->account->tokens()->count());
    }

    public function test_expiry_revocation_status_and_mobile_permission_are_enforced(): void
    {
        $path = '/api/v1/mobile/auth/login/check';
        $this->postJson($path, [], ['Authorization' => 'Bearer invalid'])->assertUnauthorized();
        $this->postJson($path, [], ['Authorization' => 'Bearer '.$this->token('mobile', null, now()->subMinute())])->assertUnauthorized();
        $token = $this->token('mobile');
        $this->account->tokens()->delete();
        $this->postJson($path, [], ['Authorization' => 'Bearer '.$token])->assertUnauthorized();
        $token = $this->token('mobile');
        $this->account->update(['allow_mobile' => false]);
        $this->postJson($path, [], ['Authorization' => 'Bearer '.$token])->assertForbidden();
        $this->account->update(['allow_mobile' => true, 'status' => false]);
        $this->postJson($path, [], ['Authorization' => 'Bearer '.$token])->assertUnauthorized();
    }

    public function test_web_login_csrf_and_logout(): void
    {
        $this->app->instance('env', 'production');
        $this->postJson('/api/v1/web/auth/login', ['username' => 'admin', 'password' => 'admin'])->assertStatus(419);
        $this->get('/sanctum/csrf-cookie')->assertNoContent()->assertCookie('XSRF-TOKEN');
        $this->withSession(['_token' => 'test-csrf']);
        $response = $this->postJson('/api/v1/web/auth/login', ['username' => 'admin', 'password' => 'admin'], ['X-CSRF-TOKEN' => 'test-csrf']);
        $response->assertOk()->assertSessionHas('auth_password_hash');
        $token = $response->json('data.token');
        $csrf = session()->token();
        $this->postJson('/api/v1/web/auth/logout', [], ['Authorization' => 'Bearer '.$token, 'X-CSRF-TOKEN' => $csrf])->assertOk();
        $this->assertGuest('web');
        $this->assertSame(0, $this->account->tokens()->count());
    }

    public function test_permission_changes_take_effect_without_token_cache(): void
    {
        $this->webSession();
        $headers = ['Authorization' => 'Bearer '.$this->token()];
        $this->postJson('/api/v1/web/auth/user/check', ['page' => 'menu_group'], $headers)->assertOk()->assertJsonPath('data.menu_sub', 'Menu Group');
        $this->getJson('/api/v1/web/menu/group/get', $headers)->assertOk();
        DB::table('user_has_menu_sub_groups')->update(['allow_view' => 0]);
        $this->getJson('/api/v1/web/menu/group/get', $headers)->assertForbidden();
    }

    public function test_password_reset_sends_link_consumes_token_and_revokes_access(): void
    {
        Notification::fake();
        $this->postJson('/api/v1/web/auth/reset/password', ['email' => $this->account->email])->assertOk();
        $reset = null;
        Notification::assertSentTo($this->account, ResetPassword::class, function ($notification) use (&$reset) {
            $reset = $notification->token;

            return true;
        });
        $oldHash = $this->account->password;
        $this->webSession();
        $access = $this->token();
        $data = ['email' => $this->account->email, 'token' => $reset, 'password' => 'new-password-123', 'confirm_password' => 'new-password-123'];
        $this->postJson('/api/v1/web/auth/reset/password/check', ['email' => $this->account->email, 'token' => $reset])->assertOk();
        $this->postJson('/api/v1/web/auth/reset/password/change', $data)->assertOk();
        $this->assertTrue(Hash::check('new-password-123', $this->account->fresh()->password));
        $this->postJson('/api/v1/web/auth/reset/password/change', $data)->assertUnprocessable();
        $this->postJson('/api/v1/web/auth/login/check', [], ['Authorization' => 'Bearer '.$access])->assertUnauthorized();
        // Even a newly issued token cannot make the pre-reset session valid again.
        $this->postJson('/api/v1/web/auth/login/check', [], ['Authorization' => 'Bearer '.$this->token()])->assertUnauthorized();
    }

    public function test_password_reset_invalid_expired_and_generic_response(): void
    {
        Notification::fake();
        $known = $this->postJson('/api/v1/web/auth/reset/password', ['email' => $this->account->email])->assertOk()->json();
        $unknown = $this->postJson('/api/v1/web/auth/reset/password', ['email' => 'missing@example.test'])->assertOk()->json();
        $this->assertSame($known, $unknown);
        $this->postJson('/api/v1/web/auth/reset/password/check', ['email' => $this->account->email, 'token' => 'invalid'])->assertUnprocessable();
        $token = Password::createToken($this->account);
        DB::table('password_reset_tokens')->update(['created_at' => now()->subHours(2)]);
        $this->postJson('/api/v1/web/auth/reset/password/change', ['email' => $this->account->email, 'token' => $token, 'password' => 'new-password-123', 'confirm_password' => 'new-password-123'])->assertUnprocessable();
    }

    public function test_login_throttling_and_validation(): void
    {
        $this->postJson('/api/v1/mobile/auth/login', [])->assertUnprocessable();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/mobile/auth/login', ['username' => 'missing', 'password' => 'wrong'])->assertUnauthorized();
        }
        $this->postJson('/api/v1/mobile/auth/login', ['username' => 'missing', 'password' => 'wrong'])->assertStatus(429);
    }

    public function test_mobile_reset_token_cannot_authenticate_and_global_expiry_is_enforced(): void
    {
        $reset = Password::createToken($this->account);
        $this->postJson('/api/v1/mobile/auth/login/check', [], ['Authorization' => 'Bearer '.$reset])->assertUnauthorized();
        $access = $this->token('mobile');
        $this->account->tokens()->update(['created_at' => now()->subMinutes(20)]);
        config(['sanctum.expiration' => 10]);
        $this->postJson('/api/v1/mobile/auth/login/check', [], ['Authorization' => 'Bearer '.$access])->assertUnauthorized();
    }

    public function test_user_manager_persists_mobile_access_and_hides_credentials(): void
    {
        $this->webSession();
        $headers = ['Authorization' => 'Bearer '.$this->token()];
        $data = ['username' => 'mobile-user', 'full_name' => 'Mobile User', 'phone' => '08123456789',
            'email' => 'mobile@example.test', 'role' => $this->account->role_id, 'allow_mobile' => true];
        $created = $this->postJson('/api/v1/web/user/manager/add', $data, $headers)->assertOk()
            ->assertJsonPath('data.allow_mobile', true);
        $this->assertArrayNotHasKey('password', $created->json('data'));
        $this->assertArrayNotHasKey('remember_token', $created->json('data'));
        $data['id'] = $created->json('data.id');
        $data['allow_mobile'] = false;
        $this->postJson('/api/v1/web/user/manager/edit', $data, $headers)->assertOk()
            ->assertJsonPath('data.allow_mobile', false);
    }
}
