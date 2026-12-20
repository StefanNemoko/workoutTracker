import { useState, type FormEvent } from 'react';
import { api, ApiError } from '@/lib/api';
import { parseAmount, type Food } from '@/lib/food';
import { Button } from './Button';

export type PrefillValues = Partial<Omit<Food, 'id' | 'barcode' | 'kcal'>> & { kcal?: number | null };

type Props = {
    /** The food to correct; leave out to add one. */
    food?: Food;
    barcode: string | null;
    prefillValues?: PrefillValues | null;
    onSaved: (food: Food) => void;
};

const nutrientFields = [
    { key: 'kcal', label: 'Calories (kcal)', max: 900 },
    { key: 'protein', label: 'Protein (g)', max: 100 },
    { key: 'carbs', label: 'Carbs (g)', max: 100 },
    { key: 'fat', label: 'Fat (g)', max: 100 },
] as const;

export function FoodForm({ food, barcode, prefillValues, onSaved }: Props) {
    const initialValues = food ?? prefillValues ?? {};
    const [name, setName] = useState(initialValues.name ?? '');
    const [fieldTexts, setFieldTexts] = useState(() => Object.fromEntries(nutrientFields.map(({ key }) => [key, initialValues[key] == null ? '' : String(initialValues[key])])));
    const [message, setMessage] = useState('');
    const [saving, setSaving] = useState(false);

    async function submit(event: FormEvent) {
        event.preventDefault();
        const foodValues: Record<string, unknown> = { name, brand: initialValues.brand ?? null, barcode };
        for (const { key, label, max } of nutrientFields) {
            const parsedValue = fieldTexts[key].trim() === '' && key !== 'kcal' ? null : parseAmount(fieldTexts[key], max);
            if (parsedValue === undefined) return setMessage(`${label}: enter a number from 0 to ${max}, with at most one decimal.`);
            foodValues[key] = parsedValue;
        }
        setSaving(true);
        setMessage('');
        try {
            onSaved(food ? await api<Food>('PUT', `/foods/${food.id}`, foodValues) : await api<Food>('POST', '/foods', foodValues));
        } catch (error) {
            setMessage(error instanceof ApiError ? error.message : 'Something went wrong.');
            setSaving(false);
        }
    }

    return (
        <form onSubmit={submit} className="flex flex-col gap-4">
            <label className="flex flex-col gap-1">
                <span className="text-sm text-muted">Name</span>
                <input value={name} onChange={(event) => setName(event.target.value)} required maxLength={120} className="h-11 rounded-lg border border-line bg-bg px-3" />
            </label>
            <p className="text-sm text-muted">Per 100 g, or per 100 ml for drinks. Only calories are required.</p>
            <div className="grid grid-cols-2 gap-3">
                {nutrientFields.map(({ key, label }) => (
                    <label key={key} className="flex flex-col gap-1">
                        <span className="text-sm text-muted">{label}</span>
                        <input
                            type="text"
                            inputMode="decimal"
                            value={fieldTexts[key]}
                            onChange={(event) => setFieldTexts({ ...fieldTexts, [key]: event.target.value })}
                            className="h-11 w-full min-w-0 rounded-lg border border-line bg-bg px-3"
                        />
                    </label>
                ))}
            </div>
            {message && (
                <p role="alert" className="text-error">
                    {message}
                </p>
            )}
            <Button type="submit" variant="primary" disabled={saving}>
                Save
            </Button>
        </form>
    );
}
