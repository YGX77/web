// Small progressive enhancements (no build step required).
document.addEventListener('click', function (e) {
    const el = e.target.closest('[data-confirm]');
    if (el && !confirm(el.dataset.confirm)) { e.preventDefault(); e.stopPropagation(); }
}, true);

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

// Mobile navigation toggle
document.querySelectorAll('[data-toggle-nav]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const nav = document.getElementById(btn.getAttribute('aria-controls'));
        const open = nav.classList.toggle('open');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
});
