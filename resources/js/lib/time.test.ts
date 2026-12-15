import { daysAgo, formatDate, formatElapsed } from './time';

it('formats elapsed time', () => {
    expect(formatElapsed(1_456_000)).toBe('24:16');
    expect(formatElapsed(3_725_000)).toBe('1:02:05');
    expect(formatElapsed(-5_000)).toBe('0:00');
});

it('says how many days ago', () => {
    const now = new Date(2026, 11, 15, 9, 0);
    expect(daysAgo(new Date(2026, 11, 15, 7, 0).toISOString(), now)).toBe('today');
    expect(daysAgo(new Date(2026, 11, 14, 23, 0).toISOString(), now)).toBe('yesterday');
    expect(daysAgo(new Date(2026, 11, 9, 18, 0).toISOString(), now)).toBe('6 days ago');
});

it('formats dates, with the year only when it differs', () => {
    const now = new Date(2026, 11, 15);
    expect(formatDate(new Date(2026, 11, 12, 18).toISOString(), now)).toBe('12 Dec');
    expect(formatDate(new Date(2025, 0, 3, 18).toISOString(), now)).toBe('3 Jan 2025');
});

it('formats workout length', async () => {
    const { formatDuration } = await import('./time');
    expect(formatDuration('2026-12-12T17:00:00Z', '2026-12-12T17:52:40Z')).toBe('52 min');
    expect(formatDuration('2026-12-12T17:00:00Z', '2026-12-12T18:05:00Z')).toBe('1 h 5 min');
});
