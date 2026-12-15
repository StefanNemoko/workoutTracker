import { useState, type ReactNode } from 'react';
import { groupExercises, MUSCLE_GROUPS } from '@/lib/exercises';
import type { Exercise } from '@/types';

type Props = {
    exercises: Exercise[];
    onSelect: (exercise: Exercise) => void;
    /** Extra content at the end of a row, such as an edit button. */
    rowAction?: (exercise: Exercise) => ReactNode;
};

export function ExerciseList({ exercises, onSelect, rowAction }: Props) {
    const [query, setQuery] = useState('');
    const [group, setGroup] = useState<string | null>(null);
    const groups = groupExercises(exercises, query, group);

    return (
        <div>
            <input
                type="search"
                value={query}
                onChange={(e) => setQuery(e.target.value)}
                placeholder="Search exercises"
                aria-label="Search exercises"
                className="h-11 w-full rounded-lg border border-line bg-bg px-3"
            />
            <div className="-mx-4 mt-3 flex gap-2 overflow-x-auto px-4 pb-1" role="group" aria-label="Muscle group">
                {[{ value: null, label: 'All' }, ...MUSCLE_GROUPS].map((g) => (
                    <button
                        key={g.label}
                        type="button"
                        aria-pressed={group === g.value}
                        onClick={() => setGroup(g.value)}
                        className={`min-h-9 flex-none rounded-full px-4 text-sm ${
                            group === g.value ? 'bg-primary text-on-primary' : 'bg-line text-text'
                        }`}
                    >
                        {g.label}
                    </button>
                ))}
            </div>

            {groups.length === 0 && <p className="mt-6 text-muted">No exercises found.</p>}

            {groups.map((g) => (
                <section key={g.group} className="mt-5">
                    <h2 className="text-lg font-bold">{g.label}</h2>
                    {g.subgroups.map((s) => (
                        <div key={s.name ?? 'all'}>
                            {s.name && <h3 className="mt-3 text-sm text-muted">{s.name}</h3>}
                            <ul>
                                {s.items.map((exercise) => (
                                    <li key={exercise.id} className="flex items-center border-b border-line">
                                        <button
                                            type="button"
                                            onClick={() => onSelect(exercise)}
                                            className="flex min-h-12 flex-1 items-center justify-between gap-3 py-2 text-left"
                                        >
                                            <span>{exercise.name}</span>
                                            <span className="text-sm text-muted">{exercise.best ?? 'Not done yet'} ›</span>
                                        </button>
                                        {rowAction?.(exercise)}
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ))}
                </section>
            ))}
        </div>
    );
}
