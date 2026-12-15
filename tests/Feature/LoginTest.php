<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()
            ->assertInertia(fn ($page) => $page->component('Login'));
    }

    public function test_login_remembers_the_phone(): void
    {
        $user = User::factory()->create(['password' => 'correct-horse-battery']);
        $this->post('/login', ['email' => $user->email, 'password' => 'correct-horse-battery'])
            ->assertRedirect('/')->assertCookie(Auth::guard()->getRecallerName());
        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_email_and_wrong_password_get_the_same_message(): void
    {
        User::factory()->create(['email' => 'me@example.com', 'password' => 'correct-horse-battery']);

        $this->post('/login', ['email' => 'me@example.com', 'password' => 'nope'])
            ->assertSessionHasErrors(['email' => 'Email or password is incorrect.']);
        $this->post('/login', ['email' => 'other@example.com', 'password' => 'correct-horse-battery'])
            ->assertSessionHasErrors(['email' => 'Email or password is incorrect.']);
        $this->assertGuest();
    }

    public function test_sixth_wrong_attempt_is_blocked_per_visitor(): void
    {
        User::factory()->create(['email' => 'me@example.com', 'password' => 'correct-horse-battery']);
        $try = fn (string $ip, string $password) => $this->withHeader('X-Forwarded-For', $ip)
            ->post('/login', ['email' => 'me@example.com', 'password' => $password]);
        foreach (range(1, 5) as $i) {
            $try('203.0.113.1', 'wrong');
        }
        $try('203.0.113.1', 'correct-horse-battery')->assertSessionHasErrors('email');
        $this->assertGuest();
        $try('203.0.113.2', 'correct-horse-battery')->assertRedirect('/');
    }

    public function test_logout_ends_the_session(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }
}
