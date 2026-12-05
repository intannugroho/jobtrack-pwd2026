<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('company_id')
                ->constrained('companies')
                ->restrictOnDelete();

            $table->string('posisi', 150);

            $table->enum('status', [
                'wishlist',
                'applied',
                'interview',
                'offer',
                'rejected',
            ])->default('wishlist');

            $table->string('sumber', 100);
            $table->date('tanggal_apply')->nullable();
            $table->text('catatan');

            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('company_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
