<?php

namespace Tests\Feature\Promotions;

use App\Models\Promotion;
use App\Models\Property;
use App\Models\User;
use App\Services\MessagingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class PromotionSecurityAndRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_mutating_routes_require_web_csrf_context_and_authentication(): void
    {
        $host = $this->user('Security Host', 'host');
        $guest = $this->user('Security Guest', 'guest');
        $property = $this->property($host);

        foreach (['promotions.store', 'promotions.update', 'promotions.activate', 'promotions.pause', 'promotions.destroy', 'properties.bookings.store'] as $routeName) {
            $middleware = Route::getRoutes()->getByName($routeName)->gatherMiddleware();

            $this->assertContains('web', $middleware, "{$routeName} must use web middleware for CSRF protection.");
            $this->assertContains('auth', $middleware, "{$routeName} must require authentication.");
        }

        $this->actingAs($host)
            ->get(route('promotions.create'))
            ->assertOk()
            ->assertSee('name="_token"', false);

        $this->actingAs($guest)
            ->get(route('properties.show', $property))
            ->assertOk()
            ->assertSee('name="_token"', false);

        $this->app['auth']->guard()->logout();
        $this->post(route('promotions.store'))->assertRedirect(route('login'));
        $this->post(route('properties.bookings.store', $property))->assertRedirect(route('login'));
    }

    public function test_f6_guest_host_messaging_still_works_with_promotions_present(): void
    {
        $host = $this->user('Regression Host', 'host');
        $guest = $this->user('Regression Guest', 'guest');
        $property = $property = $this->property($host);
        Promotion::create([
            'host_id' => $host->id,
            'property_id' => $property->id,
            'name' => 'Regression promotion',
            'code' => 'REGRESSION10',
            'promotion_type' => Promotion::TYPE_GENERAL,
            'application_method' => Promotion::METHOD_CODE,
            'discount_type' => Promotion::DISCOUNT_PERCENTAGE,
            'discount_value' => 10,
            'minimum_nights' => 1,
            'minimum_subtotal' => 0,
            'status' => Promotion::STATUS_ACTIVE,
        ]);

        $message = app(MessagingService::class)->startConversation(
            $guest,
            $property,
            'Does this property accept the promotion?',
            (string) Str::uuid(),
        );

        $this->assertSame('Does this property accept the promotion?', $message->body);
        $this->assertSame($guest->id, $message->conversation->guest_id);
        $this->assertSame($host->id, $message->conversation->host_id);
        $this->assertDatabaseCount('conversations', 1);
        $this->assertDatabaseCount('messages', 1);
        $this->assertDatabaseCount('promotions', 1);
    }

    private function user(string $name, string $role): User
    {
        return $this->verifiedUser([
            'name' => $name,
            'email' => Str::slug($name).'-'.Str::uuid().'@example.test',
            'password' => 'Promotion-password-123',
            'role' => $role,
        ]);
    }

    private function property(User $host): Property
    {
        return Property::create([
            'host_id' => $host->id,
            'title' => 'Regression Cottage',
            'location' => 'Dhaka',
            'nightly_rate' => 5000,
            'status' => 'published',
            'guest_capacity' => 4,
        ]);
    }
}
