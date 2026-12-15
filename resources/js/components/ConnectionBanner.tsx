import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

/** Says so when the phone has no connection, including when a page fails to load because of it. */
export function ConnectionBanner() {
    const [offline, setOffline] = useState(() => typeof navigator !== 'undefined' && navigator.onLine === false);

    useEffect(() => {
        const goOffline = () => setOffline(true);
        const goOnline = () => setOffline(false);
        window.addEventListener('offline', goOffline);
        window.addEventListener('online', goOnline);
        // A page visit that fails without a response is a network failure.
        const stopListening = router.on?.('networkError', (event) => {
            setOffline(true);
            event.preventDefault();
        });
        const stopSuccess = router.on?.('success', () => setOffline(false));
        return () => {
            window.removeEventListener('offline', goOffline);
            window.removeEventListener('online', goOnline);
            stopListening?.();
            stopSuccess?.();
        };
    }, []);

    if (!offline) return null;

    return (
        <div role="alert" className="fixed inset-x-0 top-0 z-50 bg-error px-4 pt-[max(0.5rem,env(safe-area-inset-top))] pb-2 text-center text-sm font-semibold text-bg">
            No connection. Check your wifi.
        </div>
    );
}
