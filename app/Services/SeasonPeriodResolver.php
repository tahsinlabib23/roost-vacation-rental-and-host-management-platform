<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class SeasonPeriodResolver
{
    /**
     * @return array<string, string>
     */
    public function options(): array
    {
        return collect($this->definitions())
            ->mapWithKeys(fn (array $definition, string $key): array => [$key => $definition['label']])
            ->all();
    }

    /**
     * @return array<string, array{label: string, start_month: int, start_day: int, end_month: int, end_day: int|null}>
     */
    public function definitions(): array
    {
        return config('promotion_seasons', []);
    }

    /**
     * Resolve the current or next occurrence of a configured season.
     *
     * @return array{starts_at: CarbonImmutable, ends_at: CarbonImmutable}
     */
    public function resolve(string $season, CarbonInterface|string|null $referenceDate = null): array
    {
        $definition = $this->definitions()[$season] ?? null;

        if ($definition === null) {
            throw new InvalidArgumentException('The selected season is not available.');
        }

        $reference = $referenceDate === null
            ? CarbonImmutable::now()->startOfDay()
            : CarbonImmutable::parse($referenceDate)->startOfDay();

        $periods = collect([$reference->year - 1, $reference->year, $reference->year + 1])
            ->map(fn (int $startYear): array => $this->periodForStartYear($definition, $startYear))
            ->filter(fn (array $period): bool => $period['ends_at']->greaterThanOrEqualTo($reference))
            ->sortBy(fn (array $period): int => $period['starts_at']->getTimestamp())
            ->values();

        return $periods->firstOrFail();
    }

    /**
     * @param  array{start_month: int, start_day: int, end_month: int, end_day: int|null}  $definition
     * @return array{starts_at: CarbonImmutable, ends_at: CarbonImmutable}
     */
    private function periodForStartYear(array $definition, int $startYear): array
    {
        $crossesYear = $definition['end_month'] < $definition['start_month'];
        $endYear = $crossesYear ? $startYear + 1 : $startYear;
        $startsAt = CarbonImmutable::create(
            $startYear,
            $definition['start_month'],
            $definition['start_day'],
        )->startOfDay();
        $endsAt = CarbonImmutable::create($endYear, $definition['end_month'], 1);
        $endsAt = $definition['end_day'] === null
            ? $endsAt->endOfMonth()
            : $endsAt->setDay($definition['end_day'])->endOfDay();

        return [
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ];
    }
}
