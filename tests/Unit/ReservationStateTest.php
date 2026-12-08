<?php

namespace Tests\Unit;

use App\Models\Reservation;
use App\Models\StockLevel;
use Tests\TestCase;

/**
 * Pure model rules, no database: they decide whether a hold may still be committed
 * and what the countdown on the page shows.
 */
class ReservationStateTest extends TestCase
{
    private function hold(string $status, \DateTimeInterface $expiresAt): Reservation
    {
        return new Reservation(['status' => $status, 'expires_at' => $expiresAt]);
    }

    public function test_an_active_hold_inside_its_window_is_not_lapsed(): void
    {
        $hold = $this->hold(Reservation::ACTIVE, now()->addMinute());

        $this->assertTrue($hold->isActive());
        $this->assertFalse($hold->isLapsed());
    }

    public function test_an_active_hold_past_its_window_is_lapsed(): void
    {
        $hold = $this->hold(Reservation::ACTIVE, now()->subSecond());

        $this->assertTrue($hold->isLapsed());
    }

    public function test_a_hold_that_ends_exactly_now_counts_as_lapsed(): void
    {
        $this->travelTo(now()->startOfSecond());
        $hold = $this->hold(Reservation::ACTIVE, now());

        $this->assertTrue($hold->isLapsed());
    }

    public function test_a_resolved_hold_is_never_lapsed(): void
    {
        foreach ([Reservation::COMMITTED, Reservation::RELEASED, Reservation::EXPIRED] as $status) {
            $hold = $this->hold($status, now()->subHour());

            $this->assertFalse($hold->isActive(), $status);
            $this->assertFalse($hold->isLapsed(), $status);
        }
    }

    public function test_remaining_seconds_counts_down_and_stops_at_zero(): void
    {
        $this->travelTo(now()->startOfSecond());

        $this->assertSame(90, $this->hold(Reservation::ACTIVE, now()->addSeconds(90))->remainingSeconds());
        $this->assertSame(0, $this->hold(Reservation::ACTIVE, now()->subSeconds(30))->remainingSeconds());
    }

    public function test_remaining_seconds_is_zero_once_the_hold_is_resolved(): void
    {
        $hold = $this->hold(Reservation::COMMITTED, now()->addMinutes(5));

        $this->assertSame(0, $hold->remainingSeconds());
    }

    public function test_available_is_on_hand_minus_reserved_and_never_negative(): void
    {
        $this->assertSame(7, (new StockLevel(['on_hand' => 10, 'reserved' => 3]))->available);
        $this->assertSame(0, (new StockLevel(['on_hand' => 5, 'reserved' => 5]))->available);
        $this->assertSame(0, (new StockLevel(['on_hand' => 2, 'reserved' => 6]))->available);
    }
}
