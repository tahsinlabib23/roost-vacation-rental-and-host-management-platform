<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            // Nullable: bookings made before F4 only recorded a total.
            $table->decimal('subtotal', 10, 2)->nullable()->after('guest_count');
            $table->decimal('discount_amount', 10, 2)->default(0)->after('subtotal');
            $table->text('guest_message')->nullable()->after('status');
            $table->timestamp('confirmed_at')->nullable()->after('guest_message');
            $table->timestamp('expires_at')->nullable()->after('confirmed_at');

            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropIndex(['status', 'expires_at']);
            $table->dropColumn(['subtotal', 'discount_amount', 'guest_message', 'confirmed_at', 'expires_at']);
        });
    }
};
