import type { ButtonHTMLAttributes } from 'react';

type Props = ButtonHTMLAttributes<HTMLButtonElement> & {
    variant?: 'primary' | 'quiet' | 'danger';
};

const styles = {
    primary: 'bg-primary text-on-primary',
    quiet: 'bg-line text-text',
    danger: 'bg-line text-error',
};

export function Button({ variant = 'quiet', className = '', type = 'button', ...props }: Props) {
    return (
        <button
            type={type}
            className={`min-h-10 rounded-xl px-4 font-semibold disabled:opacity-50 ${styles[variant]} ${className}`}
            {...props}
        />
    );
}
