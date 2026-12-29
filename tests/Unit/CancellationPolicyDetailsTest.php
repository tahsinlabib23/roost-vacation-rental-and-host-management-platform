<?php

namespace Tests\Unit;

use App\Models\Booking;
use App\Services\CancellationPolicyDetails;
use App\Services\CancellationRefundCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CancellationPolicyDetailsTest extends TestCase
{
    #[DataProvider('policyRules')]
    public function test_displayed_rules_match_eligible_policy_tiers(string $policy, array $percentages): void
    {
        $terms = config('cancellation.policies.'.$policy) + ['timezone' => 'Asia/Dhaka', 'check_in_at' => '2027-01-10T14:00:00+06:00'];
        $details = app(CancellationPolicyDetails::class)->describe($terms);
        $this->assertSame($percentages, array_column($details['rules'], 'percentage'));
        $html = view('cancellations.partials.policy', ['policyDetails' => $details])->render();
        if ($policy === 'moderate') {
            $this->assertSame('Less than 5 days before check-in', $details['rules'][1]['condition']);
            $this->assertStringContainsString('Jan 5, 2027', $html);
            $this->assertStringNotContainsString('<strong>0%</strong>', $html);
        } else {
            $this->assertStringContainsString('<strong>0%</strong>', $html);
        }
    }

    public static function policyRules(): array
    {
        return [['moderate', [100, 50]], ['flexible', [100, 0]], ['strict', [50, 0]]];
    }

    #[DataProvider('moderateTimes')]
    public function test_moderate_refund_calculation_still_matches_the_display(string $at, int $percentage): void
    {
        $booking = new Booking(['status' => 'confirmed', 'total_amount' => '13500.00']);
        $booking->forceFill(['cancellation_policy_snapshot' => config('cancellation.policies.moderate') + ['check_in_at' => '2027-01-10T14:00:00+06:00', 'timezone' => 'Asia/Dhaka']]);
        $quote = app(CancellationRefundCalculator::class)->calculate($booking, CarbonImmutable::parse($at));
        $this->assertSame($percentage, $quote['refund_percentage']);
        $this->assertEquals(13500 * $percentage / 100, (float) $quote['refund_amount']);
    }

    public static function moderateTimes(): array
    {
        return [
            ['2027-01-04T14:00:00+06:00', 100],
            ['2027-01-05T14:00:00+06:00', 100],
            ['2027-01-05T14:00:01+06:00', 50],
            ['2027-01-10T13:59:59+06:00', 50],
        ];
    }

    public function test_cancellation_remains_blocked_at_check_in(): void
    {
        $booking = new Booking(['status' => 'confirmed', 'total_amount' => '13500.00']);
        $booking->forceFill(['cancellation_policy_snapshot' => config('cancellation.policies.moderate') + ['check_in_at' => '2027-01-10T14:00:00+06:00']]);
        $this->expectException(ValidationException::class);
        app(CancellationRefundCalculator::class)->calculate($booking, CarbonImmutable::parse('2027-01-10T14:00:00+06:00'));
    }

    public function test_saved_terms_are_not_replaced_with_current_configuration(): void
    {
        $terms = config('cancellation.policies.moderate') + ['timezone' => 'Asia/Dhaka'];
        config(['cancellation.policies.moderate.tiers' => [['hours_before_check_in' => 24, 'refund_percentage' => 10]]]);
        $this->assertSame([100, 50], array_column(app(CancellationPolicyDetails::class)->describe($terms)['rules'], 'percentage'));
        $this->assertSame([], app(CancellationPolicyDetails::class)->describe(null)['rules']);
    }
}
