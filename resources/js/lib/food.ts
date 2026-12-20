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
    const sumNutrient = (key: keyof Nutrients) => Math.round(entries.reduce((total, { food, grams }) => total + ((food[key] ?? 0) * grams) / 100, 0));
    return { kcal: sumNutrient('kcal'), protein: sumNutrient('protein'), carbs: sumNutrient('carbs'), fat: sumNutrient('fat') };
}

/** Reads a typed number with up to one decimal, accepting a decimal comma. Undefined when invalid. */
export function parseAmount(text: string, max: number): number | undefined {
    const cleanText = text.trim().replace(',', '.');
    if (!/^\d+(\.\d)?$/.test(cleanText)) return undefined;
    const amount = Number(cleanText);
    return amount <= max ? amount : undefined;
}
