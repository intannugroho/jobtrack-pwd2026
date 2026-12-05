<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('users')->select('name', 'email')->cursor() as $user) {
            if (
                mb_strlen($user->name) > 100 ||
                mb_strlen($user->email) > 150
            ) {
                throw new RuntimeException(
                    'Existing user data exceeds the JobTrack column limits.'
                );
            }
        }

        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('name', 'nama');
            $table->renameColumn('password', 'password_hash');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('nama', 100)->change();
            $table->string('email', 150)->change();
            $table->enum('role', ['user', 'admin'])->default('user');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nama', 255)->change();
            $table->string('email', 255)->change();
            $table->dropColumn('role');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('nama', 'name');
            $table->renameColumn('password_hash', 'password');
        });
    }
};
