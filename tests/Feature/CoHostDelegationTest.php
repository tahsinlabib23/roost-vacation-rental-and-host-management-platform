<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\PropertyCoHost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CoHostDelegationTest extends TestCase
{
    use RefreshDatabase;

    public function test_host_can_invite_co_host_and_delegate_listing_and_earnings_permissions(): void
    {
        $owner = $this->verifiedUser([
            'name' => 'Primary Host',
            'email' => 'owner@example.test',
            'role' => 'host',
            'password' => Hash::make('Password123!'),
        ]);
        $coHostUser = $this->verifiedUser([
            'name' => 'Co-Host Helper',
            'email' => 'helper@example.test',
            'role' => 'guest',
            'password' => Hash::make('Password123!'),
        ]);
        $property = Property::create([
            'host_id' => $owner->id,
            'title' => 'Uttara Residence',
            'location' => 'Uttara, Dhaka',
            'nightly_rate' => 3500,
            'status' => 'draft',
            'guest_capacity' => 2,
        ]);

        // Before delegation, helper cannot edit property or view earnings
        $this->actingAs($coHostUser)->get("/properties/{$property->id}/edit")->assertForbidden();
        $this->actingAs($coHostUser)->get('/earnings')->assertForbidden();

        // Owner invites helper
        $this->actingAs($owner)
            ->post('/co-hosts/invite', [
                'property_id' => $property->id,
                'invited_email' => 'helper@example.test',
                'can_manage_listing' => '1',
                'can_view_earnings' => '1',
            ])
            ->assertRedirect('/co-hosts');

        $assignment = PropertyCoHost::where('property_id', $property->id)->sole();
        $this->assertSame(PropertyCoHost::STATUS_PENDING, $assignment->status);

        // Helper accepts invitation
        $this->actingAs($coHostUser)
            ->post("/co-hosts/{$assignment->id}/accept")
            ->assertRedirect('/co-hosts');

        $this->assertSame(PropertyCoHost::STATUS_ACTIVE, $assignment->fresh()->status);
        $this->assertTrue($coHostUser->fresh()->hasPropertyPermission($property, 'can_manage_listing'));

        // Helper can now access delegated earnings and edit page
        $this->actingAs($coHostUser)->get('/earnings')->assertOk();
        $this->actingAs($coHostUser)->get("/properties/{$property->id}/edit")->assertOk();

        // Owner revokes access
        $this->actingAs($owner)->delete("/co-hosts/{$assignment->id}")->assertRedirect('/co-hosts');
        $this->assertSame(PropertyCoHost::STATUS_REVOKED, $assignment->fresh()->status);
        $this->actingAs($coHostUser)->get('/earnings')->assertForbidden();
    }
}
