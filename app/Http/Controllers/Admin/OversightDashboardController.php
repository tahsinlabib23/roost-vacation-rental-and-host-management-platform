<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ModerationActionRequest;
use App\Models\Dispute;
use App\Models\ModerationAction;
use App\Models\PayoutBatch;
use App\Models\Property;
use App\Models\PropertyCoHost;
use App\Models\SecurityDeposit;
use App\Models\User;
use App\Services\AdminAnalyticsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class OversightDashboardController extends Controller
{
    public function __construct(
        private readonly AdminAnalyticsService $analyticsService,
    ) {}

    public function index(): View
    {
        $metrics = $this->analyticsService->getPlatformMetrics();

        $properties = Property::query()
            ->with('host')
            ->latest()
            ->limit(15)
            ->get();

        $users = User::query()
            ->orderByDesc('created_at')
            ->limit(15)
            ->get();

        $pendingPayouts = PayoutBatch::query()
            ->with(['host', 'payoutAccount'])
            ->whereIn('status', [PayoutBatch::STATUS_PENDING, PayoutBatch::STATUS_PROCESSING])
            ->latest()
            ->get();

        $disputedDeposits = SecurityDeposit::query()
            ->with(['property', 'guest', 'host'])
            ->where('status', SecurityDeposit::STATUS_DISPUTED)
            ->latest()
            ->get();

        $openDisputes = Dispute::query()
            ->with(['booking', 'property', 'openedBy', 'againstUser'])
            ->open()
            ->latest()
            ->limit(10)
            ->get();

        $moderationLog = ModerationAction::query()
            ->with('admin')
            ->latest('created_at')
            ->limit(12)
            ->get();

        $coHosts = PropertyCoHost::query()
            ->with(['property', 'owner', 'coHost'])
            ->latest()
            ->limit(15)
            ->get();

        return view('admin.oversight.index', [
            'metrics' => $metrics,
            'properties' => $properties,
            'users' => $users,
            'pendingPayouts' => $pendingPayouts,
            'disputedDeposits' => $disputedDeposits,
            'openDisputes' => $openDisputes,
            'moderationLog' => $moderationLog,
            'coHosts' => $coHosts,
        ]);
    }

    public function togglePropertyStatus(ModerationActionRequest $request, Property $property): RedirectResponse
    {
        $newStatus = $property->status === 'suspended' ? 'published' : 'suspended';
        $property->update(['status' => $newStatus]);

        ModerationAction::create([
            'admin_id' => Auth::id(),
            'target_type' => 'property',
            'target_id' => $property->id,
            'action' => $newStatus === 'suspended' ? 'suspend_property' : 'restore_property',
            'reason' => $request->input('reason'),
            'created_at' => now(),
        ]);

        return back()->with('status', "Property \"{$property->title}\" status updated to {$newStatus}.");
    }

    public function toggleUserSuspension(ModerationActionRequest $request, User $user): RedirectResponse
    {
        if ((int) $user->id === (int) Auth::id()) {
            return back()->withErrors(['user' => 'You cannot suspend your own administrator account.']);
        }

        $suspend = ! $user->is_suspended;
        $user->update([
            'is_suspended' => $suspend,
            'suspended_reason' => $suspend ? $request->input('reason') : null,
        ]);

        ModerationAction::create([
            'admin_id' => Auth::id(),
            'target_type' => 'user',
            'target_id' => $user->id,
            'action' => $suspend ? 'suspend_user' : 'reinstate_user',
            'reason' => $request->input('reason'),
            'created_at' => now(),
        ]);

        return back()->with('status', $suspend ? "Account {$user->email} suspended." : "Account {$user->email} reinstated.");
    }

    public function markPayoutPaid(ModerationActionRequest $request, PayoutBatch $batch): RedirectResponse
    {
        $batch->update([
            'status' => PayoutBatch::STATUS_PAID,
            'paid_at' => now(),
            'notes' => $request->input('reason') ?? $batch->notes,
        ]);

        ModerationAction::create([
            'admin_id' => Auth::id(),
            'target_type' => 'payout_batch',
            'target_id' => $batch->id,
            'action' => 'approve_payout',
            'reason' => $request->input('reason') ?? "Disbursed {$batch->reference_code}",
            'created_at' => now(),
        ]);

        return back()->with('status', "Payout {$batch->reference_code} marked as paid.");
    }

    public function destroyLog(ModerationAction $action): RedirectResponse
    {
        $action->delete();

        return back()->with('status', 'Moderation log entry removed.');
    }

    public function undoModerationAction(ModerationAction $action): RedirectResponse
    {
        $note = "Undo action #{$action->id} ({$action->action})";

        switch ($action->action) {
            case 'suspend_user':
                $user = User::find($action->target_id);
                if (! $user) {
                    return back()->withErrors(['moderation' => 'Target user no longer exists.']);
                }
                $user->update(['is_suspended' => false, 'suspended_reason' => null]);
                $newAction = 'reinstate_user';
                $message = "Undid suspension for {$user->email}. Account is active again.";
                break;

            case 'reinstate_user':
                $user = User::find($action->target_id);
                if (! $user || (int) $user->id === (int) Auth::id()) {
                    return back()->withErrors(['moderation' => 'Cannot undo reinstatement for this user.']);
                }
                $user->update(['is_suspended' => true, 'suspended_reason' => $note]);
                $newAction = 'suspend_user';
                $message = "Undid reinstatement for {$user->email}. Account suspended.";
                break;

            case 'suspend_property':
                $property = Property::find($action->target_id);
                if (! $property) {
                    return back()->withErrors(['moderation' => 'Target property no longer exists.']);
                }
                $property->update(['status' => 'published']);
                $newAction = 'restore_property';
                $message = "Undid suspension for \"{$property->title}\".";
                break;

            case 'restore_property':
                $property = Property::find($action->target_id);
                if (! $property) {
                    return back()->withErrors(['moderation' => 'Target property no longer exists.']);
                }
                $property->update(['status' => 'suspended']);
                $newAction = 'suspend_property';
                $message = "Undid restore for \"{$property->title}\".";
                break;

            case 'suspend_cohost':
                $coHost = PropertyCoHost::find($action->target_id);
                if (! $coHost) {
                    return back()->withErrors(['moderation' => 'Target co-host assignment no longer exists.']);
                }
                $coHost->update(['status' => PropertyCoHost::STATUS_ACTIVE]);
                $newAction = 'reinstate_cohost';
                $message = "Undid co-host suspension for {$coHost->invited_email}.";
                break;

            case 'reinstate_cohost':
                $coHost = PropertyCoHost::find($action->target_id);
                if (! $coHost) {
                    return back()->withErrors(['moderation' => 'Target co-host assignment no longer exists.']);
                }
                $coHost->update(['status' => PropertyCoHost::STATUS_SUSPENDED]);
                $newAction = 'suspend_cohost';
                $message = "Undid co-host reinstatement for {$coHost->invited_email}.";
                break;

            case 'approve_payout':
                $batch = PayoutBatch::find($action->target_id);
                if (! $batch) {
                    return back()->withErrors(['moderation' => 'Target payout batch no longer exists.']);
                }
                $batch->update(['status' => PayoutBatch::STATUS_PENDING, 'paid_at' => null]);
                $newAction = 'revert_payout';
                $message = "Reverted payout {$batch->reference_code} back to pending.";
                break;

            default:
                return back()->withErrors(['moderation' => 'This moderation action cannot be undone automatically.']);
        }

        ModerationAction::create([
            'admin_id' => Auth::id(),
            'target_type' => $action->target_type,
            'target_id' => $action->target_id,
            'action' => $newAction,
            'reason' => $note,
            'created_at' => now(),
        ]);

        return back()->with('status', $message);
    }

    public function destroyUser(ModerationActionRequest $request, User $user, \App\Services\AdminAccountRemovalService $removal): RedirectResponse
    {
        if ((int) $user->id === (int) Auth::id()) {
            return back()->withErrors(['user' => 'You cannot remove your own administrator account.']);
        }

        $email = $user->email;
        $role = $user->role;
        $userId = $user->id;
        $removal->remove($user);

        ModerationAction::create([
            'admin_id' => Auth::id(),
            'target_type' => 'user',
            'target_id' => $userId,
            'action' => 'remove_user',
            'reason' => $request->input('reason') ?? "Removed {$role} account ({$email})",
            'created_at' => now(),
        ]);

        return back()->with('status', "Account {$email} removed.");
    }

    public function destroyCoHost(ModerationActionRequest $request, PropertyCoHost $coHost): RedirectResponse
    {
        $email = $coHost->invited_email;
        $coHostId = $coHost->id;
        $coHost->delete();

        ModerationAction::create([
            'admin_id' => Auth::id(),
            'target_type' => 'property_co_host',
            'target_id' => $coHostId,
            'action' => 'remove_cohost',
            'reason' => $request->input('reason') ?? "Removed co-host assignment ({$email})",
            'created_at' => now(),
        ]);

        return back()->with('status', "Co-host assignment for {$email} removed. User remains active as a standard account.");
    }

    public function toggleCoHostSuspension(ModerationActionRequest $request, PropertyCoHost $coHost): RedirectResponse
    {
        $suspend = $coHost->status !== PropertyCoHost::STATUS_SUSPENDED;
        $coHost->update([
            'status' => $suspend ? PropertyCoHost::STATUS_SUSPENDED : PropertyCoHost::STATUS_ACTIVE,
        ]);

        ModerationAction::create([
            'admin_id' => Auth::id(),
            'target_type' => 'property_co_host',
            'target_id' => $coHost->id,
            'action' => $suspend ? 'suspend_cohost' : 'reinstate_cohost',
            'reason' => $request->input('reason'),
            'created_at' => now(),
        ]);

        return back()->with(
            'status',
            $suspend
                ? "Co-host access suspended for {$coHost->invited_email}. They can still sign in as a standard user."
                : "Co-host access reinstated for {$coHost->invited_email}."
        );
    }
}
