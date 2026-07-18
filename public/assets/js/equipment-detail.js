const params = new URLSearchParams(window.location.search);
const equipmentId = params.get('id');

const alertBox = document.getElementById('alertBox');
const equipmentTitle = document.getElementById('equipmentTitle');
const equipmentDetail = document.getElementById('equipmentDetail');
const editLink = document.getElementById('editLink');
const recordsTableBody = document.getElementById('recordsTableBody');

const recordFormCard = document.getElementById('recordFormCard');
const recordForm = document.getElementById('recordForm');
const recordFormTitle = document.getElementById('recordFormTitle');
const addRecordBtn = document.getElementById('addRecordBtn');
const cancelRecordBtn = document.getElementById('cancelRecordBtn');

function resultBadge(result) {
    return `<span class="badge badge-${result}">${result}</span>`;
}

function clearFieldErrors() {
    document.querySelectorAll('.field-error').forEach((el) => (el.textContent = ''));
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

async function loadEquipment() {
    const res = await Api.get(`/equipment/${equipmentId}`);

    if (!res.success) {
        alertBox.innerHTML = `<div class="alert alert-error">ไม่พบข้อมูลเครื่องมือนี้</div>`;
        equipmentTitle.textContent = 'ไม่พบข้อมูล';
        equipmentDetail.textContent = '';
        return;
    }

    const eq = res.data;
    equipmentTitle.textContent = `${eq.equipment_code} — ${eq.name}`;
    editLink.href = `equipment-form.html?id=${eq.id}`;
    equipmentDetail.innerHTML = `
        <p><strong>รุ่น:</strong> ${eq.model ?? '-'} &nbsp; <strong>ผู้ผลิต:</strong> ${eq.manufacturer ?? '-'}</p>
        <p><strong>Serial No.:</strong> ${eq.serial_number ?? '-'} &nbsp; <strong>Control No.:</strong> ${eq.control_number ?? '-'}</p>
        <p><strong>สถานที่:</strong> ${eq.location ?? '-'} &nbsp; <strong>สถานะ:</strong> <span class="badge badge-${eq.status}">${eq.status}</span></p>
    `;
}

async function loadRecords() {
    const res = await Api.get(`/calibration-records?equipment_id=${equipmentId}`);

    if (!res.success) {
        recordsTableBody.innerHTML = '<tr><td colspan="6" class="muted">โหลดประวัติไม่สำเร็จ</td></tr>';
        return;
    }

    if (res.data.length === 0) {
        recordsTableBody.innerHTML = '<tr><td colspan="6" class="muted">ยังไม่มีประวัติการสอบเทียบ</td></tr>';
        return;
    }

    recordsTableBody.innerHTML = res.data.map((r) => `
        <tr>
            <td>${r.calibration_date}</td>
            <td>${r.due_date}</td>
            <td>${r.calibration_agency}</td>
            <td>${r.certificate_no ?? '-'}</td>
            <td>${resultBadge(r.result)}</td>
            <td class="actions-cell">
                <button type="button" class="icon-btn" data-edit="${r.id}" title="แก้ไข"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5z"></path></svg></button>
                <button type="button" class="icon-btn icon-btn-danger" data-delete="${r.id}" title="ลบ"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg></button>
            </td>
        </tr>
    `).join('');

    recordsTableBody.querySelectorAll('[data-edit]').forEach((btn) => {
        btn.addEventListener('click', () => editRecord(btn.dataset.edit, res.data));
    });
    recordsTableBody.querySelectorAll('[data-delete]').forEach((btn) => {
        btn.addEventListener('click', () => deleteRecord(btn.dataset.delete));
    });
}

function openRecordForm() {
    recordFormCard.style.display = 'block';
    recordFormCard.scrollIntoView({ behavior: 'smooth' });
}

function closeRecordForm() {
    recordFormCard.style.display = 'none';
    recordForm.reset();
    document.getElementById('recordId').value = '';
    clearFieldErrors();
}

function editRecord(id, records) {
    const record = records.find((r) => String(r.id) === String(id));
    if (!record) return;

    recordFormTitle.textContent = 'แก้ไขประวัติการสอบเทียบ';
    document.getElementById('recordId').value = record.id;
    document.getElementById('calibration_date').value = record.calibration_date;
    document.getElementById('due_date').value = record.due_date;
    document.getElementById('calibration_agency').value = record.calibration_agency;
    document.getElementById('certificate_no').value = record.certificate_no ?? '';
    document.getElementById('result').value = record.result;
    document.getElementById('notes').value = record.notes ?? '';

    openRecordForm();
}

async function deleteRecord(id) {
    if (!confirm('ยืนยันลบประวัติการสอบเทียบนี้?')) return;

    const res = await Api.del(`/calibration-records/${id}`);
    if (!res.success) {
        alertBox.innerHTML = `<div class="alert alert-error">ลบไม่สำเร็จ</div>`;
        return;
    }

    loadRecords();
}

addRecordBtn.addEventListener('click', () => {
    recordFormTitle.textContent = 'เพิ่มประวัติการสอบเทียบ';
    recordForm.reset();
    document.getElementById('recordId').value = '';
    openRecordForm();
});

cancelRecordBtn.addEventListener('click', closeRecordForm);

recordForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    clearFieldErrors();
    alertBox.innerHTML = '';

    const id = document.getElementById('recordId').value;
    const payload = {
        equipment_id: Number(equipmentId),
        calibration_date: document.getElementById('calibration_date').value,
        due_date: document.getElementById('due_date').value,
        calibration_agency: document.getElementById('calibration_agency').value,
        certificate_no: document.getElementById('certificate_no').value || null,
        result: document.getElementById('result').value,
        notes: document.getElementById('notes').value || null,
    };

    const res = id
        ? await Api.put(`/calibration-records/${id}`, payload)
        : await Api.post('/calibration-records', payload);

    if (!res.success) {
        showFieldErrors(res.error);
        return;
    }

    closeRecordForm();
    loadRecords();
});

guardAuth().then((user) => {
    if (!user) {
        return;
    }

    if (!equipmentId) {
        alertBox.innerHTML = `<div class="alert alert-error">ไม่พบรหัสเครื่องมือใน URL</div>`;
    } else {
        loadEquipment();
        loadRecords();
    }
});
