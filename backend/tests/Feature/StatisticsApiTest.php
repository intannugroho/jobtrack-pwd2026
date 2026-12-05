<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class StatisticsApiTest extends TestCase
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
        $company = $user->companies()->create([
            'nama' => 'Test Company',
        ]);

        return $user->applications()->create(
            $attributes + [
                'company_id' => $company->id,
                'posisi' => 'Backend Developer',
                'status' => 'wishlist',
                'sumber' => 'LinkedIn',
                'tanggal_apply' => null,
                'catatan' => 'Test application.',
            ]
        );
    }

    public function test_guest_cannot_access_statistics(): void
    {
        $this->getJson('/api/statistics')
            ->assertUnauthorized();
    }

    public function test_empty_statistics_return_zero_values(): void
    {
        $user = User::factory()->create();

        $this->getJson(
            '/api/statistics',
            $this->authHeaders($user)
        )->assertOk()
            ->assertExactJson([
                'data' => [
                    'total_applications' => 0,
                    'by_status' => [
                        'wishlist' => 0,
                        'applied' => 0,
                        'interview' => 0,
                        'offer' => 0,
                        'rejected' => 0,
                    ],
                    'by_month' => [],
                ],
            ]);
    }

    public function test_statistics_count_applications_by_status(): void
    {
        $user = User::factory()->create();

        foreach (Application::STATUSES as $status) {
            $this->createJobApplication($user, [
                'status' => $status,
            ]);
        }

        $this->createJobApplication($user, [
            'status' => 'applied',
        ]);

        $this->getJson(
            '/api/statistics',
            $this->authHeaders($user)
        )->assertOk()
            ->assertJsonPath('data.total_applications', 6)
            ->assertJsonPath('data.by_status.wishlist', 1)
            ->assertJsonPath('data.by_status.applied', 2)
            ->assertJsonPath('data.by_status.interview', 1)
            ->assertJsonPath('data.by_status.offer', 1)
            ->assertJsonPath('data.by_status.rejected', 1);
    }

    public function test_statistics_group_applications_by_month(): void
    {
        $user = User::factory()->create();

        foreach ([
            '2026-12-01',
            '2026-10-10',
            '2026-11-15',
            '2026-10-20',
            null,
        ] as $date) {
            $this->createJobApplication($user, [
                'tanggal_apply' => $date,
            ]);
        }

        $this->getJson(
            '/api/statistics',
            $this->authHeaders($user)
        )->assertOk()
            ->assertJsonPath('data.total_applications', 5)
            ->assertJsonCount(3, 'data.by_month')
            ->assertJsonPath(
                'data.by_month',
                [
                    [
                        'month' => '2026-10',
                        'total' => 2,
                    ],
                    [
                        'month' => '2026-11',
                        'total' => 1,
                    ],
                    [
                        'month' => '2026-12',
                        'total' => 1,
                    ],
                ]
            );
    }

    public function test_statistics_only_include_authenticated_users_data(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->createJobApplication($user, [
            'status' => 'applied',
            'tanggal_apply' => '2026-12-05',
        ]);

        $this->createJobApplication($otherUser, [
            'status' => 'offer',
            'tanggal_apply' => '2026-11-01',
        ]);

        $this->getJson(
            '/api/statistics?user_id='.$otherUser->id,
            $this->authHeaders($user)
        )->assertOk()
            ->assertJsonPath('data.total_applications', 1)
            ->assertJsonPath('data.by_status.applied', 1)
            ->assertJsonPath('data.by_status.offer', 0)
            ->assertJsonCount(1, 'data.by_month')
            ->assertJsonPath(
                'data.by_month.0.month',
                '2026-12'
            );
    }

    public function test_statistics_reflect_updated_and_deleted_applications(): void
    {
        $user = User::factory()->create();

        $first = $this->createJobApplication($user, [
            'status' => 'applied',
            'tanggal_apply' => '2026-11-10',
        ]);

        $second = $this->createJobApplication($user, [
            'status' => 'applied',
            'tanggal_apply' => '2026-12-01',
        ]);

        $first->update([
            'status' => 'offer',
        ]);

        $second->delete();

        $this->getJson(
            '/api/statistics',
            $this->authHeaders($user)
        )->assertOk()
            ->assertJsonPath('data.total_applications', 1)
            ->assertJsonPath('data.by_status.applied', 0)
            ->assertJsonPath('data.by_status.offer', 1)
            ->assertJsonCount(1, 'data.by_month')
            ->assertJsonPath(
                'data.by_month.0.month',
                '2026-11'
            );
    }
}
