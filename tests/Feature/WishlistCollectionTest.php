<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use App\Models\WishlistCollection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WishlistCollectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_create_neighborhood_collection_save_properties_and_share(): void
    {
        $host = $this->verifiedUser([
            'name' => 'Wishlist Host',
            'email' => 'wishlist-host@example.test',
            'role' => 'host',
            'password' => Hash::make('Password123!'),
        ]);
        $guest = $this->verifiedUser([
            'name' => 'Wishlist Guest',
            'email' => 'wishlist-guest@example.test',
            'role' => 'guest',
            'password' => Hash::make('Password123!'),
        ]);
        $otherGuest = $this->verifiedUser([
            'name' => 'Other Guest',
            'email' => 'other-guest@example.test',
            'role' => 'guest',
            'password' => Hash::make('Password123!'),
        ]);

        $property = Property::create([
            'host_id' => $host->id,
            'title' => 'Dhanmondi Lake View',
            'location' => 'Dhanmondi, Dhaka',
            'nightly_rate' => 3800,
            'status' => 'published',
            'guest_capacity' => 3,
        ]);

        $this->actingAs($guest)
            ->post('/wishlists', [
                'name' => 'Dhanmondi Stays',
                'neighborhood' => 'Dhanmondi, Dhaka',
                'description' => 'Quiet apartments near the lake',
                'is_public' => '1',
            ])
            ->assertRedirect();

        $collection = WishlistCollection::where('user_id', $guest->id)->sole();
        $this->assertNotNull($collection->share_token);

        $this->actingAs($guest)
            ->post("/wishlists/{$collection->id}/items", [
                'property_id' => $property->id,
                'note' => 'Great balcony view',
                'priority' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('wishlist_items', [
            'wishlist_collection_id' => $collection->id,
            'property_id' => $property->id,
            'priority' => 1,
        ]);

        // Public share route works without login
        $this->get("/wishlists/shared/{$collection->share_token}")
            ->assertOk()
            ->assertSee('Dhanmondi Lake View');

        // Another user cannot modify the collection
        $this->actingAs($otherGuest)
            ->delete("/wishlists/{$collection->id}")
            ->assertForbidden();
    }

    public function test_quick_save_creates_neighborhood_collection_automatically(): void
    {
        $host = $this->verifiedUser([
            'name' => 'Host Two',
            'email' => 'host2@example.test',
            'role' => 'host',
            'password' => Hash::make('Password123!'),
        ]);
        $guest = $this->verifiedUser([
            'name' => 'Guest Two',
            'email' => 'guest2@example.test',
            'role' => 'guest',
            'password' => Hash::make('Password123!'),
        ]);
        $property = Property::create([
            'host_id' => $host->id,
            'title' => 'Sylhet Tea Cottage',
            'location' => 'Sylhet',
            'nightly_rate' => 4200,
            'status' => 'published',
            'guest_capacity' => 4,
        ]);

        $this->actingAs($guest)->post("/wishlists/quick-save/{$property->id}")->assertRedirect();
        $this->assertDatabaseHas('wishlist_collections', [
            'user_id' => $guest->id,
            'neighborhood' => 'Sylhet',
        ]);
    }
}
