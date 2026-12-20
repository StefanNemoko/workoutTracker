/** "24:16" under an hour, "1:02:05" from an hour. */
export function formatElapsed(milliseconds: number): string {
    const totalSeconds = Math.max(0, Math.floor(milliseconds / 1000));
    const hours = Math.floor(totalSeconds / 3600);
    const minutes = Math.floor((totalSeconds % 3600) / 60);
    const seconds = String(totalSeconds % 60).padStart(2, '0');
    return hours > 0 ? `${hours}:${String(minutes).padStart(2, '0')}:${seconds}` : `${minutes}:${seconds}`;
}

function startOfDay(date: Date): number {
    return new Date(date.getFullYear(), date.getMonth(), date.getDate()).getTime();
}

/** Calendar days in the phone's timezone: "today", "yesterday", "6 days ago". */
export function daysAgo(iso: string, now: Date = new Date()): string {
    const days = Math.round((startOfDay(now) - startOfDay(new Date(iso))) / 86_400_000);
    if (days <= 0) return 'today';
    if (days === 1) return 'yesterday';
    return `${days} days ago`;
}

/** "12 Dec", or "3 Jan 2025" when the year differs from now. */
export function formatDate(iso: string, now: Date = new Date()): string {
    const date = new Date(iso);
    const options: Intl.DateTimeFormatOptions = { day: 'numeric', month: 'short' };
    if (date.getFullYear() !== now.getFullYear()) options.year = 'numeric';
    return date.toLocaleDateString('en-GB', options);
}

/** "18:42" in the phone's timezone. */
export function formatTime(iso: string): string {
    return new Date(iso).toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' });
}

/** "52 min", or "1 h 5 min" from an hour. */
export function formatDuration(startIso: string, endIso: string): string {
    const minutes = Math.max(0, Math.floor((new Date(endIso).getTime() - new Date(startIso).getTime()) / 60_000));
    const hours = Math.floor(minutes / 60);
    return hours > 0 ? `${hours} h ${minutes % 60} min` : `${minutes} min`;
}

/** A calendar day on the phone as "2026-12-20", optionally moved by some days. */
export function localDay(day: string | Date = new Date(), move = 0): string {
    const date = typeof day === 'string' ? new Date(`${day}T12:00:00`) : new Date(day);
    date.setDate(date.getDate() + move);
    return [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
}

/** "Today", "Yesterday" or "12 Dec" for a day like "2026-12-20". */
export function formatDay(day: string, now: Date = new Date()): string {
    if (day === localDay(now)) return 'Today';
    if (day === localDay(localDay(now), -1)) return 'Yesterday';
    return formatDate(`${day}T12:00:00`, now);
}
