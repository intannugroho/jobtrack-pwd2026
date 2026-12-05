<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class TagApiTest extends TestCase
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
            'status' => 'wishlist',
            'sumber' => 'LinkedIn',
            'catatan' => 'Test application.',
        ]);
    }

    public function test_guest_cannot_access_tag_endpoints(): void
    {
        $this->getJson('/api/tags')
            ->assertUnauthorized();

        $this->postJson('/api/tags', [
            'nama' => 'Remote',
        ])->assertUnauthorized();

        $this->putJson('/api/applications/1/tags', [
            'tag_ids' => [],
        ])->assertUnauthorized();
    }

    public function test_user_can_list_global_tags(): void
    {
        $user = User::factory()->create();

        Tag::create(['nama' => 'Remote']);
        Tag::create(['nama' => 'Full-time']);

        $this->getJson(
            '/api/tags',
            $this->authHeaders($user)
        )->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nama', 'Full-time')
            ->assertJsonPath('data.1.nama', 'Remote');
    }

    public function test_user_can_create_tag(): void
    {
        $user = User::factory()->create();

        $this->postJson(
            '/api/tags',
            ['nama' => 'Laravel'],
            $this->authHeaders($user)
        )->assertCreated()
            ->assertJsonPath('data.nama', 'Laravel');

        $this->assertDatabaseHas('tags', [
            'nama' => 'Laravel',
        ]);
    }

    public function test_duplicate_tag_is_rejected(): void
    {
        $user = User::factory()->create();

        Tag::create(['nama' => 'Remote']);

        $this->postJson(
            '/api/tags',
            ['nama' => 'Remote'],
            $this->authHeaders($user)
        )->assertUnprocessable()
            ->assertJsonValidationErrors('nama');

        $this->assertDatabaseCount('tags', 1);
    }

    public function test_tag_name_is_validated(): void
    {
        $user = User::factory()->create();

        foreach (['', str_repeat('a', 51)] as $name) {
            $this->postJson(
                '/api/tags',
                ['nama' => $name],
                $this->authHeaders($user)
            )->assertUnprocessable()
                ->assertJsonValidationErrors('nama');
        }

        $this->assertDatabaseCount('tags', 0);
    }

    public function test_user_can_sync_application_tags(): void
    {
        $user = User::factory()->create();

        $application = $this->createJobApplication($user);

        $first = Tag::create(['nama' => 'Remote']);
        $second = Tag::create(['nama' => 'Full-time']);
        $third = Tag::create(['nama' => 'Laravel']);

        $application->tags()->attach([
            $first->id,
            $second->id,
        ]);

        $this->putJson(
            '/api/applications/'.$application->id.'/tags',
            [
                'tag_ids' => [
                    $second->id,
                    $third->id,
                ],
            ],
            $this->authHeaders($user)
        )->assertOk()
            ->assertJsonCount(2, 'data.tags')
            ->assertJsonFragment(['nama' => 'Full-time'])
            ->assertJsonFragment(['nama' => 'Laravel']);

        $this->assertDatabaseMissing('application_tags', [
            'application_id' => $application->id,
            'tag_id' => $first->id,
        ]);

        $this->assertDatabaseHas('application_tags', [
            'application_id' => $application->id,
            'tag_id' => $second->id,
        ]);

        $this->assertDatabaseHas('application_tags', [
            'application_id' => $application->id,
            'tag_id' => $third->id,
        ]);

        $this->assertDatabaseCount('tags', 3);
    }

    public function test_user_can_remove_all_application_tags(): void
    {
        $user = User::factory()->create();

        $application = $this->createJobApplication($user);
        $tag = Tag::create(['nama' => 'Remote']);

        $application->tags()->attach($tag->id);

        $this->putJson(
            '/api/applications/'.$application->id.'/tags',
            ['tag_ids' => []],
            $this->authHeaders($user)
        )->assertOk()
            ->assertJsonCount(0, 'data.tags');

        $this->assertDatabaseCount('application_tags', 0);

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
        ]);
    }

    public function test_invalid_tag_ids_are_rejected(): void
    {
        $user = User::factory()->create();

        $application = $this->createJobApplication($user);
        $tag = Tag::create(['nama' => 'Remote']);

        $application->tags()->attach($tag->id);

        $url = '/api/applications/'.$application->id.'/tags';

        $cases = [
            [[], 'tag_ids'],
            [['tag_ids' => 'invalid'], 'tag_ids'],
            [['tag_ids' => [$tag->id, $tag->id]], 'tag_ids.0'],
            [['tag_ids' => [999999]], 'tag_ids.0'],
        ];

        foreach ($cases as [$payload, $field]) {
            $this->putJson(
                $url,
                $payload,
                $this->authHeaders($user)
            )->assertUnprocessable()
                ->assertJsonValidationErrors($field);
        }

        $this->assertDatabaseCount('application_tags', 1);

        $this->assertDatabaseHas('application_tags', [
            'application_id' => $application->id,
            'tag_id' => $tag->id,
        ]);
    }

    public function test_users_cannot_sync_tags_on_another_users_application(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $application = $this->createJobApplication($owner);
        $tag = Tag::create(['nama' => 'Remote']);

        foreach ([$otherUser, $admin] as $user) {
            $this->putJson(
                '/api/applications/'.$application->id.'/tags',
                ['tag_ids' => [$tag->id]],
                $this->authHeaders($user)
            )->assertNotFound();
        }

        $this->assertDatabaseCount('application_tags', 0);
    }

    public function test_tag_sync_does_not_modify_other_applications(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $first = $this->createJobApplication($user);
        $second = $this->createJobApplication($otherUser);

        $tag = Tag::create(['nama' => 'Remote']);

        $first->tags()->attach($tag->id);
        $second->tags()->attach($tag->id);

        $this->putJson(
            '/api/applications/'.$first->id.'/tags',
            ['tag_ids' => []],
            $this->authHeaders($user)
        )->assertOk()
            ->assertJsonCount(0, 'data.tags');

        $this->assertDatabaseMissing('application_tags', [
            'application_id' => $first->id,
            'tag_id' => $tag->id,
        ]);

        $this->assertDatabaseHas('application_tags', [
            'application_id' => $second->id,
            'tag_id' => $tag->id,
        ]);
    }

    public function test_application_responses_include_tags(): void
    {
        $user = User::factory()->create();

        $application = $this->createJobApplication($user);
        $tag = Tag::create(['nama' => 'Laravel']);

        $application->tags()->attach($tag->id);

        $this->getJson(
            '/api/applications/'.$application->id,
            $this->authHeaders($user)
        )->assertOk()
            ->assertJsonCount(1, 'data.tags')
            ->assertJsonPath('data.tags.0.nama', 'Laravel');

        $this->getJson(
            '/api/applications',
            $this->authHeaders($user)
        )->assertOk()
            ->assertJsonPath('data.0.tags.0.nama', 'Laravel');
    }
}
