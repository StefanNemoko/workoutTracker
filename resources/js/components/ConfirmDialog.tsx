import { Button } from './Button';

type Props = {
    open: boolean;
    title: string;
    message: string;
    confirmLabel: string;
    cancelLabel?: string;
    danger?: boolean;
    onConfirm: () => void;
    onCancel: () => void;
};

export function ConfirmDialog({ open, title, message, confirmLabel, cancelLabel = 'Cancel', danger, onConfirm, onCancel }: Props) {
    if (!open) return null;

    return (
        <div className="fixed inset-0 z-50 flex items-end justify-center bg-black/40 p-4 sm:items-center" onClick={onCancel}>
            <div
                role="alertdialog"
                aria-modal="true"
                aria-labelledby="confirm-title"
                className="w-full max-w-sm rounded-2xl bg-bg p-5 shadow-lg"
                onClick={(event) => event.stopPropagation()}
            >
                <h2 id="confirm-title" className="text-lg font-bold">
                    {title}
                </h2>
                <p className="mt-2 text-muted">{message}</p>
                <div className="mt-5 flex justify-end gap-2">
                    <Button onClick={onCancel}>{cancelLabel}</Button>
                    <Button variant={danger ? 'danger' : 'primary'} onClick={onConfirm} autoFocus>
                        {confirmLabel}
                    </Button>
                </div>
            </div>
        </div>
    );
}
