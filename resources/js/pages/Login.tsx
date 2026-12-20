import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/components/Button';

export default function Login() {
    const form = useForm({ email: '', password: '' });

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post('/login', { onFinish: () => form.reset('password') });
    }

    return (
        <main className="mx-auto flex min-h-dvh max-w-sm flex-col justify-center px-6">
            <Head title="Log in" />
            <h1 className="mb-6 text-2xl font-bold">Workout Tracker</h1>
            <form onSubmit={submit} className="flex flex-col gap-4" noValidate>
                <label className="flex flex-col gap-1">
                    <span className="text-sm text-muted">Email</span>
                    <input
                        type="email"
                        autoComplete="username"
                        required
                        value={form.data.email}
                        onChange={(event) => form.setData('email', event.target.value)}
                        className="h-11 rounded-lg border border-line bg-bg px-3"
                    />
                </label>
                <label className="flex flex-col gap-1">
                    <span className="text-sm text-muted">Password</span>
                    <input
                        type="password"
                        autoComplete="current-password"
                        required
                        value={form.data.password}
                        onChange={(event) => form.setData('password', event.target.value)}
                        className="h-11 rounded-lg border border-line bg-bg px-3"
                    />
                </label>
                {form.errors.email && (
                    <p role="alert" className="text-error">
                        {form.errors.email}
                    </p>
                )}
                <Button type="submit" variant="primary" disabled={form.processing}>
                    Log in
                </Button>
            </form>
        </main>
    );
}
