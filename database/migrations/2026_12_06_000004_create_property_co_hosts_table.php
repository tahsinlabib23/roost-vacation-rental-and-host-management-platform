<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_co_hosts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('co_host_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('invited_email', 255)->index();
            $table->string('status', 24)->default('pending')->index();
            $table->boolean('can_manage_listing')->default(true);
            $table->boolean('can_manage_bookings')->default(true);
            $table->boolean('can_manage_messages')->default(true);
            $table->boolean('can_manage_promotions')->default(false);
            $table->boolean('can_manage_deposits')->default(false);
            $table->boolean('can_view_earnings')->default(false);
            $table->timestamp('invited_at')->useCurrent();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->unique(['property_id', 'invited_email']);
            $table->index(['co_host_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_co_hosts');
    }
};
