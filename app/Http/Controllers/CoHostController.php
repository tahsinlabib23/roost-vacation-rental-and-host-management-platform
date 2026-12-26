<?php

namespace App\Http\Controllers;

use App\Http\Requests\CoHosts\InviteCoHostRequest;
use App\Http\Requests\CoHosts\UpdateCoHostPermissionsRequest;
use App\Models\Property;
use App\Models\PropertyCoHost;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class CoHostController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $ownedProperties = $user->role === 'host'
            ? Property::query()->where('host_id', $user->id)->orderBy('title')->get()
            : collect();

        $managedCoHosts = $user->role === 'host'
            ? PropertyCoHost::query()
                ->where('owner_id', $user->id)
                ->with(['property', 'coHost'])
                ->latest()
                ->get()
            : collect();

        $myInvitations = PropertyCoHost::query()
            ->where(function ($q) use ($user) {
                $q->where('co_host_id', $user->id)
                    ->orWhere('invited_email', $user->email);
            })
            ->with(['property', 'owner'])
            ->latest()
            ->get();

        return view('cohosts.index', [
            'ownedProperties' => $ownedProperties,
            'managedCoHosts' => $managedCoHosts,
            'myInvitations' => $myInvitations,
            'permissionFields' => PropertyCoHost::PERMISSION_FIELDS,
        ]);
    }

    public function invite(InviteCoHostRequest $request): RedirectResponse
    {
        $user = $request->user();
        $property = Property::findOrFail($request->integer('property_id'));

        abort_unless((int) $property->host_id === (int) $user->id, 403);

        $email = mb_strtolower(trim($request->string('invited_email')->toString()));
        if ($email === mb_strtolower($user->email)) {
            return back()->withErrors(['invited_email' => 'You are already the primary owner of this property.'])->withInput();
        }

        $existingUser = User::query()->where('email', $email)->first();

        PropertyCoHost::updateOrCreate(
            [
                'property_id' => $property->id,
                'invited_email' => $email,
            ],
            [
                'owner_id' => $user->id,
                'co_host_id' => $existingUser?->id,
                'status' => PropertyCoHost::STATUS_PENDING,
                'can_manage_listing' => $request->boolean('can_manage_listing'),
                'can_manage_bookings' => $request->boolean('can_manage_bookings'),
                'can_manage_messages' => $request->boolean('can_manage_messages'),
                'can_manage_promotions' => $request->boolean('can_manage_promotions'),
                'can_manage_deposits' => $request->boolean('can_manage_deposits'),
                'can_view_earnings' => $request->boolean('can_view_earnings'),
                'invited_at' => now(),
                'accepted_at' => null,
                'revoked_at' => null,
            ]
        );

        return redirect()
            ->route('cohosts.index')
            ->with('status', "Co-host invitation sent to {$email} for {$property->title}.");
    }

    public function updatePermissions(UpdateCoHostPermissionsRequest $request, PropertyCoHost $coHost): RedirectResponse
    {
        $this->authorize('manage', $coHost);

        $coHost->update([
            'can_manage_listing' => $request->boolean('can_manage_listing'),
            'can_manage_bookings' => $request->boolean('can_manage_bookings'),
            'can_manage_messages' => $request->boolean('can_manage_messages'),
            'can_manage_promotions' => $request->boolean('can_manage_promotions'),
            'can_manage_deposits' => $request->boolean('can_manage_deposits'),
            'can_view_earnings' => $request->boolean('can_view_earnings'),
        ]);

        return redirect()
            ->route('cohosts.index')
            ->with('status', 'Co-host permissions updated.');
    }

    public function accept(PropertyCoHost $coHost): RedirectResponse
    {
        $this->authorize('respond', $coHost);
        $user = Auth::user();

        if ($coHost->status !== PropertyCoHost::STATUS_PENDING) {
            return back()->withErrors(['cohost' => 'This invitation is no longer pending.']);
        }

        $coHost->update([
            'co_host_id' => $user->id,
            'status' => PropertyCoHost::STATUS_ACTIVE,
            'accepted_at' => now(),
        ]);

        return redirect()
            ->route('cohosts.index')
            ->with('status', 'You are now an active co-host for ' . ($coHost->property?->title ?? 'this property') . '.');
    }

    public function decline(PropertyCoHost $coHost): RedirectResponse
    {
        $this->authorize('respond', $coHost);

        $coHost->update([
            'co_host_id' => Auth::id(),
            'status' => PropertyCoHost::STATUS_DECLINED,
        ]);

        return redirect()
            ->route('cohosts.index')
            ->with('status', 'Co-host invitation declined.');
    }

    public function revoke(PropertyCoHost $coHost): RedirectResponse
    {
        $this->authorize('manage', $coHost);

        $coHost->update([
            'status' => PropertyCoHost::STATUS_REVOKED,
            'revoked_at' => now(),
        ]);

        return redirect()
            ->route('cohosts.index')
            ->with('status', 'Co-host access revoked.');
    }

    public function destroy(PropertyCoHost $coHost): RedirectResponse
    {
        $this->authorize('manage', $coHost);
        $coHost->delete();

        return redirect()
            ->route('cohosts.index')
            ->with('status', 'Co-host record removed.');
    }
}
