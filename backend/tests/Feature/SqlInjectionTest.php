<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SqlInjectionTest extends TestCase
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

    private function assertSearchUsesBinding(
        string $payload
    ): void {
        $queries = collect(DB::getQueryLog());

        $matches = $queries->contains(
            function (array $query) use ($payload) {
                return str_contains(
                    strtolower($query['query']),
                    'like'
                ) &&
                    in_array(
                        '%'.$payload.'%',
                        $query['bindings'],
                        true
                    ) &&
                    ! str_contains(
                        $query['query'],
                        $payload
                    );
            }
        );

        $this->assertTrue(
            $matches,
            'Search input must be passed as a bound parameter.'
        );

        DB::disableQueryLog();
        DB::flushQueryLog();
    }

    public function test_company_search_uses_parameter_binding(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $payload = "' OR 1=1 --";

        $user->companies()->create([
            'nama' => 'Public Test Company',
        ]);

        $otherUser->companies()->create([
            'nama' => $payload,
        ]);

        $headers = $this->authHeaders($user);

        DB::enableQueryLog();
        DB::flushQueryLog();

        $this->getJson(
            '/api/companies?'.http_build_query([
                'search' => $payload,
            ]),
            $headers
        )->assertOk()
            ->assertJsonPath('total', 0)
            ->assertJsonCount(0, 'data');

        $this->assertSearchUsesBinding($payload);

        $this->assertDatabaseCount('companies', 2);
    }

    public function test_application_search_uses_parameter_binding(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $payload = "' OR 1=1 --";

        $company = $user->companies()->create([
            'nama' => 'Test Company',
        ]);

        $otherCompany = $otherUser->companies()->create([
            'nama' => 'Private Company',
        ]);

        $user->applications()->create([
            'company_id' => $company->id,
            'posisi' => 'Backend Developer',
            'sumber' => 'LinkedIn',
            'catatan' => 'Test application.',
        ]);

        $otherUser->applications()->create([
            'company_id' => $otherCompany->id,
            'posisi' => $payload,
            'sumber' => 'LinkedIn',
            'catatan' => 'Private application.',
        ]);

        $headers = $this->authHeaders($user);

        DB::enableQueryLog();
        DB::flushQueryLog();

        $this->getJson(
            '/api/applications?'.http_build_query([
                'search' => $payload,
            ]),
            $headers
        )->assertOk()
            ->assertJsonPath('total', 0)
            ->assertJsonCount(0, 'data');

        $this->assertSearchUsesBinding($payload);

        $this->assertDatabaseCount('applications', 2);
    }

    public function test_company_input_is_stored_as_literal_data(): void
    {
        $user = User::factory()->create();

        $payload = "Company' OR '1'='1";

        $this->postJson(
            '/api/companies',
            ['nama' => $payload],
            $this->authHeaders($user)
        )->assertCreated()
            ->assertJsonPath('data.nama', $payload)
            ->assertJsonPath('data.user_id', $user->id);

        $this->assertDatabaseHas('companies', [
            'user_id' => $user->id,
            'nama' => $payload,
        ]);

        $this->assertDatabaseCount('companies', 1);
    }

    public function test_sql_injection_in_resource_ids_is_rejected(): void
    {
        $user = User::factory()->create();

        $company = $user->companies()->create([
            'nama' => 'Protected Company',
        ]);

        $payload = '1 OR 1=1';

        $this->getJson(
            '/api/companies/'.rawurlencode($payload),
            $this->authHeaders($user)
        )->assertNotFound();

        $this->postJson(
            '/api/applications',
            [
                'company_id' => $payload,
                'posisi' => 'Backend Developer',
                'sumber' => 'LinkedIn',
                'catatan' => 'Invalid company ID.',
            ],
            $this->authHeaders($user)
        )->assertUnprocessable()
            ->assertJsonValidationErrors('company_id');

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'nama' => 'Protected Company',
        ]);

        $this->assertDatabaseCount('applications', 0);
    }
}
