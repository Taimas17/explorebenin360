<?php

namespace Tests\Feature;

use App\Mail\BookingConfirmed;
use App\Models\Booking;
use App\Models\Offering;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BookingLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;
    private User $provider;
    private Offering $offer;

    protected function setUp(): void
    {
        parent::setUp();
        config(['payments.paystack.secret_key' => 'sk_test_fake', 'payments.commission_percent' => 12]);
        $this->buyer = User::factory()->create();
        $this->provider = User::factory()->create(['provider_status' => 'approved']);
        $this->offer = Offering::forceCreate([
            'provider_id' => $this->provider->id, 'type' => 'experience', 'title' => 'Test',
            'slug' => 'test', 'price' => 2500, 'currency' => 'XOF', 'capacity' => 3, 'status' => 'published',
        ]);
        Http::preventStrayRequests();
        Http::fake(['*/transaction/initialize' => Http::response([
            'data' => ['authorization_url' => 'https://checkout.paystack.co/test'],
        ])]);
        Mail::fake();
    }

    private function checkout(User $user, int $start = 1, int $end = 1, int $guests = 1)
    {
        return $this->actingAs($user)->postJson('/api/v1/checkout/session', [
            'offering_id' => $this->offer->id, 'guests' => $guests,
            'start_date' => today()->addDays($start)->toDateString(),
            'end_date' => today()->addDays($end)->toDateString(),
        ]);
    }

    private function event(string $reference, array $overrides = [], string $event = 'charge.success')
    {
        $payload = ['event' => $event, 'data' => $overrides + [
            'reference' => $reference, 'transaction_reference' => $reference,
            'amount' => 250000, 'currency' => 'XOF', 'status' => 'success',
        ]];
        return $this->postJson('/api/v1/payments/paystack/webhook', $payload, [
            'x-paystack-signature' => hash_hmac('sha512', json_encode($payload), 'sk_test_fake'),
        ]);
    }

    public function test_overlap_uses_daily_capacity_and_rejects_duplicates(): void
    {
        $other = User::factory()->create();
        $this->checkout($this->buyer, 1, 1, 2)->assertCreated();
        $this->checkout($this->buyer, 1, 1, 1)->assertConflict();
        $this->checkout($this->buyer, 3, 3, 2)->assertCreated();
        $this->checkout($other, 1, 3)->assertCreated();
        $this->checkout($other, 2, 3)->assertConflict();
        $this->checkout($other, 2, 2, 4)->assertUnprocessable();
        Http::assertSentCount(3);
        $this->assertDatabaseCount('bookings', 3);
    }

    public function test_provider_blocks_are_inclusive_and_cannot_overwrite_a_booking(): void
    {
        $path = '/api/v1/provider/offerings/'.$this->offer->id.'/availability';
        $block = ['availability' => ['blocks' => [today()->addDays(2)->toDateString()]]];
        $this->actingAs($this->buyer)->patchJson($path, $block)->assertForbidden();
        $this->actingAs($this->provider)->patchJson($path, $block)->assertOk();
        $this->checkout($this->buyer, 1, 3)->assertConflict();
        $this->actingAs($this->provider)->patchJson($path, ['availability' => ['blocks' => []]])->assertOk();
        $this->checkout($this->buyer, 1, 3)->assertCreated();
        $this->actingAs($this->provider)->patchJson($path, $block)->assertConflict();
    }

    public function test_unpaid_hold_expires_and_late_charge_does_not_reopen_it(): void
    {
        $first = $this->checkout($this->buyer, 1, 1, 3)->assertCreated()->json();
        $this->travel(31)->minutes();
        $this->checkout($this->buyer)->assertCreated();
        $this->event($first['reference'], ['amount' => 750000])->assertOk();
        $this->assertDatabaseHas('bookings', ['id' => $first['booking_id'], 'status' => 'cancelled', 'payment_status' => 'late_payment']);
        Mail::assertNotQueued(BookingConfirmed::class);
    }

    public function test_wrong_amount_or_currency_cannot_confirm_payment(): void
    {
        $ref = $this->checkout($this->buyer)->assertCreated()->json('reference');
        $this->event($ref, ['currency' => 'USD'])->assertUnprocessable();
        $this->event($ref, ['amount' => 1])->assertUnprocessable();
        $this->event($ref, ['status' => 'pending'])->assertUnprocessable();
        $this->assertDatabaseHas('bookings', ['payment_ref' => $ref, 'status' => 'pending']);
        Mail::assertNotQueued(BookingConfirmed::class);
    }

    public function test_owner_can_cancel_and_release_inventory(): void
    {
        $id = $this->checkout($this->buyer)->assertCreated()->json('booking_id');
        $url = "/api/v1/bookings/$id/cancel";
        $this->actingAs(User::factory()->create())->postJson($url)->assertForbidden();
        $this->actingAs($this->buyer)->postJson($url)->assertOk();
        $this->checkout($this->buyer)->assertCreated();
    }

    public function test_receipt_commission_and_refund_lifecycle(): void
    {
        Http::fake(['*/refund' => Http::response(['status' => true])]);
        $session = $this->checkout($this->buyer)->assertCreated()->json();
        $id = $session['booking_id'];
        $ref = $session['reference'];
        $receipt = "/api/v1/bookings/$id/receipt";
        $this->getJson($receipt)->assertConflict();
        config(['payments.commission_percent' => 25]);
        $this->event($ref)->assertOk();
        Mail::assertQueued(BookingConfirmed::class, 1);
        $this->assertEquals(300, Booking::findOrFail($id)->commission_amount);
        $this->assertStringStartsWith('%PDF-', $this->get($receipt)->assertOk()->getContent());
        $this->actingAs(User::factory()->create())->getJson($receipt)->assertForbidden();
        $url = "/api/v1/admin/bookings/$id";
        $this->patchJson($url, ['status' => 'refunded'])->assertForbidden();
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin)->patchJson($url, ['status' => 'refunded'])->assertStatus(202);
        $this->patchJson($url, ['status' => 'refunded'])->assertConflict();
        $this->assertDatabaseHas('bookings', ['id' => $id, 'payment_status' => 'refund_pending', 'status' => 'confirmed']);
        $this->event($ref, [], 'refund.processed')->assertOk();
        $this->event($ref, [], 'refund.processed')->assertJson(['message' => 'Already handled']);
        $this->assertDatabaseHas('bookings', ['id' => $id, 'status' => 'refunded', 'commission_amount' => 0]);
        Http::assertSentCount(2);
    }

    public function test_missing_payment_key_and_invalid_signature_never_confirm_a_booking(): void
    {
        $ref = $this->checkout($this->buyer)->assertCreated()->json('reference');
        $this->postJson('/api/v1/payments/paystack/webhook', ['event' => 'charge.success'],
            ['x-paystack-signature' => 'invalid'])->assertStatus(400);
        config(['payments.paystack.secret_key' => '']);
        $this->event($ref)->assertStatus(400);
        $this->checkout($this->buyer, 2, 2)->assertStatus(503);
        $this->assertDatabaseHas('bookings', ['payment_ref' => $ref, 'status' => 'pending']);
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_failed_refund_is_held_for_review_without_double_submission(): void
    {
        Http::fake(['*/refund' => Http::response(['status' => false], 503)]);
        $session = $this->checkout($this->buyer)->assertCreated()->json();
        $this->event($session['reference'])->assertOk();
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $url = '/api/v1/admin/bookings/'.$session['booking_id'];
        $this->actingAs($admin)->patchJson($url, ['status' => 'refunded'])->assertStatus(502);
        $this->patchJson($url, ['status' => 'refunded'])->assertConflict();
        $this->assertDatabaseHas('bookings', ['payment_status' => 'refund_review', 'status' => 'confirmed']);
        Http::assertSentCount(2);
    }

    public function test_suspended_accounts_cannot_book(): void
    {
        $this->buyer->forceFill(['account_status' => 'suspended'])->save();
        $this->checkout($this->buyer)->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_cross_day_price_and_commission_are_computed_server_side(): void
    {
        $session = $this->checkout($this->buyer, 1, 3, 2)->assertCreated()->json();
        Http::assertSent(fn ($request) => $request['amount'] === 1500000 && $request['currency'] === 'XOF');
        $this->event($session['reference'], ['amount' => 1500000])->assertOk();
        $this->assertDatabaseHas('bookings', ['amount' => 15000, 'commission_amount' => 1800]);
        $this->actingAs($this->provider)->getJson('/api/v1/provider/analytics')
            ->assertOk()->assertJsonPath('data.net_earnings', 13200);
    }
}
