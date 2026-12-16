<?php

namespace Tests\Feature;

use App\Models\Offering;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class AuthBookingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_happy_path_checkout_and_webhook_confirms_booking(): void
    {
        Config::set('payments.paystack.secret_key', 'test_secret');
        $this->artisan('migrate');
        $this->seed();

        $user = User::factory()->create(['email' => 'buyer@example.com']);
        $user->assignRole('traveler');
        $offering = Offering::first();

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()->assertCookie('eb360_token');
        $token = $login->getCookie('eb360_token', false)->getValue();
        \Illuminate\Support\Facades\Http::fake([
            '*/transaction/initialize' => \Illuminate\Support\Facades\Http::response([
                'data' => ['authorization_url' => 'https://checkout.paystack.co/test'],
            ]),
        ]);

        $session = $this->withCredentials()->withUnencryptedCookie('eb360_token', $token)
            ->postJson('/api/v1/checkout/session', [
                'offering_id' => $offering->id,
                'start_date' => now()->addDays(70)->toDateString(),
                'guests' => 2,
            ])->assertStatus(201)->json();

        $reference = $session['reference'];

        $payload = json_encode([
            'event' => 'charge.success',
            'data' => ['reference' => $reference, 'amount' => (int) round($offering->price * 200), 'currency' => 'XOF', 'status' => 'success'],
        ]);
        $signature = hash_hmac('sha512', $payload, 'test_secret');
        $this->withHeader('x-paystack-signature', $signature)
            ->postJson('/api/v1/payments/paystack/webhook', json_decode($payload, true))
            ->assertStatus(200);
        $this->assertDatabaseHas('bookings', [
            'payment_ref' => $reference, 'status' => 'confirmed', 'user_id' => $user->id,
        ]);
    }
}
