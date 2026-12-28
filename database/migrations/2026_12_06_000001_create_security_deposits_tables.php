<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('security_deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guest_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('host_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('hold_amount', 10, 2);
            $table->decimal('claimed_amount', 10, 2)->default(0);
            $table->decimal('released_amount', 10, 2)->default(0);
            $table->string('status', 32)->default('held')->index();
            $table->text('claim_reason')->nullable();
            $table->text('claim_evidence_notes')->nullable();
            $table->text('guest_dispute_note')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamp('held_at')->nullable();
            $table->timestamp('release_due_at')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['host_id', 'status']);
            $table->index(['guest_id', 'status']);
        });

        Schema::create('security_deposit_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('security_deposit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40);
            $table->decimal('amount', 10, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['security_deposit_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_deposit_events');
        Schema::dropIfExists('security_deposits');
    }
};
