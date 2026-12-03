<?php

namespace Tests\Feature;

use App\Inventory\AdjustStock;
use App\Inventory\CommitReservation;
use App\Inventory\ExpireReservations;
use App\Inventory\Exceptions\CannotAdjustBelowReserved;
use App\Inventory\Exceptions\InsufficientStock;
use App\Inventory\Exceptions\ReservationNotActive;
use App\Inventory\ReleaseReservation;
use App\Inventory\ReserveStock;
use App\Models\InventoryEvent;
use App\Models\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\InventoryFixtures;
use Tests\TestCase;

class ReservationRulesTest extends TestCase
{
    use InventoryFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeSecond();
    }

    public function test_reserving_reduces_available_without_touching_on_hand(): void
    {
        $level = $this->stock(10);

        $reservation = app(ReserveStock::class)->handle($level, 4, null, 'Mona', 300);

        $level->refresh();
        $this->assertSame(10, $level->on_hand);
        $this->assertSame(4, $level->reserved);
        $this->assertSame(6, $level->available);
        $this->assertSame('active', $reservation->status);
        $this->assertSame('Mona', $reservation->holder);
        $this->assertTrue($reservation->expires_at->equalTo(now()->addSeconds(300)));
    }

    public function test_reserving_more_than_available_is_refused_with_how_many_are_left(): void
    {
        $level = $this->stock(5);
        app(ReserveStock::class)->handle($level, 3);

        try {
            app(ReserveStock::class)->handle($level, 3);
            $this->fail('Expected the oversell to be refused.');
        } catch (InsufficientStock $e) {
            $this->assertSame('Only 2 left', $e->getMessage());
            $this->assertSame(2, $e->available);
            $this->assertSame(3, $e->requested);
        }

        $this->assertSame(3, $level->refresh()->reserved);
        $this->assertSame(1, Reservation::query()->count());
    }

    public function test_sold_out_has_its_own_message(): void
    {
        $level = $this->stock(1);
        app(ReserveStock::class)->handle($level, 1);

        $this->expectException(InsufficientStock::class);
        $this->expectExceptionMessage('Sold out');
        app(ReserveStock::class)->handle($level, 1);
    }

    public function test_two_buyers_for_the_last_unit_only_one_wins(): void
    {
        $level = $this->stock(1);

        $first = app(ReserveStock::class)->handle($level, 1, null, 'First');
        $lost = false;

        try {
            app(ReserveStock::class)->handle($level, 1, null, 'Second');
        } catch (InsufficientStock) {
            $lost = true;
        }

        $this->assertTrue($lost);
        $this->assertSame(1, Reservation::query()->active()->count());
        $this->assertSame($first->id, Reservation::query()->active()->value('id'));
        $this->assertSame(0, $level->refresh()->available);
    }

    public function test_a_buyer_holding_a_stale_copy_of_the_row_still_cannot_oversell(): void
    {
        $level = $this->stock(1);
        $staleA = $level->newQuery()->find($level->id);
        $staleB = $level->newQuery()->find($level->id);

        // Both copies still say "1 available". The conditional UPDATE decides, not the copy.
        $this->assertSame(1, $staleA->available);
        $this->assertSame(1, $staleB->available);

        app(ReserveStock::class)->handle($staleA, 1);

        $this->expectException(InsufficientStock::class);
        app(ReserveStock::class)->handle($staleB, 1);
    }

    public function test_expiry_releases_the_units_and_logs_it(): void
    {
        $level = $this->stock(5);
        $reservation = app(ReserveStock::class)->handle($level, 2, null, null, 60);

        $this->travel(59)->seconds();
        $this->assertSame(0, app(ExpireReservations::class)->handle(), 'Not yet due.');
        $this->assertSame(3, $level->refresh()->available);

        $this->travel(2)->seconds();
        $this->assertSame(1, app(ExpireReservations::class)->handle());

        $this->assertSame('expired', $reservation->refresh()->status);
        $this->assertNotNull($reservation->resolved_at);
        $this->assertSame(0, $level->refresh()->reserved);
        $this->assertSame(5, $level->available);
        $this->assertSame(1, InventoryEvent::query()->where('type', 'expire')->count());
    }

    public function test_a_lapsed_hold_does_not_block_a_new_buyer_even_before_the_sweep_runs(): void
    {
        $level = $this->stock(1);
        $old = app(ReserveStock::class)->handle($level, 1, null, 'Old', 30);

        $this->travel(31)->seconds();

        $new = app(ReserveStock::class)->handle($level, 1, null, 'New');

        $this->assertSame('expired', $old->refresh()->status);
        $this->assertSame('active', $new->status);
        $this->assertSame(1, $level->refresh()->reserved);
    }

    public function test_releasing_early_returns_the_units(): void
    {
        $level = $this->stock(4);
        $reservation = app(ReserveStock::class)->handle($level, 3);

        app(ReleaseReservation::class)->handle($reservation);

        $this->assertSame('released', $reservation->refresh()->status);
        $this->assertSame(0, $level->refresh()->reserved);
        $this->assertSame(4, $level->on_hand);
        $this->assertSame(1, InventoryEvent::query()->where('type', 'release')->count());
    }

    public function test_committing_decrements_on_hand_and_clears_the_hold(): void
    {
        $level = $this->stock(10);
        $reservation = app(ReserveStock::class)->handle($level, 3);

        app(CommitReservation::class)->handle($reservation);

        $level->refresh();
        $this->assertSame('committed', $reservation->refresh()->status);
        $this->assertSame(7, $level->on_hand);
        $this->assertSame(0, $level->reserved);
        $this->assertSame(7, $level->available);
    }

    public function test_committing_after_the_window_is_refused_even_if_the_sweep_has_not_run(): void
    {
        $level = $this->stock(5);
        $reservation = app(ReserveStock::class)->handle($level, 2, null, null, 30);

        $this->travel(45)->seconds();

        try {
            app(CommitReservation::class)->handle($reservation);
            $this->fail('Expected the commit to be refused.');
        } catch (ReservationNotActive $e) {
            $this->assertSame('expired', $e->status);
        }

        $level->refresh();
        $this->assertSame(5, $level->on_hand, 'Nothing left the shelf.');
        $this->assertSame(0, $level->reserved);
        $this->assertSame('expired', $reservation->refresh()->status);
    }

    public function test_a_resolved_hold_cannot_be_resolved_again(): void
    {
        $level = $this->stock(5);

        $committed = app(ReserveStock::class)->handle($level, 1);
        app(CommitReservation::class)->handle($committed);

        $released = app(ReserveStock::class)->handle($level, 1);
        app(ReleaseReservation::class)->handle($released);

        foreach ([
            fn () => app(CommitReservation::class)->handle($committed),
            fn () => app(ReleaseReservation::class)->handle($committed),
            fn () => app(CommitReservation::class)->handle($released),
            fn () => app(ReleaseReservation::class)->handle($released),
        ] as $attempt) {
            try {
                $attempt();
                $this->fail('Expected ReservationNotActive.');
            } catch (ReservationNotActive) {
                $this->addToAssertionCount(1);
            }
        }

        $level->refresh();
        $this->assertSame(4, $level->on_hand);
        $this->assertSame(0, $level->reserved);
    }

    public function test_available_never_goes_negative_and_stock_cannot_be_written_off_under_a_hold(): void
    {
        $level = $this->stock(3);
        app(ReserveStock::class)->handle($level, 3);

        try {
            app(AdjustStock::class)->handle($level, -1);
            $this->fail('Expected the write-off to be refused.');
        } catch (CannotAdjustBelowReserved $e) {
            $this->assertSame(3, $e->reserved);
        }

        $level->refresh();
        $this->assertSame(3, $level->on_hand);
        $this->assertSame(0, $level->available);

        app(AdjustStock::class)->handle($level, 4, null, 'Delivery');
        $this->assertSame(4, $level->refresh()->available);
    }

    public function test_the_sweep_is_idempotent(): void
    {
        $level = $this->stock(10);
        app(ReserveStock::class)->handle($level, 3, null, null, 30);
        app(ReserveStock::class)->handle($level, 2, null, null, 30);
        $keeper = app(ReserveStock::class)->handle($level, 1, null, null, 900);

        $this->travel(60)->seconds();

        $this->assertSame(2, app(ExpireReservations::class)->handle());
        $this->assertSame(0, app(ExpireReservations::class)->handle());
        $this->artisan('inventory:expire')->expectsOutput('0 reservations expired.')->assertSuccessful();

        $this->assertSame(1, $level->refresh()->reserved, 'Only the live hold is still counted.');
        $this->assertSame('active', $keeper->refresh()->status);
        $this->assertSame(2, InventoryEvent::query()->where('type', 'expire')->count());
    }

    public function test_the_sweep_command_reports_what_it_released(): void
    {
        $level = $this->stock(10);
        app(ReserveStock::class)->handle($level, 3, null, null, 30);
        $this->travel(31)->seconds();

        $this->artisan('inventory:expire')->expectsOutput('1 reservation expired.')->assertSuccessful();
    }

    public function test_stock_is_tracked_per_location(): void
    {
        $cairo = $this->stock(2, 'SKU-1', 'CAI');
        $alex = $this->stock(5, 'SKU-1', 'ALX');

        app(ReserveStock::class)->handle($cairo, 2);

        try {
            app(ReserveStock::class)->handle($cairo, 1);
            $this->fail('Cairo is out.');
        } catch (InsufficientStock) {
            $this->addToAssertionCount(1);
        }

        app(ReserveStock::class)->handle($alex, 5);

        $this->assertSame(0, $cairo->refresh()->available);
        $this->assertSame(0, $alex->refresh()->available);
        $this->assertSame(5, $alex->reserved);
    }

    public function test_every_step_lands_in_the_event_log_with_the_counters_after_it(): void
    {
        $level = $this->stock(10);
        $one = app(ReserveStock::class)->handle($level, 4);
        $two = app(ReserveStock::class)->handle($level, 2);
        app(CommitReservation::class)->handle($one);
        app(ReleaseReservation::class)->handle($two);

        $events = InventoryEvent::query()->orderBy('id')->get(['type', 'quantity', 'on_hand_after', 'reserved_after']);

        $this->assertSame(
            [['reserve', 4, 10, 4], ['reserve', 2, 10, 6], ['commit', 4, 6, 2], ['release', 2, 6, 0]],
            $events->map(fn ($e) => [$e->type, $e->quantity, $e->on_hand_after, $e->reserved_after])->all(),
        );
    }
}
