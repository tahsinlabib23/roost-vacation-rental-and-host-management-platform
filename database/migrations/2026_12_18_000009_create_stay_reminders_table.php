<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stay_reminders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->string('reminder_type', 32);
            $table->timestamp('scheduled_for')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->string('status', 16);
            $table->text('error_message')->nullable();
            $table->timestamps();
            // Each stay gets each reminder once, however often the scheduler runs.
            $table->unique(['booking_id', 'reminder_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stay_reminders');
    }
};
