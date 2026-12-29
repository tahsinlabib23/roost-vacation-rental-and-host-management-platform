<?php

namespace Tests\Feature\Bookings;

use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MyStaysTest extends TestCase
{
    use BuildsBookingFixtures;
    use RefreshDatabase;

    public function test_categories_and_search_preserve_guest_ownership(): void
    {
        $guest = $this->user('guest');
        $other = $this->user('guest', 'Other');
        $host = $this->user('host', 'River');
        $place = $this->property($host, ['title' => 'River Cottage']);
        $this->booking($guest, $place, ['status' => 'confirmed']);
        $this->booking($guest, $place, ['status' => 'cancelled']);
        $secret = $this->property($host, ['title' => 'Other Guest Secret']);
        $this->booking($other, $secret, ['status' => 'confirmed']);

        $this->actingAs($guest)->get(route('bookings.index', ['q' => 'river-host@example.test']))
            ->assertOk()->assertSee('River Cottage')->assertDontSee('Other Guest Secret')
            ->assertViewHas('bookings', fn ($rows) => $rows->count() === 1 && $rows->first()->status === 'confirmed');
        $this->get(route('bookings.index', ['section' => 'past', 'q' => 'River Cottage']))
            ->assertOk()->assertSee('River Cottage')
            ->assertViewHas('bookings', fn ($rows) => $rows->count() === 1 && $rows->first()->status === 'cancelled');
        $this->get(route('bookings.index', ['section' => 'past', 'q' => 'NO-SUCH-PLACE']))
            ->assertOk()->assertSee('No matching stays')->assertDontSee('River Cottage');
    }

    public function test_all_history_is_available_without_pagination_and_wildcards_are_literal(): void
    {
        $guest = $this->user('guest');
        $place = $this->property($this->user('host'), ['title' => 'Garden Cottage']);
        for ($i = 0; $i < 12; $i++) {
            $this->booking($guest, $place, ['status' => 'cancelled']);
        }
        $this->booking($guest, $place, [
            'status' => 'confirmed', 'check_in' => today()->subDays(8), 'check_out' => today()->subDays(5),
        ]);
        $this->actingAs($guest)->get(route('bookings.index', ['section' => 'past', 'page' => 2]))
            ->assertOk()->assertViewHas('bookings', fn ($rows) => $rows->count() === 13)
            ->assertDontSee('Page 1 of')->assertSee('id="stays-past"', false);
        $this->get(route('bookings.index', ['section' => 'past', 'q' => '%']))
            ->assertOk()->assertViewHas('bookings', fn ($rows) => $rows->isEmpty());
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $this->actingAs($this->user('guest'))->get(route('bookings.index', ['section' => 'unknown']))
            ->assertSessionHasErrors('section');
        $this->get(route('bookings.index', ['q' => str_repeat('x', 151)]))->assertSessionHasErrors('q');
    }

    private function booking($guest, $place, array $attributes): Booking
    {
        return Booking::create([
            'guest_id' => $guest->id, 'property_id' => $place->id,
            ...$this->stay(), 'subtotal' => 15000, 'discount_amount' => 0, 'total_amount' => 15000,
            ...$attributes,
        ]);
    }
}
