import { useEffect, useState } from 'react';
import { api, ApiError } from '@/lib/api';
import { formatSet, formatWeight, parseReps, parseWeight, type SetValue } from '@/lib/numbers';
import { ConfirmDialog } from './ConfirmDialog';

type Props = {
    sessionExerciseId: number;
    number: number;
    /** Used in labels, e.g. "Set 2 of Bench press". */
    exerciseName?: string;
    last: SetValue | null;
    initial: { weight: string; reps: string };
    saved: SetValue | null;
    onSaved: (set: SetValue) => void;
    onDeleted: (number: number) => void;
    /** Whether the row holds typed values that aren't saved. Untouched prefilled values don't count. */
    onDirtyChange: (number: number, dirty: boolean) => void;
};

type Message = { text: string; login?: boolean };

const messages = {
    offline: 'No connection. Tap ✓ to try again.',
    server: "Couldn't save. Tap ✓ to try again.",
    invalid: "Couldn't save. Tap ✓ to try again.",
    login: "You've been logged out. Log in again to save this set.",
};

function asText(set: SetValue) {
    return { weight: formatWeight(set.weight), reps: String(set.reps) };
}

function sameValues(weight: string, reps: string, set: SetValue) {
    return parseWeight(weight) === set.weight && parseReps(reps) === set.reps;
}

export function SetRow({ sessionExerciseId, number, exerciseName, last, initial, saved: savedProp, onSaved, onDeleted, onDirtyChange }: Props) {
    const [saved, setSaved] = useState<SetValue | null>(savedProp);
    const initialText = saved ? asText(saved) : initial;
    const [weight, setWeight] = useState(initialText.weight);
    const [reps, setReps] = useState(initialText.reps);
    const [saving, setSaving] = useState(false);
    const [message, setMessage] = useState<Message | null>(null);
    const [confirmDelete, setConfirmDelete] = useState(false);
    // Typed into since the row was last saved or prefilled.
    const [touched, setTouched] = useState(false);

    const dirty = saved ? !sameValues(weight, reps, saved) : touched;
    const isSaved = saved !== null && !dirty && !saving;

    useEffect(() => onDirtyChange(number, dirty || saving), [dirty, saving, number, onDirtyChange]);

    // When fresh data arrives (e.g. after returning to the app), take it unless the row was changed.
    useEffect(() => {
        if (saving || dirty) return;
        setSaved(savedProp);
        if (savedProp) {
            setWeight(formatWeight(savedProp.weight));
            setReps(String(savedProp.reps));
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [savedProp?.weight, savedProp?.reps, savedProp === null]);

    // An untouched, unsaved row follows its prefill, e.g. when the set above gets saved.
    useEffect(() => {
        if (saved || touched) return;
        setWeight(initial.weight);
        setReps(initial.reps);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [initial.weight, initial.reps]);

    const label = `Set ${number}${exerciseName ? ` of ${exerciseName}` : ''}`;

    async function save() {
        if (isSaved) {
            setConfirmDelete(true);
            return;
        }
        const parsedWeight = parseWeight(weight);
        const parsedReps = parseReps(reps);
        if (parsedWeight === undefined) return setMessage({ text: 'Enter a weight in kg, like 82.5, or leave it empty.' });
        if (parsedReps === undefined) return setMessage({ text: 'Enter reps as a whole number from 1.' });

        setSaving(true);
        setMessage(null);
        try {
            const savedSet = await api<SetValue>('PUT', `/session-exercises/${sessionExerciseId}/sets/${number}`, {
                weight: parsedWeight,
                reps: parsedReps,
            });
            setWeight(formatWeight(savedSet.weight));
            setReps(String(savedSet.reps));
            setSaved(savedSet);
            setTouched(false);
            onSaved(savedSet);
        } catch (error) {
            const kind = error instanceof ApiError ? error.kind : 'server';
            setMessage({ text: messages[kind], login: kind === 'login' });
        } finally {
            setSaving(false);
        }
    }

    async function remove() {
        setConfirmDelete(false);
        setSaving(true);
        setMessage(null);
        try {
            await api('DELETE', `/session-exercises/${sessionExerciseId}/sets/${number}`);
            setSaved(null);
            onDeleted(number);
        } catch (error) {
            const kind = error instanceof ApiError ? error.kind : 'server';
            setMessage({ text: kind === 'offline' ? 'No connection. Try again.' : messages[kind], login: kind === 'login' });
        } finally {
            setSaving(false);
        }
    }

    return (
        <li className={`rounded-lg px-1 py-1 ${isSaved ? 'bg-saved' : ''}`}>
            <div className="grid grid-cols-[1.25rem_4rem_1fr_1fr_2.75rem] items-center gap-1.5">
                <span className="text-center text-xs text-muted">{number}</span>
                <span className="text-center text-xs text-muted">{last ? formatSet(last) : '–'}</span>
                <input
                    type="text"
                    inputMode="decimal"
                    aria-label={`${label}, kg`}
                    value={weight}
                    onChange={(event) => {
                        setWeight(event.target.value);
                        setTouched(true);
                    }}
                    className="h-10 w-full min-w-0 rounded-lg border border-line bg-bg text-center"
                />
                <input
                    type="text"
                    inputMode="numeric"
                    aria-label={`${label}, reps`}
                    value={reps}
                    onChange={(event) => {
                        setReps(event.target.value);
                        setTouched(true);
                    }}
                    className="h-10 w-full min-w-0 rounded-lg border border-line bg-bg text-center"
                />
                <button
                    type="button"
                    aria-label={`Save ${label.charAt(0).toLowerCase()}${label.slice(1)}`}
                    aria-pressed={isSaved}
                    aria-busy={saving}
                    onClick={save}
                    disabled={saving}
                    className={`h-10 rounded-lg font-bold ${isSaved ? 'bg-primary text-on-primary' : 'bg-line text-text'} ${saving ? 'animate-pulse' : ''}`}
                >
                    ✓
                </button>
            </div>
            {message && (
                <p role="alert" className="mt-1 px-1 text-sm text-error">
                    {message.text}{' '}
                    {message.login && (
                        <a href="/login" target="_blank" rel="noopener" className="underline">
                            Log in again
                        </a>
                    )}
                </p>
            )}
            <ConfirmDialog
                open={confirmDelete}
                title={`Delete set ${number}?`}
                message={saved ? `${formatSet(saved)} will be removed.` : ''}
                confirmLabel="Delete"
                danger
                onCancel={() => setConfirmDelete(false)}
                onConfirm={remove}
            />
        </li>
    );
}
