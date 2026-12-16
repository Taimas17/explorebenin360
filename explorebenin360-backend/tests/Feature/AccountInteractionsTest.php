<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Offering;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccountInteractionsTest extends TestCase
{
    use RefreshDatabase;

    private User $provider;
    private User $buyer;
    private Offering $offer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->provider = User::factory()->create(['provider_status' => 'approved']);
        $this->provider->assignRole(Role::findOrCreate('provider', 'web'));
        $this->buyer = User::factory()->create(['name' => 'Test Voyageur']);
        $this->offer = Offering::forceCreate([
            'provider_id' => $this->provider->id, 'title' => 'Voyage Bohicon',
            'slug' => 'bohicon', 'type' => 'experience', 'price' => 1000,
        ]);
    }

    private function book(int $start, string $currency = 'XOF', string $status = 'confirmed'): Booking
    {
        return Booking::forceCreate([
            'offering_id' => $this->offer->id, 'user_id' => $this->buyer->id, 'amount' => 1000,
            'start_date' => today()->addDays($start), 'end_date' => today()->addDays($start + 2),
            'currency' => $currency, 'status' => $status, 'commission_amount' => 120,
        ]);
    }

    public function test_booking_discussion_is_private_and_unread_count_clears(): void
    {
        $booking = $this->book(3);
        $url = '/api/v1/messages/threads';
        $payload = ['subject' => 'Départ', 'initial_message' => 'À quelle heure ?', 'provider_id' => $this->provider->id, 'booking_id' => $booking->id];
        $other = User::factory()->create();
        $this->actingAs($other)->postJson($url, $payload)->assertUnprocessable();
        $this->actingAs($this->buyer)->postJson($url, array_replace($payload, [
            'provider_id' => User::factory()->create(['provider_status' => 'approved'])->id,
        ]))->assertUnprocessable();
        $id = $this->postJson($url, $payload)->assertCreated()->assertJsonMissingPath('data.provider.email')->json('data.id');
        $this->actingAs($other)->getJson("$url/$id")->assertForbidden();
        $this->postJson("$url/$id", ['body' => 'Salut'])->assertForbidden();
        $this->actingAs($this->provider)->getJson($url)->assertJsonPath('data.0.unread_count', 1);
        $this->getJson("$url/$id")->assertOk()->assertJsonMissingPath('data.participants.traveler.email')
            ->assertJsonPath('data.booking.id', $booking->id);
        $this->getJson($url)->assertJsonPath('data.0.unread_count', 0);
        $this->postJson("$url/$id", ['body' => 'À 10 h'])->assertCreated();
        $this->actingAs($this->buyer)->getJson($url)->assertJsonPath('data.0.last_message_preview', 'À 10 h');
    }

    public function test_favorite_cards_are_published_and_owned_by_the_requester(): void
    {
        $place = \App\Models\Place::factory()->create(['status' => 'published']);
        $url = '/api/v1/favorites';
        $this->actingAs($this->buyer)->postJson($url, ['type' => 'destination', 'id' => $place->id])->assertSuccessful();
        $this->getJson($url.'?include=items')->assertOk()->assertJsonPath('items.places.0.slug', $place->slug);
        $this->actingAs($this->provider)->getJson($url.'?include=items')->assertJsonCount(0, 'items.places');
        $place->update(['status' => 'draft']);
        $this->actingAs($this->buyer)->getJson($url.'?include=items')->assertJsonCount(0, 'items.places');
    }
}
