<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table): void {
            $table->decimal('latitude', 10, 7)->nullable()->after('location');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->unsignedSmallInteger('minimum_nights')->default(1)->after('guest_capacity');

            $table->index(['status', 'latitude', 'longitude'], 'properties_status_geo_idx');
            $table->index(['status', 'nightly_rate', 'guest_capacity'], 'properties_status_search_idx');
        });

        Schema::table('property_calendar_days', function (Blueprint $table): void {
            $table->unsignedSmallInteger('minimum_nights')->nullable()->after('nightly_rate');
        });
    }

    public function down(): void
    {
        Schema::table('property_calendar_days', function (Blueprint $table): void {
            $table->dropColumn('minimum_nights');
        });

        Schema::table('properties', function (Blueprint $table): void {
            $table->dropIndex('properties_status_geo_idx');
            $table->dropIndex('properties_status_search_idx');
            $table->dropColumn(['latitude', 'longitude', 'minimum_nights']);
        });
    }
};
