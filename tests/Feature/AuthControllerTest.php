<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_a_user_and_returns_an_api_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Taylor User',
            'email' => 'taylor@example.test',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Registration successful')
            ->assertJsonPath('user.name', 'Taylor User')
            ->assertJsonPath('user.email', 'taylor@example.test')
            ->assertJsonMissingPath('user.password')
            ->assertJsonStructure(['token']);
        $this->assertDatabaseHas('users', ['email' => 'taylor@example.test']);

        $user = User::query()->where('email', 'taylor@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('correct-horse-battery', $user->password));
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'api-token',
        ]);
    }

    public function test_registration_rejects_an_existing_email_and_unconfirmed_password(): void
    {
        $existingUser = User::factory()->create(['email' => 'existing@example.test']);

        $response = $this->postJson('/api/register', [
            'name' => 'Another User',
            'email' => $existingUser->email,
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'different-password',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'The email has already been taken.')
            ->assertJsonPath(
                'errors.password.0',
                'The password field confirmation does not match.',
            );
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_returns_an_api_token_for_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.test',
            'password' => 'correct-horse-battery',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'login@example.test',
            'password' => 'correct-horse-battery',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Login successful')
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonMissingPath('user.password')
            ->assertJsonStructure(['token']);
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'api-token',
        ]);
    }

    public function test_login_rejects_invalid_credentials_without_issuing_a_token(): void
    {
        User::factory()->create([
            'email' => 'login@example.test',
            'password' => 'correct-horse-battery',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'login@example.test',
            'password' => 'incorrect-password',
        ]);

        $response->assertUnauthorized()
            ->assertJsonPath('message', 'Invalid email or password');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
