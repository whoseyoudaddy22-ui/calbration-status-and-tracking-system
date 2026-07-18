const appShell = document.querySelector('.app-shell');
const navToggleBtn = document.querySelector('.nav-toggle');
const sidebarOverlay = document.querySelector('.sidebar-overlay');

function closeNav() {
    appShell?.classList.remove('nav-open');
}

navToggleBtn?.addEventListener('click', () => {
    appShell?.classList.toggle('nav-open');
});

sidebarOverlay?.addEventListener('click', closeNav);

document.querySelectorAll('.sidebar-nav a').forEach((link) => {
    link.addEventListener('click', closeNav);
});
