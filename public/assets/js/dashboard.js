const EQUIPMENT_STATUS_LABEL = { active: 'Active', inactive: 'Inactive', disposed: 'Disposed' };
const DUE_STATUS_LABEL = { ok: 'ปกติ', due_soon: 'ใกล้ครบกำหนด', overdue: 'เกินกำหนด', no_record: 'ยังไม่เคยสอบเทียบ' };
const RESULT_LABEL = { pass: 'Pass', fail: 'Fail', conditional: 'Conditional' };

async function loadDashboard() {
    const alertBox = document.getElementById('alertBox');
    const res = await fetch('/api/dashboard/summary');
    const json = await res.json().catch(() => ({ success: false, error: 'Invalid server response' }));

    if (!json.success) {
        alertBox.innerHTML = `<div class="alert alert-error">${formatFieldErrors(json.error)}</div>`;
        return;
    }

    const { totals, equipment_by_status, calibration_due, calibration_result } = json.data;

    document.getElementById('statTotalEquipment').textContent = totals.equipment;
    document.getElementById('statOverdue').textContent = calibration_due.overdue;
    document.getElementById('statDueSoon').textContent = calibration_due.due_soon;
    document.getElementById('statOk').textContent = calibration_due.ok;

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

loadDashboard();
