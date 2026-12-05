<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class InterviewApiTest extends TestCase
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
        User $user
    ): Application {
        $company = $user->companies()->create([
            'nama' => 'Test Company',
        ]);

        return $user->applications()->create([
            'company_id' => $company->id,
            'posisi' => 'Backend Developer',
            'status' => 'interview',
            'sumber' => 'LinkedIn',
            'catatan' => 'Test application.',
        ]);
    }

    private function interviewPayload(
        array $attributes = []
    ): array {
        return $attributes + [
            'jenis' => 'Technical Interview',
            'jadwal' => '2026-12-10 10:00:00',
            'catatan' => 'Prepare Laravel and SQL.',
        ];
    }

    public function test_guest_cannot_access_interview_endpoints(): void
    {
        $url = '/api/applications/1/interviews';

        $this->getJson($url)
            ->assertUnauthorized();

        $this->postJson($url, $this->interviewPayload())
            ->assertUnauthorized();

        $this->putJson($url.'/1', $this->interviewPayload())
            ->assertUnauthorized();

        $this->deleteJson($url.'/1')
            ->assertUnauthorized();
    }

    public function test_user_can_list_interviews_for_own_application(): void
    {
        $user = User::factory()->create();

        $application = $this->createJobApplication($user);

        $later = $application->interviews()->create(
            $this->interviewPayload([
                'jadwal' => '2026-12-12 10:00:00',
            ])
        );

        $earlier = $application->interviews()->create(
            $this->interviewPayload([
                'jadwal' => '2026-12-10 10:00:00',
            ])
        );

        $otherApplication = $this->createJobApplication($user);

        $otherApplication->interviews()->create(
            $this->interviewPayload()
        );

        $this->getJson(
            '/api/applications/'.$application->id.'/interviews',
            $this->authHeaders($user)
        )->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $earlier->id)
            ->assertJsonPath('data.1.id', $later->id);
    }

    public function test_user_can_create_interview(): void
    {
        $user = User::factory()->create();

        $application = $this->createJobApplication($user);

        $this->postJson(
            '/api/applications/'.$application->id.'/interviews',
            $this->interviewPayload(),
            $this->authHeaders($user)
        )->assertCreated()
            ->assertJsonPath(
                'data.application_id',
                $application->id
            )
            ->assertJsonPath(
                'data.jenis',
                'Technical Interview'
            );

        $this->assertDatabaseHas('interviews', [
            'application_id' => $application->id,
            'jenis' => 'Technical Interview',
        ]);
    }

    public function test_user_can_update_interview(): void
    {
        $user = User::factory()->create();

        $application = $this->createJobApplication($user);

        $interview = $application->interviews()->create(
            $this->interviewPayload()
        );

        $this->putJson(
            '/api/applications/'.$application->id.'/interviews/'.$interview->id,
            $this->interviewPayload([
                'jenis' => 'HR Interview',
                'jadwal' => '2026-12-15 13:00:00',
                'catatan' => 'Prepare salary expectations.',
            ]),
            $this->authHeaders($user)
        )->assertOk()
            ->assertJsonPath('data.jenis', 'HR Interview')
            ->assertJsonPath(
                'data.application_id',
                $application->id
            );

        $this->assertDatabaseHas('interviews', [
            'id' => $interview->id,
            'jenis' => 'HR Interview',
            'catatan' => 'Prepare salary expectations.',
        ]);

        $this->assertSame(
            '2026-12-15 13:00:00',
            $interview->fresh()->jadwal->toDateTimeString()
        );
    }

    public function test_user_can_delete_interview(): void
    {
        $user = User::factory()->create();

        $application = $this->createJobApplication($user);

        $interview = $application->interviews()->create(
            $this->interviewPayload()
        );

        $this->deleteJson(
            '/api/applications/'.$application->id.'/interviews/'.$interview->id,
            [],
            $this->authHeaders($user)
        )->assertNoContent();

        $this->assertDatabaseMissing('interviews', [
            'id' => $interview->id,
        ]);

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
        ]);
    }

    public function test_interview_input_is_validated(): void
    {
        $user = User::factory()->create();

        $application = $this->createJobApplication($user);

        $url = '/api/applications/'.$application->id.'/interviews';

        $this->postJson(
            $url,
            [
                'jenis' => str_repeat('a', 51),
                'jadwal' => 'invalid-date',
                'catatan' => '',
            ],
            $this->authHeaders($user)
        )->assertUnprocessable()
            ->assertJsonValidationErrors([
                'jenis',
                'jadwal',
                'catatan',
            ]);

        $this->assertDatabaseCount('interviews', 0);

        $interview = $application->interviews()->create(
            $this->interviewPayload()
        );

        $this->putJson(
            $url.'/'.$interview->id,
            $this->interviewPayload([
                'jadwal' => 'invalid-date',
            ]),
            $this->authHeaders($user)
        )->assertUnprocessable()
            ->assertJsonValidationErrors('jadwal');

        $this->assertSame(
            '2026-12-10 10:00:00',
            $interview->fresh()->jadwal->toDateTimeString()
        );
    }

    public function test_interview_ownership_cannot_be_manipulated(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $application = $this->createJobApplication($user);
        $otherApplication = $this->createJobApplication($otherUser);

        $this->postJson(
            '/api/applications/'.$application->id.'/interviews',
            $this->interviewPayload([
                'application_id' => $otherApplication->id,
                'user_id' => $otherUser->id,
            ]),
            $this->authHeaders($user)
        )->assertUnprocessable()
            ->assertJsonValidationErrors([
                'application_id',
                'user_id',
            ]);

        $this->assertDatabaseCount('interviews', 0);
    }

    public function test_users_cannot_access_interviews_of_another_user(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $application = $this->createJobApplication($owner);

        $interview = $application->interviews()->create(
            $this->interviewPayload()
        );

        $url = '/api/applications/'.$application->id.'/interviews';

        foreach ([$otherUser, $admin] as $user) {
            $this->getJson(
                $url,
                $this->authHeaders($user)
            )->assertNotFound();

            $this->postJson(
                $url,
                $this->interviewPayload(),
                $this->authHeaders($user)
            )->assertNotFound();

            $this->putJson(
                $url.'/'.$interview->id,
                $this->interviewPayload([
                    'jenis' => 'Unauthorized Update',
                ]),
                $this->authHeaders($user)
            )->assertNotFound();

            $this->deleteJson(
                $url.'/'.$interview->id,
                [],
                $this->authHeaders($user)
            )->assertNotFound();
        }

        $this->assertDatabaseCount('interviews', 1);

        $this->assertDatabaseHas('interviews', [
            'id' => $interview->id,
            'application_id' => $application->id,
            'jenis' => 'Technical Interview',
        ]);
    }

    public function test_interview_must_belong_to_requested_application(): void
    {
        $user = User::factory()->create();

        $firstApplication = $this->createJobApplication($user);
        $secondApplication = $this->createJobApplication($user);

        $interview = $secondApplication->interviews()->create(
            $this->interviewPayload()
        );

        $url = '/api/applications/'.$firstApplication->id
            .'/interviews/'.$interview->id;

        $this->putJson(
            $url,
            $this->interviewPayload([
                'jenis' => 'Invalid Update',
            ]),
            $this->authHeaders($user)
        )->assertNotFound();

        $this->deleteJson(
            $url,
            [],
            $this->authHeaders($user)
        )->assertNotFound();

        $this->assertDatabaseHas('interviews', [
            'id' => $interview->id,
            'application_id' => $secondApplication->id,
            'jenis' => 'Technical Interview',
        ]);
    }
}
