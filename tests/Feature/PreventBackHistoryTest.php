<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreventBackHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_in_pages_are_not_cached_and_are_closed_after_logout(): void
    {
        $user = User::query()->create([
            'name' => 'Cache Guest', 'email' => 'cache-guest@example.test', 'role' => 'guest', 'password' => 'Cache-password-123',
        ]);

        // The verified-account middleware sets "private, no-store"; ours keeps it and adds the legacy headers.
        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Pragma', 'no-cache')
            ->assertHeader('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT')
            ->assertSee("if (event.persisted) window.location.reload();", false);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('bookings.index'))->assertRedirect(route('login'));
    }
}
