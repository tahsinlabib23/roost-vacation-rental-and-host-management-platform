<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Dispute;
use App\Models\Property;
use App\Models\SecurityDeposit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DisputeResolutionPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_dispute_lifecycle_with_evidence_escalation_internal_note_and_resolution(): void
    {
        Storage::fake('dispute_evidence');

        $host = $this->verifiedUser(['name' => 'Dispute Host', 'email' => 'dhost@example.test', 'role' => 'host', 'password' => 'Password123!']);
        $guest = $this->verifiedUser(['name' => 'Dispute Guest', 'email' => 'dguest@example.test', 'role' => 'guest', 'password' => 'Password123!']);
        $outsider = $this->verifiedUser(['name' => 'Outsider Guest', 'email' => 'outsider@example.test', 'role' => 'guest', 'password' => 'Password123!']);
        $admin = $this->verifiedUser(['name' => 'Dispute Admin', 'email' => 'dadmin@example.test', 'role' => 'admin', 'password' => 'Password123!']);

        $property = Property::create([
            'host_id' => $host->id,
            'title' => 'Dhanmondi Flat',
            'location' => 'Dhanmondi, Dhaka',
            'nightly_rate' => 4000,
            'guest_capacity' => 3,
            'status' => 'published',
        ]);
        $booking = Booking::create([
            'property_id' => $property->id,
            'guest_id' => $guest->id,
            'check_in' => now()->subDays(4)->toDateString(),
            'check_out' => now()->subDays(1)->toDateString(),
            'guest_count' => 2,
            'total_amount' => 12000,
            'status' => Booking::STATUS_COMPLETED,
        ]);
        $deposit = SecurityDeposit::create([
            'booking_id' => $booking->id,
            'property_id' => $property->id,
            'guest_id' => $guest->id,
            'host_id' => $host->id,
            'hold_amount' => 4000,
            'claimed_amount' => 2000,
            'released_amount' => 0,
            'status' => SecurityDeposit::STATUS_DISPUTED,
            'held_at' => now()->subDays(4),
            'claimed_at' => now()->subDay(),
        ]);

        // Host opens damage claim dispute with evidence file
        $file = UploadedFile::fake()->create('damage-receipt.pdf', 120, 'application/pdf');
        $this->actingAs($host)
            ->post(route('disputes.store'), [
                'booking_id' => $booking->id,
                'category' => Dispute::CATEGORY_DAMAGE_CLAIM,
                'priority' => Dispute::PRIORITY_HIGH,
                'subject' => 'Cracked glass coffee table',
                'description' => 'Coffee table glass was cracked during checkout inspection with receipt attached.',
                'requested_amount' => 2000,
                'attachment' => $file,
            ])
            ->assertRedirect();

        $dispute = Dispute::query()->where('booking_id', $booking->id)->sole();
        $this->assertSame($deposit->id, $dispute->security_deposit_id);
        $this->assertSame(Dispute::STATUS_OPEN, $dispute->status);

        // Outsider cannot view case or evidence
        $this->actingAs($outsider)->get(route('disputes.show', $dispute))->assertForbidden();
        $evidenceMessage = $dispute->messages()->firstOrFail();
        $this->actingAs($outsider)->get(route('disputes.evidence', [$dispute, $evidenceMessage]))->assertForbidden();

        // Guest replies -> moves status to awaiting_response
        $this->actingAs($guest)
            ->post(route('disputes.messages.store', $dispute), [
                'body' => 'The crack was already documented when we arrived.',
            ])
            ->assertRedirect();
        $this->assertSame(Dispute::STATUS_AWAITING_RESPONSE, $dispute->fresh()->status);

        // Guest escalates to admin mediation
        $this->actingAs($guest)
            ->post(route('disputes.escalate', $dispute), ['reason' => 'Requesting neutral admin review.'])
            ->assertRedirect();
        $this->assertSame(Dispute::STATUS_UNDER_MEDIATION, $dispute->fresh()->status);

        // Admin posts internal note (hidden from host/guest)
        $this->actingAs($admin)
            ->post(route('disputes.messages.store', $dispute), [
                'body' => 'CONFIDENTIAL_ADMIN_CHECK_NOTE',
                'is_internal' => 1,
            ])
            ->assertRedirect();

        $this->actingAs($host)
            ->get(route('disputes.show', $dispute))
            ->assertOk()
            ->assertDontSee('CONFIDENTIAL_ADMIN_CHECK_NOTE');

        $this->actingAs($admin)
            ->get(route('disputes.show', $dispute))
            ->assertOk()
            ->assertSee('CONFIDENTIAL_ADMIN_CHECK_NOTE');

        // Guest cannot resolve
        $this->actingAs($guest)
            ->post(route('disputes.resolve', $dispute), [
                'outcome_status' => Dispute::STATUS_RESOLVED_GUEST,
                'approved_amount' => 0,
                'resolution_summary' => 'Self-resolving should be forbidden.',
            ])
            ->assertForbidden();

        // Admin resolves and syncs linked deposit
        $this->actingAs($admin)
            ->post(route('disputes.resolve', $dispute), [
                'outcome_status' => Dispute::STATUS_RESOLVED_SPLIT,
                'approved_amount' => 1000,
                'resolution_summary' => 'Partial wear split approved after reviewing check-in photos and receipt.',
                'sync_deposit' => 1,
            ])
            ->assertRedirect();

        $this->assertSame(Dispute::STATUS_RESOLVED_SPLIT, $dispute->fresh()->status);
        $this->assertEquals(1000.00, (float) $dispute->fresh()->approved_amount);
        $this->assertSame(SecurityDeposit::STATUS_RESOLVED, $deposit->fresh()->status);
        $this->assertEquals(1000.00, (float) $deposit->fresh()->claimed_amount);
        $this->assertEquals(3000.00, (float) $deposit->fresh()->released_amount);

        // Admin can reopen if needed
        $this->actingAs($admin)
            ->post(route('disputes.reopen', $dispute), ['reason' => 'New timestamped photo received.'])
            ->assertRedirect();
        $this->assertSame(Dispute::STATUS_UNDER_MEDIATION, $dispute->fresh()->status);
    }
}
