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

    private string $backupDirectory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->backupDirectory = storage_path('framework/testing/backups');
        File::deleteDirectory($this->backupDirectory);
        File::ensureDirectoryExists($this->backupDirectory);
        config(['backup.path' => $this->backupDirectory]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->backupDirectory);
        parent::tearDown();
    }

    public function test_snapshot_contains_logged_sets(): void
    {
        $this->travelTo('2026-12-15 03:00:00');
        $push = $this->makeWorkout('Push', ['Bench' => 3]);
        $this->logSession($push, '2026-12-14 18:00', ['Bench' => [[80, 7]]]);

        $this->artisan('backup:run')->assertSuccessful();

        $backupFile = "{$this->backupDirectory}/workout-20261215-030000.sqlite";
        $this->assertFileExists($backupFile);
        $backupDatabase = new PDO("sqlite:{$backupFile}");
        $this->assertSame([['weight' => 80.0, 'reps' => 7]], $backupDatabase->query('select cast(weight as real) as weight, reps from set_logs')->fetchAll(PDO::FETCH_ASSOC));
    }

    public function test_keeps_fourteen_days(): void
    {
        $this->travelTo('2026-12-15 03:00:00');
        File::put("{$this->backupDirectory}/workout-20261130-030000.sqlite", 'old');
        File::put("{$this->backupDirectory}/workout-20261201-030000.sqlite", 'kept');
        File::put("{$this->backupDirectory}/notes.txt", 'unrelated');

        $this->artisan('backup:run')->assertSuccessful();

        $this->assertFileDoesNotExist("{$this->backupDirectory}/workout-20261130-030000.sqlite");
        $this->assertFileExists("{$this->backupDirectory}/workout-20261201-030000.sqlite");
        $this->assertFileExists("{$this->backupDirectory}/notes.txt");
    }

    public function test_a_failed_snapshot_deletes_nothing(): void
    {
        $this->travelTo('2026-12-15 03:00:00');
        File::put("{$this->backupDirectory}/workout-20261101-030000.sqlite", 'old');
        // The target already exists, so VACUUM INTO refuses to write it.
        File::put("{$this->backupDirectory}/workout-20261215-030000.sqlite", 'in the way');

        $this->artisan('backup:run')->assertFailed();

        $this->assertFileExists("{$this->backupDirectory}/workout-20261101-030000.sqlite");
    }
}
