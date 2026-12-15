<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\File;
use PDO;
use Tests\Support\BuildsWorkouts;
use Tests\TestCase;

class BackupDatabaseTest extends TestCase
{
    // VACUUM INTO can't run inside the transaction RefreshDatabase wraps each test in.
    use BuildsWorkouts, DatabaseMigrations;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = storage_path('framework/testing/backups');
        File::deleteDirectory($this->dir);
        File::ensureDirectoryExists($this->dir);
        config(['backup.path' => $this->dir]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_snapshot_contains_logged_sets(): void
    {
        $this->travelTo('2026-12-15 03:00:00');
        $push = $this->makeWorkout('Push', ['Bench' => 3]);
        $this->logSession($push, '2026-12-14 18:00', ['Bench' => [[80, 7]]]);

        $this->artisan('backup:run')->assertSuccessful();

        $file = "{$this->dir}/workout-20261215-030000.sqlite";
        $this->assertFileExists($file);
        $pdo = new PDO("sqlite:{$file}");
        $this->assertSame([['weight' => 80.0, 'reps' => 7]], $pdo->query('select cast(weight as real) as weight, reps from set_logs')->fetchAll(PDO::FETCH_ASSOC));
    }

    public function test_keeps_fourteen_days(): void
    {
        $this->travelTo('2026-12-15 03:00:00');
        File::put("{$this->dir}/workout-20261130-030000.sqlite", 'old');
        File::put("{$this->dir}/workout-20261201-030000.sqlite", 'kept');
        File::put("{$this->dir}/notes.txt", 'unrelated');

        $this->artisan('backup:run')->assertSuccessful();

        $this->assertFileDoesNotExist("{$this->dir}/workout-20261130-030000.sqlite");
        $this->assertFileExists("{$this->dir}/workout-20261201-030000.sqlite");
        $this->assertFileExists("{$this->dir}/notes.txt");
    }

    public function test_a_failed_snapshot_deletes_nothing(): void
    {
        $this->travelTo('2026-12-15 03:00:00');
        File::put("{$this->dir}/workout-20261101-030000.sqlite", 'old');
        // The target already exists, so VACUUM INTO refuses to write it.
        File::put("{$this->dir}/workout-20261215-030000.sqlite", 'in the way');

        $this->artisan('backup:run')->assertFailed();

        $this->assertFileExists("{$this->dir}/workout-20261101-030000.sqlite");
    }
}
