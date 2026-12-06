// Mobile sidebar toggle
const sidebar = document.getElementById('sidebar');
const backdrop = document.getElementById('backdrop');
const toggle = (open) => {
    sidebar?.classList.toggle('-translate-x-full', !open);
    backdrop?.classList.toggle('hidden', !open);
};
document.getElementById('menuBtn')?.addEventListener('click', () => toggle(true));
backdrop?.addEventListener('click', () => toggle(false));

// Confirm dangerous actions: <form data-confirm="Are you sure?">
document.addEventListener('submit', (e) => {
    const msg = e.target.dataset?.confirm;
    if (msg && !window.confirm(msg)) e.preventDefault();
});

// Auto-submit selects: <select data-autosubmit>
document.querySelectorAll('[data-autosubmit]').forEach((el) =>
    el.addEventListener('change', () => el.form.submit()),
);
