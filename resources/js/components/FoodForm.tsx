import { useState, type FormEvent } from 'react';
import { api, ApiError } from '@/lib/api';
import { parseAmount, type Food } from '@/lib/food';
import { Button } from './Button';

export type FoodValues = Partial<Omit<Food, 'id' | 'barcode' | 'kcal'>> & { kcal?: number | null };

type Props = {
    /** The food to correct; leave out to add one. */
    food?: Food;
    barcode: string | null;
    values?: FoodValues | null;
    onSaved: (food: Food) => void;
};

const fields = [
    { key: 'kcal', label: 'Calories (kcal)', max: 900 },
    { key: 'protein', label: 'Protein (g)', max: 100 },
    { key: 'carbs', label: 'Carbs (g)', max: 100 },
    { key: 'fat', label: 'Fat (g)', max: 100 },
] as const;

export function FoodForm({ food, barcode, values, onSaved }: Props) {
    const start = food ?? values ?? {};
    const [name, setName] = useState(start.name ?? '');
    const [texts, setTexts] = useState(() => Object.fromEntries(fields.map(({ key }) => [key, start[key] == null ? '' : String(start[key])])));
    const [message, setMessage] = useState('');
    const [saving, setSaving] = useState(false);

    async function submit(event: FormEvent) {
        event.preventDefault();
        const body: Record<string, unknown> = { name, brand: start.brand ?? null, barcode };
        for (const { key, label, max } of fields) {
            const value = texts[key].trim() === '' && key !== 'kcal' ? null : parseAmount(texts[key], max);
            if (value === undefined) return setMessage(`${label}: enter a number from 0 to ${max}, with at most one decimal.`);
            body[key] = value;
        }
        setSaving(true);
        setMessage('');
        try {
            onSaved(food ? await api<Food>('PUT', `/foods/${food.id}`, body) : await api<Food>('POST', '/foods', body));
        } catch (error) {
            setMessage(error instanceof ApiError ? error.message : 'Something went wrong.');
            setSaving(false);
        }
    }

    return (
        <form onSubmit={submit} className="flex flex-col gap-4">
            <label className="flex flex-col gap-1">
                <span className="text-sm text-muted">Name</span>
                <input value={name} onChange={(e) => setName(e.target.value)} required maxLength={120} className="h-11 rounded-lg border border-line bg-bg px-3" />
            </label>
            <p className="text-sm text-muted">Per 100 g, or per 100 ml for drinks. Only calories are required.</p>
            <div className="grid grid-cols-2 gap-3">
                {fields.map(({ key, label }) => (
                    <label key={key} className="flex flex-col gap-1">
                        <span className="text-sm text-muted">{label}</span>
                        <input
                            type="text"
                            inputMode="decimal"
                            value={texts[key]}
                            onChange={(e) => setTexts({ ...texts, [key]: e.target.value })}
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
