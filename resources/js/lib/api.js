// Talks to the Laravel API with the session cookie and Laravel's CSRF cookie.

export class ApiError extends Error {
    constructor(status, body) {
        super(body?.message ?? 'Something went wrong. Please try again.');
        this.status = status;
        // Laravel keys nested errors like "lines.0.description".
        this.fields = Object.fromEntries(Object.entries(body?.errors ?? {}).map(([key, [first]]) => [key, first]));
    }
}

const csrfToken = () =>
    decodeURIComponent(document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/)?.[1] ?? '');

export async function api(path, { method = 'GET', body, signal } = {}) {
    let response;
    try {
        response = await fetch(`/api/${path}`, {
            method,
            signal,
            headers: {
                Accept: 'application/json',
                ...(body ? { 'Content-Type': 'application/json' } : {}),
                ...(method === 'GET' ? {} : { 'X-XSRF-TOKEN': csrfToken() }),
            },
            body: body ? JSON.stringify(body) : undefined,
        });
    } catch (error) {
        if (error.name === 'AbortError') throw error;
        throw new ApiError(0, { message: "Can't reach the server. Check your connection and try again." });
    }

    if (response.status === 204) return null;

    const json = await response.json().catch(() => null);
    if (!response.ok) {
        if (response.status === 401 || response.status === 419) {
            window.dispatchEvent(new Event('signed-out'));
        }
        if (response.status === 429) {
            throw new ApiError(429, { message: 'Too many tries. Wait a minute, then try again.' });
        }
        throw new ApiError(response.status, json);
    }

    return json;
}

export const send = (method, path, body) => api(path, { method, body });
