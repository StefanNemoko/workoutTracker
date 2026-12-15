import type { Exercise } from '@/types';

/** Mirrors App\Enums\MuscleGroup: groups in display order, with their subgroups. */
export const MUSCLE_GROUPS: { value: string; label: string; subgroups: string[] }[] = [
    { value: 'chest', label: 'Chest', subgroups: [] },
    { value: 'back', label: 'Back', subgroups: ['Lats', 'Upper back', 'Lower back'] },
    { value: 'shoulders', label: 'Shoulders', subgroups: ['Front', 'Side and rear'] },
    { value: 'arms', label: 'Arms', subgroups: ['Biceps', 'Triceps', 'Forearms'] },
    { value: 'legs', label: 'Legs', subgroups: ['Quads', 'Hamstrings and glutes', 'Calves'] },
    { value: 'core', label: 'Core', subgroups: [] },
];

export type ExerciseGroup = {
    group: string;
    label: string;
    subgroups: { name: string | null; items: Exercise[] }[];
};

export function groupExercises(items: Exercise[], query: string, group: string | null): ExerciseGroup[] {
    const search = query.trim().toLowerCase();
    const matches = items
        .filter((e) => e.name.toLowerCase().includes(search))
        .sort((a, b) => a.name.localeCompare(b.name));

    return MUSCLE_GROUPS.filter((g) => group === null || g.value === group)
        .map((g) => {
            const inGroup = matches.filter((e) => e.muscleGroup === g.value);
            const names = g.subgroups.length ? g.subgroups : [null];
            return {
                group: g.value,
                label: g.label,
                subgroups: names
                    .map((name) => ({ name, items: inGroup.filter((e) => e.subgroup === name) }))
                    .filter((s) => s.items.length > 0),
            };
        })
        .filter((g) => g.subgroups.length > 0);
}
