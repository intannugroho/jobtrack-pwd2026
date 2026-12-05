<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class JwtTransportSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'jwt.secret' => bin2hex(random_bytes(32)),
            'jwt.ttl' => 60,
            'jwt.blacklist_enabled' => true,
        ]);
    }

    private function resetAuthentication(): void
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');

        app('tymon.jwt')->unsetToken();
    }

    private function issueToken(User $user): string
    {
        $this->resetAuthentication();

        $token = app('tymon.jwt')->fromUser($user);

        $this->resetAuthentication();

        return $token;
    }

    public function test_bearer_header_authentication_is_allowed(): void
    {
        $user = User::factory()->create();

        $token = $this->issueToken($user);

        $this->getJson('/api/auth/me', [
            'Authorization' => 'Bearer '.$token,
        ])->assertOk()
            ->assertJsonPath('user.id', $user->id);
    }

    public function test_query_string_token_is_rejected(): void
    {
        $user = User::factory()->create();

        $token = $this->issueToken($user);

        $this->getJson(
            '/api/auth/me?'.http_build_query([
                'token' => $token,
            ])
        )->assertUnauthorized();
    }

    public function test_request_body_token_is_rejected(): void
    {
        $user = User::factory()->create();

        $token = $this->issueToken($user);

        $this->postJson('/api/auth/logout', [
            'token' => $token,
        ])->assertUnauthorized();

        $this->resetAuthentication();

        $this->getJson('/api/auth/me', [
            'Authorization' => 'Bearer '.$token,
        ])->assertOk()
            ->assertJsonPath('user.id', $user->id);
    }

    public function test_cookie_token_is_rejected(): void
    {
        $user = User::factory()->create();

        $token = $this->issueToken($user);

        $this->call(
            'GET',
            '/api/auth/me',
            [],
            ['token' => $token],
            [],
            ['HTTP_ACCEPT' => 'application/json']
        )->assertUnauthorized();
    }

    public function test_invalid_bearer_cannot_fallback_to_query_token(): void
    {
        $user = User::factory()->create();

        $token = $this->issueToken($user);

        $this->getJson(
            '/api/auth/me?'.http_build_query([
                'token' => $token,
            ]),
            [
                'Authorization' => 'Bearer invalid-token',
            ]
        )->assertUnauthorized();
    }
}
