<?php

namespace Tests\Feature;

use App\Models\PayoutBatch;
use App\Models\Property;
use App\Models\PropertyCoHost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminOversightDashboardTest extends TestCase
{
    public function test_account_removal_preserves_identity_records_when_conversation_history_blocks_deletion(): void
    {
        $admin = $this->verifiedUser(['name' => 'Removal Admin', 'email' => 'removal-admin@example.test', 'role' => 'admin', 'password' => 'Password123!']);
        $guest = $this->verifiedUser(['name' => 'Protected Guest', 'email' => 'protected-guest@example.test', 'role' => 'guest', 'password' => 'Password123!']);
        $host = $this->verifiedUser(['name' => 'Protected Host', 'email' => 'protected-host@example.test', 'role' => 'host', 'password' => 'Password123!']);
        $property = Property::create(['host_id' => $host->id, 'title' => 'Protected Place', 'location' => 'Dhaka', 'nightly_rate' => 5000, 'guest_capacity' => 2, 'status' => 'published']);
        $conversation = new \App\Models\Conversation;
        $conversation->forceFill(['property_id' => $property->id, 'guest_id' => $guest->id, 'host_id' => $host->id])->save();
        $this->actingAs($admin)->delete("/admin/oversight/users/{$guest->id}")->assertSessionHasErrors('user');
        $this->assertDatabaseHas('users', ['id' => $guest->id]);
        $this->assertDatabaseHas('identity_verifications', ['user_id' => $guest->id, 'status' => 'approved']);
        $this->assertDatabaseHas('conversations', ['id' => $conversation->id]);
    }

    use RefreshDatabase;

    public function test_non_admin_cannot_access_oversight_dashboard(): void
    {
        $host = $this->verifiedUser([
            'name' => 'Regular Host',
            'email' => 'reg-host@example.test',
            'role' => 'host',
            'password' => Hash::make('Password123!'),
        ]);

        $this->actingAs($host)->get('/admin/oversight')->assertForbidden();
    }

    public function test_admin_can_moderate_property_suspend_user_and_approve_payout(): void
    {
        $admin = $this->verifiedUser([
            'name' => 'Platform Admin',
            'email' => 'platform-admin@example.test',
            'role' => 'admin',
            'password' => Hash::make('Password123!'),
        ]);
        $host = $this->verifiedUser([
            'name' => 'Target Host',
            'email' => 'target-host@example.test',
            'role' => 'host',
            'password' => Hash::make('Password123!'),
        ]);
        $property = Property::create([
            'host_id' => $host->id,
            'title' => 'Mirpur Studio',
            'location' => 'Mirpur, Dhaka',
            'nightly_rate' => 2500,
            'status' => 'published',
            'guest_capacity' => 2,
        ]);
        $batch = PayoutBatch::create([
            'host_id' => $host->id,
            'reference_code' => 'PO-TEST0001',
            'amount' => 3000,
            'status' => PayoutBatch::STATUS_PENDING,
            'requested_at' => now(),
        ]);

        $this->actingAs($admin)->get('/admin/oversight')->assertOk()->assertSee('Mirpur Studio');

        // Suspend property
        $this->actingAs($admin)
            ->patch("/admin/oversight/properties/{$property->id}/toggle", ['reason' => 'Policy review'])
            ->assertRedirect();
        $this->assertSame('suspended', $property->fresh()->status);

        // Approve payout
        $this->actingAs($admin)
            ->patch("/admin/oversight/payouts/{$batch->id}/paid")
            ->assertRedirect();
        $this->assertSame(PayoutBatch::STATUS_PAID, $batch->fresh()->status);

        // Suspend host account & verify login is blocked
        $this->actingAs($admin)
            ->patch("/admin/oversight/users/{$host->id}/toggle", ['reason' => 'Repeated violations'])
            ->assertRedirect();
        $this->assertTrue($host->fresh()->is_suspended);

        $this->post('/logout');

        $this->post('/login', [
            'email' => $host->email,
            'password' => 'Password123!',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseHas('moderation_actions', [
            'admin_id' => $admin->id,
            'target_type' => 'user',
            'target_id' => $host->id,
            'action' => 'suspend_user',
        ]);
    }

    public function test_admin_can_remove_cohost_assignment_and_users(): void
    {
        $admin = $this->verifiedUser([
            'name' => 'Platform Admin',
            'email' => 'admin-remove@example.test',
            'role' => 'admin',
            'password' => Hash::make('Password123!'),
        ]);
        $host = $this->verifiedUser([
            'name' => 'Host User',
            'email' => 'host-remove@example.test',
            'role' => 'host',
            'password' => Hash::make('Password123!'),
        ]);
        $guest = $this->verifiedUser([
            'name' => 'Guest User',
            'email' => 'guest-remove@example.test',
            'role' => 'guest',
            'password' => Hash::make('Password123!'),
        ]);
        $property = Property::create([
            'host_id' => $host->id,
            'title' => 'Dhanmondi Flat',
            'location' => 'Dhanmondi, Dhaka',
            'nightly_rate' => 3000,
            'status' => 'published',
            'guest_capacity' => 2,
        ]);
        $coHost = PropertyCoHost::create([
            'property_id' => $property->id,
            'owner_id' => $host->id,
            'co_host_id' => $guest->id,
            'invited_email' => $guest->email,
            'status' => PropertyCoHost::STATUS_ACTIVE,
            'can_view_earnings' => true,
        ]);

        // Suspending co-host revokes co-host permissions, but user can still sign in as normal Guest
        $this->actingAs($admin)
            ->patch("/admin/oversight/co-hosts/{$coHost->id}/toggle")
            ->assertRedirect();
        $this->assertSame(PropertyCoHost::STATUS_SUSPENDED, $coHost->fresh()->status);

        $this->actingAs($guest)->get('/dashboard')->assertOk()->assertSee('Guest account');
        $this->actingAs($guest)->get('/earnings')->assertForbidden();

        // Removing co-host assignment leaves the Guest user intact
        $this->actingAs($admin)
            ->delete("/admin/oversight/co-hosts/{$coHost->id}")
            ->assertRedirect();
        $this->assertDatabaseMissing('property_co_hosts', ['id' => $coHost->id]);
        $this->assertDatabaseHas('users', ['id' => $guest->id, 'is_suspended' => false]);

        $this->actingAs($admin)
            ->delete("/admin/oversight/users/{$guest->id}")
            ->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $guest->id]);

        $this->actingAs($admin)
            ->delete("/admin/oversight/users/{$host->id}")
            ->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $host->id]);

        // Admin cannot remove themselves
        $this->actingAs($admin)
            ->delete("/admin/oversight/users/{$admin->id}")
            ->assertSessionHasErrors('user');
    }

    public function test_admin_can_undo_user_suspension_from_moderation_log(): void
    {
        $admin = $this->verifiedUser([
            'name' => 'Undo Admin',
            'email' => 'undo-admin@example.test',
            'role' => 'admin',
            'password' => Hash::make('Password123!'),
        ]);
        $guest = $this->verifiedUser([
            'name' => 'Undo Guest',
            'email' => 'undo-guest@example.test',
            'role' => 'guest',
            'password' => Hash::make('Password123!'),
        ]);

        $this->actingAs($admin)
            ->patch("/admin/oversight/users/{$guest->id}/toggle", ['reason' => 'Mistaken suspension'])
            ->assertRedirect();
        $this->assertTrue($guest->fresh()->is_suspended);

        $logEntry = \App\Models\ModerationAction::where('target_id', $guest->id)
            ->where('action', 'suspend_user')
            ->sole();

        $this->actingAs($admin)
            ->post("/admin/oversight/logs/{$logEntry->id}/undo")
            ->assertRedirect();

        $this->assertFalse($guest->fresh()->is_suspended);
        $this->assertDatabaseHas('moderation_actions', [
            'target_id' => $guest->id,
            'action' => 'reinstate_user',
        ]);
    }
}
