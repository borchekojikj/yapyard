<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_redirects_to_the_home_page(): void
    {
        $user = User::factory()->create();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_returns_to_the_page_that_required_it(): void
    {
        $user = User::factory()->create();
        $intended = route('discussions.edit', ['id' => 1]);

        $this->get($intended)->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect($intended);
    }

    public function test_registration_redirects_to_the_home_page(): void
    {
        $this->post(route('register'), [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticated();
    }

    public function test_password_reset_redirects_to_the_home_page(): void
    {
        $user = User::factory()->create();

        $this->post(route('password.update'), [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect(route('home'));
    }

    public function test_password_confirmation_redirects_to_the_home_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('password.confirm'), ['password' => 'password'])
            ->assertRedirect(route('home'));
    }
}
