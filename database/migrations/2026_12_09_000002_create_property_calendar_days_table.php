<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_calendar_days', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->date('calendar_date');
            $table->boolean('is_available')->default(true);
            $table->decimal('nightly_rate', 10, 2)->nullable();
            $table->string('block_reason', 180)->nullable();
            $table->timestamps();

            $table->unique(['property_id', 'calendar_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_calendar_days');
    }
};
