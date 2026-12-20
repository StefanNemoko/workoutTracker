import { useState, type FormEvent } from 'react';
import { api, ApiError } from '@/lib/api';
import { nutrients, parseAmount, type Food, type FoodEntry } from '@/lib/food';
import { formatDay } from '@/lib/time';
import { BarcodeScanner } from './BarcodeScanner';
import { Button } from './Button';
import { FoodForm, type PrefillValues } from './FoodForm';
import { Sheet } from './Sheet';

type BarcodeLookup = { barcode: string; food: Food | null; suggestedGrams: number | null; incompleteProduct: PrefillValues | null; lookupFailed: boolean };

type Props = {
    date: string;
    /** The entry to change; leave out to scan a new food. */
    entry?: FoodEntry;
    onClose: () => void;
    /** Something was saved; the page should refresh. */
    onChanged: () => void;
};

function errorText(error: unknown): string {
    return error instanceof ApiError ? (error.kind === 'invalid' ? error.message : `${error.message} Try again.`) : 'Something went wrong.';
}

/** Scan a barcode, see its calories, and enter how much was eaten. */
export function FoodSheet({ date, entry, onClose, onChanged }: Props) {
    // Stays the same when a failed save is retried, so it can't be added twice.
    const [uuid] = useState(() => entry?.uuid ?? crypto.randomUUID());
    const [food, setFood] = useState<Food | null>(entry?.food ?? null);
    const [grams, setGrams] = useState(entry ? String(entry.grams) : '');
    const [unknownProduct, setUnknownProduct] = useState<BarcodeLookup | null>(null);
    const [correcting, setCorrecting] = useState(false);
    const [typedBarcode, setTypedBarcode] = useState('');
    const [requestPending, setRequestPending] = useState(false);
    const [message, setMessage] = useState('');

    async function runRequest(action: () => Promise<void>) {
        setRequestPending(true);
        setMessage('');
        try {
            await action();
        } catch (error) {
            setMessage(errorText(error));
        } finally {
            setRequestPending(false);
        }
    }

    const lookUpBarcode = (barcode: string) =>
        runRequest(async () => {
            const lookupResult = await api<BarcodeLookup>('GET', `/foods/barcode/${encodeURIComponent(barcode)}`);
            if (!lookupResult.food) return setUnknownProduct(lookupResult);
            setFood(lookupResult.food);
            setGrams(lookupResult.suggestedGrams === null ? '' : String(lookupResult.suggestedGrams));
        });

    function save(event: FormEvent) {
        event.preventDefault();
        const parsedGrams = parseAmount(grams, 9999);
        if (!parsedGrams) return setMessage('Enter how many grams, like 150.');
        runRequest(async () => {
            await api('PUT', `/food-logs/${uuid}`, { food_id: food!.id, eaten_on: date, grams: parsedGrams });
            onChanged();
            onClose();
        });
    }

    const remove = () =>
        runRequest(async () => {
            await api('DELETE', `/food-logs/${uuid}`);
            onChanged();
            onClose();
        });

    const errorAlert = message && (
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
        const eatenNutrients = nutrients([{ food, grams: parseAmount(grams, 9999) ?? 0 }]);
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
                            onChange={(event) => setGrams(event.target.value)}
                            onFocus={(event) => event.target.select()}
                            className="h-12 rounded-lg border border-line bg-bg px-3"
                        />
                    </label>
                    <p aria-live="polite">
                        <b className="text-2xl tabular-nums">{eatenNutrients.kcal} kcal</b>
                        <span className="block text-sm text-muted">
                            {eatenNutrients.protein} g protein · {eatenNutrients.carbs} g carbs · {eatenNutrients.fat} g fat
                        </span>
                    </p>
                    {errorAlert}
                    <Button type="submit" variant="primary" disabled={requestPending}>
                        {entry ? 'Save' : `Add to ${formatDay(date).replace(/^[TY]/, (firstLetter) => firstLetter.toLowerCase())}`}
                    </Button>
                    {entry && (
                        <Button variant="danger" disabled={requestPending} onClick={remove}>
                            Remove
                        </Button>
                    )}
                </form>
            </Sheet>
        );
    }

    if (unknownProduct) {
        return (
            <Sheet title="Add this product" onClose={onClose}>
                <p className="mb-4">
                    {unknownProduct.lookupFailed ? "Couldn't reach the product database." : unknownProduct.incompleteProduct ? 'Some values of this product are missing.' : "This product isn't known yet."}{' '}
                    Copy the values from the label once, and the next scan will find them.
                </p>
                <FoodForm barcode={unknownProduct.barcode} prefillValues={unknownProduct.incompleteProduct} onSaved={setFood} />
            </Sheet>
        );
    }

    return (
        <Sheet title="Scan a barcode" onClose={onClose}>
            <div className="flex flex-col gap-4">
                {requestPending ? <p className="rounded-2xl bg-card p-4">Looking it up…</p> : !message && <BarcodeScanner onScan={lookUpBarcode} />}
                {errorAlert}
                {message && !requestPending && <Button onClick={() => setMessage('')}>Scan again</Button>}
                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        lookUpBarcode(typedBarcode.replace(/\s/g, ''));
                    }}
                    className="flex items-end gap-2"
                >
                    <label className="flex flex-1 flex-col gap-1">
                        <span className="text-sm text-muted">Or type the barcode</span>
                        <input
                            type="text"
                            inputMode="numeric"
                            required
                            value={typedBarcode}
                            onChange={(event) => setTypedBarcode(event.target.value)}
                            className="h-11 w-full min-w-0 rounded-lg border border-line bg-bg px-3"
                        />
                    </label>
                    <Button type="submit" disabled={requestPending} className="h-11">
                        Look up
                    </Button>
                </form>
            </div>
        </Sheet>
    );
}
