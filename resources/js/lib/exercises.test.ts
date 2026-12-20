import { groupExercises } from './exercises';
import type { Exercise } from '@/types';

function makeExercise(name: string, muscleGroup: string, subgroup: string | null): Exercise {
    return { id: name.length, name, muscleGroup, subgroup, isCustom: false, best: null };
}

const exercises = [makeExercise('Barbell curl', 'arms', 'Biceps'), makeExercise('Squat', 'legs', 'Quads'), makeExercise('Bench press', 'chest', null)];

it('keeps the fixed group order', () =>
    expect(groupExercises(exercises, '', null).map((exerciseGroup) => exerciseGroup.group)).toEqual(['chest', 'arms', 'legs']));

it('searches without case and hides empty groups', () =>
    expect(groupExercises(exercises, 'CURL', null).map((exerciseGroup) => exerciseGroup.group)).toEqual(['arms']));

it('filters by group', () =>
    expect(groupExercises(exercises, '', 'legs')[0].subgroups[0].exercises[0].name).toBe('Squat'));

it('orders subgroups as defined and names alphabetically', () => {
    const arms = [makeExercise('Skull crusher', 'arms', 'Triceps'), makeExercise('Hammer curl', 'arms', 'Biceps'), makeExercise('Barbell curl', 'arms', 'Biceps')];
    const [armsGroup] = groupExercises(arms, '', null);
    expect(armsGroup.subgroups.map((subgroup) => subgroup.name)).toEqual(['Biceps', 'Triceps']);
    expect(armsGroup.subgroups[0].exercises.map((groupedExercise) => groupedExercise.name)).toEqual(['Barbell curl', 'Hammer curl']);
});
