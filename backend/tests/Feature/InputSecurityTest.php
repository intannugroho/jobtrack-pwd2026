<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InputSecurityTest extends TestCase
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

    public function test_company_text_is_returned_as_json_data(): void
    {
        $user = User::factory()->create();

        $payload = '<script>alert("XSS")</script>';

        $response = $this->postJson(
            '/api/companies',
            ['nama' => $payload],
            $this->authHeaders($user)
        );

        $response->assertCreated()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('data.nama', $payload);

        $this->assertDatabaseHas('companies', [
            'user_id' => $user->id,
            'nama' => $payload,
        ]);

        $companyId = $response->json('data.id');

        $this->getJson(
            '/api/companies/'.$companyId,
            $this->authHeaders($user)
        )->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('data.nama', $payload);
    }

    public function test_application_notes_are_returned_as_json_data(): void
    {
        $user = User::factory()->create();

        $company = $user->companies()->create([
            'nama' => 'Test Company',
        ]);

        $payload = '<img src=x onerror=alert("XSS")>';

        $this->postJson(
            '/api/applications',
            [
                'company_id' => $company->id,
                'posisi' => 'Backend Developer',
                'sumber' => 'LinkedIn',
                'catatan' => $payload,
            ],
            $this->authHeaders($user)
        )->assertCreated()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('data.catatan', $payload);

        $this->assertDatabaseHas('applications', [
            'user_id' => $user->id,
            'catatan' => $payload,
        ]);
    }

    public function test_unsafe_website_protocols_are_rejected(): void
    {
        $user = User::factory()->create();

        $payloads = [
            'javascript:alert(1)',
            'data:text/html,<script>alert(1)</script>',
            'ftp://example.test',
        ];

        foreach ($payloads as $payload) {
            $this->postJson(
                '/api/companies',
                [
                    'nama' => 'Test Company',
                    'website' => $payload,
                ],
                $this->authHeaders($user)
            )->assertUnprocessable()
                ->assertJsonValidationErrors('website');
        }

        $this->assertDatabaseCount('companies', 0);
    }

    public function test_invalid_input_types_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->postJson(
            '/api/companies',
            [
                'nama' => ['invalid'],
                'website' => ['invalid'],
                'lokasi' => 12345,
            ],
            $this->authHeaders($user)
        )->assertUnprocessable()
            ->assertJsonValidationErrors([
                'nama',
                'website',
                'lokasi',
            ]);

        $this->assertDatabaseCount('companies', 0);
    }

    public function test_company_ownership_cannot_be_changed_by_update(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $company = $user->companies()->create([
            'nama' => 'Original Company',
        ]);

        $this->putJson(
            '/api/companies/'.$company->id,
            [
                'nama' => 'Modified Company',
                'user_id' => $otherUser->id,
            ],
            $this->authHeaders($user)
        )->assertUnprocessable()
            ->assertJsonValidationErrors('user_id');

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'user_id' => $user->id,
            'nama' => 'Original Company',
        ]);
    }

    public function test_registration_cannot_override_password_hash(): void
    {
        $password = 'Password123!';
        $injectedPassword = 'InjectedPassword123!';

        $this->postJson('/api/auth/register', [
            'nama' => 'Security Test User',
            'email' => 'security@example.test',
            'password' => $password,
            'password_confirmation' => $password,
            'password_hash' => Hash::make($injectedPassword),
        ])->assertCreated()
            ->assertJsonPath('user.role', 'user')
            ->assertJsonMissingPath('user.password_hash')
            ->assertJsonMissingPath('user.password');

        $user = User::where(
            'email',
            'security@example.test'
        )->firstOrFail();

        $this->assertTrue(
            Hash::check($password, $user->password_hash)
        );

        $this->assertFalse(
            Hash::check($injectedPassword, $user->password_hash)
        );
    }

    public function test_status_update_cannot_modify_ownership(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $company = $user->companies()->create([
            'nama' => 'Original Company',
        ]);

        $otherCompany = $otherUser->companies()->create([
            'nama' => 'Private Company',
        ]);

        $application = $user->applications()->create([
            'company_id' => $company->id,
            'posisi' => 'Backend Developer',
            'status' => 'wishlist',
            'sumber' => 'LinkedIn',
            'catatan' => 'Original application.',
        ]);

        $this->patchJson(
            '/api/applications/'.$application->id.'/status',
            [
                'status' => 'applied',
                'user_id' => $otherUser->id,
                'company_id' => $otherCompany->id,
            ],
            $this->authHeaders($user)
        )->assertUnprocessable()
            ->assertJsonValidationErrors([
                'user_id',
                'company_id',
            ]);

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'user_id' => $user->id,
            'company_id' => $company->id,
            'status' => 'wishlist',
        ]);
    }
}
