import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { ProgressChart, type ChartSession } from './ProgressChart';

function session(id: number, finishedAt: string, sets: [number | null, number][], oneRepMax: number): ChartSession {
    return {
        id,
        finishedAt,
        sets: sets.map(([weight, reps], index) => ({ number: index + 1, weight, reps })),
        point: { oneRepMax, weight: sets[0][0], volume: null, reps: sets[0][1] },
    };
}

const sessions = [
    session(3, '2026-12-12T18:00:00Z', [[80, 7], [80, 6], [80, 5]], 98.7),
    session(2, '2026-12-05T18:00:00Z', [[80, 5], [80, 5], [80, 4]], 93.3),
    session(1, '2026-11-28T18:00:00Z', [[77.5, 6], [77.5, 6], [77.5, 5]], 93),
];

it('starts with the newest session', () => {
    render(<ProgressChart sessions={sessions} metric="oneRepMax" />);
    const reading = screen.getByRole('status');
    expect(reading).toHaveTextContent('98.7 kg');
    expect(reading).toHaveTextContent('12 Dec');
    expect(reading).toHaveTextContent('80 × 7, 80 × 6, 80 × 5');
});

it('shows a day when its point is selected', async () => {
    render(<ProgressChart sessions={sessions} metric="oneRepMax" />);
    await userEvent.setup().click(screen.getAllByRole('button')[0]);

    const reading = screen.getByRole('status');
    expect(reading).toHaveTextContent('93 kg');
    expect(reading).toHaveTextContent('28 Nov');
    expect(reading).toHaveTextContent('77.5 × 6, 77.5 × 6, 77.5 × 5');
});

it('draws one point for one session', () => {
    render(<ProgressChart sessions={[sessions[0]]} metric="oneRepMax" />);
    expect(screen.getAllByRole('button')).toHaveLength(1);
});

it('says what to do when there is no history', () => {
    render(<ProgressChart sessions={[]} metric="oneRepMax" />);
    expect(screen.getByText('Log this exercise to see your progress here.')).toBeInTheDocument();
});

it('labels reps without kg', () => {
    render(<ProgressChart sessions={sessions} metric="reps" />);
    expect(screen.getByRole('status')).toHaveTextContent('7 reps');
});
