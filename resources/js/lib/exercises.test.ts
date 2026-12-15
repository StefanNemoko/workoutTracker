import { groupExercises } from './exercises';
import type { Exercise } from '@/types';

function ex(name: string, muscleGroup: string, subgroup: string | null): Exercise {
    return { id: name.length, name, muscleGroup, subgroup, isCustom: false, best: null };
}

const items = [ex('Barbell curl', 'arms', 'Biceps'), ex('Squat', 'legs', 'Quads'), ex('Bench press', 'chest', null)];

it('keeps the fixed group order', () =>
    expect(groupExercises(items, '', null).map((g) => g.group)).toEqual(['chest', 'arms', 'legs']));

it('searches without case and hides empty groups', () =>
    expect(groupExercises(items, 'CURL', null).map((g) => g.group)).toEqual(['arms']));

it('filters by group', () =>
    expect(groupExercises(items, '', 'legs')[0].subgroups[0].items[0].name).toBe('Squat'));

it('orders subgroups as defined and names alphabetically', () => {
    const arms = [ex('Skull crusher', 'arms', 'Triceps'), ex('Hammer curl', 'arms', 'Biceps'), ex('Barbell curl', 'arms', 'Biceps')];
    const [group] = groupExercises(arms, '', null);
    expect(group.subgroups.map((s) => s.name)).toEqual(['Biceps', 'Triceps']);
    expect(group.subgroups[0].items.map((e) => e.name)).toEqual(['Barbell curl', 'Hammer curl']);
});
