import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { mockFetch } from '@/test-utils';
import { FoodSheet } from './FoodSheet';

vi.mock('./BarcodeScanner', () => ({
    BarcodeScanner: ({ onScan }: { onScan: (code: string) => void }) => <button onClick={() => onScan('8715700110622')}>fake scan</button>,
}));

const ketchup = { id: 7, barcode: '8715700110622', name: 'Ketchup', brand: 'Heinz', kcal: 102, protein: 1.2, carbs: 23.2, fat: 0.1 };
const lookupResult = { barcode: ketchup.barcode, food: ketchup, suggestedGrams: null, incompleteProduct: null, lookupFailed: false };

function openSheet() {
    const onClose = vi.fn();
    const onChanged = vi.fn();
    render(<FoodSheet date="2026-12-01" onClose={onClose} onChanged={onChanged} />);
    return { user: userEvent.setup(), onClose, onChanged };
}

const fetchCalls = (fetch: ReturnType<typeof mockFetch>) => fetch.mock.calls as unknown as [string, RequestInit][];

it('scans, shows the calories for the grams, and retries with the same id', async () => {
    const fetch = mockFetch({ body: lookupResult }, 'offline', { status: 204 });
    const { user, onClose, onChanged } = openSheet();

    await user.click(screen.getByText('fake scan'));
    expect(await screen.findByText('102 kcal')).toBeInTheDocument();
    await user.type(screen.getByRole('textbox'), '250');
    expect(screen.getByText('255 kcal')).toBeInTheDocument();

    await user.click(screen.getByRole('button', { name: /^Add to/ }));
    expect(await screen.findByRole('alert')).toHaveTextContent('No connection');
    expect(onClose).not.toHaveBeenCalled();

    await user.click(screen.getByRole('button', { name: /^Add to/ }));
    await waitFor(() => expect(onClose).toHaveBeenCalled());
    expect(onChanged).toHaveBeenCalled();
    const [, first, second] = fetchCalls(fetch);
    expect(first[0]).toMatch(/^\/food-logs\/[0-9a-f-]{36}$/);
    expect(second[0]).toBe(first[0]);
    expect(JSON.parse(second[1].body as string)).toEqual({ food_id: 7, eaten_on: '2026-12-01', grams: 250 });
});

it('asks for the label values of an unknown product, then for the grams', async () => {
    const fetch = mockFetch({ body: { ...lookupResult, food: null } }, { body: ketchup });
    const { user } = openSheet();

    await user.click(screen.getByText('fake scan'));
    await user.type(await screen.findByLabelText('Name'), 'Ketchup');
    await user.type(screen.getByLabelText('Calories (kcal)'), '102,5');
    await user.click(screen.getByRole('button', { name: 'Save' }));

    expect(await screen.findByText('102 kcal')).toBeInTheDocument();
    expect(JSON.parse(fetchCalls(fetch)[1][1].body as string)).toMatchObject({ barcode: '8715700110622', name: 'Ketchup', kcal: 102.5, protein: null });
});
