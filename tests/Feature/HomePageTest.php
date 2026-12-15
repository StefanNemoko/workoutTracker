<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_renders_the_workouts_page(): void
    {
        $this->actingAs(User::factory()->create())->get('/')->assertOk()
            ->assertInertia(fn ($page) => $page->component('Workouts/Index'));
    }
}
