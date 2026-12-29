export class ApiError extends Error {
    constructor(message, status, data = {}) {
        super(message);
        this.status = status;
        this.data = data;
        /** First validation message by field: { email: '...' } */
        this.errors = Object.fromEntries(Object.entries(data.errors ?? {}).map(([field, messages]) => [field, messages[0]]));
    }
}

let onLoggedOut = () => {};
export const whenLoggedOut = (handler) => (onLoggedOut = handler);

function csrfToken() {
    const cookie = document.cookie.split('; ').find((item) => item.startsWith('XSRF-TOKEN='));
    return cookie ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) : '';
}

async function request(method, path, body, options = {}) {
    let response;

    try {
        response = await fetch(`/api${path}`, {
            method,
            headers: { Accept: 'application/json', 'X-XSRF-TOKEN': csrfToken(), ...(body && { 'Content-Type': 'application/json' }) },
            body: body && JSON.stringify(body),
            ...options,
        });
    } catch {
        throw new ApiError('Could not reach the server. Check your connection.', 0);
    }

    const data = await response.json().catch(() => ({}));
    if (response.ok) return data;

    // 401 means the session ended, 419 that its security token expired.
    if (response.status === 401 || response.status === 419) onLoggedOut();

    const message = response.status >= 500 ? 'Something went wrong on the server. Please try again.' : data.message;
    throw new ApiError(message || 'The request failed.', response.status, data);
}

export const api = {
    get: (path) => request('GET', path),
    post: (path, body) => request('POST', path, body),
    patch: (path, body, options) => request('PATCH', path, body, options),
    delete: (path) => request('DELETE', path),
};
