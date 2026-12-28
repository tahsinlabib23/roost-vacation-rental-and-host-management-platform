<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\HostLedgerEntry;
use App\Models\Property;
use App\Models\SecurityDeposit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityDepositWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_host_can_place_hold_and_release_full_deposit(): void
    {
        [$host, $guest, $property, $booking] = $this->createBookingFixture();

        $this->actingAs($host)
            ->post('/deposits', [
                'booking_id' => $booking->id,
                'hold_amount' => 5000,
                'notes' => 'Standard check-in hold',
            ])
            ->assertRedirect();

        $deposit = SecurityDeposit::where('booking_id', $booking->id)->sole();
        $this->assertSame(SecurityDeposit::STATUS_HELD, $deposit->status);
        $this->assertEquals(5000.00, (float) $deposit->hold_amount);

        $this->actingAs($host)
            ->post("/deposits/{$deposit->id}/release", ['notes' => 'No damage'])
            ->assertRedirect();

        $deposit->refresh();
        $this->assertSame(SecurityDeposit::STATUS_RELEASED, $deposit->status);
        $this->assertEquals(5000.00, (float) $deposit->released_amount);
    }

    public function test_claim_dispute_and_admin_resolution_updates_host_ledger(): void
    {
        [$host, $guest, $property, $booking] = $this->createBookingFixture();
        $admin = $this->verifiedUser([
            'name' => 'Admin User',
            'email' => 'admin-deposit@example.test',
            'role' => 'admin',
            'password' => Hash::make('Password123!'),
        ]);

        $this->actingAs($host)->post('/deposits', [
            'booking_id' => $booking->id,
            'hold_amount' => 4000,
        ]);
        $deposit = SecurityDeposit::where('booking_id', $booking->id)->sole();

        // Host cannot claim more than hold_amount
        $this->actingAs($host)
            ->post("/deposits/{$deposit->id}/claim", [
                'claimed_amount' => 4500,
                'claim_reason' => 'Broken lamp and table repair',
            ])
            ->assertSessionHasErrors('claimed_amount');

        // Valid claim
        $this->actingAs($host)
            ->post("/deposits/{$deposit->id}/claim", [
                'claimed_amount' => 1500,
                'claim_reason' => 'Broken bedside lamp replacement',
            ])
            ->assertRedirect();

        $this->assertSame(SecurityDeposit::STATUS_CLAIM_PENDING, $deposit->fresh()->status);

        // Guest disputes
        $this->actingAs($guest)
            ->post("/deposits/{$deposit->id}/dispute", [
                'guest_dispute_note' => 'Lamp was already cracked prior to check-in.',
            ])
            ->assertRedirect();

        $this->assertSame(SecurityDeposit::STATUS_DISPUTED, $deposit->fresh()->status);

        // Non-admin cannot resolve disputed deposit
        $this->actingAs($host)
            ->post("/deposits/{$deposit->id}/resolve", [
                'approved_capture_amount' => 1000,
                'resolution_notes' => 'Host self-resolve attempt',
            ])
            ->assertForbidden();

        // Admin resolves
        $this->actingAs($admin)
            ->post("/deposits/{$deposit->id}/resolve", [
                'approved_capture_amount' => 1000,
                'resolution_notes' => 'Approved partial capture for lamp replacement.',
            ])
            ->assertRedirect();

        $deposit->refresh();
        $this->assertSame(SecurityDeposit::STATUS_RESOLVED, $deposit->status);
        $this->assertEquals(1000.00, (float) $deposit->claimed_amount);
        $this->assertEquals(3000.00, (float) $deposit->released_amount);

        $this->assertDatabaseHas('host_ledger_entries', [
            'host_id' => $host->id,
            'booking_id' => $booking->id,
            'entry_type' => HostLedgerEntry::TYPE_DEPOSIT_CAPTURE,
            'amount' => 1000.00,
        ]);
    }

    private function createBookingFixture(): array
    {
        $host = $this->verifiedUser([
            'name' => 'Deposit Host',
            'email' => 'deposit-host@example.test',
            'role' => 'host',
            'password' => Hash::make('Password123!'),
        ]);
        $guest = $this->verifiedUser([
            'name' => 'Deposit Guest',
            'email' => 'deposit-guest@example.test',
            'role' => 'guest',
            'password' => Hash::make('Password123!'),
        ]);
        $property = Property::create([
            'host_id' => $host->id,
            'title' => 'Banani Loft',
            'location' => 'Banani, Dhaka',
            'nightly_rate' => 4500,
            'status' => 'published',
            'guest_capacity' => 2,
        ]);
        $booking = Booking::create([
            'property_id' => $property->id,
            'guest_id' => $guest->id,
            'check_in' => now()->addDays(2)->toDateString(),
            'check_out' => now()->addDays(5)->toDateString(),
            'guest_count' => 2,
            'total_amount' => 13500,
            'status' => 'confirmed',
        ]);

        return [$host, $guest, $property, $booking];
    }
}
