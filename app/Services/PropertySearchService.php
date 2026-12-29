<?php

namespace App\Services;

use App\Models\Property;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class PropertySearchService
{
    private const HAVERSINE_SQL = '(6371 * ACOS(LEAST(1.0, GREATEST(-1.0, COS(RADIANS(?)) * COS(RADIANS(properties.latitude)) * COS(RADIANS(properties.longitude) - RADIANS(?)) + SIN(RADIANS(?)) * SIN(RADIANS(properties.latitude))))))';

    /**
     * Search published properties with keyword, dates, capacity, price, amenities, minimum-stay, and geo filters.
     *
     * @param  array<string, mixed>  $filters
     * @return array{properties: LengthAwarePaginator, filters: array<string, mixed>, geo_active: bool, active_filter_count: int, radius_km: float}
     */
    public function search(array $filters, int $perPage = 24): array
    {
        $query = Property::query()
            ->select('properties.*')
            ->where('properties.status', 'published')
            ->with(['amenities' => fn ($q) => $q->active()->orderBy('sort_order')->orderBy('name')])
            ->withAvg(['reviews as review_average' => fn ($q) => $q->where('reviewer_role', 'guest')], 'property_rating')
            ->withCount(['reviews as review_count' => fn ($q) => $q->where('reviewer_role', 'guest')]);

        $activeFilterCount = 0;

        $keyword = trim((string) ($filters['q'] ?? ''));
        if ($keyword !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword).'%';
            $query->where(function (Builder $sub) use ($pattern): void {
                $sub->whereRaw("properties.title LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("properties.location LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("properties.description LIKE ? ESCAPE '!'", [$pattern]);
            });
            $activeFilterCount++;
        }

        if (isset($filters['guests']) && $filters['guests'] !== null) {
            $query->where('properties.guest_capacity', '>=', (int) $filters['guests']);
            $activeFilterCount++;
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== null) {
            $query->where('properties.nightly_rate', '>=', (float) $filters['min_price']);
            $activeFilterCount++;
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== null) {
            $query->where('properties.nightly_rate', '<=', (float) $filters['max_price']);
            $activeFilterCount++;
        }

        if (! empty($filters['instant_book'])) {
            $query->where('properties.instant_book', true);
            $activeFilterCount++;
        }

        $amenityIds = array_values(array_unique(array_map('intval', $filters['amenities'] ?? [])));
        if ($amenityIds !== []) {
            foreach ($amenityIds as $amenityId) {
                $query->whereHas('amenities', function (Builder $amenityQuery) use ($amenityId): void {
                    $amenityQuery->where('amenities.id', $amenityId)
                        ->where('amenities.is_active', true);
                });
            }
            $activeFilterCount += count($amenityIds);
        }

        if (! empty($filters['check_in']) && ! empty($filters['check_out'])) {
            $checkIn = CarbonImmutable::createFromFormat('!Y-m-d', (string) $filters['check_in']);
            $checkOut = CarbonImmutable::createFromFormat('!Y-m-d', (string) $filters['check_out']);
            $checkInStr = $checkIn->toDateString();
            $checkOutStr = $checkOut->toDateString();
            $lastNightStr = $checkOut->subDay()->toDateString();
            $nights = (int) $checkIn->diffInDays($checkOut);

            $query->whereDoesntHave('bookings', function (Builder $bookingQuery) use ($checkInStr, $checkOutStr): void {
                $bookingQuery->holdingDates()
                    ->whereDate('check_in', '<', $checkOutStr)
                    ->whereDate('check_out', '>', $checkInStr);
            });

            $query->whereDoesntHave('calendarDays', function (Builder $calendarQuery) use ($checkInStr, $lastNightStr): void {
                $calendarQuery->whereBetween('calendar_date', [$checkInStr, $lastNightStr])
                    ->where('is_available', false);
            });

            $query->where('properties.minimum_nights', '<=', $nights);

            $query->whereDoesntHave('calendarDays', function (Builder $calendarQuery) use ($checkInStr, $lastNightStr, $nights): void {
                $calendarQuery->whereBetween('calendar_date', [$checkInStr, $lastNightStr])
                    ->whereNotNull('minimum_nights')
                    ->where('minimum_nights', '>', $nights);
            });

            $activeFilterCount++;
        }

        [$lat, $lng] = $this->resolveCoordinates($filters);
        $radiusKm = (float) ($filters['radius_km'] ?? config('geo.default_radius_km', 25));
        $geoActive = $lat !== null && $lng !== null;

        if ($geoActive) {
            $latDelta = $radiusKm / 111.045;
            $lngDelta = $radiusKm / max(0.01, 111.045 * abs(cos(deg2rad($lat))));

            $query->whereNotNull('properties.latitude')
                ->whereNotNull('properties.longitude')
                ->whereBetween('properties.latitude', [$lat - $latDelta, $lat + $latDelta])
                ->whereBetween('properties.longitude', [$lng - $lngDelta, $lng + $lngDelta])
                ->selectRaw(self::HAVERSINE_SQL.' AS distance_km', [$lat, $lng, $lat])
                ->whereRaw(self::HAVERSINE_SQL.' <= ?', [$lat, $lng, $lat, $radiusKm]);

            $activeFilterCount++;
        }

        $sort = (string) ($filters['sort'] ?? 'recommended');
        $this->applySorting($query, $sort, $geoActive, $lat, $lng);

        return [
            'properties' => $query->paginate($perPage)->withQueryString(),
            'filters' => [
                ...$filters,
                'q' => $keyword !== '' ? $keyword : null,
                'amenities' => $amenityIds,
                'radius_km' => $radiusKm,
                'sort' => $sort,
            ],
            'geo_active' => $geoActive,
            'active_filter_count' => $activeFilterCount,
            'radius_km' => $radiusKm,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: float|null, 1: float|null}
     */
    private function resolveCoordinates(array $filters): array
    {
        if (isset($filters['latitude'], $filters['longitude']) && $filters['latitude'] !== null && $filters['longitude'] !== null) {
            return [(float) $filters['latitude'], (float) $filters['longitude']];
        }

        $area = $filters['area'] ?? null;
        if (is_string($area) && $area !== '') {
            $preset = config("geo.presets.{$area}");
            if (is_array($preset) && isset($preset['lat'], $preset['lng'])) {
                return [(float) $preset['lat'], (float) $preset['lng']];
            }
        }

        return [null, null];
    }

    private function applySorting(Builder $query, string $sort, bool $geoActive, ?float $lat, ?float $lng): void
    {
        match ($sort) {
            'distance' => $geoActive
                ? $query->orderByRaw(self::HAVERSINE_SQL.' ASC', [$lat, $lng, $lat])->orderBy('properties.id')
                : $query->orderBy('properties.title')->orderBy('properties.id'),
            'price_asc' => $query->orderBy('properties.nightly_rate')->orderBy('properties.id'),
            'price_desc' => $query->orderByDesc('properties.nightly_rate')->orderBy('properties.id'),
            'rating_desc' => $query->orderByRaw('review_average IS NULL')
                ->orderByDesc('review_average')
                ->orderByDesc('review_count')
                ->orderBy('properties.id'),
            'newest' => $query->orderByDesc('properties.created_at')->orderByDesc('properties.id'),
            default => $geoActive
                ? $query->orderByRaw(self::HAVERSINE_SQL.' ASC', [$lat, $lng, $lat])->orderBy('properties.id')
                : $query->orderBy('properties.title')->orderBy('properties.id'),
        };
    }
}
