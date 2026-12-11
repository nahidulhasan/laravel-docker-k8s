<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_load(): void
    {
        foreach (['/', '/login', '/register', '/password/reset'] as $page) {
            $this->get($page)->assertOk();
        }
    }

    public function test_visitor_can_register_and_lands_on_dashboard(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect('/home');
        $this->assertDatabaseHas('users', ['email' => 'test@example.com']);
        $this->assertAuthenticated();
    }

    public function test_registration_rejects_a_taken_email_and_mismatched_password(): void
    {
        $this->makeUser();

        $this->post('/register', [
            'name' => 'Other',
            'email' => 'test@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'different123',
        ])->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_user_can_log_in_and_out(): void
    {
        $user = $this->makeUser();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])
            ->assertRedirect('/home');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = $this->makeUser();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_failures(): void
    {
        $user = $this->makeUser();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123']);

        $this->assertGuest();
    }

    public function test_guest_cannot_see_dashboard(): void
    {
        $this->get('/home')->assertRedirect('/login');
    }

    public function test_dashboard_shows_account_details_and_user_count(): void
    {
        $user = $this->makeUser();
        $this->makeUser('second@example.com');

        $response = $this->actingAs($user)->get('/home');

        $response->assertOk();
        $response->assertSee('Welcome, Test User');
        $response->assertSee('test@example.com');
        $response->assertSee('Member since');
        $response->assertSee('<h2 id="user-count">2</h2>', false);
        $response->assertDontSee('second@example.com');
    }

    public function test_user_can_reset_a_forgotten_password(): void
    {
        Notification::fake();
        $user = $this->makeUser();

        $this->post('/password/email', ['email' => $user->email])->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->get('/password/reset/'.$token)->assertOk();

        $this->post('/password/reset', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-secret123',
            'password_confirmation' => 'new-secret123',
        ])->assertRedirect('/home');

        $this->assertTrue(Hash::check('new-secret123', $user->fresh()->password));
    }

    private function makeUser(string $email = 'test@example.com'): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => $email,
            'password' => 'secret123',
        ]);
    }
}
