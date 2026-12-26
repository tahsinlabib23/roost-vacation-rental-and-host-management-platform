<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wishlist_collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('neighborhood', 120)->nullable()->index();
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(false);
            $table->string('share_token', 40)->nullable()->unique();
            $table->timestamps();

            $table->index(['user_id', 'neighborhood']);
        });

        Schema::create('wishlist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wishlist_collection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('note', 255)->nullable();
            $table->unsignedTinyInteger('priority')->default(2);
            $table->timestamps();

            $table->unique(['wishlist_collection_id', 'property_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wishlist_items');
        Schema::dropIfExists('wishlist_collections');
    }
};
