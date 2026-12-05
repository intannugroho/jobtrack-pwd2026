<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ApplicationApiTest extends TestCase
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

    private function createJobApplication(
        User $user,
        array $attributes = []
    ): Application {
        $companyId = $attributes['company_id']
            ?? $user->companies()->create([
                'nama' => 'Test Company',
            ])->id;

        return $user->applications()->create(
            $attributes + [
                'company_id' => $companyId,
                'posisi' => 'Backend Developer',
                'status' => 'wishlist',
                'sumber' => 'LinkedIn',
                'catatan' => 'Test application.',
            ]
        );
    }

    public function test_guest_cannot_access_applications(): void
    {
        $this->getJson('/api/applications')
            ->assertUnauthorized();
    }

    public function test_user_can_create_application(): void
    {
        $user = User::factory()->create();

        $company = $user->companies()->create([
            'nama' => 'PT JobTrack',
        ]);

        $this->postJson('/api/applications', [
            'company_id' => $company->id,
            'posisi' => 'Backend Developer',
            'sumber' => 'LinkedIn',
            'catatan' => 'Preparing application.',
        ], $this->authHeaders($user))
            ->assertCreated()
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.status', 'wishlist')
            ->assertJsonPath('data.company.id', $company->id);

        $this->assertDatabaseHas('applications', [
            'user_id' => $user->id,
            'company_id' => $company->id,
            'posisi' => 'Backend Developer',
            'status' => 'wishlist',
        ]);
    }

    public function test_user_cannot_use_another_users_company(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $company = $otherUser->companies()->create([
            'nama' => 'Private Company',
        ]);

        $this->postJson('/api/applications', [
            'company_id' => $company->id,
            'posisi' => 'Backend Developer',
            'sumber' => 'LinkedIn',
            'catatan' => 'Invalid ownership.',
        ], $this->authHeaders($user))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('company_id');

        $this->assertDatabaseCount('applications', 0);
    }

    public function test_application_input_is_validated(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/applications', [
            'company_id' => 999999,
            'posisi' => '',
            'status' => 'invalid-status',
            'sumber' => '',
            'tanggal_apply' => 'invalid-date',
            'catatan' => str_repeat('a', 5001),
        ], $this->authHeaders($user))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'company_id',
                'posisi',
                'status',
                'sumber',
                'tanggal_apply',
                'catatan',
            ]);

        $this->assertDatabaseCount('applications', 0);
    }

    public function test_user_can_list_own_applications_with_search_and_pagination(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->createJobApplication($user, [
            'posisi' => 'Backend Engineer',
        ]);

        $latest = $this->createJobApplication($user, [
            'posisi' => 'Backend Developer',
        ]);

        $this->createJobApplication($user, [
            'posisi' => 'Frontend Developer',
        ]);

        $this->createJobApplication($otherUser, [
            'posisi' => 'Backend Private',
        ]);

        $this->getJson(
            '/api/applications?search=Backend&per_page=1',
            $this->authHeaders($user)
        )->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('per_page', 1)
            ->assertJsonPath('last_page', 2)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $latest->id);
    }

    public function test_applications_can_be_filtered_by_status_and_company(): void
    {
        $user = User::factory()->create();

        $company = $user->companies()->create([
            'nama' => 'Target Company',
        ]);

        $target = $this->createJobApplication($user, [
            'company_id' => $company->id,
            'status' => 'interview',
        ]);

        $this->createJobApplication($user, [
            'company_id' => $company->id,
            'status' => 'applied',
        ]);

        $this->createJobApplication($user, [
            'status' => 'interview',
        ]);

        $this->getJson(
            '/api/applications?status=interview&company_id='.$company->id,
            $this->authHeaders($user)
        )->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $target->id);
    }

    public function test_user_can_view_own_application(): void
    {
        $user = User::factory()->create();

        $application = $this->createJobApplication($user);

        $this->getJson(
            '/api/applications/'.$application->id,
            $this->authHeaders($user)
        )->assertOk()
            ->assertJsonPath('data.id', $application->id)
            ->assertJsonPath(
                'data.company.id',
                $application->company_id
            );
    }

    public function test_user_can_update_own_application(): void
    {
        $user = User::factory()->create();

        $application = $this->createJobApplication($user);

        $newCompany = $user->companies()->create([
            'nama' => 'New Company',
        ]);

        $this->putJson(
            '/api/applications/'.$application->id,
            [
                'company_id' => $newCompany->id,
                'posisi' => 'Software Engineer',
                'status' => 'applied',
                'sumber' => 'Jobstreet',
                'tanggal_apply' => '2026-12-05',
                'catatan' => 'Application submitted.',
            ],
            $this->authHeaders($user)
        )->assertOk()
            ->assertJsonPath('data.posisi', 'Software Engineer')
            ->assertJsonPath('data.status', 'applied')
            ->assertJsonPath('data.company.id', $newCompany->id);

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'company_id' => $newCompany->id,
            'status' => 'applied',
        ]);

        $this->assertSame(
            '2026-12-05',
            $application->fresh()->tanggal_apply->toDateString()
        );
    }

    public function test_application_ownership_cannot_be_changed(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $application = $this->createJobApplication($user);

        $otherCompany = $otherUser->companies()->create([
            'nama' => 'Private Company',
        ]);

        $this->putJson(
            '/api/applications/'.$application->id,
            [
                'user_id' => $otherUser->id,
                'company_id' => $otherCompany->id,
                'posisi' => 'Unauthorized Update',
                'status' => 'applied',
                'sumber' => 'LinkedIn',
                'catatan' => 'Invalid ownership.',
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
            'company_id' => $application->company_id,
        ]);
    }

    public function test_user_can_update_application_status(): void
    {
        $user = User::factory()->create();

        $application = $this->createJobApplication($user, [
            'status' => 'applied',
        ]);

        $this->patchJson(
            '/api/applications/'.$application->id.'/status',
            ['status' => 'interview'],
            $this->authHeaders($user)
        )->assertOk()
            ->assertJsonPath('data.status', 'interview')
            ->assertJsonPath('data.posisi', $application->posisi);

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => 'interview',
        ]);
    }

    public function test_invalid_status_update_is_rejected(): void
    {
        $user = User::factory()->create();

        $application = $this->createJobApplication($user);

        $this->patchJson(
            '/api/applications/'.$application->id.'/status',
            ['status' => 'invalid-status'],
            $this->authHeaders($user)
        )->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertSame(
            'wishlist',
            $application->fresh()->status
        );
    }

    public function test_users_cannot_access_another_users_application(): void
    {
        $owner = User::factory()->create();

        $application = $this->createJobApplication($owner);

        $otherUser = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $url = '/api/applications/'.$application->id;

        foreach ([$otherUser, $admin] as $user) {
            $company = $user->companies()->create([
                'nama' => 'Own Company',
            ]);

            $this->getJson(
                $url,
                $this->authHeaders($user)
            )->assertNotFound();

            $this->putJson(
                $url,
                [
                    'company_id' => $company->id,
                    'posisi' => 'Unauthorized Update',
                    'status' => 'applied',
                    'sumber' => 'LinkedIn',
                    'catatan' => 'Invalid ownership.',
                ],
                $this->authHeaders($user)
            )->assertNotFound();

            $this->patchJson(
                $url.'/status',
                ['status' => 'rejected'],
                $this->authHeaders($user)
            )->assertNotFound();

            $this->deleteJson(
                $url,
                [],
                $this->authHeaders($user)
            )->assertNotFound();
        }

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'user_id' => $owner->id,
            'status' => 'wishlist',
        ]);
    }

    public function test_user_can_delete_application_and_related_data(): void
    {
        $user = User::factory()->create();

        $application = $this->createJobApplication($user);

        $interview = $application->interviews()->create([
            'jenis' => 'Technical Interview',
            'jadwal' => '2026-12-10 10:00:00',
            'catatan' => 'Test interview.',
        ]);

        $tag = Tag::create(['nama' => 'Remote']);

        $application->tags()->attach($tag->id);

        $this->deleteJson(
            '/api/applications/'.$application->id,
            [],
            $this->authHeaders($user)
        )->assertNoContent();

        $this->assertDatabaseMissing('applications', [
            'id' => $application->id,
        ]);

        $this->assertDatabaseMissing('interviews', [
            'id' => $interview->id,
        ]);

        $this->assertDatabaseMissing('application_tags', [
            'application_id' => $application->id,
        ]);

        $this->assertDatabaseHas('companies', [
            'id' => $application->company_id,
        ]);

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
        ]);
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->getJson(
            '/api/applications?status=invalid&per_page=101&page=0',
            $this->authHeaders($user)
        )->assertUnprocessable()
            ->assertJsonValidationErrors([
                'status',
                'per_page',
                'page',
            ]);
    }
}
