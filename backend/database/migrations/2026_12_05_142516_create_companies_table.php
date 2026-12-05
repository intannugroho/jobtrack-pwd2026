<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('nama', 150);
            $table->string('website', 255)->nullable();
            $table->string('lokasi', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
