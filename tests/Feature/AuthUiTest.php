<?php

namespace Tests\Feature;

use App\Models\Merchant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_login_and_registration_forms(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Welcome back')
            ->assertSee('name="email"', false);
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Create your account')
            ->assertSee('name="workspace_name"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_registration_creates_a_workspace_and_redirects_to_its_dashboard(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Taylor User',
            'workspace_name' => 'Acme Workspace',
            'email' => 'taylor@example.test',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ]);

        $user = User::query()->where('email', 'taylor@example.test')->firstOrFail();
        $merchant = $user->merchant()->firstOrFail();

        $response->assertRedirect(route('merchants.dashboard', $merchant));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('users', ['email' => 'taylor@example.test']);
        $this->assertDatabaseHas('merchants', [
            'id' => $merchant->id,
            'name' => 'Acme Workspace',
            'email' => 'taylor@example.test',
        ]);
        $this->assertTrue(Hash::check(
            'correct-horse-battery',
            $user->password,
        ));
        $this->get(route('merchants.dashboard', $merchant))->assertOk();
    }

    public function test_registration_returns_to_the_form_for_an_unconfirmed_password(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Taylor User',
            'workspace_name' => 'Acme Workspace',
            'email' => 'taylor@example.test',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'different-password',
        ]);

        $response->assertRedirect(route('register'))
            ->assertSessionHasErrors(['password']);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('merchants', 0);
    }

    public function test_registration_rejects_an_email_already_used_by_a_merchant(): void
    {
        Merchant::create([
            'name' => 'Existing Workspace',
            'email' => 'existing@example.test',
        ]);

        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Taylor User',
            'workspace_name' => 'New Workspace',
            'email' => 'existing@example.test',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ]);

        $response->assertRedirect(route('register'))
            ->assertSessionHasErrors(['email']);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('merchants', 1);
    }

    public function test_login_authenticates_the_user_and_redirects_to_their_dashboard(): void
    {
        $merchant = Merchant::create([
            'name' => 'Acme Corp',
            'email' => 'merchant@example.test',
        ]);
        $user = User::factory()->create([
            'email' => 'taylor@example.test',
            'password' => 'correct-horse-battery',
        ]);
        $user->merchant()->associate($merchant);
        $user->save();

        $response = $this->post(route('login.store'), [
            'email' => 'taylor@example.test',
            'password' => 'correct-horse-battery',
        ]);

        $response->assertRedirect(route('merchants.dashboard', $merchant));
        $this->assertAuthenticatedAs($user);
        $this->get(route('merchants.dashboard', $merchant))
            ->assertOk()
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('Log out');
    }

    public function test_login_shows_a_generic_error_for_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'taylor@example.test',
            'password' => 'correct-horse-battery',
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'taylor@example.test',
            'password' => 'incorrect-password',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email' => 'These credentials do not match our records.',
            ]);
        $this->assertGuest();
    }

    public function test_authenticated_user_can_log_out(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('home'));
        $this->assertGuest();
    }
}
