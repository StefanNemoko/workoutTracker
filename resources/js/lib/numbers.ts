export type SetValue = { number: number; weight: number | null; reps: number };

const MAX_WEIGHT = 9999.99;
const MAX_REPS = 999;

/**
 * Reads a typed weight in kg. Accepts a decimal comma, as Dutch phone keyboards type it.
 * Returns null for bodyweight (empty or 0) and undefined when the text isn't a valid weight.
 */
export function parseWeight(text: string): number | null | undefined {
    const clean = text.trim().replace(',', '.');
    if (clean === '') return null;
    if (!/^(\d+(\.\d{1,2})?|\.\d{1,2})$/.test(clean)) return undefined;
    const value = Number(clean);
    if (value > MAX_WEIGHT) return undefined;
    return value === 0 ? null : value;
}

/** Reads typed reps: a whole number from 1. Undefined when invalid. */
export function parseReps(text: string): number | undefined {
    const clean = text.trim();
    if (!/^\d+$/.test(clean)) return undefined;
    const value = Number(clean);
    return value >= 1 && value <= MAX_REPS ? value : undefined;
}

export function formatWeight(weight: number | null): string {
    return weight === null ? '' : String(weight);
}

export function formatSet(set: SetValue): string {
    return set.weight === null ? `${set.reps} reps` : `${formatWeight(set.weight)} × ${set.reps}`;
}
