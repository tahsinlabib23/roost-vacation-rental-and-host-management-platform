<?php

namespace Tests\Feature\Promotions;

use App\Models\Promotion;
use App\Models\PromotionRedemption;
use App\Models\Property;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PromotionDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromotionDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_is_repeatable_and_creates_the_complete_presentation_fixture(): void
    {
        $this->seed(PromotionDemoSeeder::class);
        $this->seed(PromotionDemoSeeder::class);

        $this->assertDatabaseCount('promotions', 5);
        $this->assertDatabaseCount('promotion_redemptions', 3);
        $this->assertSame(8, Property::query()->where('status', 'published')->count());
        $this->assertSame(7, User::query()->where('role', 'host')->count());
        $this->assertSame(1, User::query()->where('email', 'f6.host1@example.test')->count());
        $this->assertSame(1, Property::query()->where('title', 'Maya Garden Cottage')->count());
        $this->assertSame(1, Property::query()->where('title', 'Arif Coastal Villa')->count());
        $this->assertSame(1, Property::query()->where('title', 'Samira Tea Garden Retreat')->count());
        $this->assertSame(1, Property::query()->where('title', 'Imran Lakeview Apartment')->count());
        $this->assertSame(1, Property::query()->where('title', 'Nusrat Hill Cottage')->count());
        $this->assertSame(1, Property::query()->where('title', 'Farhan Heritage Home')->count());
        $this->assertSame(1, Promotion::query()->where('code', 'EARLYBIRD15')->count());
        $this->assertSame(1, Promotion::query()->where('code', 'WEEKLY10')->count());
        $this->assertSame(1, Promotion::query()->where('code', 'EXPIRED10')->count());
        $this->assertSame(1, Promotion::query()->where('code', 'PAUSED20')->count());

        $earlyBird = Promotion::query()->where('code', 'EARLYBIRD15')->sole();
        $seasonal = Promotion::query()
            ->where('application_method', Promotion::METHOD_AUTOMATIC)
            ->sole();

        $this->assertSame(Promotion::TYPE_EARLY_BIRD, $earlyBird->promotion_type);
        $this->assertSame(3, $earlyBird->minimum_nights);
        $this->assertSame(3, $earlyBird->redemptions()->count());
        $this->assertSame(Promotion::TYPE_SEASONAL, $seasonal->promotion_type);
        $this->assertSame('winter', $seasonal->season);
        $this->assertNull($seasonal->code);
        $this->assertSame(Promotion::STATUS_PAUSED, Promotion::query()->where('code', 'PAUSED20')->value('status'));
        $this->assertTrue(Promotion::query()->where('code', 'EXPIRED10')->sole()->ends_at->isPast());
        $this->assertSame(11100.0, (float) PromotionRedemption::query()->sum('discount_amount'));

        $guest = User::query()->where('email', 'f15.guest3@example.test')->sole();
        $this->verifyUserFixture($guest);
        $this->actingAs($guest)
            ->get(route('discount-preview.index'))
            ->assertOk()
            ->assertSee('Arif Coastal Villa')
            ->assertSee('Samira Tea Garden Retreat')
            ->assertSee('Imran Lakeview Apartment')
            ->assertSee('Nusrat Hill Cottage')
            ->assertSee('Farhan Heritage Home');
    }

    public function test_default_database_seeder_does_not_install_demo_promotions(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('promotions', 0);
        $this->assertDatabaseCount('promotion_redemptions', 0);
    }
}
