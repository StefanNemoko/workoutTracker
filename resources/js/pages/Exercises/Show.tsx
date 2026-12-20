import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { ProgressChart, type ChartSession, type Metric } from '@/components/ProgressChart';
import { SetRow } from '@/components/SetRow';
import { formatSet, formatWeight } from '@/lib/numbers';
import { formatDate, formatDuration } from '@/lib/time';
import type { Exercise } from '@/types';

type Session = ChartSession & { startedAt: string; workoutName: string; sessionExerciseId: number };
type Props = { exercise: Exercise; metrics: Metric[]; sessions: Session[] };

const labels: Record<Metric, string> = { oneRepMax: 'Est. 1RM', weight: 'Weight', volume: 'Volume', reps: 'Reps' };

export default function ExerciseShow({ exercise, metrics, sessions }: Props) {
    const [metric, setMetric] = useState<Metric>(metrics[0]);
    const [editing, setEditing] = useState<number | null>(null);
    const shown = metrics.includes(metric) ? metric : metrics[0];
    const refresh = () => router.reload({ only: ['sessions', 'metrics'] });

    return (
        <main className="mx-auto max-w-xl px-4 pt-[max(1.25rem,env(safe-area-inset-top))] pb-[max(2rem,env(safe-area-inset-bottom))]">
            <Head title={exercise.name} />
            <button type="button" onClick={() => window.history.back()} className="min-h-10 text-muted">
                ‹ Back
            </button>
            <h1 className="text-2xl font-bold">{exercise.name}</h1>
            <p className="text-sm text-muted">
                {sessions.length} {sessions.length === 1 ? 'session' : 'sessions'}
            </p>

            {sessions.length > 0 && metrics.length > 1 && (
                <div role="group" aria-label="Graph" className="mt-3 flex gap-1 rounded-xl bg-card p-1">
                    {metrics.map((metricOption) => (
                        <button
                            key={metricOption}
                            type="button"
                            aria-pressed={shown === metricOption}
                            onClick={() => setMetric(metricOption)}
                            className={`min-h-9 flex-1 rounded-lg text-sm ${shown === metricOption ? 'bg-bg font-semibold text-text' : 'text-muted'}`}
                        >
                            {labels[metricOption]}
                        </button>
                    ))}
                </div>
            )}

            <div className="mt-3">
                <ProgressChart sessions={sessions} metric={shown} />
            </div>

            {sessions.length > 0 && <h2 className="mt-6 mb-1 font-semibold">All sessions</h2>}
            <ul>
                {sessions.map((session) => (
                    <li key={session.sessionExerciseId} className="border-t border-line py-3">
                        <div className="mb-2 flex items-start justify-between gap-2">
                            <div>
                                <b>{formatDate(session.finishedAt)}</b>
                                <span className="block text-xs text-muted">
                                    {session.workoutName} · {formatDuration(session.startedAt, session.finishedAt)}
                                </span>
                            </div>
                            <button
                                type="button"
                                onClick={() => setEditing(editing === session.sessionExerciseId ? null : session.sessionExerciseId)}
                                className="min-h-10 px-2 text-sm text-muted underline"
                            >
                                {editing === session.sessionExerciseId ? 'Done' : 'Edit'}
                            </button>
                        </div>
                        {editing === session.sessionExerciseId ? (
                            <ul className="flex flex-col gap-1">
                                {session.sets.map((set) => (
                                    <SetRow
                                        key={set.number}
                                        sessionExerciseId={session.sessionExerciseId}
                                        number={set.number}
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
                                {session.sets.map((set) => (
                                    <span key={set.number} className="min-w-[5.5rem] flex-1 rounded-lg bg-card py-1.5 text-center text-sm tabular-nums">
                                        {formatSet(set)}
                                    </span>
                                ))}
                            </div>
                        )}
                    </li>
                ))}
            </ul>
            <Link href="/exercises" className="mt-6 block min-h-10 text-sm text-muted underline">
                All exercises
            </Link>
        </main>
    );
}
