import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { mockFetch } from '@/test-utils';
import HistoryShow from './Show';

const router = vi.hoisted(() => ({ reload: vi.fn() }));
vi.mock('@inertiajs/react', () => ({
    router,
    Head: () => null,
    Link: ({ href, children, ...rest }: { href: string; children: React.ReactNode }) => <a href={href} {...rest}>{children}</a>,
}));

it('corrects a set of a past workout', async () => {
    const fetch = mockFetch({ body: { number: 1, weight: 80, reps: 9 } });
    render(
        <HistoryShow
            session={{ id: 1, workoutName: 'Push day', startedAt: '2026-12-12T17:00:00Z', finishedAt: '2026-12-12T18:00:00Z' }}
            exercises={[
                { id: 11, exerciseId: 1, name: 'Bench press', sets: [{ number: 1, weight: 80, reps: 7 }] },
                { id: 12, exerciseId: 2, name: 'Dip', sets: [{ number: 1, weight: null, reps: 12 }] },
            ]}
        />,
    );
    const user = userEvent.setup();

    await user.click(screen.getByRole('button', { name: 'Edit, Bench press' }));
    expect(screen.queryByLabelText('Set 1 of Dip, reps')).not.toBeInTheDocument();
    const reps = screen.getByLabelText('Set 1 of Bench press, reps');
    await user.clear(reps);
    await user.type(reps, '9');
    await user.click(screen.getByRole('button', { name: 'Save set 1 of Bench press' }));

    await waitFor(() => expect(router.reload).toHaveBeenCalledWith({ only: ['exercises'] }));
    expect(fetch).toHaveBeenCalledWith(
        '/session-exercises/11/sets/1',
        expect.objectContaining({ method: 'PUT', body: JSON.stringify({ weight: 80, reps: 9 }) }),
    );
});
