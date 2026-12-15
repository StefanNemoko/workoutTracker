<?php

namespace App\Services;

use App\Models\SetLog;
use App\Models\Workout;
use App\Models\WorkoutSession;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SessionService
{
    /** A workout left this long after its last set (or start) is probably a forgotten Finish. */
    public const STALE_AFTER_HOURS = 4;

    public function active(): ?WorkoutSession
    {
        return WorkoutSession::whereNull('finished_at')->first();
    }

    /**
     * Starts the workout, or returns the one already in progress.
     */
    public function start(Workout $workout): WorkoutSession
    {
        if ($active = $this->active()) {
            return $active;
        }

        try {
            return DB::transaction(function () use ($workout) {
                $session = WorkoutSession::create([
                    'workout_id' => $workout->id,
                    'workout_name' => $workout->name,
                    'started_at' => now(),
                ]);

                foreach ($workout->exercises as $position => $row) {
                    $session->exercises()->create([
                        'exercise_id' => $row->exercise_id,
                        'position' => $position,
                        'target_sets' => $row->target_sets,
                    ]);
                }

                return $session;
            });
        } catch (UniqueConstraintViolationException) {
            // Another request started a workout at the same moment.
            return $this->active();
        }
    }

    /**
     * Finishes the workout now, or at the time its last set was first saved.
     * A workout without saved sets is discarded instead.
     */
    public function finish(WorkoutSession $session, bool $atLastSet = false): void
    {
        $lastSetAt = $this->lastSetAt($session);

        if ($lastSetAt === null) {
            $this->discard($session);

            return;
        }

        $session->update(['finished_at' => $atLastSet ? $lastSetAt : now()]);
    }

    public function discard(WorkoutSession $session): void
    {
        $session->delete();
    }

    public function isStale(WorkoutSession $session): bool
    {
        $since = $this->lastSetAt($session) ?? $session->started_at;

        return now()->greaterThan($since->copy()->addHours(self::STALE_AFTER_HOURS));
    }

    /** When the most recently added set was first saved; corrections don't move it. */
    public function lastSetAt(WorkoutSession $session): ?Carbon
    {
        $value = SetLog::whereIn('session_exercise_id', $session->exercises()->select('id'))->max('created_at');

        return $value ? Carbon::parse($value) : null;
    }
}
