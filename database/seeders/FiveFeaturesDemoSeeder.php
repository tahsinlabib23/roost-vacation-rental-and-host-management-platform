<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\PayoutAccount;
use App\Models\PayoutBatch;
use App\Models\Property;
use App\Models\PropertyCoHost;
use App\Models\SecurityDeposit;
use App\Models\SecurityDepositEvent;
use App\Models\User;
use App\Models\WishlistCollection;
use App\Models\WishlistItem;
use App\Services\HostEarningsService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class FiveFeaturesDemoSeeder extends Seeder
{
    public function run(): void
    {
        $host = User::updateOrCreate(
            ['email' => 'mahin@gmail.com'],
            [
                'name' => 'Mahin',
                'role' => 'host',
                'is_suspended' => false,
                'suspended_reason' => null,
                'password' => Hash::make('Host1234!'),
            ]
        );

        $guest = User::updateOrCreate(
            ['email' => 'guest@roost.test'],
            [
                'name' => 'Amina Rahman',
                'role' => 'guest',
                'is_suspended' => false,
                'suspended_reason' => null,
                'password' => Hash::make('Guest1234!'),
            ]
        );

        User::updateOrCreate(
            ['email' => 'tawsiyatcm@gmail.com'],
            [
                'name' => 'Tawsiyat',
                'role' => 'guest',
                'is_suspended' => false,
                'suspended_reason' => null,
                'password' => Hash::make('Guest1234!'),
            ]
        );

        $coHostUser = User::updateOrCreate(
            ['email' => 'cohost@roost.test'],
            [
                'name' => 'Tariq Hasan',
                'role' => 'guest',
                'is_suspended' => false,
                'suspended_reason' => null,
                'password' => Hash::make('Cohost1234!'),
            ]
        );

        $admin = User::updateOrCreate(
            ['email' => 'admin@roost.test'],
            [
                'name' => 'Roost Admin',
                'role' => 'admin',
                'is_suspended' => false,
                'suspended_reason' => null,
                'password' => Hash::make('Admin1234!'),
            ]
        );

        $gulshan = Property::firstOrCreate(
            ['host_id' => $host->id, 'title' => 'Gulshan Lakeview Apartment'],
            [
                'location' => 'Gulshan, Dhaka',
                'nightly_rate' => 6500,
                'status' => 'published',
                'guest_capacity' => 4,
            ]
        );

        $banani = Property::firstOrCreate(
            ['host_id' => $host->id, 'title' => 'Banani Terracotta Loft'],
            [
                'location' => 'Banani, Dhaka',
                'nightly_rate' => 4800,
                'status' => 'published',
                'guest_capacity' => 2,
            ]
        );

        $coxs = Property::firstOrCreate(
            ['host_id' => $host->id, 'title' => 'Inani Beachfront Villa'],
            [
                'location' => "Cox's Bazar",
                'nightly_rate' => 9200,
                'status' => 'published',
                'guest_capacity' => 6,
            ]
        );

        $bookingHeld = Booking::firstOrCreate(
            ['property_id' => $gulshan->id, 'guest_id' => $guest->id, 'status' => 'confirmed'],
            [
                'check_in' => now()->addDays(3)->toDateString(),
                'check_out' => now()->addDays(6)->toDateString(),
                'guest_count' => 2,
                'total_amount' => 19500,
            ]
        );

        $bookingDisputed = Booking::firstOrCreate(
            ['property_id' => $banani->id, 'guest_id' => $guest->id, 'status' => 'completed'],
            [
                'check_in' => now()->subDays(8)->toDateString(),
                'check_out' => now()->subDays(5)->toDateString(),
                'guest_count' => 2,
                'total_amount' => 14400,
            ]
        );

        $bookingEligible = Booking::firstOrCreate(
            ['property_id' => $coxs->id, 'guest_id' => $guest->id, 'status' => 'confirmed'],
            [
                'check_in' => now()->addDays(10)->toDateString(),
                'check_out' => now()->addDays(13)->toDateString(),
                'guest_count' => 4,
                'total_amount' => 27600,
            ]
        );

        // 1. Security Deposits
        $heldDeposit = SecurityDeposit::firstOrCreate(
            ['booking_id' => $bookingHeld->id],
            [
                'property_id' => $gulshan->id,
                'guest_id' => $guest->id,
                'host_id' => $host->id,
                'hold_amount' => 5000,
                'claimed_amount' => 0,
                'released_amount' => 0,
                'status' => SecurityDeposit::STATUS_HELD,
                'held_at' => now()->subDay(),
                'release_due_at' => now()->addDays(9),
            ]
        );

        if ($heldDeposit->events()->count() === 0) {
            SecurityDepositEvent::create([
                'security_deposit_id' => $heldDeposit->id,
                'actor_id' => $host->id,
                'action' => 'hold_placed',
                'amount' => 5000,
                'notes' => 'Standard check-in refundable hold.',
                'created_at' => now()->subDay(),
            ]);
        }

        $disputedDeposit = SecurityDeposit::firstOrCreate(
            ['booking_id' => $bookingDisputed->id],
            [
                'property_id' => $banani->id,
                'guest_id' => $guest->id,
                'host_id' => $host->id,
                'hold_amount' => 4000,
                'claimed_amount' => 1500,
                'released_amount' => 0,
                'status' => SecurityDeposit::STATUS_DISPUTED,
                'claim_reason' => 'Scratched dining table surface.',
                'claim_evidence_notes' => 'Repair quote #INV-204',
                'guest_dispute_note' => 'Mark was present at check-in.',
                'held_at' => now()->subDays(8),
                'claimed_at' => now()->subDays(4),
            ]
        );

        if ($disputedDeposit->events()->count() === 0) {
            SecurityDepositEvent::create([
                'security_deposit_id' => $disputedDeposit->id,
                'actor_id' => $host->id,
                'action' => 'claim_filed',
                'amount' => 1500,
                'notes' => 'Scratched dining table surface.',
                'created_at' => now()->subDays(4),
            ]);
            SecurityDepositEvent::create([
                'security_deposit_id' => $disputedDeposit->id,
                'actor_id' => $guest->id,
                'action' => 'claim_disputed',
                'amount' => 1500,
                'notes' => 'Mark was present at check-in.',
                'created_at' => now()->subDays(3),
            ]);
        }

        // 2. Host Earnings & Payout Ledger
        $earningsService = app(HostEarningsService::class);
        $earningsService->syncBookingEarningsForHost($host);

        $payoutAccount = PayoutAccount::firstOrCreate(
            ['host_id' => $host->id, 'account_label' => 'Primary bKash Wallet'],
            [
                'method' => 'bkash',
                'account_identifier_masked' => '•••••••3344',
                'is_default' => true,
            ]
        );

        if (! PayoutBatch::query()->where('host_id', $host->id)->exists()) {
            $earningsService->requestPayout($host, $payoutAccount, 5000, 'Demo monthly withdrawal');
        }

        // 3. Guest Wishlist & Neighborhood Collections
        $gulshanBoard = WishlistCollection::firstOrCreate(
            ['user_id' => $guest->id, 'name' => 'Dhaka Weekend Stays'],
            [
                'neighborhood' => 'Gulshan, Dhaka',
                'description' => 'Shortlist for quiet apartments near Gulshan Lake.',
                'is_public' => true,
            ]
        );
        $gulshanBoard->ensureShareToken();

        WishlistItem::firstOrCreate(
            ['wishlist_collection_id' => $gulshanBoard->id, 'property_id' => $gulshan->id],
            ['note' => 'Great lake view balcony', 'priority' => 1]
        );
        WishlistItem::firstOrCreate(
            ['wishlist_collection_id' => $gulshanBoard->id, 'property_id' => $banani->id],
            ['note' => 'Close to cafes', 'priority' => 2]
        );

        $beachBoard = WishlistCollection::firstOrCreate(
            ['user_id' => $guest->id, 'name' => 'Beach Escape'],
            [
                'neighborhood' => "Cox's Bazar",
                'description' => 'Family getaway ideas.',
                'is_public' => false,
            ]
        );
        WishlistItem::firstOrCreate(
            ['wishlist_collection_id' => $beachBoard->id, 'property_id' => $coxs->id],
            ['note' => 'Fits 6 guests', 'priority' => 1]
        );

        // 4. Co-Host Management & Permission Delegation
        PropertyCoHost::firstOrCreate(
            ['property_id' => $gulshan->id, 'invited_email' => $coHostUser->email],
            [
                'owner_id' => $host->id,
                'co_host_id' => $coHostUser->id,
                'status' => PropertyCoHost::STATUS_ACTIVE,
                'can_manage_listing' => true,
                'can_manage_bookings' => true,
                'can_manage_messages' => true,
                'can_manage_promotions' => false,
                'can_manage_deposits' => true,
                'can_view_earnings' => true,
                'invited_at' => now()->subDays(5),
                'accepted_at' => now()->subDays(4),
            ]
        );

        PropertyCoHost::firstOrCreate(
            ['property_id' => $banani->id, 'invited_email' => $coHostUser->email],
            [
                'owner_id' => $host->id,
                'co_host_id' => $coHostUser->id,
                'status' => PropertyCoHost::STATUS_PENDING,
                'can_manage_listing' => true,
                'can_manage_bookings' => false,
                'can_manage_messages' => true,
                'can_manage_promotions' => false,
                'can_manage_deposits' => false,
                'can_view_earnings' => false,
                'invited_at' => now()->subDay(),
            ]
        );
    }
}
