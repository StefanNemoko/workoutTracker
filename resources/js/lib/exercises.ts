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
    subgroups: { name: string | null; exercises: Exercise[] }[];
};

export function groupExercises(exercises: Exercise[], query: string, selectedGroup: string | null): ExerciseGroup[] {
    const search = query.trim().toLowerCase();
    const matchingExercises = exercises
        .filter((exercise) => exercise.name.toLowerCase().includes(search))
        .sort((exerciseA, exerciseB) => exerciseA.name.localeCompare(exerciseB.name));

    return MUSCLE_GROUPS.filter((muscleGroup) => selectedGroup === null || muscleGroup.value === selectedGroup)
        .map((muscleGroup) => {
            const exercisesInGroup = matchingExercises.filter((exercise) => exercise.muscleGroup === muscleGroup.value);
            const subgroupNames = muscleGroup.subgroups.length ? muscleGroup.subgroups : [null];
            return {
                group: muscleGroup.value,
                label: muscleGroup.label,
                subgroups: subgroupNames
                    .map((name) => ({ name, exercises: exercisesInGroup.filter((exercise) => exercise.subgroup === name) }))
                    .filter((subgroup) => subgroup.exercises.length > 0),
            };
        })
        .filter((exerciseGroup) => exerciseGroup.subgroups.length > 0);
}
