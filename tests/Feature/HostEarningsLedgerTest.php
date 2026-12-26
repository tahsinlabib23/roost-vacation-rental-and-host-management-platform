<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\PayoutAccount;
use App\Models\PayoutBatch;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HostEarningsLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_host_ledger_syncs_bookings_and_processes_valid_payout(): void
    {
        $host = $this->verifiedUser([
            'name' => 'Ledger Host',
            'email' => 'ledger-host@example.test',
            'role' => 'host',
            'password' => Hash::make('Password123!'),
        ]);
        $guest = $this->verifiedUser([
            'name' => 'Ledger Guest',
            'email' => 'ledger-guest@example.test',
            'role' => 'guest',
            'password' => Hash::make('Password123!'),
        ]);
        $property = Property::create([
            'host_id' => $host->id,
            'title' => 'Gulshan Suite',
            'location' => 'Gulshan, Dhaka',
            'nightly_rate' => 5000,
            'status' => 'published',
            'guest_capacity' => 2,
        ]);
        Booking::create([
            'property_id' => $property->id,
            'guest_id' => $guest->id,
            'check_in' => now()->subDays(5)->toDateString(),
            'check_out' => now()->subDays(3)->toDateString(),
            'guest_count' => 2,
            'total_amount' => 10000,
            'status' => 'completed',
        ]);

        // Visiting /earnings syncs booking gross (10000) and 10% platform fee (-1000) => 9000 available
        $this->actingAs($host)->get('/earnings')->assertOk()->assertSee('9,000.00');

        // Add payout account
        $this->actingAs($host)
            ->post('/earnings/accounts', [
                'method' => 'bkash',
                'account_label' => 'Personal bKash',
                'account_identifier' => '01711223344',
                'is_default' => '1',
            ])
            ->assertRedirect('/earnings');

        $account = PayoutAccount::where('host_id', $host->id)->sole();

        // Exceeding available balance is rejected
        $this->actingAs($host)
            ->post('/earnings/payouts', [
                'payout_account_id' => $account->id,
                'amount' => 9500,
            ])
            ->assertSessionHasErrors('amount');

        // Valid payout request succeeds
        $this->actingAs($host)
            ->post('/earnings/payouts', [
                'payout_account_id' => $account->id,
                'amount' => 5000,
                'notes' => 'First withdrawal',
            ])
            ->assertRedirect('/earnings');

        $this->assertDatabaseHas('payout_batches', [
            'host_id' => $host->id,
            'amount' => 5000.00,
            'status' => PayoutBatch::STATUS_PENDING,
        ]);

        // CSV export returns 200
        $this->actingAs($host)->get('/earnings/export')->assertOk();
    }

    public function test_guest_cannot_access_host_earnings(): void
    {
        $guest = $this->verifiedUser([
            'name' => 'Plain Guest',
            'email' => 'plain-guest@example.test',
            'role' => 'guest',
            'password' => Hash::make('Password123!'),
        ]);

        $this->actingAs($guest)->get('/earnings')->assertForbidden();
    }
}
