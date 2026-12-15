import { Head, Link, router } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';
import { Button } from '@/components/Button';
import { ConfirmDialog } from '@/components/ConfirmDialog';
import { Elapsed } from '@/components/Elapsed';
import { SetRow } from '@/components/SetRow';
import { formatWeight, type SetValue } from '@/lib/numbers';
import { formatDate, formatTime } from '@/lib/time';
import type { SessionProps } from '@/types';

type Exercise = SessionProps['exercises'][number];
type Dialog = 'unsaved' | 'empty' | 'discard' | 'stale' | null;

/** Prefill: last time's same set, else the row above, else blank. Saved values win. */
function initialValues(exercise: Exercise, saved: SetValue[], count: number) {
    const values: { weight: string; reps: string }[] = [];
    for (let n = 1; n <= count; n++) {
        const source = saved.find((s) => s.number === n) ?? exercise.last?.sets.find((s) => s.number === n);
        values.push(source ? { weight: formatWeight(source.weight), reps: String(source.reps) } : (values[n - 2] ?? { weight: '', reps: '' }));
    }
    return values;
}

export default function SessionShow({ session, exercises }: SessionProps) {
    const [added, setAdded] = useState<Record<number, number>>({});
    const [savedSets, setSavedSets] = useState<Record<number, SetValue[]>>(() =>
        Object.fromEntries(exercises.map((e) => [e.id, e.sets])),
    );
    const [dirtyRows, setDirtyRows] = useState<Set<string>>(new Set());
    const [dialog, setDialog] = useState<Dialog>(session.stale ? 'stale' : null);

    // The page stays mounted when the app comes back from the background, so check again on fresh props.
    useEffect(() => {
        if (session.stale) setDialog((current) => current ?? 'stale');
    }, [session.stale]);

    // Fresh props (after returning to the app) replace what is known to be saved.
    useEffect(() => setSavedSets(Object.fromEntries(exercises.map((e) => [e.id, e.sets]))), [exercises]);

    // Reload when the app comes back into view: the phone may have slept or another tab saved sets.
    useEffect(() => {
        const onVisible = () => document.visibilityState === 'visible' && router.reload({ only: ['session', 'exercises'] });
        document.addEventListener('visibilitychange', onVisible);
        return () => document.removeEventListener('visibilitychange', onVisible);
    }, []);

    const markDirty = useCallback((key: string, dirty: boolean) => {
        setDirtyRows((current) => {
            if (current.has(key) === dirty) return current;
            const next = new Set(current);
            if (dirty) next.add(key);
            else next.delete(key);
            return next;
        });
    }, []);

    const savedCount = Object.values(savedSets).reduce((sum, sets) => sum + sets.length, 0);

    function finish() {
        if (dirtyRows.size > 0) return setDialog('unsaved');
        if (savedCount === 0) return setDialog('empty');
        router.post('/session/finish', {});
    }

    const discard = () => router.delete('/session');
    const unsaved = dirtyRows.size;

    return (
        <main className="mx-auto max-w-xl px-4 pb-[max(2rem,env(safe-area-inset-bottom))]">
            <Head title={session.workoutName} />
            <header className="sticky top-0 z-10 -mx-4 flex items-center justify-between gap-3 bg-bg px-4 pt-[max(1rem,env(safe-area-inset-top))] pb-3">
                <div className="flex items-center gap-2">
                    <Link href="/" aria-label="Back to workouts" className="flex min-h-10 min-w-8 items-center text-xl text-muted">
                        ‹
                    </Link>
                    <h1 className="text-2xl font-bold">{session.workoutName}</h1>
                </div>
                <Elapsed since={session.startedAt} className="text-lg font-bold" />
            </header>

            <div className="flex flex-col gap-3">
                {exercises.map((exercise) => {
                    const saved = savedSets[exercise.id] ?? [];
                    const count = Math.max(exercise.targetSets, ...saved.map((s) => s.number), 0) + (added[exercise.id] ?? 0);
                    const initials = initialValues(exercise, saved, count);

                    return (
                        <section key={exercise.id} className="rounded-2xl bg-card p-3">
                            <h2 className="font-semibold">
                                <Link href={`/exercises/${exercise.exerciseId}`} className="underline decoration-line underline-offset-4">
                                    {exercise.name}
                                </Link>
                            </h2>
                            <p className="text-xs text-muted">
                                {exercise.last
                                    ? `Last time: ${formatDate(exercise.last.date)}${exercise.last.workoutName ? `, in ${exercise.last.workoutName}` : ''}`
                                    : 'First time'}
                            </p>
                            <div className="mt-2 grid grid-cols-[1.25rem_4rem_1fr_1fr_2.75rem] gap-1.5 px-1 text-center text-[11px] text-muted" aria-hidden>
                                <span>Set</span>
                                <span>Last</span>
                                <span>kg</span>
                                <span>Reps</span>
                                <span />
                            </div>
                            <ul className="flex flex-col gap-1">
                                {initials.map((initial, index) => {
                                    const number = index + 1;
                                    const key = `${exercise.id}-${number}`;
                                    return (
                                        <SetRow
                                            key={key}
                                            sessionExerciseId={exercise.id}
                                            number={number}
                                            exerciseName={exercise.name}
                                            last={exercise.last?.sets.find((s) => s.number === number) ?? null}
                                            initial={initial}
                                            saved={saved.find((s) => s.number === number) ?? null}
                                            onSaved={(set) =>
                                                setSavedSets((current) => ({
                                                    ...current,
                                                    [exercise.id]: [...(current[exercise.id] ?? []).filter((s) => s.number !== set.number), set],
                                                }))
                                            }
                                            onDeleted={(n) =>
                                                setSavedSets((current) => ({
                                                    ...current,
                                                    [exercise.id]: (current[exercise.id] ?? []).filter((s) => s.number !== n),
                                                }))
                                            }
                                            onDirtyChange={(n, dirty) => markDirty(`${exercise.id}-${n}`, dirty)}
                                        />
                                    );
                                })}
                            </ul>
                            <Button
                                className="mt-2 w-full"
                                disabled={count >= 50}
                                onClick={() => setAdded((current) => ({ ...current, [exercise.id]: (current[exercise.id] ?? 0) + 1 }))}
                            >
                                + Add set
                            </Button>
                        </section>
                    );
                })}
            </div>

            <Button variant="primary" className="mt-4 w-full" onClick={finish}>
                Finish workout
            </Button>
            <Button variant="danger" className="mt-8 w-full" onClick={() => setDialog('discard')}>
                Discard workout
            </Button>

            <ConfirmDialog
                open={dialog === 'unsaved'}
                title="Finish workout?"
                message={`${unsaved} ${unsaved === 1 ? "set isn't" : "sets aren't"} saved yet. Tap ✓ on ${unsaved === 1 ? 'it' : 'them'} to keep ${unsaved === 1 ? 'it' : 'them'}.`}
                confirmLabel="Finish anyway"
                onCancel={() => setDialog(null)}
                onConfirm={() => {
                    setDialog(null);
                    if (savedCount === 0) setDialog('empty');
                    else router.post('/session/finish', {});
                }}
            />
            <ConfirmDialog
                open={dialog === 'empty'}
                title="Nothing to save"
                message="Nothing was logged. Discard this workout?"
                confirmLabel="Discard"
                danger
                onCancel={() => setDialog(null)}
                onConfirm={discard}
            />
            <ConfirmDialog
                open={dialog === 'discard'}
                title="Discard workout?"
                message="Everything logged in this workout will be deleted."
                confirmLabel="Discard"
                danger
                onCancel={() => setDialog(null)}
                onConfirm={discard}
            />
            {session.lastSetAt ? (
                <ConfirmDialog
                    open={dialog === 'stale'}
                    title="Still going?"
                    message={`Your last set was at ${formatTime(session.lastSetAt)}. Did you forget to finish?`}
                    confirmLabel={`Finish at ${formatTime(session.lastSetAt)}`}
                    cancelLabel="Keep going"
                    onCancel={() => setDialog(null)}
                    onConfirm={() => router.post('/session/finish', { at_last_set: true }, {})}
                />
            ) : (
                <ConfirmDialog
                    open={dialog === 'stale'}
                    title="Still going?"
                    message="This workout started a long time ago and nothing was logged."
                    confirmLabel="Discard"
                    cancelLabel="Keep going"
                    danger
                    onCancel={() => setDialog(null)}
                    onConfirm={discard}
                />
            )}
        </main>
    );
}
