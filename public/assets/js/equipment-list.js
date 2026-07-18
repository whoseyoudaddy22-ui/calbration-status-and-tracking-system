const tableBody = document.getElementById('equipmentTableBody');
const alertBox = document.getElementById('alertBox');
const searchInput = document.getElementById('searchInput');
const statusFilter = document.getElementById('statusFilter');
const searchBtn = document.getElementById('searchBtn');

function statusBadge(status) {
    return `<span class="badge badge-${status}">${status}</span>`;
}

function renderRows(rows) {
    if (rows.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="7" class="muted">ไม่พบข้อมูล</td></tr>';
        return;
    }

    tableBody.innerHTML = rows.map((eq) => `
        <tr>
            <td>${eq.equipment_code}</td>
            <td>${eq.name}</td>
            <td>${eq.model ?? '-'}</td>
            <td>${eq.control_number ?? '-'}</td>
            <td>${eq.location ?? '-'}</td>
            <td>${statusBadge(eq.status)}</td>
            <td class="actions-cell">
                <a class="icon-btn" href="equipment-detail.html?id=${eq.id}" title="ดูรายละเอียด"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg></a>
                <a class="icon-btn" href="equipment-form.html?id=${eq.id}" title="แก้ไข"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5z"></path></svg></a>
            </td>
        </tr>
    `).join('');
}

async function loadEquipment() {
    tableBody.innerHTML = '<tr><td colspan="7" class="muted">กำลังโหลด...</td></tr>';
    alertBox.innerHTML = '';

    const params = new URLSearchParams();
    if (searchInput.value.trim()) {
        params.set('search', searchInput.value.trim());
    }
    if (statusFilter.value) {
        params.set('status', statusFilter.value);
    }

    const query = params.toString() ? `?${params.toString()}` : '';
    const res = await Api.get(`/equipment${query}`);

    if (!res.success) {
        alertBox.innerHTML = `<div class="alert alert-error">โหลดข้อมูลไม่สำเร็จ: ${formatFieldErrors(res.error)}</div>`;
        tableBody.innerHTML = '';
        return;
    }

    renderRows(res.data);
}

searchBtn.addEventListener('click', loadEquipment);
searchInput.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') loadEquipment();
});
statusFilter.addEventListener('change', loadEquipment);

guardAuth().then((user) => {
    if (user) {
        loadEquipment();
    }
});
