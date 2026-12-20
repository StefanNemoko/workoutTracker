<?php

namespace Tests\Feature;

use App\Models\SetLog;
use App\Models\User;
use App\Services\SessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\BuildsWorkouts;
use Tests\TestCase;

class SetLogTest extends TestCase
{
    use BuildsWorkouts, RefreshDatabase;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        $session = app(SessionService::class)->start($this->makeWorkout('Push', ['Bench' => 3]));
        $this->url = "/session-exercises/{$session->exercises[0]->id}/sets";
    }

    public function test_saving_the_same_set_twice_updates_it(): void
    {
        $this->putJson("$this->url/1", ['weight' => 80, 'reps' => 7])->assertOk();
        $this->putJson("$this->url/1", ['weight' => 82.5, 'reps' => 6])->assertOk();
        $this->assertSame([[82.5, 6]], SetLog::all()->map(fn ($setLog) => [$setLog->weight, $setLog->reps])->all());
    }

    public function test_saving_returns_the_set(): void
    {
        $this->putJson("$this->url/2", ['weight' => 80, 'reps' => 7])
            ->assertOk()->assertExactJson(['number' => 2, 'weight' => 80, 'reps' => 7]);
    }

    public function test_zero_and_missing_weight_are_stored_as_bodyweight(): void
    {
        $this->putJson("$this->url/1", ['weight' => 0, 'reps' => 12])->assertOk();
        $this->putJson("$this->url/2", ['weight' => null, 'reps' => 10])->assertOk();
        $this->assertSame([null, null], SetLog::orderBy('set_number')->pluck('weight')->all());
    }

    /**
     * @return array<string, array{0: int, 1: array<string, mixed>}>
     */
    public static function invalidSets(): array
    {
        return [
            'zero reps' => [1, ['weight' => 80, 'reps' => 0]],
            'fractional reps' => [1, ['weight' => 80, 'reps' => 2.5]],
            'missing reps' => [1, ['weight' => 80]],
            'negative weight' => [1, ['weight' => -1, 'reps' => 5]],
            'huge weight' => [1, ['weight' => 10000, 'reps' => 5]],
            'three decimals' => [1, ['weight' => 80.555, 'reps' => 5]],
            'set number zero' => [0, ['weight' => 80, 'reps' => 5]],
            'set number 51' => [51, ['weight' => 80, 'reps' => 5]],
        ];
    }

    #[DataProvider('invalidSets')]
    public function test_rejects_invalid_sets(int $number, array $body): void
    {
        $this->putJson("$this->url/$number", $body)->assertUnprocessable();
        $this->assertSame(0, SetLog::count());
    }

    public function test_deletes_a_set(): void
    {
        $this->putJson("$this->url/1", ['weight' => 80, 'reps' => 7]);

        $this->deleteJson("$this->url/1")->assertNoContent();
        $this->assertSame(0, SetLog::count());
    }

    public function test_sets_of_a_finished_session_can_be_corrected_and_deleted(): void
    {
        $this->putJson("$this->url/1", ['weight' => 80, 'reps' => 7]);
        $this->putJson("$this->url/2", ['weight' => 80, 'reps' => 6]);
        $this->post('/session/finish');

        $this->putJson("$this->url/1", ['weight' => 85, 'reps' => 5])->assertOk();
        $this->deleteJson("$this->url/2")->assertNoContent();
        $this->assertSame([[85.0, 5]], SetLog::all()->map(fn ($setLog) => [$setLog->weight, $setLog->reps])->all());
    }

    public function test_guests_cannot_save_sets(): void
    {
        auth()->logout();
        $this->putJson("$this->url/1", ['weight' => 80, 'reps' => 7])->assertUnauthorized();
    }
}
