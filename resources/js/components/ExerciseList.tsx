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
    const [selectedGroup, setSelectedGroup] = useState<string | null>(null);
    const exerciseGroups = groupExercises(exercises, query, selectedGroup);

    return (
        <div>
            <input
                type="search"
                value={query}
                onChange={(event) => setQuery(event.target.value)}
                placeholder="Search exercises"
                aria-label="Search exercises"
                className="h-11 w-full rounded-lg border border-line bg-bg px-3"
            />
            <div className="-mx-4 mt-3 flex gap-2 overflow-x-auto px-4 pb-1" role="group" aria-label="Muscle group">
                {[{ value: null, label: 'All' }, ...MUSCLE_GROUPS].map((groupOption) => (
                    <button
                        key={groupOption.label}
                        type="button"
                        aria-pressed={selectedGroup === groupOption.value}
                        onClick={() => setSelectedGroup(groupOption.value)}
                        className={`min-h-9 flex-none rounded-full px-4 text-sm ${
                            selectedGroup === groupOption.value ? 'bg-primary text-on-primary' : 'bg-line text-text'
                        }`}
                    >
                        {groupOption.label}
                    </button>
                ))}
            </div>

            {exerciseGroups.length === 0 && <p className="mt-6 text-muted">No exercises found.</p>}

            {exerciseGroups.map((exerciseGroup) => (
                <section key={exerciseGroup.group} className="mt-5">
                    <h2 className="text-lg font-bold">{exerciseGroup.label}</h2>
                    {exerciseGroup.subgroups.map((subgroup) => (
                        <div key={subgroup.name ?? 'all'}>
                            {subgroup.name && <h3 className="mt-3 text-sm text-muted">{subgroup.name}</h3>}
                            <ul>
                                {subgroup.exercises.map((exercise) => (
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
