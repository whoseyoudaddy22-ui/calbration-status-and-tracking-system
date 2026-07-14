const alertBox = document.getElementById('alertBox');
const fileInput = document.getElementById('fileInput');
const uploadBtn = document.getElementById('uploadBtn');
const clearBtn = document.getElementById('clearBtn');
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
    stagingSummary.textContent = `จำนวนแถวที่พักไว้ทั้งหมด: ${total} แถว`;

    if (rows.length === 0) {
        stagingTableHead.innerHTML = '';
        stagingTableBody.innerHTML = '<tr><td class="muted">ไม่มีข้อมูลที่พักไว้</td></tr>';
        return;
    }

    const columns = Object.keys(rows[0].raw_data);

    stagingTableHead.innerHTML = `<tr><th>#</th>${columns.map((c) => `<th>${c}</th>`).join('')}<th>สถานะ</th></tr>`;

    stagingTableBody.innerHTML = rows
        .map((row) => `<tr><td>${row.id}</td>${columns.map((c) => `<td>${row.raw_data[c] ?? ''}</td>`).join('')}<td>${row.row_status}</td></tr>`)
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

        showAlert(`นำเข้าสำเร็จ ${json.data.rows_staged} แถว (คอลัมน์: ${json.data.headers.join(', ')})`, 'success');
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

loadStaging();
