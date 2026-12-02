<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table): void {
            $table->longText('description')->nullable()->after('title');
        });

        Schema::create('amenity_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('amenities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained('amenity_categories')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->index(['category_id', 'is_active', 'sort_order']);
        });

        Schema::create('amenity_property', function (Blueprint $table): void {
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('amenity_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['property_id', 'amenity_id']);
        });

        Schema::create('property_rooms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('room_type', 32);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['property_id', 'sort_order']);
        });

        Schema::create('property_room_beds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_room_id')->constrained('property_rooms')->cascadeOnDelete();
            $table->string('bed_type', 32);
            $table->unsignedTinyInteger('quantity')->default(1);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('property_photos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('path', 2048);
            $table->string('alt_text', 180)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['property_id', 'sort_order']);
        });

        $catalog = require config_path('amenities.php');
        $categoryOrder = 0;

        foreach ($catalog['categories'] as $categorySlug => $category) {
            $now = now();
            $categoryId = DB::table('amenity_categories')->insertGetId([
                'name' => $category['label'],
                'slug' => $categorySlug,
                'sort_order' => $categoryOrder++,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $amenityOrder = 0;
            foreach ($category['items'] as $slug => $name) {
                DB::table('amenities')->insert([
                    'category_id' => $categoryId,
                    'name' => $name,
                    'slug' => $slug,
                    'sort_order' => $amenityOrder++,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('property_photos');
        Schema::dropIfExists('property_room_beds');
        Schema::dropIfExists('property_rooms');
        Schema::dropIfExists('amenity_property');
        Schema::dropIfExists('amenities');
        Schema::dropIfExists('amenity_categories');

        Schema::table('properties', function (Blueprint $table): void {
            $table->dropColumn('description');
        });
    }
};
