/**
 * Онлайн номын сан — клиент талын JS (хамааралгүй, vanilla JS)
 *  1. Оролтын баталгаажуулалт (HTML5 + Bootstrap)
 *  2. Баталгаажуулах цонх (data-confirm)
 *  3. AJAX ном хайлт (debounce)
 *  4. AJAX ажилтны хайлт
 *  5. Real-time мэдэгдэл (5 секунд тутам polling + toast)
 */
(function () {
    'use strict';

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const ajaxHeaders = { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' };

    /* XSS-ээс сэргийлж серверээс ирсэн текстийг HTML болгохгүй */
    function escapeHtml(s) {
        const d = document.createElement('div');
        d.textContent = s ?? '';
        return d.innerHTML;
    }

    /* ---------- 1. Клиент талын баталгаажуулалт ---------- */
    document.querySelectorAll('form.needs-validation').forEach(form => {
        form.addEventListener('submit', e => {
            form.querySelectorAll('[data-match]').forEach(el => {
                const other = form.querySelector(`[name="${el.dataset.match}"]`);
                el.setCustomValidity(other && other.value !== el.value ? 'mismatch' : '');
            });
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    /* ---------- 2. Баталгаажуулах цонх ---------- */
    document.addEventListener('submit', e => {
        const msg = e.target.dataset?.confirm;
        if (msg && !window.confirm(msg)) {
            e.preventDefault();
        }
    }, true);

    /* ---------- 3. AJAX ном хайлт ---------- */
    const searchForm = document.getElementById('searchForm');
    if (searchForm) {
        const results = document.getElementById('results');
        const total = document.getElementById('resultTotal');
        const spinner = document.getElementById('searchSpinner');
        let timer = null;
        let controller = null;

        async function runSearch(page = 1) {
            const params = new URLSearchParams(new FormData(searchForm));
            if (page > 1) params.set('page', page);

            controller?.abort();                 // өмнөх хүсэлтийг цуцлах
            controller = new AbortController();
            spinner.classList.remove('d-none');
            try {
                const res = await fetch(searchForm.dataset.ajax + '?' + params, { headers: ajaxHeaders, signal: controller.signal });
                if (!res.ok) return;
                const data = await res.json();
                results.innerHTML = data.html;     // сервер Blade-ээр escape хийсэн HTML
                total.textContent = data.total;
                history.replaceState(null, '', searchForm.action + '?' + params);
            } catch (err) {
                if (err.name !== 'AbortError') console.error(err);
            } finally {
                spinner.classList.add('d-none');
            }
        }

        searchForm.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => runSearch(), 300); // debounce: 300мс бичихээ зогсоход хайна
        });
        searchForm.addEventListener('change', () => runSearch());
        searchForm.addEventListener('submit', e => { e.preventDefault(); runSearch(); });

        results.addEventListener('click', e => {
            const a = e.target.closest('.ajax-pagination a');
            if (!a) return;
            e.preventDefault();
            const page = new URL(a.href).searchParams.get('page') || 1;
            runSearch(page);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    /* ---------- 4. AJAX ажилтны хайлт ---------- */
    const lookupForm = document.getElementById('lookupForm');
    if (lookupForm) {
        lookupForm.addEventListener('submit', async e => {
            e.preventDefault();
            const q = lookupForm.q.value.trim();
            if (!q) return;
            const res = await fetch(lookupForm.dataset.ajax + '?q=' + encodeURIComponent(q), { headers: ajaxHeaders });
            if (!res.ok) { lookupForm.submit(); return; }
            const data = await res.json();
            document.getElementById('lookupResult').innerHTML = data.html;
            history.replaceState(null, '', lookupForm.action + '?q=' + encodeURIComponent(q));
        });
    }

    /* ---------- 5. Real-time мэдэгдэл ---------- */
    const bell = document.getElementById('notifBell');
    if (bell) {
        const badge = document.getElementById('notifBadge');
        const list = document.getElementById('notifList');
        const toastBox = document.getElementById('toastBox');
        const seen = new Set();
        let since = null;

        function setBadge(n) {
            badge.textContent = n > 99 ? '99+' : n;
            badge.classList.toggle('d-none', n === 0);
        }

        function showToast(item) {
            const el = document.createElement('div');
            el.className = 'toast align-items-center text-bg-primary border-0';
            el.setAttribute('role', 'alert');
            el.innerHTML = `<div class="d-flex"><div class="toast-body"><i class="bi bi-bell-fill me-1"></i>
                <a class="text-white" href="${escapeHtml(item.url)}">${escapeHtml(item.message)}</a></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>`;
            toastBox.appendChild(el);
            const t = new bootstrap.Toast(el, { delay: 8000 });
            el.addEventListener('hidden.bs.toast', () => el.remove());
            t.show();
        }

        async function poll() {
            try {
                const url = bell.dataset.poll + (since ? '?since=' + encodeURIComponent(since) : '');
                const res = await fetch(url, { headers: ajaxHeaders });
                if (!res.ok) return;
                const data = await res.json();
                setBadge(data.unread);
                let fresh = 0;
                data.items.forEach(item => {
                    if (seen.has(item.id)) return;
                    seen.add(item.id);
                    if (since) { showToast(item); fresh++; } // эхний ачаалалт дээр хуучныг toast болгохгүй
                });
                if (fresh && document.getElementById('pendingCount')) {
                    showReloadHint();             // сунгалтын хуудсан дээр байвал шинэчлэх санал
                }
                since = data.now;
            } catch (e) { /* сүлжээ тасарсан — дараагийн удаа дахин оролдоно */ }
        }

        function showReloadHint() {
            if (document.getElementById('reloadHint')) return;
            const div = document.createElement('div');
            div.id = 'reloadHint';
            div.className = 'alert alert-info d-flex justify-content-between align-items-center';
            div.innerHTML = 'Шинэ хүсэлт ирлээ. <button class="btn btn-sm btn-primary">Шинэчлэх</button>';
            div.querySelector('button').onclick = () => location.reload();
            document.querySelector('main').prepend(div);
        }

        async function loadList() {
            const res = await fetch(bell.dataset.list, { headers: ajaxHeaders });
            if (!res.ok) return;
            const data = await res.json();
            list.innerHTML = data.items.length
                ? data.items.map(i => `<a href="${escapeHtml(i.url)}" class="dropdown-item notif-item text-wrap small py-2 ${i.read ? '' : 'unread'}">
                        ${escapeHtml(i.message)}<div class="text-muted" style="font-size:.75rem">${escapeHtml(i.time)}</div></a>`).join('')
                : '<div class="p-3 text-muted small">Мэдэгдэл алга.</div>';
        }

        bell.addEventListener('show.bs.dropdown', loadList);
        document.getElementById('notifReadAll').addEventListener('click', async () => {
            await fetch(bell.dataset.readall, { method: 'POST', headers: { ...ajaxHeaders, 'X-CSRF-TOKEN': csrf } });
            setBadge(0);
            loadList();
        });

        poll();
        setInterval(poll, 5000);
    }
})();
