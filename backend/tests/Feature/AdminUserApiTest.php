<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AdminUserApiTest extends TestCase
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

    private function authHeaders(User $user): array
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');

        $jwt = app('tymon.jwt');
        $jwt->unsetToken();

        $token = $jwt->fromUser($user);

        $jwt->unsetToken();

        return [
            'Authorization' => 'Bearer '.$token,
        ];
    }

    private function userPayload(
        User $user,
        array $attributes = []
    ): array {
        return $attributes + [
            'nama' => $user->nama,
            'email' => $user->email,
            'role' => $user->role,
        ];
    }

    public function test_guest_cannot_access_admin_endpoints(): void
    {
        $target = User::factory()->create();

        $url = '/api/admin/users/'.$target->id;

        $this->getJson('/api/admin/users')
            ->assertUnauthorized();

        $this->getJson($url)
            ->assertUnauthorized();

        $this->putJson($url, $this->userPayload($target))
            ->assertUnauthorized();

        $this->deleteJson($url)
            ->assertUnauthorized();
    }

    public function test_regular_user_cannot_access_admin_endpoints(): void
    {
        $user = User::factory()->create();
        $target = User::factory()->create();

        $url = '/api/admin/users/'.$target->id;

        $this->getJson(
            '/api/admin/users',
            $this->authHeaders($user)
        )->assertForbidden();

        $this->getJson(
            $url,
            $this->authHeaders($user)
        )->assertForbidden();

        $this->putJson(
            $url,
            $this->userPayload($target),
            $this->authHeaders($user)
        )->assertForbidden();

        $this->deleteJson(
            $url,
            [],
            $this->authHeaders($user)
        )->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $target->id,
        ]);
    }

    public function test_admin_can_list_users_with_filters(): void
    {
        $admin = User::factory()->admin()->create([
            'nama' => 'Target Admin',
        ]);

        User::factory()->create([
            'nama' => 'Target User One',
        ]);

        $latest = User::factory()->create([
            'nama' => 'Target User Two',
        ]);

        User::factory()->create([
            'nama' => 'Other User',
        ]);

        $this->getJson(
            '/api/admin/users?search=Target&role=user&per_page=1',
            $this->authHeaders($admin)
        )->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('last_page', 2)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $latest->id)
            ->assertJsonMissingPath('data.0.password_hash')
            ->assertJsonMissingPath('data.0.remember_token');
    }

    public function test_admin_can_view_user_details(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create();

        $this->getJson(
            '/api/admin/users/'.$target->id,
            $this->authHeaders($admin)
        )->assertOk()
            ->assertJsonPath('data.id', $target->id)
            ->assertJsonPath('data.email', $target->email)
            ->assertJsonPath('data.role', 'user')
            ->assertJsonMissingPath('data.password_hash')
            ->assertJsonMissingPath('data.remember_token');
    }

    public function test_admin_can_update_and_promote_regular_user(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create();

        $originalPassword = $target->password_hash;

        $existingHeaders = $this->authHeaders($target);

        $this->putJson(
            '/api/admin/users/'.$target->id,
            [
                'nama' => 'Updated User',
                'email' => 'promoted@example.test',
                'role' => 'admin',
            ],
            $this->authHeaders($admin)
        )->assertOk()
            ->assertJsonPath('data.nama', 'Updated User')
            ->assertJsonPath('data.email', 'promoted@example.test')
            ->assertJsonPath('data.role', 'admin')
            ->assertJsonMissingPath('data.password_hash');

        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'nama' => 'Updated User',
            'email' => 'promoted@example.test',
            'role' => 'admin',
        ]);

        $this->assertSame(
            $originalPassword,
            $target->fresh()->password_hash
        );

        Auth::forgetGuards();
        Auth::shouldUse('web');
        app('tymon.jwt')->unsetToken();

        $this->getJson(
            '/api/admin/users',
            $existingHeaders
        )->assertOk();
    }

    public function test_invalid_admin_user_update_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create();
        $other = User::factory()->create();

        $this->putJson(
            '/api/admin/users/'.$target->id,
            [
                'nama' => '',
                'email' => $other->email,
                'role' => 'superadmin',
                'password' => 'UnauthorizedPassword123!',
            ],
            $this->authHeaders($admin)
        )->assertUnprocessable()
            ->assertJsonValidationErrors([
                'nama',
                'email',
                'role',
                'password',
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'email' => $target->email,
            'role' => 'user',
        ]);
    }

    public function test_admin_cannot_demote_own_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->putJson(
            '/api/admin/users/'.$admin->id,
            $this->userPayload($admin, [
                'role' => 'user',
            ]),
            $this->authHeaders($admin)
        )->assertStatus(409);

        $this->assertSame(
            'admin',
            $admin->fresh()->role
        );
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->deleteJson(
            '/api/admin/users/'.$admin->id,
            [],
            $this->authHeaders($admin)
        )->assertStatus(409);

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
        ]);
    }

    public function test_admin_cannot_modify_another_administrator(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->admin()->create();

        $url = '/api/admin/users/'.$other->id;

        $this->putJson(
            $url,
            $this->userPayload($other, [
                'role' => 'user',
            ]),
            $this->authHeaders($admin)
        )->assertForbidden();

        $this->deleteJson(
            $url,
            [],
            $this->authHeaders($admin)
        )->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $other->id,
            'role' => 'admin',
        ]);
    }

    public function test_admin_can_delete_user_without_applications(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create();

        $company = $target->companies()->create([
            'nama' => 'Test Company',
        ]);

        $this->deleteJson(
            '/api/admin/users/'.$target->id,
            [],
            $this->authHeaders($admin)
        )->assertNoContent();

        $this->assertDatabaseMissing('users', [
            'id' => $target->id,
        ]);

        $this->assertDatabaseMissing('companies', [
            'id' => $company->id,
        ]);
    }

    public function test_admin_cannot_delete_user_with_applications(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create();

        $company = $target->companies()->create([
            'nama' => 'Protected Company',
        ]);

        $application = $target->applications()->create([
            'company_id' => $company->id,
            'posisi' => 'Backend Developer',
            'status' => 'applied',
            'sumber' => 'LinkedIn',
            'catatan' => 'Protected application.',
        ]);

        $this->deleteJson(
            '/api/admin/users/'.$target->id,
            [],
            $this->authHeaders($admin)
        )->assertStatus(409);

        $this->assertDatabaseHas('users', [
            'id' => $target->id,
        ]);

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
        ]);

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
        ]);
    }

    public function test_admin_receives_not_found_for_missing_user(): void
    {
        $admin = User::factory()->admin()->create();

        $url = '/api/admin/users/999999';

        $this->getJson(
            $url,
            $this->authHeaders($admin)
        )->assertNotFound();

        $this->putJson(
            $url,
            [
                'nama' => 'Missing User',
                'email' => 'missing@example.test',
                'role' => 'user',
            ],
            $this->authHeaders($admin)
        )->assertNotFound();

        $this->deleteJson(
            $url,
            [],
            $this->authHeaders($admin)
        )->assertNotFound();
    }
}
