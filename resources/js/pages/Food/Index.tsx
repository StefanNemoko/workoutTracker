import { Link, router } from '@inertiajs/react';
import { useCallback, useState } from 'react';
import { AppLayout } from '@/components/AppLayout';
import { Button } from '@/components/Button';
import { FoodSheet } from '@/components/FoodSheet';
import { nutrients, type FoodEntry } from '@/lib/food';
import { formatDay, localDay } from '@/lib/time';

type Props = { date: string; entries: FoodEntry[] };

export default function FoodIndex({ date, entries }: Props) {
    const [sheetEntry, setSheetEntry] = useState<FoodEntry | 'new' | null>(null);
    const closeSheet = useCallback(() => setSheetEntry(null), []);
    const dayTotal = nutrients(entries);

    return (
        <AppLayout
            title="Food"
            action={
                <Button variant="primary" onClick={() => setSheetEntry('new')}>
                    Scan
                </Button>
            }
        >
            <nav aria-label="Day" className="mb-3 flex items-center justify-between">
                <Link href={`/food?date=${localDay(date, -1)}`} aria-label="Previous day" className="flex min-h-10 min-w-10 items-center justify-center text-xl">
                    ‹
                </Link>
                <b>{formatDay(date)}</b>
                {date < localDay() ? (
                    <Link href={`/food?date=${localDay(date, 1)}`} aria-label="Next day" className="flex min-h-10 min-w-10 items-center justify-center text-xl">
                        ›
                    </Link>
                ) : (
                    <span className="min-w-10" />
                )}
            </nav>

            <div className="mb-4 rounded-2xl bg-card p-4">
                <b className="text-3xl tabular-nums">{dayTotal.kcal} kcal</b>
                <p className="text-sm text-muted">
                    {dayTotal.protein} g protein · {dayTotal.carbs} g carbs · {dayTotal.fat} g fat
                </p>
            </div>

            {entries.length === 0 ? (
                <p className="p-4 text-center text-muted">Nothing logged. Scan a product to start.</p>
            ) : (
                <ul className="flex flex-col gap-2">
                    {entries.map((entry) => (
                        <li key={entry.uuid}>
                            <button type="button" onClick={() => setSheetEntry(entry)} className="flex w-full items-center justify-between gap-3 rounded-2xl bg-card p-3 text-left">
                                <span className="min-w-0">
                                    <span className="block truncate font-semibold">{entry.food.name}</span>
                                    <span className="text-sm text-muted">{entry.grams} g</span>
                                </span>
                                <span className="shrink-0 tabular-nums">{nutrients([entry]).kcal} kcal</span>
                            </button>
                        </li>
                    ))}
                </ul>
            )}
            <p className="mt-6 text-xs text-muted">
                Product data from{' '}
                <a href="https://openfoodfacts.org" target="_blank" rel="noopener" className="underline">
                    Open Food Facts
                </a>
            </p>

            {sheetEntry && (
                <FoodSheet date={date} entry={sheetEntry === 'new' ? undefined : sheetEntry} onClose={closeSheet} onChanged={() => router.reload({ only: ['entries'] })} />
            )}
        </AppLayout>
    );
}
