<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class CompanyApiTest extends TestCase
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

    public function test_guest_cannot_access_companies(): void
    {
        $this->getJson('/api/companies')
            ->assertUnauthorized();
    }

    public function test_user_can_list_own_companies_with_search_and_pagination(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $user->companies()->create([
            'nama' => 'Alpha Technology',
        ]);

        $latest = $user->companies()->create([
            'nama' => 'Alpha Digital',
        ]);

        $user->companies()->create([
            'nama' => 'Beta Company',
        ]);

        $otherUser->companies()->create([
            'nama' => 'Alpha Private',
        ]);

        $this->getJson(
            '/api/companies?search=Alpha&per_page=1',
            $this->authHeaders($user)
        )->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('per_page', 1)
            ->assertJsonPath('last_page', 2)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $latest->id)
            ->assertJsonPath('data.0.user_id', $user->id);
    }

    public function test_user_can_create_company(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/companies', [
            'nama' => 'PT JobTrack Indonesia',
            'website' => 'https://example.test',
            'lokasi' => 'Yogyakarta',
        ], $this->authHeaders($user))
            ->assertCreated()
            ->assertJsonPath('data.nama', 'PT JobTrack Indonesia')
            ->assertJsonPath('data.user_id', $user->id);

        $this->assertDatabaseHas('companies', [
            'user_id' => $user->id,
            'nama' => 'PT JobTrack Indonesia',
        ]);
    }

    public function test_user_cannot_assign_company_to_another_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->postJson('/api/companies', [
            'nama' => 'Invalid Ownership',
            'user_id' => $otherUser->id,
        ], $this->authHeaders($user))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user_id');

        $this->assertDatabaseCount('companies', 0);
    }

    public function test_user_can_view_own_company(): void
    {
        $user = User::factory()->create();

        $company = $user->companies()->create([
            'nama' => 'Test Company',
        ]);

        $this->getJson(
            '/api/companies/'.$company->id,
            $this->authHeaders($user)
        )->assertOk()
            ->assertJsonPath('data.id', $company->id)
            ->assertJsonPath('data.nama', 'Test Company');
    }

    public function test_user_can_update_own_company(): void
    {
        $user = User::factory()->create();

        $company = $user->companies()->create([
            'nama' => 'Old Company Name',
            'website' => 'https://example.test',
        ]);

        $this->putJson(
            '/api/companies/'.$company->id,
            [
                'nama' => 'Updated Company Name',
                'lokasi' => 'Jakarta',
            ],
            $this->authHeaders($user)
        )->assertOk()
            ->assertJsonPath('data.nama', 'Updated Company Name')
            ->assertJsonPath('data.lokasi', 'Jakarta')
            ->assertJsonPath('data.website', null);

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'nama' => 'Updated Company Name',
            'user_id' => $user->id,
        ]);
    }

    public function test_user_can_delete_own_company(): void
    {
        $user = User::factory()->create();

        $company = $user->companies()->create([
            'nama' => 'Company to Delete',
        ]);

        $this->deleteJson(
            '/api/companies/'.$company->id,
            [],
            $this->authHeaders($user)
        )->assertNoContent();

        $this->assertDatabaseMissing('companies', [
            'id' => $company->id,
        ]);
    }

    public function test_users_cannot_access_another_users_company(): void
    {
        $owner = User::factory()->create();

        $company = $owner->companies()->create([
            'nama' => 'Private Company',
        ]);

        $otherUser = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $url = '/api/companies/'.$company->id;

        foreach ([$otherUser, $admin] as $user) {
            $this->getJson(
                $url,
                $this->authHeaders($user)
            )->assertNotFound();

            $this->putJson(
                $url,
                ['nama' => 'Unauthorized Update'],
                $this->authHeaders($user)
            )->assertNotFound();

            $this->deleteJson(
                $url,
                [],
                $this->authHeaders($user)
            )->assertNotFound();
        }

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'user_id' => $owner->id,
            'nama' => 'Private Company',
        ]);
    }

    public function test_company_with_applications_cannot_be_deleted(): void
    {
        $user = User::factory()->create();

        $company = $user->companies()->create([
            'nama' => 'Protected Company',
        ]);

        $user->applications()->create([
            'company_id' => $company->id,
            'posisi' => 'Backend Developer',
            'sumber' => 'LinkedIn',
            'catatan' => 'Test application.',
        ]);

        $this->deleteJson(
            '/api/companies/'.$company->id,
            [],
            $this->authHeaders($user)
        )->assertStatus(409)
            ->assertJsonPath(
                'message',
                'Company cannot be deleted because it has applications.'
            );

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
        ]);

        $this->assertDatabaseCount('applications', 1);
    }

    public function test_company_input_is_validated(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/companies', [
            'nama' => '',
            'website' => 'invalid-url',
            'lokasi' => str_repeat('a', 101),
        ], $this->authHeaders($user))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'nama',
                'website',
                'lokasi',
            ]);

        $this->assertDatabaseCount('companies', 0);
    }

    public function test_invalid_pagination_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->getJson(
            '/api/companies?per_page=101&page=0',
            $this->authHeaders($user)
        )->assertUnprocessable()
            ->assertJsonValidationErrors([
                'per_page',
                'page',
            ]);
    }
}
