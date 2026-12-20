export type ApiErrorKind = 'offline' | 'login' | 'invalid' | 'server';

export class ApiError extends Error {
    constructor(
        public kind: ApiErrorKind,
        message: string,
        public errors: Record<string, string[]> = {},
    ) {
        super(message);
    }
}

function xsrfToken(): string {
    const tokenMatch = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return tokenMatch ? decodeURIComponent(tokenMatch[1]) : '';
}

/**
 * JSON request to the app. Used instead of Inertia visits where requests may overlap,
 * because a new Inertia visit cancels the one still running.
 */
export async function api<T>(method: 'GET' | 'POST' | 'PUT' | 'DELETE', url: string, body?: unknown): Promise<T> {
    let response: Response;
    try {
        response = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': xsrfToken(),
            },
            body: body === undefined ? undefined : JSON.stringify(body),
        });
    } catch {
        throw new ApiError('offline', 'No connection.');
    }

    if (response.status === 401 || response.status === 419) {
        throw new ApiError('login', "You've been logged out.");
    }
    if (response.status === 422) {
        const errorBody = await response.json().catch(() => ({}));
        throw new ApiError('invalid', errorBody.message ?? 'Check the values and try again.', errorBody.errors ?? {});
    }
    if (!response.ok) {
        throw new ApiError('server', 'Something went wrong on the server.');
    }

    return response.status === 204 ? (undefined as T) : ((await response.json()) as T);
}
