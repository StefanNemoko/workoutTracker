import { Link } from '@inertiajs/react';
import { AppLayout } from '@/components/AppLayout';
import type { WorkoutSummary } from '@/types';

type Props = { workouts: WorkoutSummary[] };

export default function WorkoutsIndex({ workouts }: Props) {
    return (
        <AppLayout
            title="Workouts"
            action={
                <Link href="/workouts/create" className="flex min-h-10 items-center rounded-xl bg-primary px-4 font-semibold text-on-primary">
                    + New
                </Link>
            }
        >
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
                            <Link href={`/workouts/${workout.id}/edit`} className="min-h-10 flex-1">
                                <span className="block font-semibold">{workout.name}</span>
                                <span className="text-sm text-muted">
                                    {workout.exerciseCount} {workout.exerciseCount === 1 ? 'exercise' : 'exercises'}
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </AppLayout>
    );
}
