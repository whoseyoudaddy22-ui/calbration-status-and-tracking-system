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

/**
 * Every protected page calls this once on load. Redirects to login.html when
 * there's no valid session; otherwise fills in the topbar user label and wires
 * the logout link.
 */
async function guardAuth() {
    const res = await Api.get('/auth/me');

    if (!res.success) {
        window.location.href = 'login.html';
        return null;
    }

    const label = document.getElementById('currentUserLabel');
    if (label) {
        label.textContent = `${res.data.full_name} (${res.data.role})`;
    }

    if (res.data.role !== 'admin') {
        document.querySelectorAll('.admin-only').forEach((el) => (el.style.display = 'none'));
    }

    const logoutLink = document.getElementById('logoutLink');
    if (logoutLink) {
        logoutLink.addEventListener('click', async (e) => {
            e.preventDefault();
            await Api.post('/auth/logout');
            window.location.href = 'login.html';
        });
    }

    return res.data;
}

function formatFieldErrors(error) {
    if (typeof error === 'string') {
        return error;
    }

    return Object.values(error).flat().join(', ');
}
