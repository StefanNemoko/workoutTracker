import { Head, Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { localDay } from '@/lib/time';

type Props = {
    title: string;
    action?: ReactNode;
    children: ReactNode;
};

const tabs = [
    { href: '/', label: 'Workouts' },
    { href: '/history', label: 'History' },
    { href: '/exercises', label: 'Exercises' },
    { href: '/food', label: 'Food' },
];

export function AppLayout({ title, action, children }: Props) {
    const { url } = usePage();
    const current = tabs.find((tab) => tab.href !== '/' && url.startsWith(tab.href))?.href ?? '/';

    return (
        <div className="mx-auto flex min-h-dvh max-w-xl flex-col">
            <Head title={title} />
            <main className="flex-1 px-4 pt-[max(1.25rem,env(safe-area-inset-top))] pb-24">
                <header className="mb-4 flex items-center justify-between gap-3">
                    <h1 className="text-2xl font-bold">{title}</h1>
                    {action}
                </header>
                {children}
                <Link
                    href="/logout"
                    method="post"
                    as="button"
                    className="mt-10 block min-h-10 text-sm text-muted underline"
                >
                    Log out
                </Link>
            </main>
            <nav
                aria-label="Main"
                className="fixed inset-x-0 bottom-0 border-t border-line bg-bg pb-[env(safe-area-inset-bottom)]"
            >
                <div className="mx-auto flex max-w-xl">
                    {tabs.map((tab) => (
                        <Link
                            key={tab.href}
                            href={tab.href === '/food' ? `/food?date=${localDay()}` : tab.href}
                            aria-current={current === tab.href ? 'page' : undefined}
                            className={`flex-1 py-4 text-center text-sm ${
                                current === tab.href ? 'font-bold text-text' : 'text-muted'
                            }`}
                        >
                            {tab.label}
                        </Link>
                    ))}
                </div>
            </nav>
        </div>
    );
}
