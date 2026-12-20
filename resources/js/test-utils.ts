import { vi } from 'vitest';

type Reply = { status?: number; body?: unknown } | 'offline';

/** Replaces fetch; each call takes the next reply, or a deferred one when given a promise. */
export function mockFetch(...replies: (Reply | Promise<Reply>)[]) {
    const fetchMock = vi.fn(async () => {
        const reply = await (replies.length > 1 ? replies.shift()! : replies[0]);
        if (reply === 'offline') throw new TypeError('Failed to fetch');
        return new Response(reply.body === undefined ? null : JSON.stringify(reply.body), {
            status: reply.status ?? 200,
            headers: { 'Content-Type': 'application/json' },
        });
    });
    vi.stubGlobal('fetch', fetchMock);
    return fetchMock;
}

export function deferred<T>() {
    let resolve!: (value: T) => void;
    const promise = new Promise<T>((resolvePromise) => (resolve = resolvePromise));
    return { promise, resolve };
}
