import { useEffect, useState } from 'react';
import { formatElapsed } from '@/lib/time';

/** Time since `since`, recalculated every second and when the app comes back into view. */
export function Elapsed({ since, className = '' }: { since: string; className?: string }) {
    const [now, setNow] = useState(() => Date.now());

    useEffect(() => {
        const update = () => setNow(Date.now());
        const timer = setInterval(update, 1000);
        document.addEventListener('visibilitychange', update);
        return () => {
            clearInterval(timer);
            document.removeEventListener('visibilitychange', update);
        };
    }, []);

    return (
        <span role="timer" aria-label="Workout time" className={`tabular-nums ${className}`}>
            {formatElapsed(now - new Date(since).getTime())}
        </span>
    );
}
