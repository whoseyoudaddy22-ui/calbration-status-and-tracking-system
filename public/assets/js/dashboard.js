const EQUIPMENT_STATUS_LABEL = { active: 'Active', inactive: 'Inactive', disposed: 'Disposed' };
const DUE_STATUS_LABEL = { ok: 'ปกติ', due_soon: 'ใกล้ครบกำหนด', overdue: 'เกินกำหนด', no_record: 'ยังไม่เคยสอบเทียบ' };
const RESULT_LABEL = { pass: 'Pass', fail: 'Fail', conditional: 'Conditional' };

function dueStatusBadge(status) {
    const cls = status === 'overdue' ? 'badge-fail' : 'badge-conditional';
    return `<span class="badge ${cls}">${DUE_STATUS_LABEL[status]}</span>`;
}

function renderDueList(dueList) {
    const body = document.getElementById('dueListBody');

    if (dueList.length === 0) {
        body.innerHTML = '<tr><td colspan="5" class="muted">ไม่มีเครื่องมือที่ต้องติดตามตอนนี้</td></tr>';
        return;
    }

    body.innerHTML = dueList
        .map((r) => `<tr><td>${r.equipment_code}</td><td>${r.name}</td><td>${r.due_date}</td><td>${r.days_remaining}</td><td>${dueStatusBadge(r.status)}</td></tr>`)
        .join('');
}

async function loadNotificationLog() {
    const body = document.getElementById('notifyLogBody');
    const res = await fetch('/api/notifications/log');
    const json = await res.json().catch(() => ({ success: false, error: 'Invalid server response' }));

    if (!json.success) {
        body.innerHTML = `<tr><td colspan="5" class="muted">${formatFieldErrors(json.error)}</td></tr>`;
        return;
    }

    if (json.data.length === 0) {
        body.innerHTML = '<tr><td colspan="5" class="muted">ยังไม่มีประวัติการแจ้งเตือน</td></tr>';
        return;
    }

    body.innerHTML = json.data
        .map((r) => `<tr><td>${r.sent_at}</td><td>${r.equipment_code}</td><td>${r.equipment_name}</td><td>${r.threshold_days}</td><td>${r.notify_type}</td></tr>`)
        .join('');
}

document.getElementById('runNotifyBtn').addEventListener('click', async () => {
    const resultBox = document.getElementById('notifyResultBox');
    const btn = document.getElementById('runNotifyBtn');
    resultBox.innerHTML = '';
    btn.disabled = true;

    try {
        const res = await fetch('/api/notifications/run', { method: 'POST' });
        const json = await res.json().catch(() => ({ success: false, error: 'Invalid server response' }));

        if (!json.success) {
            resultBox.innerHTML = `<div class="alert alert-error">${formatFieldErrors(json.error)}</div>`;
            return;
        }

        const { checked, notified, skipped, failed } = json.data;
        const type = failed > 0 && notified === 0 ? 'error' : 'success';
        resultBox.innerHTML = `<div class="alert alert-${type}">ตรวจสอบแล้ว ${checked} รายการ — ส่งสำเร็จ ${notified}, ข้าม ${skipped}, ล้มเหลว ${failed}</div>`;
        await loadNotificationLog();
    } finally {
        btn.disabled = false;
    }
});

async function loadDashboard() {
    const alertBox = document.getElementById('alertBox');
    const res = await fetch('/api/dashboard/summary');
    const json = await res.json().catch(() => ({ success: false, error: 'Invalid server response' }));

    if (!json.success) {
        alertBox.innerHTML = `<div class="alert alert-error">${formatFieldErrors(json.error)}</div>`;
        return;
    }

    const { totals, equipment_by_status, calibration_due, calibration_result, due_list } = json.data;

    document.getElementById('statTotalEquipment').textContent = totals.equipment;
    document.getElementById('statOverdue').textContent = calibration_due.overdue;
    document.getElementById('statDueSoon').textContent = calibration_due.due_soon;
    document.getElementById('statOk').textContent = calibration_due.ok;

    renderDueList(due_list);

    const equipmentLabels = equipment_by_status.map((r) => EQUIPMENT_STATUS_LABEL[r.status] ?? r.status);
    const equipmentData = equipment_by_status.map((r) => Number(r.total));
    const equipmentColors = equipment_by_status.map((r) => ChartTheme.equipmentStatus[r.status] ?? '#94a3b8');

    new Chart(document.getElementById('equipmentStatusChart'), {
        type: 'doughnut',
        data: {
            labels: equipmentLabels,
            datasets: [{ data: equipmentData, backgroundColor: equipmentColors }],
        },
        options: ChartTheme.defaults('doughnut'),
    });

    const dueKeys = ['ok', 'due_soon', 'overdue', 'no_record'];
    new Chart(document.getElementById('calibrationDueChart'), {
        type: 'doughnut',
        data: {
            labels: dueKeys.map((k) => DUE_STATUS_LABEL[k]),
            datasets: [{ data: dueKeys.map((k) => calibration_due[k]), backgroundColor: dueKeys.map((k) => ChartTheme.status[k]) }],
        },
        options: ChartTheme.defaults('doughnut'),
    });

    const resultLabels = calibration_result.map((r) => RESULT_LABEL[r.result] ?? r.result);
    const resultData = calibration_result.map((r) => Number(r.total));
    const resultColors = calibration_result.map((r) => ChartTheme.result[r.result] ?? '#94a3b8');

    new Chart(document.getElementById('calibrationResultChart'), {
        type: 'bar',
        data: {
            labels: resultLabels,
            datasets: [{ label: 'จำนวนครั้ง', data: resultData, backgroundColor: resultColors }],
        },
        options: {
            ...ChartTheme.defaults('bar'),
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
        },
    });
}

document.getElementById('lineConfigStatus').textContent =
    'กด "ตรวจสอบและส่งแจ้งเตือนตอนนี้" เพื่อรันการตรวจสอบ (ถ้ายังไม่ได้ตั้งค่า LINE_CHANNEL_ACCESS_TOKEN/LINE_TARGET_ID ใน .env ระบบจะแจ้งผลว่าส่งไม่สำเร็จ)';

guardAuth().then((user) => {
    if (user) {
        loadDashboard();
        loadNotificationLog();
    }
});
