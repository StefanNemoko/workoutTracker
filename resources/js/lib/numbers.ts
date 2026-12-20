export type SetValue = { number: number; weight: number | null; reps: number };

const MAX_WEIGHT = 9999.99;
const MAX_REPS = 999;

/**
 * Reads a typed weight in kg. Accepts a decimal comma, as Dutch phone keyboards type it.
 * Returns null for bodyweight (empty or 0) and undefined when the text isn't a valid weight.
 */
export function parseWeight(text: string): number | null | undefined {
    const cleanText = text.trim().replace(',', '.');
    if (cleanText === '') return null;
    if (!/^(\d+(\.\d{1,2})?|\.\d{1,2})$/.test(cleanText)) return undefined;
    const weight = Number(cleanText);
    if (weight > MAX_WEIGHT) return undefined;
    return weight === 0 ? null : weight;
}

/** Reads typed reps: a whole number from 1. Undefined when invalid. */
export function parseReps(text: string): number | undefined {
    const cleanText = text.trim();
    if (!/^\d+$/.test(cleanText)) return undefined;
    const reps = Number(cleanText);
    return reps >= 1 && reps <= MAX_REPS ? reps : undefined;
}

export function formatWeight(weight: number | null): string {
    return weight === null ? '' : String(weight);
}

export function formatSet(set: SetValue): string {
    return set.weight === null ? `${set.reps} reps` : `${formatWeight(set.weight)} × ${set.reps}`;
}
