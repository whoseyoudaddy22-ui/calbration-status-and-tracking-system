const formParams = new URLSearchParams(window.location.search);
const editId = formParams.get('id');

const alertBox = document.getElementById('alertBox');
const formTitle = document.getElementById('formTitle');
const form = document.getElementById('equipmentForm');

const fields = ['equipment_code', 'name', 'model', 'manufacturer', 'serial_number', 'control_number', 'location', 'status'];

function clearFieldErrors() {
    fields.forEach((f) => {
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
    formTitle.textContent = 'แก้ไขข้อมูลเครื่องมือ';
    const res = await Api.get(`/equipment/${editId}`);

    if (!res.success) {
        alertBox.innerHTML = `<div class="alert alert-error">ไม่พบข้อมูลเครื่องมือนี้</div>`;
        form.style.display = 'none';
        return;
    }

    const eq = res.data;
    document.getElementById('equipmentId').value = eq.id;
    fields.forEach((f) => {
        const el = document.getElementById(f);
        if (el) el.value = eq[f] ?? '';
    });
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

    const res = editId
        ? await Api.put(`/equipment/${editId}`, payload)
        : await Api.post('/equipment', payload);

    if (!res.success) {
        showFieldErrors(res.error);
        return;
    }

    window.location.href = `equipment-detail.html?id=${res.data.id}`;
});

guardAuth().then((user) => {
    if (user && editId) {
        loadForEdit();
    }
});
