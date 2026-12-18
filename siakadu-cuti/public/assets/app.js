'use strict';

const menu = document.querySelector('[data-menu]');
const navigation = document.querySelector('#navigation');
function toggleMenu(open) {
    navigation.classList.toggle('is-open', open);
    menu.setAttribute('aria-expanded', String(open));
    menu.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
}
if (menu && navigation) {
    menu.addEventListener('click', () => toggleMenu(menu.getAttribute('aria-expanded') !== 'true'));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.getAttribute('aria-expanded') === 'true') {
            toggleMenu(false);
            menu.focus();
        }
    });
    document.addEventListener('click', (event) => {
        if (!navigation.contains(event.target) && !menu.contains(event.target)) {
            toggleMenu(false);
        }
    });
}
document.querySelectorAll('.upload-box input').forEach((input) => {
    input.addEventListener('change', () => {
        input.closest('.upload-box').querySelector('[data-file-name]').textContent =
            input.files[0]?.name ?? 'Belum ada file';
    });
});
document.querySelectorAll('[data-dismiss]').forEach((button) => {
    button.addEventListener('click', () => button.closest('.notice').remove());
});
document.querySelectorAll('[data-print]').forEach((button) => {
    button.addEventListener('click', () => window.print());
});
const password = document.querySelector('#password');
const showPassword = document.querySelector('[data-password]');
showPassword?.addEventListener('click', () => {
    const show = password.type === 'password';
    password.type = show ? 'text' : 'password';
    showPassword.textContent = show ? 'Sembunyi' : 'Lihat';
    showPassword.setAttribute('aria-pressed', String(show));
});
document.querySelectorAll('[data-demo]').forEach((button) => {
    button.addEventListener('click', () => {
        document.querySelector('#username').value = button.dataset.demo;
        password.value = 'DemoCuti!2026';
        password.form.querySelector('[type=submit]').focus();
    });
});
const dialog = document.querySelector('#confirm-action');
let pending = null;
let confirmed = false;
document.addEventListener('submit', (event) => {
    const button = event.submitter;
    if (confirmed || !button?.dataset.confirm || !dialog?.showModal) return;
    event.preventDefault();
    pending = button;
    dialog.querySelector('#confirm-copy').textContent = button.dataset.confirm;
    dialog.returnValue = '';
    dialog.showModal();
});
dialog?.addEventListener('close', () => {
    if (dialog.returnValue === 'confirm' && pending) {
        confirmed = true;
        pending.form.requestSubmit(pending);
        confirmed = false;
    }
    pending = null;
});

