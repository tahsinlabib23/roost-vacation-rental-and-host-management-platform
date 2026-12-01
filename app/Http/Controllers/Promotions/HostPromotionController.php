<?php

namespace App\Http\Controllers\Promotions;

use App\Http\Controllers\Controller;
use App\Http\Requests\Promotions\StorePromotionRequest;
use App\Http\Requests\Promotions\UpdatePromotionRequest;
use App\Models\Promotion;
use App\Models\PromotionRedemption;
use App\Services\SeasonPeriodResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class HostPromotionController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Promotion::class);

        $hostId = $request->user()->id;
        $promotions = Promotion::query()->where('host_id', $hostId);

        return view('promotions.index', [
            'promotions' => (clone $promotions)
                ->with('property')
                ->withCount('redemptions')
                ->latest()
                ->paginate(12),
            'overview' => [
                'active' => (clone $promotions)->currentlyActive()->count(),
                'scheduled' => (clone $promotions)->scheduled()->count(),
                'redemptions' => PromotionRedemption::query()
                    ->whereHas('promotion', fn ($query) => $query->where('host_id', $hostId))
                    ->count(),
            ],
        ]);
    }

    public function create(Request $request, SeasonPeriodResolver $seasonPeriods): View
    {
        Gate::authorize('create', Promotion::class);

        return view('promotions.create', [
            'properties' => $request->user()->properties()->orderBy('title')->get(),
            'seasonOptions' => $seasonPeriods->options(),
            'seasonDefinitions' => $seasonPeriods->definitions(),
        ]);
    }

    public function store(StorePromotionRequest $request): RedirectResponse
    {
        $promotion = $request->user()->hostPromotions()->create($request->validated());

        return redirect()
            ->route('promotions.show', $promotion)
            ->with('status', 'Promotion created successfully.');
    }

    public function show(Promotion $promotion): View
    {
        Gate::authorize('view', $promotion);

        $promotion->load([
            'property',
            'redemptions' => fn ($query) => $query
                ->with(['guest', 'booking'])
                ->latest('redeemed_at'),
        ]);

        return view('promotions.show', [
            'promotion' => $promotion,
            'performance' => [
                'redemptions' => $promotion->redemptions->count(),
                'discount_given' => (float) $promotion->redemptions->sum('discount_amount'),
                'revenue_after_discounts' => (float) $promotion->redemptions->sum('final_amount'),
            ],
        ]);
    }

    public function edit(
        Request $request,
        Promotion $promotion,
        SeasonPeriodResolver $seasonPeriods,
    ): View
    {
        Gate::authorize('update', $promotion);

        return view('promotions.edit', [
            'promotion' => $promotion,
            'properties' => $request->user()->properties()->orderBy('title')->get(),
            'seasonOptions' => $seasonPeriods->options(),
            'seasonDefinitions' => $seasonPeriods->definitions(),
        ]);
    }

    public function update(UpdatePromotionRequest $request, Promotion $promotion): RedirectResponse
    {
        $promotion->update($request->validated());

        return redirect()
            ->route('promotions.show', $promotion)
            ->with('status', 'Promotion updated successfully.');
    }

    public function activate(Promotion $promotion): RedirectResponse
    {
        Gate::authorize('activate', $promotion);
        $promotion->update(['status' => Promotion::STATUS_ACTIVE]);

        return redirect()
            ->route('promotions.show', $promotion)
            ->with('status', 'Promotion activated.');
    }

    public function pause(Promotion $promotion): RedirectResponse
    {
        Gate::authorize('pause', $promotion);
        $promotion->update(['status' => Promotion::STATUS_PAUSED]);

        return redirect()
            ->route('promotions.show', $promotion)
            ->with('status', 'Promotion paused.');
    }

    public function destroy(Promotion $promotion): RedirectResponse
    {
        Gate::authorize('delete', $promotion);

        if ($promotion->redemptions()->exists()) {
            return redirect()
                ->route('promotions.show', $promotion)
                ->with('error', 'This promotion has redemption history and cannot be deleted. Pause it instead.');
        }

        $name = $promotion->name;
        $promotion->delete();

        return redirect()
            ->route('promotions.index')
            ->with('status', "{$name} was deleted.");
    }
}
