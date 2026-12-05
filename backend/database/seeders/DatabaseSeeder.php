<?php

namespace Database\Seeders;

use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $user = User::firstOrCreate(
            ['email' => 'user1@example.test'],
            [
                'nama' => 'Demo User',
                'password_hash' => 'password',
            ]
        );

        $otherUser = User::firstOrCreate(
            ['email' => 'user2@example.test'],
            [
                'nama' => 'Second User',
                'password_hash' => 'password',
            ]
        );

        $company = $user->companies()->firstOrCreate(
            ['nama' => 'PT Teknologi Nusantara'],
            [
                'website' => 'https://example.test',
                'lokasi' => 'Yogyakarta',
            ]
        );

        $otherCompany = $otherUser->companies()->firstOrCreate(
            ['nama' => 'PT Digital Indonesia'],
            ['lokasi' => 'Jakarta']
        );

        $application = $user->applications()->firstOrCreate(
            [
                'company_id' => $company->id,
                'posisi' => 'Backend Developer',
            ],
            [
                'status' => 'interview',
                'sumber' => 'LinkedIn',
                'tanggal_apply' => '2026-12-05',
                'catatan' => 'Menunggu technical interview.',
            ]
        );

        $otherUser->applications()->firstOrCreate(
            [
                'company_id' => $otherCompany->id,
                'posisi' => 'Frontend Developer',
            ],
            [
                'status' => 'wishlist',
                'sumber' => 'Jobstreet',
                'catatan' => 'Rencana mengirim lamaran.',
            ]
        );

        $application->interviews()->firstOrCreate(
            ['jenis' => 'Technical Interview'],
            [
                'jadwal' => '2026-12-10 10:00:00',
                'catatan' => 'Persiapan materi Laravel dan REST API.',
            ]
        );

        $remote = Tag::firstOrCreate(['nama' => 'Remote']);
        $fullTime = Tag::firstOrCreate(['nama' => 'Full-time']);

        $application->tags()->syncWithoutDetaching([
            $remote->id,
            $fullTime->id,
        ]);
    }
}
