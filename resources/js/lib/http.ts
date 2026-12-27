/** JSON request with the CSRF token Laravel keeps in the XSRF-TOKEN cookie. */
export async function sendJson(
    method: 'PUT' | 'POST',
    url: string,
    body: unknown,
    signal?: AbortSignal,
): Promise<Response> {
    const token = document.cookie
        .split('; ')
        .find((c) => c.startsWith('XSRF-TOKEN='))
        ?.slice('XSRF-TOKEN='.length);

    return fetch(url, {
        method,
        credentials: 'same-origin',
        signal,
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(token ? { 'X-XSRF-TOKEN': decodeURIComponent(token) } : {}),
        },
        body: JSON.stringify(body),
    });
}
