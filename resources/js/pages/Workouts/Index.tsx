import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { AppLayout } from '@/components/AppLayout';
import { Button } from '@/components/Button';
import { Elapsed } from '@/components/Elapsed';
import { daysAgo } from '@/lib/time';
import type { WorkoutSummary } from '@/types';

type Props = {
    workouts: WorkoutSummary[];
    active: { workoutName: string; startedAt: string } | null;
};

export default function WorkoutsIndex({ workouts, active }: Props) {
    const [starting, setStarting] = useState<number | null>(null);

    function startWorkout(workout: WorkoutSummary) {
        router.post(`/workouts/${workout.id}/start`, {}, {
            onStart: () => setStarting(workout.id),
            onFinish: () => setStarting(null),
        });
    }

    return (
        <AppLayout
            title="Workouts"
            action={
                <Link href="/workouts/create" className="flex min-h-10 items-center rounded-xl bg-primary px-4 font-semibold text-on-primary">
                    + New
                </Link>
            }
        >
            {active && (
                <Link
                    href="/session"
                    className="mb-4 flex items-center justify-between gap-3 rounded-2xl bg-primary p-4 text-on-primary"
                >
                    <span>
                        <span className="block font-semibold">{active.workoutName}</span>
                        <span className="text-sm">
                            In progress · <Elapsed since={active.startedAt} />
                        </span>
                    </span>
                    <span className="font-semibold">Resume ›</span>
                </Link>
            )}

            {workouts.length === 0 ? (
                <div className="rounded-2xl bg-card p-5 text-center">
                    <p className="mb-4">Build your first workout</p>
                    <Link href="/workouts/create" className="inline-flex min-h-10 items-center rounded-xl bg-primary px-4 font-semibold text-on-primary">
                        New workout
                    </Link>
                </div>
            ) : (
                <ul className="flex flex-col gap-2">
                    {workouts.map((workout) => (
                        <li key={workout.id} className="flex items-center gap-3 rounded-2xl bg-card p-3">
                            <Link href={`/workouts/${workout.id}/edit`} className="min-h-10 flex-1" aria-label={`Edit ${workout.name}`}>
                                <span className="block font-semibold">{workout.name}</span>
                                <span className="text-sm text-muted">
                                    {workout.exerciseCount} {workout.exerciseCount === 1 ? 'exercise' : 'exercises'} ·{' '}
                                    {workout.lastDoneAt ? daysAgo(workout.lastDoneAt) : 'not done yet'}
                                </span>
                            </Link>
                            {!active && (
                                <Button variant="primary" disabled={starting !== null} onClick={() => startWorkout(workout)}>
                                    Start
                                </Button>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </AppLayout>
    );
}
