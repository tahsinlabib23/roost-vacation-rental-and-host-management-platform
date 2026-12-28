<?php

namespace App\Http\Controllers;

use App\Http\Requests\Earnings\StorePayoutAccountRequest;
use App\Http\Requests\Earnings\StorePayoutBatchRequest;
use App\Models\HostLedgerEntry;
use App\Models\PayoutAccount;
use App\Models\PayoutBatch;
use App\Models\Property;
use App\Models\PropertyCoHost;
use App\Services\HostEarningsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HostEarningsController extends Controller
{
    public function __construct(
        private readonly HostEarningsService $earningsService,
    ) {}

    public function index(Request $request): View
    {
        $user = Auth::user();

        $delegatedPropertyIds = PropertyCoHost::query()
            ->where('co_host_id', $user->id)
            ->where('status', PropertyCoHost::STATUS_ACTIVE)
            ->where('can_view_earnings', true)
            ->pluck('property_id');

        abort_unless($user->role === 'host' || $delegatedPropertyIds->isNotEmpty(), 403);

        if ($user->role === 'host') {
            $this->earningsService->syncBookingEarningsForHost($user);
        }

        $propertyFilter = $request->integer('property_id');
        $typeFilter = $request->string('entry_type')->toString();

        $ledgerQuery = HostLedgerEntry::query()
            ->with(['property', 'booking', 'payoutBatch'])
            ->orderByDesc('occurred_at')
            ->orderByDesc('id');

        if ($user->role === 'host') {
            $ledgerQuery->where('host_id', $user->id);
        } else {
            $ledgerQuery->whereIn('property_id', $delegatedPropertyIds);
        }

        if ($propertyFilter > 0) {
            $ledgerQuery->where('property_id', $propertyFilter);
        }
        if ($typeFilter !== '') {
            $ledgerQuery->where('entry_type', $typeFilter);
        }

        $entries = $ledgerQuery->limit(50)->get();

        $properties = Property::query()
            ->when(
                $user->role === 'host',
                fn ($q) => $q->where('host_id', $user->id),
                fn ($q) => $q->whereIn('id', $delegatedPropertyIds)
            )
            ->orderBy('title')
            ->get();

        $summary = $user->role === 'host'
            ? $this->earningsService->getSummaryForHost($user)
            : [
                'gross_revenue' => (float) $entries->where('entry_type', HostLedgerEntry::TYPE_BOOKING_GROSS)->sum('amount'),
                'platform_fees' => (float) $entries->where('entry_type', HostLedgerEntry::TYPE_PLATFORM_FEE)->sum('amount'),
                'net_earnings' => (float) $entries->sum('net_effect'),
                'paid_out' => 0.0,
                'pending_payouts' => 0.0,
                'available_balance' => 0.0,
            ];

        $payoutAccounts = $user->role === 'host'
            ? $user->payoutAccounts()->orderByDesc('is_default')->get()
            : collect();

        $payoutBatches = $user->role === 'host'
            ? $user->payoutBatches()->with('payoutAccount')->latest()->get()
            : collect();

        return view('earnings.index', [
            'summary' => $summary,
            'entries' => $entries,
            'properties' => $properties,
            'payoutAccounts' => $payoutAccounts,
            'payoutBatches' => $payoutBatches,
            'propertyFilter' => $propertyFilter,
            'typeFilter' => $typeFilter,
            'isPrimaryHost' => $user->role === 'host',
        ]);
    }

    public function storeAccount(StorePayoutAccountRequest $request): RedirectResponse
    {
        $user = $request->user();
        $rawIdentifier = preg_replace('/\s+/', '', $request->string('account_identifier')->toString());
        $masked = str_repeat('•', max(0, strlen($rawIdentifier) - 4)) . substr($rawIdentifier, -4);
        $isDefault = $request->boolean('is_default') || ! $user->payoutAccounts()->exists();

        DB::transaction(function () use ($user, $request, $masked, $isDefault) {
            if ($isDefault) {
                $user->payoutAccounts()->update(['is_default' => false]);
            }

            PayoutAccount::create([
                'host_id' => $user->id,
                'method' => $request->string('method')->toString(),
                'account_label' => $request->string('account_label')->toString(),
                'account_identifier_masked' => $masked,
                'is_default' => $isDefault,
            ]);
        });

        return redirect()->route('earnings.index')->with('status', 'Payout account saved.');
    }

    public function requestPayout(StorePayoutBatchRequest $request): RedirectResponse
    {
        $user = $request->user();
        $account = PayoutAccount::findOrFail($request->integer('payout_account_id'));

        try {
            $batch = $this->earningsService->requestPayout(
                $user,
                $account,
                (float) $request->input('amount'),
                $request->input('notes')
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['amount' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('earnings.index')
            ->with('status', "Payout request {$batch->reference_code} submitted for ৳" . number_format((float) $batch->amount, 2) . '.');
    }

    public function destroyAccount(PayoutAccount $account): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user->role === 'host' && (int) $account->host_id === (int) $user->id, 403);

        $account->delete();

        return redirect()->route('earnings.index')->with('status', 'Payout account removed.');
    }

    public function destroyPayout(PayoutBatch $batch): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user->role === 'host' && (int) $batch->host_id === (int) $user->id, 403);

        if ($batch->status !== PayoutBatch::STATUS_PENDING) {
            return back()->withErrors(['payout' => 'Only pending payout requests can be cancelled and removed.']);
        }

        DB::transaction(function () use ($batch) {
            HostLedgerEntry::query()->where('payout_batch_id', $batch->id)->delete();
            $batch->delete();
        });

        return redirect()->route('earnings.index')->with('status', 'Pending payout request cancelled and balance restored.');
    }

    public function exportCsv(): StreamedResponse
    {
        $user = Auth::user();
        abort_unless($user->role === 'host', 403);

        $entries = HostLedgerEntry::query()
            ->where('host_id', $user->id)
            ->with('property')
            ->orderByDesc('occurred_at')
            ->get();

        return response()->streamDownload(function () use ($entries) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Date', 'Type', 'Direction', 'Property', 'Amount', 'Net Effect', 'Description']);

            foreach ($entries as $entry) {
                fputcsv($handle, [
                    $entry->occurred_at?->toDateTimeString(),
                    $entry->entry_type,
                    $entry->direction,
                    $entry->property?->title ?? '—',
                    number_format((float) $entry->amount, 2, '.', ''),
                    number_format((float) $entry->net_effect, 2, '.', ''),
                    $entry->description,
                ]);
            }

            fclose($handle);
        }, 'roost-host-ledger-' . now()->format('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
}
