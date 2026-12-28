<?php

namespace App\Services;

use App\Models\Property;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class PublishedReviewReader
{
    public function propertyQuery(Property $property): Builder
    {
        return $this->query()->where('property_id', $property->id);
    }

    public function hostQuery(User $host): Builder
    {
        return $this->query()->where('reviewee_id', $host->id);
    }

    public function guestQuery(User $guest): Builder
    {
        return Review::query()->where('reviewer_role', Review::ROLE_HOST)
            ->where('reviewee_id', $guest->id)
            ->whereHas('property', fn ($query) => $query->where('status', 'published'));
    }

    private function query(): Builder
    {
        return Review::query()->where('reviewer_role', Review::ROLE_GUEST)
            ->whereHas('property', fn ($query) => $query->where('status', 'published'));
    }

    public function summary(Builder $query, string $column): array
    {
        $distribution = (clone $query)->selectRaw($column.' as rating, COUNT(*) as total')
            ->groupBy($column)->pluck('total', 'rating');
        return [
            'average' => (clone $query)->avg($column),
            'count' => (clone $query)->count(),
            'distribution' => collect(range(5, 1))->mapWithKeys(fn ($rating) => [$rating => (int) ($distribution[$rating] ?? 0)])->all(),
        ];
    }

    public function page(Builder $query, string $column): array
    {
        return $this->summary($query, $column) + [
            'feedback' => $query->with(['reviewer:id,name', 'property:id,title', 'booking:id,check_in,check_out'])
                ->latest('id')->paginate(8),
        ];
    }
}
