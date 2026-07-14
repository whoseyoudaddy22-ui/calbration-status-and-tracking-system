const alertBox = document.getElementById('alertBox');
const fileInput = document.getElementById('fileInput');
const uploadBtn = document.getElementById('uploadBtn');
const clearBtn = document.getElementById('clearBtn');
const commitBtn = document.getElementById('commitBtn');
const stagingSummary = document.getElementById('stagingSummary');
const stagingTableHead = document.getElementById('stagingTableHead');
const stagingTableBody = document.getElementById('stagingTableBody');

function showAlert(message, type) {
    alertBox.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
}

function clearAlert() {
    alertBox.innerHTML = '';
}

async function loadStaging() {
    const res = await fetch('/api/import/staging');
    const json = await res.json().catch(() => ({ success: false, error: 'Invalid server response' }));

    if (!json.success) {
        stagingSummary.textContent = formatFieldErrors(json.error);
        stagingTableHead.innerHTML = '';
        stagingTableBody.innerHTML = '';
        return;
    }

    const { total, rows } = json.data;
    const validCount = rows.filter((r) => r.row_status === 'valid').length;
    const errorCount = rows.filter((r) => r.row_status === 'error').length;
    stagingSummary.textContent = `จำนวนแถวที่พักไว้ทั้งหมด: ${total} แถว (ถูกต้อง ${validCount} แถว, ผิดพลาด ${errorCount} แถว)`;

    if (rows.length === 0) {
        stagingTableHead.innerHTML = '';
        stagingTableBody.innerHTML = '<tr><td class="muted">ไม่มีข้อมูลที่พักไว้</td></tr>';
        return;
    }

    const columns = Object.keys(rows[0].raw_data);
    const statusBadge = (status) => {
        const cls = status === 'valid' ? 'badge-active' : status === 'error' ? 'badge-fail' : 'badge-conditional';
        return `<span class="badge ${cls}">${status}</span>`;
    };

    stagingTableHead.innerHTML = `<tr><th>#</th>${columns.map((c) => `<th>${c}</th>`).join('')}<th>สถานะ</th><th>เหตุผล</th></tr>`;

    stagingTableBody.innerHTML = rows
        .map((row) => `<tr><td>${row.id}</td>${columns.map((c) => `<td>${row.raw_data[c] ?? ''}</td>`).join('')}<td>${statusBadge(row.row_status)}</td><td>${row.error_message ?? ''}</td></tr>`)
        .join('');
}

uploadBtn.addEventListener('click', async () => {
    clearAlert();

    if (!fileInput.files.length) {
        showAlert('กรุณาเลือกไฟล์ก่อน', 'error');
        return;
    }

    const formData = new FormData();
    formData.append('file', fileInput.files[0]);

    uploadBtn.disabled = true;
    try {
        const res = await fetch('/api/import/upload', { method: 'POST', body: formData });
        const json = await res.json().catch(() => ({ success: false, error: 'Invalid server response' }));

        if (!json.success) {
            showAlert(formatFieldErrors(json.error), 'error');
            return;
        }

        showAlert(`อ่านไฟล์สำเร็จ ${json.data.rows_staged} แถว — ถูกต้อง ${json.data.valid} แถว, ผิดพลาด ${json.data.invalid} แถว กรุณาตรวจสอบด้านล่างก่อนยืนยันนำเข้า`, 'success');
        fileInput.value = '';
        await loadStaging();
    } finally {
        uploadBtn.disabled = false;
    }
});

clearBtn.addEventListener('click', async () => {
    clearAlert();

    if (!confirm('ยืนยันล้างข้อมูลที่พักไว้ทั้งหมด?')) {
        return;
    }

    const res = await fetch('/api/import/staging', { method: 'DELETE' });
    const json = await res.json().catch(() => ({ success: false, error: 'Invalid server response' }));

    if (!json.success) {
        showAlert(formatFieldErrors(json.error), 'error');
        return;
    }

    showAlert('ล้างข้อมูลที่พักไว้เรียบร้อย', 'success');
    await loadStaging();
});

commitBtn.addEventListener('click', async () => {
    clearAlert();

    if (!confirm('ยืนยันนำเข้าแถวที่ผ่านการตรวจสอบเข้าตาราง equipment / calibration_records จริง?')) {
        return;
    }

    commitBtn.disabled = true;
    try {
        const res = await fetch('/api/import/commit', { method: 'POST' });
        const json = await res.json().catch(() => ({ success: false, error: 'Invalid server response' }));

        if (!json.success) {
            showAlert(formatFieldErrors(json.error), 'error');
            return;
        }

        showAlert(`นำเข้าสำเร็จ ${json.data.imported} แถว${json.data.failed > 0 ? `, ล้มเหลว ${json.data.failed} แถว` : ''}`, 'success');
        await loadStaging();
    } finally {
        commitBtn.disabled = false;
    }
});

guardAuth().then((user) => {
    if (user) {
        loadStaging();
    }
});
