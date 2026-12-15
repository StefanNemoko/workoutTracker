import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { deferred, mockFetch } from '@/test-utils';
import { SetRow } from './SetRow';

function renderRow(saved: { number: number; weight: number | null; reps: number } | null = null) {
    const onSaved = vi.fn();
    render(
        <SetRow
            sessionExerciseId={9}
            number={1}
            last={{ number: 1, weight: 80, reps: 7 }}
            initial={{ weight: '80', reps: '7' }}
            saved={saved}
            onSaved={onSaved}
            onDeleted={vi.fn()}
            onDirtyChange={vi.fn()}
        />,
    );
    return { onSaved };
}

const tick = () => screen.getByRole('button', { name: 'Save set 1' });

async function type(weight: string, reps: string) {
    const user = userEvent.setup();
    await user.clear(screen.getByLabelText('Set 1, kg'));
    await user.type(screen.getByLabelText('Set 1, kg'), weight);
    await user.clear(screen.getByLabelText('Set 1, reps'));
    await user.type(screen.getByLabelText('Set 1, reps'), reps);
    return user;
}

it('looks saved only after the server confirms', async () => {
    const reply = deferred<{ body: unknown }>();
    const fetch = mockFetch(reply.promise);
    const { onSaved } = renderRow();
    const user = userEvent.setup();

    await user.click(tick());
    expect(tick()).toHaveAttribute('aria-pressed', 'false');
    expect(fetch).toHaveBeenCalledWith('/session-exercises/9/sets/1', expect.objectContaining({ method: 'PUT', body: JSON.stringify({ weight: 80, reps: 7 }) }));

    reply.resolve({ body: { number: 1, weight: 80, reps: 7 } });
    await waitFor(() => expect(tick()).toHaveAttribute('aria-pressed', 'true'));
    expect(onSaved).toHaveBeenCalledWith({ number: 1, weight: 80, reps: 7 });
});

it('sends a comma weight as a decimal', async () => {
    const fetch = mockFetch({ body: { number: 1, weight: 82.5, reps: 6 } });
    renderRow();
    const user = await type('82,5', '6');

    await user.click(tick());
    expect(fetch).toHaveBeenCalledWith(expect.anything(), expect.objectContaining({ body: JSON.stringify({ weight: 82.5, reps: 6 }) }));
});

it.each([
    ['offline' as const, 'No connection. Tap ✓ to try again.'],
    [{ status: 500 }, "Couldn't save. Tap ✓ to try again."],
    [{ status: 419 }, "You've been logged out. Log in again to save this set."],
])('keeps the typed values when saving fails (%o)', async (reply, message) => {
    mockFetch(reply);
    renderRow();
    const user = await type('85', '4');

    await user.click(tick());

    expect(await screen.findByRole('alert')).toHaveTextContent(message);
    expect(screen.getByLabelText('Set 1, kg')).toHaveValue('85');
    expect(screen.getByLabelText('Set 1, reps')).toHaveValue('4');
    expect(tick()).toHaveAttribute('aria-pressed', 'false');
});

it('links to login in a new tab when logged out', async () => {
    mockFetch({ status: 401 });
    renderRow();
    await userEvent.setup().click(tick());

    const link = await screen.findByRole('link', { name: 'Log in again' });
    expect(link).toHaveAttribute('href', '/login');
    expect(link).toHaveAttribute('target', '_blank');
});

it('does not send invalid reps', async () => {
    const fetch = mockFetch({ body: {} });
    renderRow();
    const user = await type('80', '0');

    await user.click(tick());
    expect(await screen.findByRole('alert')).toHaveTextContent('Enter reps as a whole number from 1.');
    expect(fetch).not.toHaveBeenCalled();
});

it('becomes unsaved when a saved set is changed', async () => {
    mockFetch({ body: { number: 1, weight: 80, reps: 6 } });
    renderRow({ number: 1, weight: 80, reps: 7 });
    expect(tick()).toHaveAttribute('aria-pressed', 'true');

    const user = userEvent.setup();
    await user.clear(screen.getByLabelText('Set 1, reps'));
    await user.type(screen.getByLabelText('Set 1, reps'), '6');
    expect(tick()).toHaveAttribute('aria-pressed', 'false');

    await user.click(tick());
    await waitFor(() => expect(tick()).toHaveAttribute('aria-pressed', 'true'));
});

it('follows a changed prefill until the user types', async () => {
    const props = {
        sessionExerciseId: 9,
        number: 2,
        last: null,
        saved: null,
        onSaved: vi.fn(),
        onDeleted: vi.fn(),
        onDirtyChange: vi.fn(),
    };
    const { rerender } = render(<SetRow {...props} initial={{ weight: '', reps: '' }} />);
    rerender(<SetRow {...props} initial={{ weight: '82.5', reps: '6' }} />);
    expect(screen.getByLabelText('Set 2, kg')).toHaveValue('82.5');

    const user = userEvent.setup();
    await user.clear(screen.getByLabelText('Set 2, reps'));
    await user.type(screen.getByLabelText('Set 2, reps'), '5');
    rerender(<SetRow {...props} initial={{ weight: '85', reps: '4' }} />);
    expect(screen.getByLabelText('Set 2, kg')).toHaveValue('82.5');
    expect(screen.getByLabelText('Set 2, reps')).toHaveValue('5');
});
