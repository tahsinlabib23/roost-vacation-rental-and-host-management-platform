<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payout_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('host_id')->constrained('users')->cascadeOnDelete();
            $table->string('method', 32);
            $table->string('account_label', 120);
            $table->string('account_identifier_masked', 64);
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['host_id', 'is_default']);
        });

        Schema::create('payout_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('host_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('payout_account_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference_code', 40)->unique();
            $table->decimal('amount', 10, 2);
            $table->string('status', 24)->default('pending')->index();
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['host_id', 'status']);
        });

        Schema::create('host_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('host_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('payout_batch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('entry_type', 32)->index();
            $table->string('direction', 12);
            $table->decimal('amount', 10, 2);
            $table->decimal('net_effect', 10, 2);
            $table->string('description', 255);
            $table->timestamp('occurred_at')->useCurrent();
            $table->timestamps();

            $table->index(['host_id', 'occurred_at']);
            $table->index(['host_id', 'entry_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('host_ledger_entries');
        Schema::dropIfExists('payout_batches');
        Schema::dropIfExists('payout_accounts');
    }
};
