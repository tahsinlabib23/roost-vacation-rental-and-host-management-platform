<?php

namespace App\Http\Controllers;

use App\Http\Requests\Disputes\ResolveDisputeRequest;
use App\Http\Requests\Disputes\StoreDisputeMessageRequest;
use App\Http\Requests\Disputes\StoreDisputeRequest;
use App\Models\Booking;
use App\Models\Dispute;
use App\Models\DisputeMessage;
use App\Models\PropertyCoHost;
use App\Services\DisputeService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DisputeController extends Controller
{
    public function __construct(
        private readonly DisputeService $disputeService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Dispute::class);

        $user = $request->user();
        $statusFilter = trim((string) $request->query('status', ''));
        $categoryFilter = trim((string) $request->query('category', ''));
        $search = trim((string) $request->query('q', ''));
        $selectedBookingId = $request->query('booking_id');

        $coHostedPropertyIds = PropertyCoHost::query()
            ->where('co_host_id', $user->id)
            ->where('status', PropertyCoHost::STATUS_ACTIVE)
            ->where(function (Builder $q): void {
                $q->where('can_manage_bookings', true)
                    ->orWhere('can_manage_deposits', true);
            })
            ->pluck('property_id');

        $baseQuery = Dispute::query()
            ->with(['booking', 'property', 'openedBy', 'againstUser', 'assignedAdmin']);

        if ($user->role !== 'admin') {
            $baseQuery->where(function (Builder $q) use ($user, $coHostedPropertyIds): void {
                $q->where('opened_by_id', $user->id)
                    ->orWhere('against_user_id', $user->id);

                if ($coHostedPropertyIds->isNotEmpty()) {
                    $q->orWhereIn('property_id', $coHostedPropertyIds);
                }
            });
        }

        $allScoped = (clone $baseQuery)->get(['id', 'status', 'requested_amount']);

        if ($statusFilter === 'open_group') {
            $baseQuery->whereIn('status', Dispute::OPEN_STATUSES);
        } elseif ($statusFilter === 'resolved_group') {
            $baseQuery->whereIn('status', Dispute::RESOLVED_STATUSES);
        } elseif ($statusFilter !== '' && array_key_exists($statusFilter, Dispute::STATUS_LABELS)) {
            $baseQuery->where('status', $statusFilter);
        }

        if ($categoryFilter !== '' && array_key_exists($categoryFilter, Dispute::CATEGORIES)) {
            $baseQuery->where('category', $categoryFilter);
        }

        if ($search !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
            $baseQuery->where(function (Builder $q) use ($pattern): void {
                $q->whereRaw("reference_code LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("subject LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('property', fn (Builder $pq) => $pq->whereRaw("title LIKE ? ESCAPE '!'", [$pattern]));
            });
        }

        $disputes = $baseQuery->latest()->get();

        $eligibleBookings = collect();
        if ($user->can('create', Dispute::class)) {
            $eligibleBookings = Booking::query()
                ->with(['property', 'guest'])
                ->whereIn('status', [Booking::STATUS_CONFIRMED, Booking::STATUS_COMPLETED, Booking::STATUS_CANCELLED])
                ->where(function (Builder $q) use ($user, $coHostedPropertyIds): void {
                    $q->where('guest_id', $user->id)
                        ->orWhereHas('property', function (Builder $pq) use ($user, $coHostedPropertyIds): void {
                            $pq->where('host_id', $user->id);
                            if ($coHostedPropertyIds->isNotEmpty()) {
                                $pq->orWhereIn('id', $coHostedPropertyIds);
                            }
                        });
                })
                ->latest()
                ->get();
        }

        return view('disputes.index', [
            'disputes' => $disputes,
            'eligibleBookings' => $eligibleBookings,
            'selectedBookingId' => is_numeric($selectedBookingId) ? (int) $selectedBookingId : null,
            'statusFilter' => $statusFilter,
            'categoryFilter' => $categoryFilter,
            'search' => $search,
            'categories' => Dispute::CATEGORIES,
            'priorities' => Dispute::PRIORITIES,
            'statusLabels' => Dispute::STATUS_LABELS,
            'summary' => [
                'open_count' => $allScoped->whereIn('status', [Dispute::STATUS_OPEN, Dispute::STATUS_AWAITING_RESPONSE])->count(),
                'mediation_count' => $allScoped->where('status', Dispute::STATUS_UNDER_MEDIATION)->count(),
                'resolved_count' => $allScoped->whereIn('status', Dispute::RESOLVED_STATUSES)->count(),
                'requested_total' => (float) $allScoped->whereIn('status', Dispute::OPEN_STATUSES)->sum('requested_amount'),
            ],
        ]);
    }

    public function store(StoreDisputeRequest $request): RedirectResponse
    {
        $booking = Booking::query()->with(['property', 'securityDeposit'])->findOrFail($request->integer('booking_id'));

        try {
            $dispute = $this->disputeService->openDispute(
                $request->user(),
                $booking,
                $request->validated(),
                $request->file('attachment')
            );
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['dispute' => $exception->getMessage()])->withInput();
        }

        return redirect()
            ->route('disputes.show', $dispute)
            ->with('status', "Dispute case {$dispute->reference_code} opened. Both parties can now share evidence and updates.");
    }

    public function show(Request $request, Dispute $dispute): View
    {
        $this->authorize('view', $dispute);

        $canViewInternal = $request->user()->can('viewInternalNotes', $dispute);

        $dispute->load([
            'booking',
            'property',
            'securityDeposit',
            'openedBy',
            'againstUser',
            'assignedAdmin',
            'messages' => function ($query) use ($canViewInternal): void {
                if (! $canViewInternal) {
                    $query->where('is_internal', false);
                }
                $query->with('sender')->orderBy('created_at')->orderBy('id');
            },
        ]);

        return view('disputes.show', [
            'dispute' => $dispute,
            'canViewInternal' => $canViewInternal,
            'resolutionOutcomes' => Dispute::RESOLUTION_OUTCOMES,
        ]);
    }

    public function storeMessage(StoreDisputeMessageRequest $request, Dispute $dispute): RedirectResponse
    {
        $this->authorize('reply', $dispute);

        try {
            $this->disputeService->postMessage(
                $dispute,
                $request->user(),
                $request->string('body')->toString(),
                $request->file('attachment'),
                $request->boolean('is_internal')
            );
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['body' => $exception->getMessage()])->withInput();
        }

        return redirect()
            ->route('disputes.show', $dispute)
            ->with('status', $request->boolean('is_internal') && $request->user()->role === 'admin'
                ? 'Internal mediation note saved.'
                : 'Message posted to the case timeline.');
    }

    public function escalate(Request $request, Dispute $dispute): RedirectResponse
    {
        $this->authorize('escalate', $dispute);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->disputeService->escalateToAdmin($dispute, $request->user(), $validated['reason'] ?? null);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['dispute' => $exception->getMessage()]);
        }

        return redirect()
            ->route('disputes.show', $dispute)
            ->with('status', 'Case escalated to platform administrator mediation.');
    }

    public function assign(Request $request, Dispute $dispute): RedirectResponse
    {
        $this->authorize('mediate', $dispute);

        try {
            $this->disputeService->assignMediator($dispute, $request->user());
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['dispute' => $exception->getMessage()]);
        }

        return redirect()
            ->route('disputes.show', $dispute)
            ->with('status', 'You are now assigned as the mediator for this case.');
    }

    public function resolve(ResolveDisputeRequest $request, Dispute $dispute): RedirectResponse
    {
        $this->authorize('mediate', $dispute);

        try {
            $this->disputeService->resolveDispute(
                $dispute,
                $request->user(),
                $request->string('outcome_status')->toString(),
                (float) $request->input('approved_amount'),
                $request->string('resolution_summary')->toString(),
                $request->boolean('sync_deposit')
            );
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['dispute' => $exception->getMessage()])->withInput();
        }

        return redirect()
            ->route('disputes.show', $dispute)
            ->with('status', 'Final mediation decision recorded and case closed.');
    }

    public function reopen(Request $request, Dispute $dispute): RedirectResponse
    {
        $this->authorize('reopen', $dispute);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        try {
            $this->disputeService->reopenDispute($dispute, $request->user(), $validated['reason']);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['dispute' => $exception->getMessage()]);
        }

        return redirect()
            ->route('disputes.show', $dispute)
            ->with('status', 'Case reopened and placed back under mediation.');
    }

    public function downloadEvidence(Request $request, Dispute $dispute, DisputeMessage $message): StreamedResponse
    {
        $this->authorize('view', $dispute);

        abort_unless((int) $message->dispute_id === (int) $dispute->id, 404);
        abort_if($message->is_internal && ! $request->user()->can('viewInternalNotes', $dispute), 403);
        abort_unless(filled($message->attachment_path), 404);
        abort_unless(Storage::disk('dispute_evidence')->exists($message->attachment_path), 404);

        return Storage::disk('dispute_evidence')->download(
            $message->attachment_path,
            $message->attachment_name ?: basename($message->attachment_path)
        );
    }
}
