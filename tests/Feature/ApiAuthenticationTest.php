<?php

namespace Tests\Feature;

use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_a_bearer_token_for_valid_credentials(): void
    {
        $user = User::factory()->create([
            'phone' => '9999999999',
            'password' => 'secret-password',
        ]);

        $response = $this->postJson('/api/login', [
            'phone' => '9999999999',
            'password' => 'secret-password',
        ])->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.phone', '9999999999');

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'api-token',
        ]);

        $this->assertNotEmpty($response->json('token'));
    }

    public function test_login_requires_phone_instead_of_email(): void
    {
        $this->postJson('/api/login', [
            'email' => 'player@example.com',
            'password' => 'secret-password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('phone');
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        User::factory()->create([
            'phone' => '1234567890',
            'password' => 'secret-password',
        ]);

        $this->postJson('/api/login', [
            'phone' => '1234567890',
            'password' => 'wrong-password',
        ])->assertUnauthorized()
            ->assertJsonPath('message', 'The provided credentials are incorrect.');
    }

    public function test_booking_requires_authentication_and_uses_the_token_owner(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $venue = Venue::factory()->create();
        $court = Court::factory()->for($venue)->create();
        $payload = [
            'court_id' => $court->id,
            'booking_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
        ];

        $this->postJson('/api/bookings', $payload)->assertUnauthorized();

        $token = $user->createToken('test-token')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/bookings', $payload)
            ->assertCreated();

        $this->assertDatabaseHas('bookings', [
            'court_id' => $court->id,
            'user_id' => $user->id,
        ]);

        $this->withToken($token)
            ->postJson('/api/bookings', $payload + ['user_id' => $otherUser->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user_id');
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = User::factory()->create();
        $createdToken = $user->createToken('test-token');

        $this->withToken($createdToken->plainTextToken)->postJson('/api/logout')->assertOk();

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $createdToken->accessToken->getKey(),
        ]);
    }
}
