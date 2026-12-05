<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interviews', function (Blueprint $table) {
            $table->id();

            $table->foreignId('application_id')
                ->constrained('applications')
                ->cascadeOnDelete();

            $table->string('jenis', 50);
            $table->dateTime('jadwal');
            $table->text('catatan');

            $table->index('application_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interviews');
    }
};
