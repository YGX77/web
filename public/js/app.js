// Small progressive enhancements (no build step required).

// Confirmation dialog for destructive actions: <button data-confirm="...">.
// Uses a styled <dialog>; falls back to window.confirm where <dialog> is unsupported.
(function () {
    let dialog;
    function build() {
        dialog = document.createElement('dialog');
        dialog.className = 'confirm';
        dialog.innerHTML = '<form method="dialog"><div class="dialog-body"><h3>تأكيد الإجراء</h3><p data-msg></p></div>' +
            '<div class="dialog-actions"><button value="cancel" class="btn btn-outline">إلغاء</button><button value="ok" class="btn btn-danger" data-ok>تأكيد</button></div></form>';
        document.body.appendChild(dialog);
    }
    document.addEventListener('click', function (e) {
        const el = e.target.closest('[data-confirm]');
        if (!el || el.dataset.confirmed) return;
        e.preventDefault(); e.stopPropagation();
        const message = el.dataset.confirm;
        if (typeof HTMLDialogElement === 'undefined') {
            if (confirm(message)) proceed(el);
            return;
        }
        if (!dialog) build();
        dialog.querySelector('[data-msg]').textContent = message;
        const ok = dialog.querySelector('[data-ok]');
        ok.textContent = /حذف|إلغاء|سحب|رفض/.test(message) ? 'نعم، متابعة' : 'تأكيد';
        dialog.returnValue = '';
        dialog.showModal();
        ok.focus();
        dialog.addEventListener('close', function onClose() {
            dialog.removeEventListener('close', onClose);
            if (dialog.returnValue === 'ok') proceed(el);
        });
    }, true);
    function proceed(el) {
        el.dataset.confirmed = '1';
        if (el.form && (el.type === 'submit' || el.tagName === 'BUTTON')) {
            if (el.name) {
                const h = document.createElement('input');
                h.type = 'hidden'; h.name = el.name; h.value = el.value; el.form.appendChild(h);
            }
            el.form.requestSubmit ? el.form.requestSubmit() : el.form.submit();
        } else if (el.href) {
            window.location = el.href;
        } else {
            el.click();
        }
        delete el.dataset.confirmed;
    }
})();

// Toasts: auto-dismiss success messages, close buttons on any alert.
document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-dismiss]');
    if (btn) btn.closest('.alert')?.remove();
});
document.querySelectorAll('[data-autodismiss]').forEach(function (el) {
    setTimeout(function () { el.style.transition = 'opacity .3s'; el.style.opacity = '0'; setTimeout(() => el.remove(), 320); }, 5000);
});

// Loading state on submit buttons (prevents double submits).
document.addEventListener('submit', function (e) {
    const form = e.target;
    if (e.defaultPrevented || form.method.toLowerCase() === 'get' || form.dataset.noLoading !== undefined) return;
    const btn = e.submitter || form.querySelector('button[type=submit], button:not([type])');
    if (btn && btn.classList.contains('btn')) {
        setTimeout(function () { btn.classList.add('is-loading'); btn.setAttribute('aria-busy', 'true'); }, 0);
    }
});

// Auto-submit filter forms when a select or radio changes.
document.querySelectorAll('form[data-autosubmit]').forEach(function (form) {
    form.addEventListener('change', function (e) {
        if (e.target.matches('select, input[type=radio], input[type=checkbox]')) form.submit();
    });
});

document.querySelectorAll('[data-show-when]').forEach(function (el) {
    // data-show-when="type=live" toggles a block according to a select's value
    const [name, value] = el.dataset.showWhen.split('=');
    const input = document.querySelector('[name="' + name + '"]');
    if (!input) return;
    const values = value.split('|');
    const sync = () => { el.style.display = values.includes(input.value) ? '' : 'none'; };
    input.addEventListener('change', sync); sync();
});

// Lesson player: resume position + periodic progress saving for HTML5 video.
(function () {
    const video = document.querySelector('video[data-progress-url]');
    if (!video) return;
    const token = document.querySelector('meta[name=csrf-token]').content;
    const start = parseInt(video.dataset.resume || '0', 10);
    video.addEventListener('loadedmetadata', () => { if (start > 0 && start < video.duration - 5) video.currentTime = start; });
    let last = 0;
    const save = () => {
        const pos = Math.floor(video.currentTime);
        if (Math.abs(pos - last) < 10) return; last = pos;
        fetch(video.dataset.progressUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify({ position: pos }) });
    };
    video.addEventListener('timeupdate', save);
    video.addEventListener('pause', save);
    video.addEventListener('ended', () => { const f = document.getElementById('complete-form'); if (f && !f.dataset.done) f.submit(); });
})();

// Quiz countdown
(function () {
    const el = document.querySelector('[data-deadline]');
    if (!el) return;
    const deadline = new Date(el.dataset.deadline).getTime();
    const tick = () => {
        const left = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
        el.textContent = Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
        if (left === 0) { document.getElementById('quiz-form')?.submit(); return; }
        setTimeout(tick, 1000);
    };
    tick();
})();

// Toggles: mobile navigation, catalog filters, admin sidebar.
document.querySelectorAll('[data-toggle-nav]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const target = document.getElementById(btn.getAttribute('aria-controls'));
        const open = target.classList.toggle('open');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (btn.hasAttribute('data-lock-scroll') || target.id === 'main-nav') document.body.style.overflow = open ? 'hidden' : '';
        const scrim = document.querySelector('[data-scrim="' + target.id + '"]');
        if (scrim) scrim.classList.toggle('open', open);
    });
});
document.querySelectorAll('[data-scrim]').forEach(function (scrim) {
    scrim.addEventListener('click', function () {
        const target = document.getElementById(scrim.dataset.scrim);
        target.classList.remove('open'); scrim.classList.remove('open');
        document.querySelector('[aria-controls="' + target.id + '"]')?.setAttribute('aria-expanded', 'false');
    });
});
document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    document.querySelectorAll('#main-nav.open, .admin-sidebar.open').forEach(function (el) {
        el.classList.remove('open'); document.body.style.overflow = '';
        document.querySelector('[data-scrim="' + el.id + '"]')?.classList.remove('open');
    });
    document.querySelectorAll('details.menu[open]').forEach(d => d.removeAttribute('open'));
});
// Close dropdown menus when clicking elsewhere.
document.addEventListener('click', function (e) {
    document.querySelectorAll('details.menu[open]').forEach(function (d) { if (!d.contains(e.target)) d.removeAttribute('open'); });
});
