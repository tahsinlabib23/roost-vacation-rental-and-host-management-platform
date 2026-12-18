<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cleaning_tasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cleaner_id')->nullable()->constrained()->nullOnDelete();
            $table->date('scheduled_date');
            $table->timestamp('window_start')->nullable();
            $table->timestamp('window_end')->nullable();
            // True when the host chose the times, so automatic updates keep them while they still fit.
            $table->boolean('has_custom_window')->default(false);
            $table->boolean('is_same_day_turnover')->default(false);
            $table->foreignId('next_booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->string('status', 16)->default('scheduled');
            $table->text('notes')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['property_id', 'status', 'scheduled_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cleaning_tasks');
    }
};
