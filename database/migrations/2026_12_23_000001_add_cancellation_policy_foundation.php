<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table): void {
            $table->string('cancellation_policy', 20)->default('flexible');
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->json('cancellation_policy_snapshot')->nullable();
            $table->string('cancellation_type', 30)->nullable()->index();
        });

        // Historical bookings had no agreed policy. Explicitly identify the initial
        // Flexible assignment instead of suggesting the guest originally selected it.
        $timezone = config('app.timezone');
        $rules = [
            ['hours_before_check_in' => 24, 'refund_percentage' => 100],
        ];
        DB::table('bookings')->orderBy('id')->chunkById(200, function ($bookings) use ($timezone, $rules): void {
            foreach ($bookings as $booking) {
                $time = DB::table('property_check_in_guides')
                    ->where('property_id', $booking->property_id)->value('check_in_time') ?? '14:00';
                $arrival = CarbonImmutable::parse($booking->check_in, $timezone)->setTimeFromTimeString($time);
                $type = null;

                if ($booking->status === 'cancelled') {
                    $type = 'legacy_cancelled';
                    if ($booking->confirmed_at === null && $booking->expires_at !== null
                        && $booking->updated_at >= $booking->expires_at) {
                        $type = 'request_expired';
                    }
                }

                DB::table('bookings')->where('id', $booking->id)->update([
                    'cancellation_policy_snapshot' => json_encode([
                        'version' => 1,
                        'key' => 'flexible',
                        'label' => 'Flexible',
                        'tiers' => $rules,
                        'otherwise_refund_percentage' => 0,
                        'check_in_at' => $arrival->toIso8601String(),
                        'timezone' => $timezone,
                        'source' => 'legacy_default',
                    ], JSON_THROW_ON_ERROR),
                    'cancellation_type' => $type,
                ]);
            }
        });

        Schema::create('booking_cancellations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 30);
            $table->timestamp('cancelled_at');
            $table->text('reason')->nullable();
            $table->json('policy_snapshot');
            $table->decimal('original_amount', 10, 2);
            $table->unsignedTinyInteger('refund_percentage');
            $table->decimal('refund_amount', 10, 2);
            $table->decimal('retained_amount', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_cancellations');
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropIndex(['cancellation_type']);
            $table->dropColumn(['cancellation_policy_snapshot', 'cancellation_type']);
        });
        Schema::table('properties', function (Blueprint $table): void {
            $table->dropColumn('cancellation_policy');
        });
    }
};
