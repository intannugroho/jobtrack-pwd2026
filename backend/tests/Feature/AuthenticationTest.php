<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'jwt.secret' => bin2hex(random_bytes(32)),
            'jwt.ttl' => 60,
            'jwt.blacklist_enabled' => true,
            'jwt.blacklist_grace_period' => 0,
        ]);
    }

    private function resetAuthentication(): void
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');

        app('tymon.jwt')->unsetToken();
    }

    private function generateToken(User $user): string
    {
        return app('tymon.jwt')->fromUser($user);
    }

    private function registerAdminTestRoute(): void
    {
        Route::middleware(['api', 'auth:api', 'role:admin'])
            ->get('/api/test/admin', function () {
                return response()->json([
                    'message' => 'Admin access granted.',
                ]);
            });
    }

    public function test_user_can_register(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'nama' => 'New User',
            'email' => 'new@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.nama', 'New User')
            ->assertJsonPath('user.email', 'new@example.test')
            ->assertJsonPath('user.role', 'user')
            ->assertJsonMissingPath('user.password_hash');

        $user = User::where('email', 'new@example.test')
            ->firstOrFail();

        $this->assertTrue(
            Hash::check('password123', $user->password_hash)
        );
    }

    public function test_registration_validates_input(): void
    {
        $this->postJson('/api/auth/register', [
            'nama' => '',
            'email' => 'invalid-email',
            'password' => '123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors([
                'nama',
                'email',
                'password',
            ]);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_duplicate_email_registration_is_rejected(): void
    {
        User::factory()->create([
            'email' => 'existing@example.test',
        ]);

        $this->postJson('/api/auth/register', [
            'nama' => 'Another User',
            'email' => 'existing@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_public_registration_cannot_assign_admin_role(): void
    {
        $this->postJson('/api/auth/register', [
            'nama' => 'Unauthorized Admin',
            'email' => 'admin@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_user_can_login_and_access_profile(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.test',
            'password_hash' => 'password123',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'login@example.test',
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'access_token',
                'token_type',
                'expires_in',
                'user' => [
                    'id',
                    'nama',
                    'email',
                    'role',
                ],
            ])
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('expires_in', 3600)
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonMissingPath('user.password_hash');

        $token = $response->json('access_token');

        $this->assertNotEmpty($token);

        $this->resetAuthentication();

        $this->getJson('/api/auth/me', [
            'Authorization' => 'Bearer '.$token,
        ])->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.role', 'user')
            ->assertJsonMissingPath('user.password_hash');
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        User::factory()->create([
            'email' => 'login@example.test',
            'password_hash' => 'password123',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'login@example.test',
            'password' => 'wrong-password',
        ])->assertUnauthorized()
            ->assertJsonPath(
                'message',
                'Invalid email or password.'
            )
            ->assertJsonMissingPath('access_token');
    }

    public function test_guest_cannot_access_profile(): void
    {
        $this->getJson('/api/auth/me')
            ->assertUnauthorized();
    }

    public function test_invalid_token_is_rejected(): void
    {
        $this->getJson('/api/auth/me', [
            'Authorization' => 'Bearer invalid-token',
        ])->assertUnauthorized();
    }

    public function test_tampered_token_is_rejected(): void
    {
        $user = User::factory()->create();

        $parts = explode('.', $this->generateToken($user));

        $parts[2][0] = $parts[2][0] === 'A' ? 'B' : 'A';

        $tamperedToken = implode('.', $parts);

        $this->resetAuthentication();

        $this->getJson('/api/auth/me', [
            'Authorization' => 'Bearer '.$tamperedToken,
        ])->assertUnauthorized();
    }

    public function test_expired_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $token = $this->generateToken($user);

        Carbon::setTestNow(
            Carbon::now()->addMinutes(61)
        );

        try {
            $this->resetAuthentication();

            $this->getJson('/api/auth/me', [
                'Authorization' => 'Bearer '.$token,
            ])->assertUnauthorized();
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_logout_invalidates_token(): void
    {
        $user = User::factory()->create();
        $token = $this->generateToken($user);

        $headers = [
            'Authorization' => 'Bearer '.$token,
        ];

        $this->getJson('/api/auth/me', $headers)
            ->assertOk();

        $this->resetAuthentication();

        $this->postJson('/api/auth/logout', [], $headers)
            ->assertOk()
            ->assertJsonPath(
                'message',
                'Logout successful.'
            );

        $this->resetAuthentication();

        $this->getJson('/api/auth/me', $headers)
            ->assertUnauthorized();
    }

    public function test_regular_user_cannot_access_admin_route(): void
    {
        $this->registerAdminTestRoute();

        $user = User::factory()->create();
        $token = $this->generateToken($user);

        $this->getJson('/api/test/admin', [
            'Authorization' => 'Bearer '.$token,
        ])->assertForbidden();
    }

    public function test_admin_can_access_admin_route(): void
    {
        $this->registerAdminTestRoute();

        $admin = User::factory()->admin()->create();
        $token = $this->generateToken($admin);

        $this->getJson('/api/test/admin', [
            'Authorization' => 'Bearer '.$token,
        ])->assertOk()
            ->assertJsonPath(
                'message',
                'Admin access granted.'
            );
    }

    public function test_guest_cannot_access_admin_route(): void
    {
        $this->registerAdminTestRoute();

        $this->getJson('/api/test/admin')
            ->assertUnauthorized();
    }

    public function test_login_requests_are_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/auth/login', [
                'email' => 'unknown@example.test',
                'password' => 'wrong-password',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/auth/login', [
            'email' => 'unknown@example.test',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }
}
