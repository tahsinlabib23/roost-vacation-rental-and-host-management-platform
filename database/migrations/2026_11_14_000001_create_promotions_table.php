<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('host_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('code', 64)->nullable()->unique();
            $table->string('promotion_type', 24);
            $table->string('application_method', 16);
            $table->string('discount_type', 16);
            $table->decimal('discount_value', 10, 2);
            $table->unsignedSmallInteger('minimum_nights')->default(1);
            $table->decimal('minimum_subtotal', 10, 2)->default(0);
            $table->unsignedSmallInteger('minimum_advance_days')->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedSmallInteger('per_guest_limit')->nullable();
            $table->string('status', 16)->default('draft');
            $table->timestamps();

            $table->index(['host_id', 'status']);
            $table->index(['property_id', 'status', 'starts_at', 'ends_at'], 'promotions_property_eligibility_index');
            $table->index(['promotion_type', 'application_method'], 'promotions_type_method_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotions');
    }
};
