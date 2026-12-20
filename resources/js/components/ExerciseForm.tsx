import { useState, type FormEvent } from 'react';
import { api, ApiError } from '@/lib/api';
import { MUSCLE_GROUPS } from '@/lib/exercises';
import type { Exercise } from '@/types';
import { Button } from './Button';

type Props = {
    /** The exercise to rename; leave out to create one. */
    exercise?: Exercise;
    onSaved: (exercise: Exercise) => void;
};

export function ExerciseForm({ exercise, onSaved }: Props) {
    const [name, setName] = useState(exercise?.name ?? '');
    const [group, setGroup] = useState(exercise?.muscleGroup ?? 'chest');
    const [subgroup, setSubgroup] = useState(exercise?.subgroup ?? '');
    const [errors, setErrors] = useState<Record<string, string[]>>({});
    const [message, setMessage] = useState('');
    const [saving, setSaving] = useState(false);
    const subgroups = MUSCLE_GROUPS.find((muscleGroup) => muscleGroup.value === group)?.subgroups ?? [];

    async function submit(event: FormEvent) {
        event.preventDefault();
        setSaving(true);
        setErrors({});
        setMessage('');
        try {
            const exerciseValues = { name, muscle_group: group, subgroup: subgroups.length ? subgroup : null };
            const saved = exercise
                ? await api<Exercise>('PUT', `/exercises/${exercise.id}`, exerciseValues)
                : await api<Exercise>('POST', '/exercises', exerciseValues);
            onSaved(saved);
        } catch (error) {
            if (error instanceof ApiError && error.kind === 'invalid') setErrors(error.errors);
            else setMessage(error instanceof ApiError ? `${error.message} Try again.` : 'Something went wrong.');
        } finally {
            setSaving(false);
        }
    }

    const fieldError = (key: string) =>
        errors[key] && <p className="text-sm text-error">{errors[key][0]}</p>;

    return (
        <form onSubmit={submit} className="flex flex-col gap-4">
            <label className="flex flex-col gap-1">
                <span className="text-sm text-muted">Name</span>
                <input
                    value={name}
                    onChange={(event) => setName(event.target.value)}
                    className="h-11 rounded-lg border border-line bg-bg px-3"
                    required
                    maxLength={80}
                />
                {fieldError('name')}
            </label>
            <label className="flex flex-col gap-1">
                <span className="text-sm text-muted">Muscle group</span>
                <select
                    value={group}
                    onChange={(event) => {
                        setGroup(event.target.value);
                        setSubgroup('');
                    }}
                    className="h-11 rounded-lg border border-line bg-bg px-3"
                >
                    {MUSCLE_GROUPS.map((muscleGroup) => (
                        <option key={muscleGroup.value} value={muscleGroup.value}>
                            {muscleGroup.label}
                        </option>
                    ))}
                </select>
                {fieldError('muscle_group')}
            </label>
            {subgroups.length > 0 && (
                <label className="flex flex-col gap-1">
                    <span className="text-sm text-muted">Subgroup</span>
                    <select
                        value={subgroup}
                        onChange={(event) => setSubgroup(event.target.value)}
                        className="h-11 rounded-lg border border-line bg-bg px-3"
                    >
                        <option value="">Choose…</option>
                        {subgroups.map((subgroupName) => (
                            <option key={subgroupName}>{subgroupName}</option>
                        ))}
                    </select>
                    {fieldError('subgroup')}
                </label>
            )}
            {message && (
                <p role="alert" className="text-error">
                    {message}
                </p>
            )}
            <Button type="submit" variant="primary" disabled={saving}>
                {exercise ? 'Save' : 'Add exercise'}
            </Button>
        </form>
    );
}
