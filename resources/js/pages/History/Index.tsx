import { Link } from '@inertiajs/react';
import { AppLayout } from '@/components/AppLayout';
import { formatDate, formatDuration } from '@/lib/time';
import type { PastSession } from '@/types';

type Props = { sessions: (PastSession & { exerciseCount: number; setCount: number })[] };

export default function HistoryIndex({ sessions }: Props) {
    return (
        <AppLayout title="History">
            {sessions.length === 0 ? (
                <p className="rounded-2xl bg-card p-5 text-center text-muted">Finish a workout to see it here.</p>
            ) : (
                <ul className="flex flex-col gap-2">
                    {sessions.map((session) => (
                        <li key={session.id}>
                            <Link href={`/history/${session.id}`} className="block rounded-2xl bg-card p-3">
                                <span className="flex items-baseline justify-between gap-3">
                                    <span className="font-semibold">{session.workoutName}</span>
                                    <span className="shrink-0 text-sm text-muted">{formatDate(session.finishedAt)}</span>
                                </span>
                                <span className="text-sm text-muted">
                                    {formatDuration(session.startedAt, session.finishedAt)} · {session.exerciseCount}{' '}
                                    {session.exerciseCount === 1 ? 'exercise' : 'exercises'} · {session.setCount}{' '}
                                    {session.setCount === 1 ? 'set' : 'sets'}
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </AppLayout>
    );
}
