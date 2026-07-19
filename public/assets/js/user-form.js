const formParams = new URLSearchParams(window.location.search);
const editId = formParams.get('id');

const alertBox = document.getElementById('alertBox');
const formTitle = document.getElementById('formTitle');
const form = document.getElementById('userForm');
const passwordLabel = document.getElementById('passwordLabel');
const isActiveField = document.getElementById('isActiveField');

const fields = ['username', 'full_name', 'email', 'role'];

function clearFieldErrors() {
    [...fields, 'password'].forEach((f) => {
        const el = document.getElementById(`err_${f}`);
        if (el) el.textContent = '';
    });
}

function showFieldErrors(error) {
    if (typeof error === 'string') {
        alertBox.innerHTML = `<div class="alert alert-error">${error}</div>`;
        return;
    }

    Object.entries(error).forEach(([field, messages]) => {
        const el = document.getElementById(`err_${field}`);
        if (el) el.textContent = messages.join(', ');
    });
}

async function loadForEdit() {
    formTitle.textContent = 'แก้ไขผู้ใช้';
    passwordLabel.textContent = 'รหัสผ่านใหม่ (เว้นว่างถ้าไม่เปลี่ยน)';
    document.getElementById('username').disabled = true;
    isActiveField.style.display = 'flex';

    const res = await Api.get(`/users/${editId}`);

    if (!res.success) {
        alertBox.innerHTML = `<div class="alert alert-error">ไม่พบข้อมูลผู้ใช้นี้</div>`;
        form.style.display = 'none';
        return;
    }

    const u = res.data;
    document.getElementById('userId').value = u.id;
    fields.forEach((f) => {
        const el = document.getElementById(f);
        if (el) el.value = u[f] ?? '';
    });
    document.getElementById('is_active').value = u.is_active ? '1' : '0';
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    clearFieldErrors();
    alertBox.innerHTML = '';

    const payload = {};
    fields.forEach((f) => {
        const value = document.getElementById(f).value;
        payload[f] = value === '' ? null : value;
    });

    const password = document.getElementById('password').value;
    if (password) {
        payload.password = password;
    }

    if (editId) {
        payload.is_active = document.getElementById('is_active').value === '1';
    }

    const res = editId
        ? await Api.put(`/users/${editId}`, payload)
        : await Api.post('/users', payload);

    if (!res.success) {
        showFieldErrors(res.error);
        return;
    }

    window.location.href = 'users.html';
});

guardAuth().then((user) => {
    if (!user) {
        return;
    }

    if (user.role !== 'admin') {
        alertBox.innerHTML = '<div class="alert alert-error">หน้านี้สำหรับผู้ดูแลระบบ (admin) เท่านั้น</div>';
        form.style.display = 'none';
        return;
    }

    if (editId) {
        loadForEdit();
    }
});
