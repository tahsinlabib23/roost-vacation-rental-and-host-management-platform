<?php

namespace Tests\Feature;

use Database\Seeders\FiveFeaturesDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FiveFeaturesDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_populates_all_five_features_idempotently(): void
    {
        $this->seed(FiveFeaturesDemoSeeder::class);
        $this->seed(FiveFeaturesDemoSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'mahin@gmail.com', 'role' => 'host']);
        $this->assertDatabaseHas('users', ['email' => 'admin@roost.test', 'role' => 'admin']);
        $this->assertDatabaseHas('users', ['email' => 'guest@roost.test', 'role' => 'guest']);
        $this->assertDatabaseHas('users', ['email' => 'tawsiyatcm@gmail.com', 'role' => 'guest']);
        $this->assertDatabaseHas('users', ['email' => 'cohost@roost.test']);
        $this->assertDatabaseCount('properties', 3);
        $this->assertDatabaseCount('bookings', 3);
        $this->assertDatabaseCount('security_deposits', 2);
        $this->assertDatabaseCount('payout_batches', 1);
        $this->assertDatabaseCount('wishlist_collections', 2);
        $this->assertDatabaseCount('property_co_hosts', 2);
    }
}
