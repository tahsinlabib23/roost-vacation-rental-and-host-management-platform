<?php

namespace App\Http\Controllers;

use App\Http\Requests\SecurityDeposits\ClaimSecurityDepositRequest;
use App\Http\Requests\SecurityDeposits\DisputeSecurityDepositRequest;
use App\Http\Requests\SecurityDeposits\ResolveSecurityDepositRequest;
use App\Http\Requests\SecurityDeposits\StoreSecurityDepositRequest;
use App\Models\Booking;
use App\Models\Property;
use App\Models\PropertyCoHost;
use App\Models\SecurityDeposit;
use App\Services\SecurityDepositService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class SecurityDepositController extends Controller
{
    public function __construct(
        private readonly SecurityDepositService $depositService,
    ) {}

    public function index(Request $request): View
    {
        $user = Auth::user();
        $statusFilter = $request->string('status')->toString();

        $coHostedPropertyIds = PropertyCoHost::query()
            ->where('co_host_id', $user->id)
            ->where('status', PropertyCoHost::STATUS_ACTIVE)
            ->where('can_manage_deposits', true)
            ->pluck('property_id');

        $query = SecurityDeposit::query()->with(['booking', 'property', 'guest', 'host']);

        if ($user->role === 'admin') {
            // Admins can oversee all deposits, especially disputed ones
        } elseif ($user->role === 'host' || $coHostedPropertyIds->isNotEmpty()) {
            $query->where(function ($q) use ($user, $coHostedPropertyIds) {
                $q->where('host_id', $user->id)
                    ->orWhereIn('property_id', $coHostedPropertyIds)
                    ->orWhere('guest_id', $user->id);
            });
        } else {
            $query->where('guest_id', $user->id);
        }

        if ($statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        $deposits = $query->latest()->get();

        $eligibleBookings = collect();
        if ($user->role === 'host' || $coHostedPropertyIds->isNotEmpty()) {
            $eligibleBookings = Booking::query()
                ->with(['property', 'guest'])
                ->whereIn('status', ['confirmed', 'completed'])
                ->whereDoesntHave('securityDeposit')
                ->whereHas('property', function ($q) use ($user, $coHostedPropertyIds) {
                    $q->where('host_id', $user->id)->orWhereIn('id', $coHostedPropertyIds);
                })
                ->latest()
                ->get();
        }

        $bookableProperties = $user->role === 'guest'
            ? Property::query()
                ->where('status', 'published')
                ->where('host_id', '!=', $user->id)
                ->orderBy('title')
                ->get()
            : collect();

        return view('deposits.index', [
            'deposits' => $deposits,
            'eligibleBookings' => $eligibleBookings,
            'bookableProperties' => $bookableProperties,
            'statusFilter' => $statusFilter,
            'summary' => [
                'held_total' => (float) $deposits->where('status', SecurityDeposit::STATUS_HELD)->sum('hold_amount'),
                'claim_pending_count' => $deposits->where('status', SecurityDeposit::STATUS_CLAIM_PENDING)->count(),
                'disputed_count' => $deposits->where('status', SecurityDeposit::STATUS_DISPUTED)->count(),
                'released_total' => (float) $deposits->sum('released_amount'),
            ],
        ]);
    }

    public function show(SecurityDeposit $deposit): View
    {
        $this->authorize('view', $deposit);
        $deposit->load(['booking', 'property', 'guest', 'host', 'events.actor']);

        return view('deposits.show', [
            'deposit' => $deposit,
        ]);
    }

    public function store(StoreSecurityDepositRequest $request): RedirectResponse
    {
        $booking = Booking::with('property')->findOrFail($request->integer('booking_id'));
        $user = $request->user();

        abort_unless($user->hasPropertyPermission($booking->property, 'can_manage_deposits'), 403);

        try {
            $deposit = $this->depositService->placeHold(
                $booking,
                $user,
                (float) $request->input('hold_amount'),
                $request->input('notes')
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['hold_amount' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('deposits.show', $deposit)
            ->with('status', 'Security deposit hold placed on booking #' . $booking->id . '.');
    }

    public function release(Request $request, SecurityDeposit $deposit): RedirectResponse
    {
        $this->authorize('manage', $deposit);

        try {
            $this->depositService->releaseFull($deposit, $request->user(), $request->input('notes'));
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['deposit' => $e->getMessage()]);
        }

        return redirect()
            ->route('deposits.show', $deposit)
            ->with('status', 'Security deposit released in full to the guest.');
    }

    public function claim(ClaimSecurityDepositRequest $request, SecurityDeposit $deposit): RedirectResponse
    {
        $this->authorize('manage', $deposit);

        try {
            $this->depositService->submitClaim(
                $deposit,
                $request->user(),
                (float) $request->input('claimed_amount'),
                $request->string('claim_reason')->toString(),
                $request->input('claim_evidence_notes')
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['claimed_amount' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('deposits.show', $deposit)
            ->with('status', 'Damage claim submitted. Guest can review or dispute.');
    }

    public function dispute(DisputeSecurityDepositRequest $request, SecurityDeposit $deposit): RedirectResponse
    {
        $this->authorize('dispute', $deposit);

        try {
            $this->depositService->disputeClaim(
                $deposit,
                $request->user(),
                $request->string('guest_dispute_note')->toString()
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['guest_dispute_note' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('deposits.show', $deposit)
            ->with('status', 'Dispute submitted for platform administrator review.');
    }

    public function resolve(ResolveSecurityDepositRequest $request, SecurityDeposit $deposit): RedirectResponse
    {
        $this->authorize('resolve', $deposit);

        try {
            $this->depositService->resolveDeposit(
                $deposit,
                $request->user(),
                (float) $request->input('approved_capture_amount'),
                $request->string('resolution_notes')->toString()
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['approved_capture_amount' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('deposits.show', $deposit)
            ->with('status', 'Security deposit hold settled and recorded.');
    }

    public function destroy(SecurityDeposit $deposit): RedirectResponse
    {
        $this->authorize('delete', $deposit);
        $deposit->delete();

        return redirect()
            ->route('deposits.index')
            ->with('status', 'Security deposit record removed.');
    }
}
