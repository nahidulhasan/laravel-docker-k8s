<?php

namespace Tests\Feature;

use App\User;
use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseMigrations;

class AuthTest extends TestCase
{
    use DatabaseMigrations;

    public function testVisitorCanRegisterAndLandsOnDashboard()
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect('/home');
        $this->assertDatabaseHas('users', ['email' => 'test@example.com']);
        $this->assertTrue(auth()->check());
    }

    public function testUserCanLogIn()
    {
        $user = $this->makeUser();

        $response = $this->post('/login', ['email' => $user->email, 'password' => 'secret123']);

        $response->assertRedirect('/home');
        $this->assertTrue(auth()->check());
    }

    public function testWrongPasswordIsRejected()
    {
        $user = $this->makeUser();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);

        $this->assertFalse(auth()->check());
    }

    public function testGuestCannotSeeDashboard()
    {
        $this->get('/home')->assertRedirect('/login');
    }

    public function testDashboardShowsAccountDetailsAndUserCount()
    {
        $user = $this->makeUser();
        $this->makeUser('second@example.com');

        $response = $this->actingAs($user)->get('/home');

        $response->assertStatus(200);
        $response->assertSee('Welcome, Test User');
        $response->assertSee('test@example.com');
        $response->assertSee('Member since');
        $response->assertSee('<h2 id="user-count">2</h2>');
        $response->assertDontSee('second@example.com');
    }

    private function makeUser($email = 'test@example.com')
    {
        return User::create([
            'name' => 'Test User',
            'email' => $email,
            'password' => bcrypt('secret123'),
        ]);
    }
}
