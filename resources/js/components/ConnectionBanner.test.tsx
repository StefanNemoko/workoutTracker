import { act, render, screen } from '@testing-library/react';
import { ConnectionBanner } from './ConnectionBanner';

it('shows while offline', () => {
    render(<ConnectionBanner />);
    expect(screen.queryByRole('alert')).not.toBeInTheDocument();

    act(() => window.dispatchEvent(new Event('offline')));
    expect(screen.getByRole('alert')).toHaveTextContent('No connection. Check your wifi.');

    act(() => window.dispatchEvent(new Event('online')));
    expect(screen.queryByRole('alert')).not.toBeInTheDocument();
});
