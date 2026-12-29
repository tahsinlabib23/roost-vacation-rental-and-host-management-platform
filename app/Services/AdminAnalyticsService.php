<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Dispute;
use App\Models\HostLedgerEntry;
use App\Models\PayoutBatch;
use App\Models\Property;
use App\Models\PropertyCoHost;
use App\Models\SecurityDeposit;
use App\Models\User;
use App\Models\WishlistCollection;

class AdminAnalyticsService
{
    public function getPlatformMetrics(): array
    {
        $totalUsers = User::query()->count();
        $hostsCount = User::query()->where('role', 'host')->count();
        $guestsCount = User::query()->where('role', 'guest')->count();
        $suspendedUsers = User::query()->where('is_suspended', true)->count();

        $totalProperties = Property::query()->count();
        $publishedProperties = Property::query()->where('status', 'published')->count();
        $suspendedProperties = Property::query()->where('status', 'suspended')->count();

        $confirmedBookings = Booking::query()->whereIn('status', ['confirmed', 'completed']);
        $totalBookings = Booking::query()->count();
        $grossBookingVolume = round((float) (clone $confirmedBookings)->sum('total_amount'), 2);
        $platformFeeRevenue = round((float) HostLedgerEntry::query()
            ->where('entry_type', HostLedgerEntry::TYPE_PLATFORM_FEE)
            ->sum('amount'), 2);

        $disputedDepositsCount = SecurityDeposit::query()
            ->where('status', SecurityDeposit::STATUS_DISPUTED)
            ->count();

        $openDisputesCount = Dispute::query()->open()->count();
        $underMediationDisputesCount = Dispute::query()
            ->where('status', Dispute::STATUS_UNDER_MEDIATION)
            ->count();

        $pendingPayoutsTotal = round((float) PayoutBatch::query()
            ->whereIn('status', [PayoutBatch::STATUS_PENDING, PayoutBatch::STATUS_PROCESSING])
            ->sum('amount'), 2);

        $activeCoHostsCount = PropertyCoHost::query()
            ->where('status', PropertyCoHost::STATUS_ACTIVE)
            ->count();

        $wishlistCollectionsCount = WishlistCollection::query()->count();

        $topNeighborhoods = Property::query()
            ->selectRaw('location, COUNT(*) as property_count, AVG(nightly_rate) as avg_rate')
            ->groupBy('location')
            ->orderByDesc('property_count')
            ->limit(6)
            ->get();

        $recentBookings = Booking::query()
            ->whereIn('status', ['confirmed', 'completed'])
            ->where('created_at', '>=', now()->subMonths(6)->startOfMonth())
            ->get(['created_at', 'total_amount']);

        $monthlyTrend = $recentBookings
            ->groupBy(fn (Booking $booking) => $booking->created_at->format('Y-m'))
            ->sortKeysDesc()
            ->take(6)
            ->map(function ($group, string $month) {
                return [
                    'month' => $month,
                    'bookings_count' => $group->count(),
                    'gmv' => round((float) $group->sum('total_amount'), 2),
                ];
            })
            ->values();

        return [
            'total_users' => $totalUsers,
            'hosts_count' => $hostsCount,
            'guests_count' => $guestsCount,
            'suspended_users' => $suspendedUsers,
            'total_properties' => $totalProperties,
            'published_properties' => $publishedProperties,
            'suspended_properties' => $suspendedProperties,
            'total_bookings' => $totalBookings,
            'gross_booking_volume' => $grossBookingVolume,
            'platform_fee_revenue' => $platformFeeRevenue,
            'disputed_deposits_count' => $disputedDepositsCount,
            'open_disputes_count' => $openDisputesCount,
            'under_mediation_disputes_count' => $underMediationDisputesCount,
            'pending_payouts_total' => $pendingPayoutsTotal,
            'active_co_hosts_count' => $activeCoHostsCount,
            'wishlist_collections_count' => $wishlistCollectionsCount,
            'top_neighborhoods' => $topNeighborhoods,
            'monthly_trend' => $monthlyTrend,
        ];
    }
}
