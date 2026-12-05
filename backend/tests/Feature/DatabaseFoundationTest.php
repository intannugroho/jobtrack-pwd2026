<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseFoundationTest extends TestCase
{
    use RefreshDatabase;

    private function createJobApplication(): Application
    {
        $user = User::factory()->create();

        $company = $user->companies()->create([
            'nama' => 'Test Company',
            'lokasi' => 'Yogyakarta',
        ]);

        return $user->applications()->create([
            'company_id' => $company->id,
            'posisi' => 'Backend Developer',
            'sumber' => 'LinkedIn',
            'catatan' => 'Test application.',
        ]);
    }

    public function test_user_password_is_hashed_and_hidden(): void
    {
        $user = User::create([
            'nama' => 'Test User',
            'email' => 'test@example.test',
            'password_hash' => 'test-password',
        ]);

        $this->assertTrue(
            Hash::check('test-password', $user->password_hash)
        );

        $this->assertArrayNotHasKey(
            'password_hash',
            $user->toArray()
        );

        $this->assertSame(
            'password_hash',
            $user->getAuthPasswordName()
        );

        $this->assertFalse($user->isFillable('role'));
    }

    public function test_default_user_role_and_admin_factory(): void
    {
        $id = DB::table('users')->insertGetId([
            'nama' => 'Default User',
            'email' => 'default@example.test',
            'password_hash' => Hash::make('password'),
        ]);

        $this->assertSame(
            'user',
            User::findOrFail($id)->role
        );

        $admin = User::factory()->admin()->create();

        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_application_relationships_work(): void
    {
        $application = $this->createJobApplication();

        $interview = $application->interviews()->create([
            'jenis' => 'HR Interview',
            'jadwal' => '2026-12-10 09:00:00',
            'catatan' => 'Initial interview.',
        ]);

        $tag = Tag::create(['nama' => 'Remote']);

        $application->tags()->attach($tag->id);

        $this->assertSame(
            'wishlist',
            $application->fresh()->status
        );

        $this->assertTrue(
            $application->company->user->is($application->user)
        );

        $this->assertTrue(
            $application->user->companies()
                ->whereKey($application->company_id)
                ->exists()
        );

        $this->assertTrue(
            $application->user->applications()
                ->whereKey($application->id)
                ->exists()
        );

        $this->assertTrue(
            $application->company->applications()
                ->whereKey($application->id)
                ->exists()
        );

        $this->assertTrue(
            $interview->application->is($application)
        );

        $this->assertTrue(
            $application->tags()->whereKey($tag->id)->exists()
        );

        $this->assertTrue(
            $tag->applications()
                ->whereKey($application->id)
                ->exists()
        );
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::factory()->create([
            'email' => 'duplicate@example.test',
        ]);

        $this->expectException(QueryException::class);

        User::factory()->create([
            'email' => 'duplicate@example.test',
        ]);
    }

    public function test_duplicate_application_tag_is_rejected(): void
    {
        $application = $this->createJobApplication();
        $tag = Tag::create(['nama' => 'Remote']);

        $application->tags()->attach($tag->id);

        $this->expectException(QueryException::class);

        $application->tags()->attach($tag->id);
    }

    public function test_company_requires_a_valid_user(): void
    {
        $this->expectException(QueryException::class);

        DB::table('companies')->insert([
            'user_id' => 999999,
            'nama' => 'Invalid Company',
        ]);
    }

    public function test_company_with_applications_cannot_be_deleted(): void
    {
        $application = $this->createJobApplication();

        $this->expectException(QueryException::class);

        $application->company->delete();
    }

    public function test_deleting_application_cascades_to_related_data(): void
    {
        $application = $this->createJobApplication();

        $interview = $application->interviews()->create([
            'jenis' => 'Technical Interview',
            'jadwal' => '2026-12-10 10:00:00',
            'catatan' => 'Test interview.',
        ]);

        $tag = Tag::create(['nama' => 'Remote']);

        $application->tags()->attach($tag->id);

        $application->delete();

        $this->assertDatabaseMissing('applications', [
            'id' => $application->id,
        ]);

        $this->assertDatabaseMissing('interviews', [
            'id' => $interview->id,
        ]);

        $this->assertDatabaseMissing('application_tags', [
            'application_id' => $application->id,
        ]);

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
        ]);
    }

    public function test_database_seeder_runs_without_duplicate_data(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('companies', 2);
        $this->assertDatabaseCount('applications', 2);
        $this->assertDatabaseCount('interviews', 1);
        $this->assertDatabaseCount('tags', 2);
        $this->assertDatabaseCount('application_tags', 2);
    }
}
