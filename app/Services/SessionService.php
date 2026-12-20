<?php

namespace App\Services;

use App\Models\SessionExercise;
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

    public function __construct(private LastPerformance $lastPerformance) {}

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

                foreach ($workout->exercises as $position => $workoutExercise) {
                    $session->exercises()->create([
                        'exercise_id' => $workoutExercise->exercise_id,
                        'position' => $position,
                        'target_sets' => $workoutExercise->target_sets,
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
        $latestSavedAt = SetLog::whereIn('session_exercise_id', $session->exercises()->select('id'))->max('created_at');

        return $latestSavedAt ? Carbon::parse($latestSavedAt) : null;
    }

    /**
     * The workout in progress with its exercises, saved sets, and what was done last time on each.
     *
     * @return array{session: array<string, mixed>, exercises: list<array<string, mixed>>}
     */
    public function details(WorkoutSession $session): array
    {
        $session->load(['exercises.exercise', 'exercises.sets']);
        $lastPerformanceByExerciseId = $this->lastPerformance->for($session->exercises->pluck('exercise_id')->all());
        $lastSetAt = $this->lastSetAt($session);

        return [
            'session' => [
                'id' => $session->id,
                'workoutName' => $session->workout_name,
                'startedAt' => $session->started_at->toIso8601String(),
                'stale' => $this->isStale($session),
                'lastSetAt' => $lastSetAt?->toIso8601String(),
            ],
            'exercises' => $session->exercises->map(function (SessionExercise $sessionExercise) use ($lastPerformanceByExerciseId, $session) {
                $lastTime = $lastPerformanceByExerciseId[$sessionExercise->exercise_id] ?? null;

                return [
                    'id' => $sessionExercise->id,
                    'exerciseId' => $sessionExercise->exercise_id,
                    'name' => $sessionExercise->exercise->name,
                    'targetSets' => $sessionExercise->target_sets,
                    'sets' => $sessionExercise->sets->map->toValue()->all(),
                    'last' => $lastTime ? [
                        'date' => $lastTime['date']->toIso8601String(),
                        // Only named when it was a different workout.
                        'workoutName' => $lastTime['workoutId'] === $session->workout_id ? null : $lastTime['workoutName'],
                        'sets' => $lastTime['sets'],
                    ] : null,
                ];
            })->all(),
        ];
    }

    /**
     * The workout in progress, for the banner on the home page.
     *
     * @return array{workoutName: string, startedAt: string}|null
     */
    public function activeSummary(): ?array
    {
        $active = $this->active();

        return $active ? [
            'workoutName' => $active->workout_name,
            'startedAt' => $active->started_at->toIso8601String(),
        ] : null;
    }
}
