<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SetAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_the_account(): void
    {
        $this->artisan('account:set', ['email' => 'me@example.com'])
            ->expectsQuestion('Password', 'correct-horse-battery')
            ->assertSuccessful();

        $this->assertSame(1, User::count());
        $this->assertTrue(Hash::check('correct-horse-battery', User::sole()->password));
    }

    public function test_running_again_changes_the_same_account_and_logs_everything_out(): void
    {
        $user = User::factory()->create(['email' => 'old@example.com', 'remember_token' => 'abc']);
        DB::table('sessions')->insert(['id' => 's1', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $this->artisan('account:set', ['email' => 'new@example.com'])
            ->expectsQuestion('Password', 'another-long-password')
            ->assertSuccessful();

        $this->assertSame(1, User::count());
        $user->refresh();
        $this->assertSame('new@example.com', $user->email);
        $this->assertTrue(Hash::check('another-long-password', $user->password));
        $this->assertNull($user->remember_token);
        $this->assertSame(0, DB::table('sessions')->count());
    }

    public function test_short_password_changes_nothing(): void
    {
        $this->artisan('account:set', ['email' => 'me@example.com'])
            ->expectsQuestion('Password', 'short')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }
}
