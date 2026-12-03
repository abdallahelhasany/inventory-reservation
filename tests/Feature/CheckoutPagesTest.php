<?php

namespace Tests\Feature;

use App\Inventory\ReserveStock;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\InventoryFixtures;
use Tests\TestCase;

class CheckoutPagesTest extends TestCase
{
    use InventoryFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeSecond();
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        foreach (['/', '/checkout', '/events'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_login_works_fails_and_throttles(): void
    {
        User::factory()->create(['email' => 'a@inventory.test']);

        $this->post('/login', ['email' => 'a@inventory.test', 'password' => 'nope'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'a@inventory.test', 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticated();
        auth()->logout();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'b@inventory.test', 'password' => 'x']);
        }
        $this->post('/login', ['email' => 'b@inventory.test', 'password' => 'x'])
            ->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many sign-in attempts', session('errors')->first('email'));
    }

    public function test_stock_list_shows_on_hand_reserved_and_available(): void
    {
        $level = $this->stock(10, 'KB-1');
        app(ReserveStock::class)->handle($level, 4);

        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertOk()
            ->assertSee('KB-1')
            ->assertSeeInOrder(['10', '4', '6']);
    }

    public function test_starting_a_checkout_creates_a_hold_and_shows_the_countdown(): void
    {
        $level = $this->stock(5, 'KB-1', 'CAI');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/checkout', [
            'sku' => 'KB-1', 'location' => 'CAI', 'quantity' => 2, 'ttl_seconds' => 120,
        ]);

        $reservation = Reservation::query()->firstOrFail();
        $response->assertRedirect(route('reservations.show', $reservation));
        $this->assertSame($user->id, $reservation->user_id);
        $this->assertSame(3, $level->refresh()->available);

        $this->actingAs($user)->get(route('reservations.show', $reservation))
            ->assertOk()->assertSee('02:00')->assertSee('Place order');
    }

    public function test_overselling_through_the_form_says_how_many_are_left(): void
    {
        $this->stock(2, 'KB-1', 'CAI');

        $this->actingAs(User::factory()->create())
            ->from('/checkout')
            ->post('/checkout', ['sku' => 'KB-1', 'location' => 'CAI', 'quantity' => 5])
            ->assertRedirect('/checkout')
            ->assertSessionHasErrors(['quantity' => 'Only 2 left']);

        $this->assertSame(0, Reservation::query()->count());
    }

    public function test_checkout_input_is_validated(): void
    {
        $this->stock(5, 'KB-1', 'CAI');
        $this->stock(5, 'OTHER', 'ALX');
        $user = User::factory()->create();

        $this->actingAs($user)->post('/checkout', ['sku' => 'NOPE', 'location' => 'CAI', 'quantity' => 1])->assertSessionHasErrors('sku');
        $this->actingAs($user)->post('/checkout', ['sku' => 'KB-1', 'location' => 'XXX', 'quantity' => 1])->assertSessionHasErrors('location');
        $this->actingAs($user)->post('/checkout', ['sku' => 'KB-1', 'location' => 'CAI', 'quantity' => 0])->assertSessionHasErrors('quantity');
        $this->actingAs($user)->post('/checkout', ['sku' => 'KB-1', 'location' => 'CAI', 'quantity' => 999])->assertSessionHasErrors('quantity');
        $this->actingAs($user)->post('/checkout', ['sku' => 'KB-1', 'location' => 'CAI', 'quantity' => 1, 'ttl_seconds' => 1])->assertSessionHasErrors('ttl_seconds');
        $this->actingAs($user)->post('/checkout', ['sku' => 'KB-1', 'location' => 'ALX', 'quantity' => 1])
            ->assertSessionHasErrors(['location' => 'This SKU is not stocked at that location.']);

        $this->assertSame(0, Reservation::query()->count());
    }

    public function test_placing_the_order_and_abandoning_the_cart_from_the_page(): void
    {
        $level = $this->stock(5);
        $user = User::factory()->create();
        $order = app(ReserveStock::class)->handle($level, 2, $user);
        $abandon = app(ReserveStock::class)->handle($level, 1, $user);

        $this->actingAs($user)->post(route('reservations.commit', $order))->assertSessionHas('status');
        $this->actingAs($user)->post(route('reservations.release', $abandon))->assertSessionHas('status');

        $level->refresh();
        $this->assertSame(3, $level->on_hand);
        $this->assertSame(0, $level->reserved);

        $this->actingAs($user)->post(route('reservations.commit', $order))->assertSessionHasErrors('reservation');
    }

    public function test_the_live_status_endpoint_flips_to_expired_when_the_window_ends(): void
    {
        $level = $this->stock(3);
        $user = User::factory()->create();
        $reservation = app(ReserveStock::class)->handle($level, 3, $user, null, 30);

        $this->actingAs($user)->getJson(route('reservations.status', $reservation))
            ->assertOk()->assertJson(['status' => 'active', 'remaining_seconds' => 30, 'available' => 0]);

        $this->travel(31)->seconds();

        $this->actingAs($user)->getJson(route('reservations.status', $reservation))
            ->assertOk()->assertJson(['status' => 'expired', 'remaining_seconds' => 0, 'available' => 3]);
    }

    public function test_only_the_owner_or_an_admin_can_see_and_act_on_a_hold(): void
    {
        $level = $this->stock(5);
        $owner = User::factory()->create();
        $reservation = app(ReserveStock::class)->handle($level, 1, $owner);
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->get(route('reservations.show', $reservation))->assertForbidden();
        $this->actingAs($stranger)->post(route('reservations.commit', $reservation))->assertForbidden();
        $this->actingAs($stranger)->post(route('reservations.release', $reservation))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('reservations.show', $reservation))->assertOk();
    }

    public function test_timeline_and_event_log_are_admin_only(): void
    {
        $level = $this->stock(5, 'KB-1');
        $holder = User::factory()->create(['name' => 'Alice']);
        app(ReserveStock::class)->handle($level, 2, $holder);
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($user)->get(route('products.show', $level->product))->assertForbidden();
        $this->actingAs($user)->get('/events')->assertForbidden();

        $this->actingAs($admin)->get(route('products.show', $level->product))
            ->assertOk()->assertSee('Alice')->assertSee('2 reserved', false);
        $this->actingAs($admin)->get('/events')->assertOk()->assertSee('Reserve');
    }

    public function test_event_log_filters_by_type_sku_and_location(): void
    {
        $cairo = $this->stock(5, 'KB-1', 'CAI');
        $alex = $this->stock(5, 'MS-2', 'ALX');
        $one = app(ReserveStock::class)->handle($cairo, 1, null, 'a');
        app(ReserveStock::class)->handle($alex, 1, null, 'b');
        app(\App\Inventory\ReleaseReservation::class)->handle($one);
        $admin = User::factory()->admin()->create();

        $html = fn (string $qs) => $this->actingAs($admin)->get('/events?'.$qs)->assertOk()->getContent();

        $releases = $html('type=release');
        $this->assertStringContainsString('Released early', $releases);
        $this->assertStringNotContainsString('MS-2', explode('<tbody>', $releases)[1]);

        $this->assertStringNotContainsString('KB-1', explode('<tbody>', $html('sku=MS'))[1]);
        $this->assertStringNotContainsString('MS-2', explode('<tbody>', $html('location=CAI'))[1]);
        $this->actingAs($admin)->get('/events?type=bogus')->assertSessionHasErrors('type');
    }

    public function test_admin_can_adjust_stock_but_not_below_what_is_held(): void
    {
        $level = $this->stock(5);
        app(ReserveStock::class)->handle($level, 4);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('stock.adjust', $level), ['delta' => 3])->assertSessionHas('status');
        $this->assertSame(8, $level->refresh()->on_hand);

        $this->actingAs($admin)->from('/')->post(route('stock.adjust', $level), ['delta' => -5])
            ->assertSessionHasErrors('delta');
        $this->assertSame(8, $level->refresh()->on_hand);

        $this->actingAs($admin)->post(route('stock.adjust', $level), ['delta' => 0])->assertSessionHasErrors('delta');
        $this->actingAs(User::factory()->create())->post(route('stock.adjust', $level), ['delta' => 1])->assertForbidden();
    }

    public function test_the_expiry_sweep_is_scheduled_every_minute(): void
    {
        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
            ->filter(fn ($e) => str_contains($e->command, 'inventory:expire'));

        $this->assertCount(1, $events);
        $this->assertSame('* * * * *', $events->first()->expression);
    }

    public function test_unknown_pages_render_the_themed_404(): void
    {
        $this->actingAs(User::factory()->create())->get('/nope')->assertNotFound()->assertSee('Page not found');
    }
}
