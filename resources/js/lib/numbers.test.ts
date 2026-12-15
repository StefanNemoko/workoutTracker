import { formatSet, formatWeight, parseReps, parseWeight } from './numbers';

it.each([
    ['82,5', 82.5],
    ['82.5', 82.5],
    [' 80 ', 80],
    ['', null],
    ['0', null],
    ['abc', undefined],
    ['-5', undefined],
    ['80.555', undefined],
    ['10000', undefined],
])('weight %s', (text, value) => expect(parseWeight(text)).toBe(value));

it.each([
    ['7', 7],
    ['0', undefined],
    ['', undefined],
    ['2.5', undefined],
    ['1000', undefined],
])('reps %s', (text, value) => expect(parseReps(text)).toBe(value));

it('formats sets', () => {
    expect(formatSet({ number: 1, weight: 82.5, reps: 6 })).toBe('82.5 × 6');
    expect(formatSet({ number: 1, weight: null, reps: 12 })).toBe('12 reps');
});

it('formats weights', () => {
    expect(formatWeight(80)).toBe('80');
    expect(formatWeight(null)).toBe('');
});
