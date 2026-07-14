const alertBox = document.getElementById('alertBox');
const loginForm = document.getElementById('loginForm');

loginForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    alertBox.innerHTML = '';

    const username = document.getElementById('username').value.trim();
    const password = document.getElementById('password').value;

    const res = await Api.post('/auth/login', { username, password });

    if (!res.success) {
        alertBox.innerHTML = `<div class="alert alert-error">${formatFieldErrors(res.error)}</div>`;
        return;
    }

    window.location.href = 'dashboard.html';
});

(async () => {
    const me = await Api.get('/auth/me');
    if (me.success) {
        window.location.href = 'dashboard.html';
    }
})();
