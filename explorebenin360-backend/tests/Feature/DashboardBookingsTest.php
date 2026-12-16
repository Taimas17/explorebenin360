<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Offering;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardBookingsTest extends TestCase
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

    public function test_provider_totals_cover_all_matching_pages_per_currency(): void
    {
        $this->book(2);
        $this->book(5);
        $this->book(8, 'USD');
        $this->book(11, 'XOF', 'cancelled');
        $this->actingAs($this->provider)->getJson('/api/v1/provider/bookings?per_page=1&page=2&status=confirmed')
            ->assertOk()->assertJsonCount(1, 'data.data')->assertJsonPath('data.total', 3)
            ->assertJsonCount(2, 'totals')->assertJsonPath('totals.1.currency', 'XOF')
            ->assertJsonPath('totals.1.confirmed', 2)->assertJsonPath('totals.1.gross', 2000)
            ->assertJsonPath('totals.1.commission', 240);
    }

    public function test_period_and_inclusive_overlap_filters(): void
    {
        $this->book(-7);
        $current = $this->book(-2);
        $this->book(3);
        $day = today()->toDateString();
        $this->actingAs($this->buyer)->getJson('/api/v1/bookings?period=past')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/bookings?period=upcoming')->assertJsonPath('meta.total', 2);
        $this->getJson("/api/v1/bookings?from=$day&to=$day")->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $current->id);
        $this->getJson('/api/v1/bookings?from=2030-01-02&to=2030-01-01')->assertUnprocessable();
        $this->actingAs(User::factory()->create())->getJson('/api/v1/bookings')->assertJsonPath('meta.total', 0);
    }

    public function test_admin_search_includes_older_bookings(): void
    {
        $first = $this->book(1);
        $this->book(4);
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin)->getJson('/api/v1/admin/bookings?q=Bohicon&per_page=1&page=2')
            ->assertOk()->assertJsonPath('data.data.0.id', $first->id);
        $this->getJson('/api/v1/admin/bookings?q=Voyageur')->assertJsonPath('data.total', 2);
        $this->getJson('/api/v1/admin/bookings?q=Inconnu')->assertJsonPath('data.total', 0);
    }
}
