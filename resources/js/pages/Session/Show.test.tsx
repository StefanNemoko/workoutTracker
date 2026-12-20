import { act, render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { mockFetch } from '@/test-utils';
import SessionShow from './Show';

const router = vi.hoisted(() => ({ post: vi.fn(), delete: vi.fn(), reload: vi.fn(), visit: vi.fn() }));
vi.mock('@inertiajs/react', () => ({
    router,
    Head: () => null,
    Link: ({ href, children, ...rest }: { href: string; children: React.ReactNode }) => <a href={href} {...rest}>{children}</a>,
}));

const minutes = (count: number) => count * 60_000;

function props(startedAt = new Date(Date.now() - minutes(5)).toISOString()) {
    return {
        session: { id: 1, workoutName: 'Push day', startedAt, stale: false, lastSetAt: null as string | null },
        exercises: [
            {
                id: 11,
                exerciseId: 1,
                name: 'Bench press',
                targetSets: 3,
                sets: [],
                last: { date: '2026-12-12T18:00:00Z', workoutName: null, sets: [{ number: 1, weight: 80, reps: 7 }, { number: 2, weight: 80, reps: 6 }, { number: 3, weight: 80, reps: 5 }] },
            },
        ],
    };
}

beforeEach(() => {
    vi.clearAllMocks();
});

it('saves every set when several are ticked quickly', async () => {
    const fetch = mockFetch(
        { body: { number: 1, weight: 80, reps: 7 } },
        { body: { number: 2, weight: 80, reps: 6 } },
        { body: { number: 3, weight: 80, reps: 5 } },
    );
    render(<SessionShow {...props()} />);
    const user = userEvent.setup();

    for (const setNumber of [1, 2, 3]) await user.click(screen.getByRole('button', { name: `Save set ${setNumber} of Bench press` }));

    await waitFor(() => {
        for (const setNumber of [1, 2, 3]) expect(screen.getByRole('button', { name: `Save set ${setNumber} of Bench press` })).toHaveAttribute('aria-pressed', 'true');
    });
    expect(fetch).toHaveBeenCalledTimes(3);
    expect(fetch.mock.calls.map((call) => (call as unknown[])[0])).toEqual([
        '/session-exercises/11/sets/1',
        '/session-exercises/11/sets/2',
        '/session-exercises/11/sets/3',
    ]);
});

it('prefills from last time', () => {
    render(<SessionShow {...props()} />);
    expect(screen.getByLabelText('Set 2 of Bench press, kg')).toHaveValue('80');
    expect(screen.getByLabelText('Set 2 of Bench press, reps')).toHaveValue('6');
});

it('warns before finishing with a changed set that is not saved', async () => {
    mockFetch({ body: { number: 1, weight: 80, reps: 7 } });
    render(<SessionShow {...props()} />);
    const user = userEvent.setup();
    await user.click(screen.getByRole('button', { name: 'Save set 1 of Bench press' }));
    await waitFor(() => expect(screen.getByRole('button', { name: 'Save set 1 of Bench press' })).toHaveAttribute('aria-pressed', 'true'));
    await user.clear(screen.getByLabelText('Set 2 of Bench press, reps'));
    await user.type(screen.getByLabelText('Set 2 of Bench press, reps'), '8');

    await user.click(screen.getByRole('button', { name: 'Finish workout' }));

    expect(screen.getByRole('alertdialog')).toHaveTextContent("1 set isn't saved yet");
    expect(router.post).not.toHaveBeenCalled();
    await user.click(screen.getByRole('button', { name: 'Finish anyway' }));
    expect(router.post).toHaveBeenCalledWith('/session/finish', expect.anything());
});

it('finishes straight away when untouched prefilled sets are left', async () => {
    mockFetch({ body: { number: 1, weight: 80, reps: 7 } });
    render(<SessionShow {...props()} />);
    const user = userEvent.setup();
    await user.click(screen.getByRole('button', { name: 'Save set 1 of Bench press' }));
    await waitFor(() => expect(screen.getByRole('button', { name: 'Save set 1 of Bench press' })).toHaveAttribute('aria-pressed', 'true'));

    await user.click(screen.getByRole('button', { name: 'Finish workout' }));

    expect(screen.queryByRole('alertdialog')).not.toBeInTheDocument();
    expect(router.post).toHaveBeenCalledWith('/session/finish', expect.anything());
});

it('asks to discard when nothing was logged', async () => {
    render(<SessionShow {...props()} />);
    const user = userEvent.setup();

    await user.click(screen.getByRole('button', { name: 'Finish workout' }));

    expect(screen.getByRole('alertdialog')).toHaveTextContent('Nothing was logged. Discard this workout?');
    await user.click(screen.getByRole('button', { name: 'Discard' }));
    expect(router.delete).toHaveBeenCalledWith('/session');
});

it('runs the workout timer from the start time', () => {
    vi.useFakeTimers();
    try {
        render(<SessionShow {...props(new Date(Date.now() - minutes(24) - 16_000).toISOString())} />);
        expect(screen.getByRole('timer')).toHaveTextContent('24:16');
        act(() => vi.advanceTimersByTime(minutes(60)));
        expect(screen.getByRole('timer')).toHaveTextContent('1:24:16');
    } finally {
        vi.useRealTimers();
    }
});

it('offers to finish at the last set when the workout looks forgotten', async () => {
    const sessionProps = props();
    sessionProps.session = { ...sessionProps.session, stale: true, lastSetAt: '2026-12-15T18:42:00Z' };
    sessionProps.exercises[0].sets = [{ number: 1, weight: 80, reps: 7 }] as never;
    render(<SessionShow {...sessionProps} />);

    expect(screen.getByRole('alertdialog')).toHaveTextContent('Still going?');
    await userEvent.setup().click(screen.getByRole('button', { name: /^Finish at/ }));
    expect(router.post).toHaveBeenCalledWith('/session/finish', { at_last_set: true }, expect.anything());
});

it('prefills a new exercise from the set above once it is saved', async () => {
    mockFetch({ body: { number: 1, weight: 82.5, reps: 6 } });
    const sessionProps = props();
    sessionProps.exercises[0].last = null as never;
    render(<SessionShow {...sessionProps} />);
    const user = userEvent.setup();
    await user.type(screen.getByLabelText('Set 1 of Bench press, kg'), '82,5');
    await user.type(screen.getByLabelText('Set 1 of Bench press, reps'), '6');
    await user.click(screen.getByRole('button', { name: 'Save set 1 of Bench press' }));

    await waitFor(() => expect(screen.getByLabelText('Set 2 of Bench press, kg')).toHaveValue('82.5'));
    expect(screen.getByLabelText('Set 3 of Bench press, reps')).toHaveValue('6');
});

it('asks "Still going?" when the page comes back stale without remounting', () => {
    const sessionProps = props();
    const { rerender } = render(<SessionShow {...sessionProps} />);
    expect(screen.queryByText('Still going?')).not.toBeInTheDocument();

    rerender(<SessionShow {...sessionProps} session={{ ...sessionProps.session, stale: true, lastSetAt: '2026-12-15T18:42:00Z' }} />);
    expect(screen.getByText('Still going?')).toBeInTheDocument();
});
