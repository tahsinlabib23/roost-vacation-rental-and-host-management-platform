<?php

namespace Tests\Feature\Messaging;

use App\Models\Conversation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MessagingSearchTest extends TestCase
{
    use BuildsMessagingFixtures, RefreshDatabase;

    public function test_full_email_is_required_normalized_and_scoped_to_published_host_properties(): void
    {
        $guest = $this->user('Email Search Guest', 'guest');
        $maya = $this->user('Maya Duplicate', 'host');
        $otherMaya = $this->user('Maya Duplicate', 'host');
        $expected = $this->property($maya, 'Garden House');
        $this->property($maya, 'City Loft');
        $this->property($maya, 'Unpublished House', 'draft');
        $this->property($otherMaya, 'Garden House');
        $this->property($guest, 'Invalid owner');

        foreach (['', 'Maya Duplicate', 'maya', 'host@'] as $email) {
            $this->actingAs($guest)->getJson(route('messages.search', ['host_email' => $email]))
                ->assertUnprocessable()->assertJsonValidationErrors('host_email');
        }
        $response = $this->getJson(route('messages.search', ['host_email' => '  '.strtoupper($maya->email).'  ']))
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.host.email', $maya->email)
            ->assertDontSee('Unpublished House')->assertDontSee($otherMaya->email);
        $response->assertJsonPath('data.0.property_id', $expected->id)->assertJsonMissingPath('data.0.property');
        $this->getJson(route('messages.search', ['host_email' => $guest->email]))->assertOk()->assertJsonCount(0, 'data');
        $this->getJson(route('messages.search', ['host_email' => 'absent@example.test']))->assertOk()->assertJsonCount(0, 'data');
        $this->getJson(route('messages.search', ['host_email' => '%@example.test']))->assertOk()->assertJsonCount(0, 'data');
        $this->getJson(route('messages.search', ['host_name' => $maya->name, 'property_name' => $expected->title]))
            ->assertUnprocessable()->assertJsonValidationErrors('host_email');
    }

    public function test_email_lookup_uses_equality_and_returns_one_host_regardless_of_property_count(): void
    {
        $guest = $this->user('Paging Guest', 'guest');
        $host = $this->user('Paging Host', 'host');
        $host->update(['email' => 'host_100@example.test']);
        $other = $this->user('Other Host', 'host');
        $other->update(['email' => 'hostA100@example.test']);
        $this->property($other, 'Do not match wildcard');
        foreach (range(1, 21) as $number) {
            $this->property($host, sprintf('Place %02d', $number));
        }
        $response = $this->actingAs($guest)->getJson(route('messages.search', ['host_email' => $host->email]))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 1);
        $this->assertNull($response->json('links.next'));
        $this->getJson(route('messages.search', ['host_email' => 'host@example.test']))->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_hosts_cannot_search_and_guests_no_longer_see_name_or_property_fields(): void
    {
        $host = $this->user('Denied Host', 'host');
        $this->actingAs($host)->getJson(route('messages.search', ['host_email' => $host->email]))->assertForbidden();
        $guest = $this->user('Form Guest', 'guest');
        $this->actingAs($guest)->get(route('messages.index'))->assertOk()
            ->assertSee('name="host_email"', false)->assertDontSee('name="host_name"', false)
            ->assertDontSee('name="property_name"', false);
    }

    public function test_all_properties_reuse_the_existing_host_conversation_and_sending_still_works(): void
    {
        $guest = $this->user('Returning Guest', 'guest');
        $host = $this->user('Returning Host', 'host');
        $first = $this->property($host, 'Original Place');
        $other = $this->property($host, 'Different Place');
        $conversation = $this->conversation($first, $guest, $host);
        $parameters = ['host_email' => $host->email];
        $this->actingAs($guest)->getJson(route('messages.search', $parameters))->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.existing_conversation_url', route('messages.show', $conversation));
        $this->get(route('messages.search', $parameters))->assertOk()
            ->assertSee('Continue conversation')->assertDontSee('Start conversation')
            ->assertDontSee('Original Place')->assertDontSee('Different Place');
        $this->postJson(route('messages.conversations.store'), [
            'property_id' => $other->id, 'body' => 'Does the ground-floor room have a desk?',
            'client_message_id' => (string) Str::uuid(),
        ])->assertCreated();
        $this->assertSame(1, Conversation::count());
        $this->actingAs($host)->get(route('messages.show', $conversation))->assertOk()
            ->assertSee('Does the ground-floor room have a desk?');
    }

    public function test_one_host_card_can_start_a_chat_without_selecting_a_property(): void
    {
        $guest = $this->user('First Contact Guest', 'guest');
        $host = $this->user('First Contact Host', 'host');
        $first = $this->property($host, 'Hidden context cottage');
        $this->property($host, 'Another hidden context');
        $parameters = ['host_email' => $host->email];
        $result = $this->actingAs($guest)->getJson(route('messages.search', $parameters))
            ->assertOk()->assertJsonCount(1, 'data');
        $this->get(route('messages.search', $parameters))->assertOk()
            ->assertSee($host->name)->assertSee($host->email)->assertSee('Start conversation')
            ->assertDontSee($first->title)->assertDontSee('Another hidden context');
        $this->assertSame(0, Conversation::count());
        $this->postJson(route('messages.conversations.store'), [
            'property_id' => $result->json('data.0.property_id'),
            'body' => 'Could we leave our bags before check-in?',
            'client_message_id' => (string) Str::uuid(),
        ])->assertCreated();
        $conversation = Conversation::sole();
        $this->get(route('messages.search', $parameters))->assertOk()
            ->assertSee('Continue conversation')->assertDontSee('Start conversation');
        $this->assertSame($host->id, $conversation->host_id);
        $this->actingAs($host)->get(route('messages.show', $conversation))->assertOk()
            ->assertSee('Could we leave our bags before check-in?');
    }

    public function test_property_page_shows_correct_host_email_and_links_to_email_lookup(): void
    {
        $guest = $this->user('Property Guest', 'guest');
        $host = $this->user('Property Host', 'host');
        $property = $this->property($host, 'Contact Cottage');
        $this->actingAs($guest)->get(route('properties.show', $property))->assertOk()
            ->assertSee($host->email)->assertSee('Message host')
            ->assertSee(route('messages.search', ['host_email' => $host->email]), false)
            ->assertSee('name="coupon_code"', false)->assertSee('Read host reviews')->assertSee('Cancellation policy');
    }
}
