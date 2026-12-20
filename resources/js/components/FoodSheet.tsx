import { useState, type FormEvent } from 'react';
import { api, ApiError } from '@/lib/api';
import { nutrients, parseAmount, type Food, type FoodEntry } from '@/lib/food';
import { formatDay } from '@/lib/time';
import { BarcodeScanner } from './BarcodeScanner';
import { Button } from './Button';
import { FoodForm, type FoodValues } from './FoodForm';
import { Sheet } from './Sheet';

type Lookup = { barcode: string; food: Food | null; grams: number | null; known: FoodValues | null; unavailable: boolean };

type Props = {
    date: string;
    /** The entry to change; leave out to scan a new food. */
    entry?: FoodEntry;
    onClose: () => void;
    /** Something was saved; the page should refresh. */
    onChanged: () => void;
};

function problem(error: unknown): string {
    return error instanceof ApiError ? (error.kind === 'invalid' ? error.message : `${error.message} Try again.`) : 'Something went wrong.';
}

/** Scan a barcode, see its calories, and enter how much was eaten. */
export function FoodSheet({ date, entry, onClose, onChanged }: Props) {
    // Stays the same when a failed save is retried, so it can't be added twice.
    const [uuid] = useState(() => entry?.uuid ?? crypto.randomUUID());
    const [food, setFood] = useState<Food | null>(entry?.food ?? null);
    const [grams, setGrams] = useState(entry ? String(entry.grams) : '');
    const [missing, setMissing] = useState<Lookup | null>(null);
    const [correcting, setCorrecting] = useState(false);
    const [typed, setTyped] = useState('');
    const [busy, setBusy] = useState(false);
    const [message, setMessage] = useState('');

    async function run(action: () => Promise<void>) {
        setBusy(true);
        setMessage('');
        try {
            await action();
        } catch (error) {
            setMessage(problem(error));
        } finally {
            setBusy(false);
        }
    }

    const lookup = (barcode: string) =>
        run(async () => {
            const result = await api<Lookup>('GET', `/foods/barcode/${encodeURIComponent(barcode)}`);
            if (!result.food) return setMissing(result);
            setFood(result.food);
            setGrams(result.grams === null ? '' : String(result.grams));
        });

    function save(event: FormEvent) {
        event.preventDefault();
        const amount = parseAmount(grams, 9999);
        if (!amount) return setMessage('Enter how many grams, like 150.');
        run(async () => {
            await api('PUT', `/food-logs/${uuid}`, { food_id: food!.id, eaten_on: date, grams: amount });
            onChanged();
            onClose();
        });
    }

    const remove = () =>
        run(async () => {
            await api('DELETE', `/food-logs/${uuid}`);
            onChanged();
            onClose();
        });

    const alert = message && (
        <p role="alert" className="text-error">
            {message}
        </p>
    );

    if (food && correcting) {
        return (
            <Sheet title="Correct values" onClose={onClose}>
                <FoodForm
                    food={food}
                    barcode={food.barcode}
                    onSaved={(saved) => {
                        setFood(saved);
                        setCorrecting(false);
                        onChanged();
                    }}
                />
            </Sheet>
        );
    }

    if (food) {
        const eaten = nutrients([{ food, grams: parseAmount(grams, 9999) ?? 0 }]);
        return (
            <Sheet title={food.name} onClose={onClose}>
                <form onSubmit={save} className="flex flex-col gap-4">
                    <div className="rounded-2xl bg-card p-4">
                        {food.brand && <p className="text-sm text-muted">{food.brand}</p>}
                        <p>
                            <b className="text-2xl tabular-nums">{Math.round(food.kcal)} kcal</b> <span className="text-muted">per 100 g</span>
                        </p>
                        <button type="button" onClick={() => setCorrecting(true)} className="min-h-10 text-sm text-muted underline">
                            Correct values
                        </button>
                    </div>
                    <label className="flex flex-col gap-1">
                        <span className="text-sm text-muted">How much did you have? (g, or ml for drinks)</span>
                        <input
                            type="text"
                            inputMode="decimal"
                            autoFocus
                            value={grams}
                            onChange={(e) => setGrams(e.target.value)}
                            onFocus={(e) => e.target.select()}
                            className="h-12 rounded-lg border border-line bg-bg px-3"
                        />
                    </label>
                    <p aria-live="polite">
                        <b className="text-2xl tabular-nums">{eaten.kcal} kcal</b>
                        <span className="block text-sm text-muted">
                            {eaten.protein} g protein · {eaten.carbs} g carbs · {eaten.fat} g fat
                        </span>
                    </p>
                    {alert}
                    <Button type="submit" variant="primary" disabled={busy}>
                        {entry ? 'Save' : `Add to ${formatDay(date).replace(/^[TY]/, (c) => c.toLowerCase())}`}
                    </Button>
                    {entry && (
                        <Button variant="danger" disabled={busy} onClick={remove}>
                            Remove
                        </Button>
                    )}
                </form>
            </Sheet>
        );
    }

    if (missing) {
        return (
            <Sheet title="Add this product" onClose={onClose}>
                <p className="mb-4">
                    {missing.unavailable ? "Couldn't reach the product database." : missing.known ? 'Some values of this product are missing.' : "This product isn't known yet."}{' '}
                    Copy the values from the label once, and the next scan will find them.
                </p>
                <FoodForm barcode={missing.barcode} values={missing.known} onSaved={setFood} />
            </Sheet>
        );
    }

    return (
        <Sheet title="Scan a barcode" onClose={onClose}>
            <div className="flex flex-col gap-4">
                {busy ? <p className="rounded-2xl bg-card p-4">Looking it up…</p> : !message && <BarcodeScanner onScan={lookup} />}
                {alert}
                {message && !busy && <Button onClick={() => setMessage('')}>Scan again</Button>}
                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        lookup(typed.replace(/\s/g, ''));
                    }}
                    className="flex items-end gap-2"
                >
                    <label className="flex flex-1 flex-col gap-1">
                        <span className="text-sm text-muted">Or type the barcode</span>
                        <input
                            type="text"
                            inputMode="numeric"
                            required
                            value={typed}
                            onChange={(e) => setTyped(e.target.value)}
                            className="h-11 w-full min-w-0 rounded-lg border border-line bg-bg px-3"
                        />
                    </label>
                    <Button type="submit" disabled={busy} className="h-11">
                        Look up
                    </Button>
                </form>
            </div>
        </Sheet>
    );
}
