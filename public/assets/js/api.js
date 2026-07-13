const Api = (() => {
    async function request(method, path, body) {
        const options = {
            method,
            headers: { 'Content-Type': 'application/json' },
        };

        if (body !== undefined) {
            options.body = JSON.stringify(body);
        }

        const response = await fetch(`/api${path}`, options);
        const json = await response.json().catch(() => ({ success: false, error: 'Invalid server response' }));

        return { ok: response.ok, status: response.status, ...json };
    }

    return {
        get: (path) => request('GET', path),
        post: (path, body) => request('POST', path, body),
        put: (path, body) => request('PUT', path, body),
        del: (path) => request('DELETE', path),
    };
})();

function formatFieldErrors(error) {
    if (typeof error === 'string') {
        return error;
    }

    return Object.values(error).flat().join(', ');
}
