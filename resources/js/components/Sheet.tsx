import { useEffect, type ReactNode } from 'react';

type Props = {
    title: string;
    onClose: () => void;
    children: ReactNode;
};

/** A full-screen panel over the current page, closed with its button or Escape. */
export function Sheet({ title, onClose, children }: Props) {
    useEffect(() => {
        const onKey = (e: KeyboardEvent) => e.key === 'Escape' && onClose();
        document.addEventListener('keydown', onKey);
        document.body.style.overflow = 'hidden';
        return () => {
            document.removeEventListener('keydown', onKey);
            document.body.style.overflow = '';
        };
    }, [onClose]);

    return (
        <div role="dialog" aria-modal="true" aria-label={title} className="fixed inset-0 z-40 overflow-y-auto bg-bg">
            <div className="mx-auto max-w-xl px-4 pt-[max(1.25rem,env(safe-area-inset-top))] pb-[max(1.5rem,env(safe-area-inset-bottom))]">
                <div className="mb-4 flex items-center justify-between gap-3">
                    <h2 className="text-xl font-bold">{title}</h2>
                    <button type="button" onClick={onClose} className="min-h-10 px-2 text-muted underline">
                        Close
                    </button>
                </div>
                {children}
            </div>
        </div>
    );
}
