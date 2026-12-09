<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reviewee_id')->constrained('users')->cascadeOnDelete();
            $table->string('reviewer_role', 16);
            $table->unsignedTinyInteger('host_rating')->nullable();
            $table->text('host_review')->nullable();
            $table->unsignedTinyInteger('property_rating')->nullable();
            $table->text('property_review')->nullable();
            $table->unsignedTinyInteger('guest_rating')->nullable();
            $table->text('guest_review')->nullable();
            $table->timestamps();

            $table->unique(['booking_id', 'reviewer_id']);
            $table->index(['reviewee_id', 'reviewer_role', 'created_at']);
            $table->index(['property_id', 'reviewer_role', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
