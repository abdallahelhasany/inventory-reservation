<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\InventoryFixtures;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use InventoryFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeSecond();
    }

    private function asApiUser(User $user): static
    {
        $token = 'test-token-'.$user->id;
        $user->forceFill(['api_token_hash' => hash('sha256', $token)])->save();

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    public function test_the_api_needs_a_valid_token(): void
    {
        $this->getJson('/api/stock')->assertUnauthorized();
        $this->withHeader('Authorization', 'Bearer wrong')->getJson('/api/stock')->assertUnauthorized();
    }

    public function test_the_token_command_stores_only_a_hash(): void
    {
        $user = User::factory()->create();

        $this->artisan('inventory:token', ['email' => $user->email])->assertSuccessful();

        $hash = $user->refresh()->api_token_hash;
        $this->assertSame(64, strlen($hash));
        $this->artisan('inventory:token', ['email' => 'ghost@inventory.test'])->assertFailed();
    }

    public function test_reserve_commit_and_release_over_the_api(): void
    {
        $level = $this->stock(5, 'KB-1', 'CAI');
        $user = User::factory()->create();

        $created = $this->asApiUser($user)->postJson('/api/reservations', [
            'sku' => 'KB-1', 'location' => 'CAI', 'quantity' => 2, 'ttl_seconds' => 120, 'holder' => 'Cart 9',
        ])->assertCreated()->assertJsonPath('data.status', 'active')->assertJsonPath('data.remaining_seconds', 120);

        $uuid = $created->json('data.uuid');
        $this->assertSame(3, $level->refresh()->available);

        $this->asApiUser($user)->postJson("/api/reservations/{$uuid}/commit")
            ->assertOk()->assertJsonPath('data.status', 'committed');
        $this->assertSame(3, $level->refresh()->on_hand);

        $this->asApiUser($user)->postJson("/api/reservations/{$uuid}/commit")
            ->assertStatus(409)->assertJsonPath('status', 'committed');

        $second = $this->asApiUser($user)->postJson('/api/reservations', ['sku' => 'KB-1', 'location' => 'CAI', 'quantity' => 1])
            ->assertCreated()->json('data.uuid');
        $this->asApiUser($user)->deleteJson("/api/reservations/{$second}")->assertOk()->assertJsonPath('data.status', 'released');
        $this->assertSame(3, $level->refresh()->available);
    }

    public function test_overselling_over_the_api_is_a_409_with_the_number_left(): void
    {
        $this->stock(1, 'LAST-1', 'CAI');
        $user = User::factory()->create();

        $this->asApiUser($user)->postJson('/api/reservations', ['sku' => 'LAST-1', 'location' => 'CAI', 'quantity' => 1])->assertCreated();

        $this->asApiUser($user)->postJson('/api/reservations', ['sku' => 'LAST-1', 'location' => 'CAI', 'quantity' => 1])
            ->assertStatus(409)
            ->assertJson(['message' => 'Sold out: no units left to reserve', 'available' => 0, 'requested' => 1]);
    }

    public function test_api_input_is_validated_and_holds_are_private(): void
    {
        $this->stock(5, 'KB-1', 'CAI');
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->asApiUser($owner)->postJson('/api/reservations', ['sku' => 'KB-1'])->assertUnprocessable()->assertJsonValidationErrors(['location', 'quantity']);

        $uuid = $this->asApiUser($owner)->postJson('/api/reservations', ['sku' => 'KB-1', 'location' => 'CAI', 'quantity' => 1])->json('data.uuid');

        $this->asApiUser($other)->getJson("/api/reservations/{$uuid}")->assertForbidden();
        $this->asApiUser($other)->deleteJson("/api/reservations/{$uuid}")->assertForbidden();
        $this->asApiUser($other)->getJson('/api/reservations/00000000-0000-0000-0000-000000000000')->assertNotFound();
    }

    public function test_the_stock_endpoint_reports_available(): void
    {
        $level = $this->stock(5, 'KB-1', 'CAI');
        $user = User::factory()->create();
        $this->asApiUser($user)->postJson('/api/reservations', ['sku' => 'KB-1', 'location' => 'CAI', 'quantity' => 2]);

        $this->asApiUser($user)->getJson('/api/stock')->assertOk()
            ->assertJsonPath('data.0', ['sku' => 'KB-1', 'location' => 'CAI', 'on_hand' => 5, 'reserved' => 2, 'available' => 3]);
    }
}
