import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { SetRow } from '@/components/SetRow';
import { formatSet, formatWeight, type SetValue } from '@/lib/numbers';
import { formatDate, formatDuration, formatTime } from '@/lib/time';
import type { PastSession } from '@/types';

type Props = {
    session: PastSession;
    exercises: { id: number; exerciseId: number; name: string; sets: SetValue[] }[];
};

export default function HistoryShow({ session, exercises }: Props) {
    const [editing, setEditing] = useState<number | null>(null);
    const refresh = () => router.reload({ only: ['exercises'] });

    return (
        <main className="mx-auto max-w-xl px-4 pt-[max(1.25rem,env(safe-area-inset-top))] pb-[max(2rem,env(safe-area-inset-bottom))]">
            <Head title={session.workoutName} />
            <button type="button" onClick={() => window.history.back()} className="min-h-10 text-muted">
                ‹ Back
            </button>
            <h1 className="text-2xl font-bold">{session.workoutName}</h1>
            <p className="mb-4 text-sm text-muted">
                {formatDate(session.startedAt)} · {formatTime(session.startedAt)}–{formatTime(session.finishedAt)} ·{' '}
                {formatDuration(session.startedAt, session.finishedAt)}
            </p>

            {exercises.length === 0 && <p className="text-muted">This workout has no saved sets.</p>}
            <ul>
                {exercises.map((exercise) => (
                    <li key={exercise.id} className="border-t border-line py-3">
                        <div className="flex items-center justify-between gap-3">
                            <Link href={`/exercises/${exercise.exerciseId}`} className="flex min-h-10 flex-1 items-center gap-2 font-semibold">
                                {exercise.name}
                                <span aria-hidden="true" className="text-muted">
                                    ›
                                </span>
                            </Link>
                            <button
                                type="button"
                                aria-label={`${editing === exercise.id ? 'Done' : 'Edit'}, ${exercise.name}`}
                                onClick={() => setEditing(editing === exercise.id ? null : exercise.id)}
                                className="min-h-10 px-2 text-sm text-muted underline"
                            >
                                {editing === exercise.id ? 'Done' : 'Edit'}
                            </button>
                        </div>
                        {editing === exercise.id ? (
                            <ul className="flex flex-col gap-1">
                                {exercise.sets.map((set) => (
                                    <SetRow
                                        key={set.number}
                                        sessionExerciseId={exercise.id}
                                        number={set.number}
                                        exerciseName={exercise.name}
                                        last={null}
                                        initial={{ weight: formatWeight(set.weight), reps: String(set.reps) }}
                                        saved={set}
                                        onSaved={refresh}
                                        onDeleted={refresh}
                                        onDirtyChange={() => {}}
                                    />
                                ))}
                            </ul>
                        ) : (
                            <div className="flex flex-wrap gap-1.5">
                                {exercise.sets.map((set) => (
                                    <span key={set.number} className="min-w-[5.5rem] flex-1 rounded-lg bg-card py-1.5 text-center text-sm tabular-nums">
                                        {formatSet(set)}
                                    </span>
                                ))}
                            </div>
                        )}
                    </li>
                ))}
            </ul>
        </main>
    );
}
