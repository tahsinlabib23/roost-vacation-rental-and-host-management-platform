<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_check_in_guides', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_id')->unique()->constrained()->cascadeOnDelete();
            $table->time('check_in_time')->default('14:00');
            $table->time('check_out_time')->default('11:00');
            $table->text('arrival_instructions')->nullable();
            $table->string('wifi_name')->nullable();
            // Text, because the encrypted value is much longer than the password.
            $table->text('wifi_password')->nullable();
            $table->text('house_rules')->nullable();
            $table->text('departure_instructions')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_check_in_guides');
    }
};
