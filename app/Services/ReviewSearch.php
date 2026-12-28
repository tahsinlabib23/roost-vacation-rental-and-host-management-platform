<?php

namespace App\Services;

use App\Models\Property;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

class ReviewSearch
{
    public function search(string $search, string $type): LengthAwarePaginator
    {
        if ($search === '') {
            return new LengthAwarePaginator([], 0, 8, 1, ['path' => request()->url()]);
        }

        if ($type !== 'property' && str_contains($search, '@')) {
            $users = User::query()->where('email', mb_strtolower($search))
                ->whereIn('role', $type === 'all' ? ['host', 'guest'] : (in_array($type, ['host', 'guest'], true) ? [$type] : []))
                ->when($type !== 'guest', fn ($query) => $query->where(fn ($query) => $query
                    ->where('role', 'guest')->orWhereHas('properties', fn ($property) => $property->where('status', 'published'))))
                ->withAvg(['receivedReviews as rating_average' => fn ($query) => $query->where('reviewer_role', 'guest')->whereHas('property', fn ($property) => $property->where('status', 'published'))], 'host_rating')
                ->withCount(['receivedReviews as host_count' => fn ($query) => $query->where('reviewer_role', 'guest')->whereHas('property', fn ($property) => $property->where('status', 'published'))])
                ->withAvg(['receivedReviews as guest_average' => fn ($query) => $query->where('reviewer_role', 'host')->whereHas('property', fn ($property) => $property->where('status', 'published'))], 'guest_rating')
                ->withCount(['receivedReviews as guest_count' => fn ($query) => $query->where('reviewer_role', 'host')->whereHas('property', fn ($property) => $property->where('status', 'published'))])
                ->orderBy('id')->paginate(8);
            return $users->through(fn ($user) => [
                'kind' => $user->role, 'name' => $user->name,
                'description' => $user->role === 'host' ? 'Guest feedback about this host' : 'Host feedback about this guest',
                'average' => $user->role === 'host' ? $user->rating_average : $user->guest_average,
                'count' => $user->role === 'host' ? $user->host_count : $user->guest_count,
                'url' => route('published-reviews.'.$user->role, [$user->role => $user]),
            ]);
        }

        $literal = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
        return Property::query()->where('status', 'published')
            ->whereRaw("title LIKE ? ESCAPE '!'", [$literal])
            ->when(! in_array($type, ['all', 'property'], true), fn ($query) => $query->whereRaw('1 = 0'))
            ->withAvg(['reviews as rating_average' => fn ($query) => $query->where('reviewer_role', 'guest')], 'property_rating')
            ->withCount(['reviews as rating_count' => fn ($query) => $query->where('reviewer_role', 'guest')])
            ->orderBy('title')->orderBy('id')->paginate(8)->through(fn ($property) => [
                'kind' => 'property', 'name' => $property->title, 'description' => $property->location,
                'average' => $property->rating_average, 'count' => $property->rating_count,
                'url' => route('published-reviews.property', $property),
            ]);
    }
}
