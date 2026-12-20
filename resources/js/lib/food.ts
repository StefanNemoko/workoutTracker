export type Food = {
    id: number;
    barcode: string | null;
    name: string;
    brand: string | null;
    /** Nutrition per 100 g, or per 100 ml for drinks. */
    kcal: number;
    protein: number | null;
    carbs: number | null;
    fat: number | null;
};

export type FoodEntry = { uuid: string; grams: number; food: Food };

export type Nutrients = { kcal: number; protein: number; carbs: number; fat: number };

/** What was eaten in total. Unknown values count as 0. */
export function nutrients(entries: Pick<FoodEntry, 'food' | 'grams'>[]): Nutrients {
    const sum = (key: keyof Nutrients) => Math.round(entries.reduce((total, { food, grams }) => total + ((food[key] ?? 0) * grams) / 100, 0));
    return { kcal: sum('kcal'), protein: sum('protein'), carbs: sum('carbs'), fat: sum('fat') };
}

/** Reads a typed number with up to one decimal, accepting a decimal comma. Undefined when invalid. */
export function parseAmount(text: string, max: number): number | undefined {
    const clean = text.trim().replace(',', '.');
    if (!/^\d+(\.\d)?$/.test(clean)) return undefined;
    const value = Number(clean);
    return value <= max ? value : undefined;
}
