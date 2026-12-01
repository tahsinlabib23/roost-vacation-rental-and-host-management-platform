<?php

namespace Tests\Unit;

use App\Services\SeasonPeriodResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SeasonPeriodResolverTest extends TestCase
{
    #[DataProvider('seasonPeriods')]
    public function test_it_resolves_the_current_or_next_configured_season(
        string $season,
        string $referenceDate,
        string $expectedStart,
        string $expectedEnd,
    ): void {
        $period = app(SeasonPeriodResolver::class)->resolve($season, $referenceDate);

        $this->assertSame($expectedStart, $period['starts_at']->format('Y-m-d H:i:s'));
        $this->assertSame($expectedEnd, $period['ends_at']->format('Y-m-d H:i:s'));
    }

    public static function seasonPeriods(): array
    {
        return [
            'current winter crosses the year' => [
                'winter',
                '2026-12-01',
                '2026-12-01 00:00:00',
                '2027-02-28 23:59:59',
            ],
            'next summer is selected after summer ends' => [
                'summer',
                '2026-12-01',
                '2027-03-01 00:00:00',
                '2027-05-31 23:59:59',
            ],
            'leap-year winter uses the last day of February' => [
                'winter',
                '2027-12-20',
                '2027-12-01 00:00:00',
                '2028-02-29 23:59:59',
            ],
        ];
    }
}
