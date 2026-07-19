const tableBody = document.getElementById('usersTableBody');
const alertBox = document.getElementById('alertBox');

function statusBadge(isActive) {
    return isActive
        ? '<span class="badge badge-active">ใช้งานอยู่</span>'
        : '<span class="badge badge-disposed">ปิดใช้งาน</span>';
}

function renderRows(rows, currentUserId) {
    if (rows.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="6" class="muted">ไม่พบข้อมูล</td></tr>';
        return;
    }

    tableBody.innerHTML = rows.map((u) => `
        <tr>
            <td>${u.username}</td>
            <td>${u.full_name}</td>
            <td>${u.email ?? '-'}</td>
            <td>${u.role}</td>
            <td>${statusBadge(u.is_active)}</td>
            <td class="actions-cell">
                <a class="icon-btn" href="user-form.html?id=${u.id}" title="แก้ไข"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5z"></path></svg></a>
                ${Number(u.id) === Number(currentUserId) || !u.is_active ? '' : `<button type="button" class="icon-btn icon-btn-danger" data-deactivate="${u.id}" title="ปิดใช้งาน"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line></svg></button>`}
            </td>
        </tr>
    `).join('');

    tableBody.querySelectorAll('[data-deactivate]').forEach((btn) => {
        btn.addEventListener('click', () => deactivateUser(btn.dataset.deactivate));
    });
}

async function loadUsers(currentUserId) {
    tableBody.innerHTML = '<tr><td colspan="6" class="muted">กำลังโหลด...</td></tr>';
    alertBox.innerHTML = '';

    const res = await Api.get('/users');

    if (!res.success) {
        alertBox.innerHTML = `<div class="alert alert-error">โหลดข้อมูลไม่สำเร็จ: ${formatFieldErrors(res.error)}</div>`;
        tableBody.innerHTML = '';
        return;
    }

    renderRows(res.data, currentUserId);
}

async function deactivateUser(id) {
    if (!confirm('ยืนยันปิดใช้งานผู้ใช้นี้?')) return;

    const res = await Api.del(`/users/${id}`);
    if (!res.success) {
        alertBox.innerHTML = `<div class="alert alert-error">ปิดใช้งานไม่สำเร็จ: ${formatFieldErrors(res.error)}</div>`;
        return;
    }

    loadUsers(currentUserIdGlobal);
}

let currentUserIdGlobal = null;

guardAuth().then((user) => {
    if (!user) {
        return;
    }

    if (user.role !== 'admin') {
        alertBox.innerHTML = '<div class="alert alert-error">หน้านี้สำหรับผู้ดูแลระบบ (admin) เท่านั้น</div>';
        tableBody.innerHTML = '';
        return;
    }

    currentUserIdGlobal = user.id;
    loadUsers(user.id);
});
