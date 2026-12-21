{{-- ============ ANTREAN PENGAJUAN SAKTI ============ --}}
<section
    class="card cashflow-panel cf-panel cf-panel--sakti sakti"
    id="sakti-inline-queue"
    data-state="loading"
    data-collapsed="false"
    aria-labelledby="sakti-inline-title"
>
    <header class="sakti-head">
        <div class="sakti-title">
            <span class="cf-panel-icon" aria-hidden="true">⇄</span>
            <div>
                <h2 id="sakti-inline-title" class="card-title">Pengajuan dari SAKTI</h2>
                <p>Sudah disetujui, menunggu diproses kasir</p>
            </div>
            <span class="badge badge-brand" id="sakti-inline-count">Memuat...</span>
        </div>

        <div class="sakti-tools">
            <label class="cf-search sakti-search">
                <span aria-hidden="true">⌕</span>
                <input id="sakti-inline-search" type="search" placeholder="Cari nomor / pegawai…" autocomplete="off">
            </label>

            <span class="sakti-sync" title="Pembaruan otomatis setiap 15 detik">
                <i class="sakti-live" aria-hidden="true"></i>
                <span id="sakti-inline-updated">—</span>
                <span id="sakti-inline-next" class="sakti-next"></span>
            </span>

            <button type="button" class="cf-refresh" id="sakti-inline-refresh" aria-label="Muat ulang pengajuan SAKTI" title="Muat ulang">↻</button>
            <button type="button" class="cf-refresh sakti-collapse" id="sakti-inline-collapse" aria-label="Ciutkan daftar" aria-expanded="true" title="Ciutkan / buka">▾</button>
        </div>

        <span class="sakti-bar" aria-hidden="true"><i></i></span>
    </header>

    <div class="sakti-toast" id="sakti-inline-toast" role="status" aria-live="polite" hidden>
        <span class="sakti-toast-dot" aria-hidden="true"></span>
        <span id="sakti-inline-toast-message"></span>
        <button type="button" id="sakti-inline-toast-close" aria-label="Tutup notifikasi">×</button>
    </div>

    <div class="sakti-meta">
        <span class="cf-meta-count">
            <i aria-hidden="true"></i>
            <span id="sakti-inline-status" aria-live="polite">Memeriksa pengajuan...</span>
        </span>
        <span class="sakti-total" id="sakti-inline-total" hidden></span>
    </div>

    <div class="table-wrap sakti-table-wrap">
        <table class="data-table sakti-table">
            <thead>
                <tr>
                    <th>Nomor Pengajuan</th>
                    <th>Tanggal Disetujui</th>
                    <th>Pegawai</th>
                    <th>Jalur Pencairan</th>
                    <th class="text-right">Nominal Disetujui</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody id="sakti-inline-body">
                <tr>
                    <td colspan="6" class="empty-state">Memuat pengajuan SAKTI...</td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

{{-- Konfirmasi proses: ringkas, jelas, cukup tekan Enter --}}
<dialog class="cf-dialog cf-dialog--sakti sakti-dialog" id="sakti-confirm" aria-labelledby="sakti-confirm-title">
    <form id="sakti-confirm-form" class="cashin-form" novalidate>
        <div class="cashin-dialog-header">
            <div>
                <h2 id="sakti-confirm-title">Proses pengajuan SAKTI</h2>
                <p>Periksa data berikut sebelum diteruskan. Tekan <kbd>Enter</kbd> untuk memproses.</p>
            </div>
            <button type="button" class="cashin-dialog-close" data-sakti-close aria-label="Tutup">×</button>
        </div>

        <div class="cashin-dialog-body">
            <div class="sakti-confirm-amount">
                <small>Nominal disetujui</small>
                <strong id="sakti-confirm-amount">Rp 0</strong>
            </div>

            <dl class="sakti-confirm-grid">
                <div><dt>Nomor pengajuan</dt><dd id="sakti-confirm-number">—</dd></div>
                <div><dt>Tanggal disetujui</dt><dd id="sakti-confirm-date">—</dd></div>
                <div><dt>Pegawai</dt><dd id="sakti-confirm-person">—</dd></div>
                <div><dt>ID transaksi SAKTI</dt><dd id="sakti-confirm-trx">—</dd></div>
            </dl>

            <div class="sakti-confirm-route" id="sakti-confirm-route"></div>

            <div class="sakti-confirm-items-wrap" id="sakti-confirm-items-wrap" hidden>
                <h3>Rincian barang / kebutuhan</h3>
                <ul class="sakti-items" id="sakti-confirm-items"></ul>
            </div>

            <p class="sakti-confirm-error" id="sakti-confirm-error" role="alert" hidden></p>
        </div>

        <div class="cashin-dialog-footer">
            <span id="sakti-confirm-status" role="status"></span>
            <div>
                <button type="button" class="cashin-button cashin-button-sort" data-sakti-close>Batal</button>
                <button type="submit" class="cashin-button cashin-button-create" id="sakti-confirm-submit">Ya, proses</button>
            </div>
        </div>
    </form>
</dialog>

@push('scripts')
    <script>
        (() => {
            const panel = document.getElementById('sakti-inline-queue');
            if (!panel) return;

            const el = (id) => document.getElementById(id);
            const body = el('sakti-inline-body');
            const count = el('sakti-inline-count');
            const status = el('sakti-inline-status');
            const updated = el('sakti-inline-updated');
            const nextLabel = el('sakti-inline-next');
            const total = el('sakti-inline-total');
            const refreshButton = el('sakti-inline-refresh');
            const collapseButton = el('sakti-inline-collapse');
            const search = el('sakti-inline-search');
            const toast = el('sakti-inline-toast');
            const toastMessage = el('sakti-inline-toast-message');
            const toastClose = el('sakti-inline-toast-close');

            const dlg = el('sakti-confirm');
            const dlgForm = el('sakti-confirm-form');
            const dlgSubmit = el('sakti-confirm-submit');
            const dlgError = el('sakti-confirm-error');
            const dlgStatus = el('sakti-confirm-status');

            const dataUrl = @json(route('cashflow.sakti.data'));
            const processUrl = @json(route('cashflow.sakti.process'));
            const csrf = @json(csrf_token());

            const POLL_SECONDS = 15;
            const baseTitle = document.title;

            let initialized = false;
            let loading = false;
            let processing = false;
            let countdown = POLL_SECONDS;
            let signature = '';
            let pendingRow = null;
            let toastTimer = null;
            let previousIds = new Set();
            let rowsById = new Map();
            const expanded = new Set();

            const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
            })[c]);

            const toNumber = (row) => {
                const raw = row.approved_amount ?? row.approved_amount_format ?? '';
                if (typeof raw === 'number') return raw;
                let s = String(raw).replace(/[^\d.,-]/g, '');
                if (!s) return 0;
                const lc = s.lastIndexOf(','), ld = s.lastIndexOf('.');
                if (lc > -1 && ld > -1) s = lc > ld ? s.replace(/\./g, '').replace(',', '.') : s.replace(/,/g, '');
                else if (lc > -1) s = s.split(',').slice(1).every((p) => p.length === 3) ? s.replace(/,/g, '') : s.replace(',', '.');
                else if (ld > -1 && s.split('.').slice(1).every((p) => p.length === 3)) s = s.replace(/\./g, '');
                const n = parseFloat(s);
                return Number.isNaN(n) ? 0 : n;
            };

            const routeKind = (destination) => {
                const d = String(destination || '').toLowerCase();
                if (/sementara|kbs|kasbon|bon/.test(d)) return { kind: 'temp', icon: '◷' };
                if (/bkk|keluar|pengeluaran/.test(d)) return { kind: 'out', icon: '↑' };
                if (/bkm|masuk|penerimaan/.test(d)) return { kind: 'in', icon: '↓' };
                return { kind: 'neutral', icon: '→' };
            };

            const itemsOf = (row) => (row.details || []).map((d) => ({
                name: [d.item, d.item_spesification].filter(Boolean).join(' '),
                qty: Number(d.qty || 0),
                unit: d.unit_name || '',
            }));

            const initials = (name) => String(name || '?').trim().split(/\s+/).slice(0, 2)
                .map((w) => w[0] || '').join('').toUpperCase() || '?';

            const itemsHtml = (items) => items.map((i) =>
                '<li><span>' + escapeHtml(i.name) + '</span><b>' + i.qty +
                (i.unit ? ' ' + escapeHtml(i.unit) : '') + '</b></li>'
            ).join('');

            const setCounters = (n) => {
                document.title = (n > 0 ? '(' + n + ') ' : '') + baseTitle;
                document.querySelectorAll('[data-sakti-count]').forEach((node) => { node.textContent = n; });
                document.querySelectorAll('[data-sakti-chip]').forEach((node) => { node.dataset.has = n > 0 ? 'true' : 'false'; });
            };

            const showToast = (message, sticky = false) => {
                toastMessage.textContent = message;
                toast.hidden = false;
                clearTimeout(toastTimer);
                if (!sticky) toastTimer = setTimeout(() => { toast.hidden = true; }, 9000);
            };

            const applyFilter = () => {
                const q = search.value.trim().toLowerCase();
                body.querySelectorAll('tr.sakti-row').forEach((tr) => {
                    const row = rowsById.get(Number(tr.dataset.id));
                    const hay = row
                        ? [row.request_number, row.transaction_id, row.customer, row.no_pegawai, row.destination].join(' ').toLowerCase()
                        : tr.textContent.toLowerCase();
                    const hide = q !== '' && !hay.includes(q);
                    tr.hidden = hide;
                    const detail = tr.nextElementSibling;
                    if (detail?.classList.contains('sakti-detail-row')) {
                        detail.hidden = hide || !expanded.has(Number(tr.dataset.id));
                    }
                });
            };

            const rowHtml = (row, isNew) => {
                const id = Number(row.id);
                const items = itemsOf(row);
                const route = routeKind(row.destination);
                const open = expanded.has(id);

                return '<tr class="sakti-row' + (isNew ? ' is-new' : '') + '" data-id="' + id + '">' +
                    '<td><div class="sakti-no"><strong>' + escapeHtml(row.request_number) + '</strong>' +
                        (isNew ? '<span class="sakti-new">BARU</span>' : '') + '</div>' +
                        '<div class="sakti-sub">' + escapeHtml(row.transaction_id) + '</div></td>' +
                    '<td class="sakti-nowrap">' + escapeHtml(row.approved_at) + '</td>' +
                    '<td><div class="sakti-person"><span class="sakti-avatar" aria-hidden="true">' + escapeHtml(initials(row.customer)) + '</span>' +
                        '<div><strong>' + escapeHtml(row.customer) + '</strong>' +
                        '<div class="sakti-sub">' + escapeHtml(row.no_pegawai) + '</div></div></div></td>' +
                    '<td><span class="sakti-route sakti-route--' + route.kind + '"><i aria-hidden="true">' + route.icon + '</i>' +
                        escapeHtml(row.destination) + '</span></td>' +
                    '<td class="text-right"><div class="sakti-amount">Rp ' + escapeHtml(row.approved_amount_format) + '</div>' +
                        (items.length
                            ? '<button type="button" class="sakti-toggle" data-toggle="' + id + '" aria-expanded="' + open + '">Rincian (' + items.length + ') <span aria-hidden="true">▾</span></button>'
                            : '') + '</td>' +
                    '<td class="text-right"><button type="button" class="sakti-action" data-process-id="' + id + '">' +
                        '<span aria-hidden="true">▶</span> Proses</button></td>' +
                    '</tr>' +
                    (items.length
                        ? '<tr class="sakti-detail-row" data-detail-for="' + id + '"' + (open ? '' : ' hidden') + '>' +
                          '<td colspan="6"><ul class="sakti-items">' + itemsHtml(items) + '</ul></td></tr>'
                        : '');
            };

            const render = (rows, newIds) => {
                rowsById = new Map(rows.map((r) => [Number(r.id), r]));
                const n = rows.length;

                panel.dataset.state = n === 0 ? 'empty' : 'has';
                count.textContent = n === 0 ? 'Kosong' : n + ' menunggu';
                status.textContent = n === 0
                    ? 'Tidak ada pengajuan SAKTI yang menunggu diproses.'
                    : n + ' pengajuan menunggu diproses.';
                setCounters(n);

                if (n === 0) {
                    total.hidden = true;
                } else {
                    const sum = rows.reduce((a, r) => a + toNumber(r), 0);
                    total.textContent = 'Total Rp ' + Math.round(sum).toLocaleString('en-US');
                    total.hidden = false;
                }

                const sig = JSON.stringify(rows.map((r) => [r.id, r.approved_amount_format, r.destination, r.request_number]));
                if (sig === signature) return;
                signature = sig;

                if (n === 0) {
                    body.innerHTML = '<tr><td colspan="6" class="empty-state">Belum ada pengajuan SAKTI yang menunggu diproses.</td></tr>';
                    return;
                }

                body.innerHTML = rows.map((r) => rowHtml(r, newIds.has(String(r.id)))).join('');
                applyFilter();

                newIds.forEach((id) => setTimeout(() => {
                    body.querySelector('tr.sakti-row[data-id="' + id + '"]')?.classList.remove('is-new');
                    body.querySelector('tr.sakti-row[data-id="' + id + '"] .sakti-new')?.remove();
                }, 25000));
            };

            const restartBar = () => {
                panel.style.setProperty('--sync-dur', POLL_SECONDS + 's');
                panel.classList.remove('is-syncing');
                void panel.offsetWidth;
                panel.classList.add('is-syncing');
            };

            const load = async () => {
                if (loading || document.visibilityState === 'hidden') return;
                loading = true;
                countdown = POLL_SECONDS;
                panel.classList.add('is-busy');
                refreshButton.disabled = true;

                try {
                    const response = await fetch(dataUrl, { cache: 'no-store', headers: { 'Accept': 'application/json' } });
                    const result = await response.json();
                    if (!response.ok) throw new Error(result.message || 'Gagal memuat pengajuan SAKTI.');

                    const rows = result.data || [];
                    const currentIds = new Set(rows.map((r) => String(r.id)));
                    const newIds = initialized
                        ? new Set(rows.filter((r) => !previousIds.has(String(r.id))).map((r) => String(r.id)))
                        : new Set();

                    if (newIds.size > 0) {
                        showToast(newIds.size + ' pengajuan baru dari SAKTI masuk dan menunggu diproses.');
                        if (panel.dataset.collapsed === 'true') setCollapsed(false);
                    }

                    previousIds = currentIds;
                    initialized = true;
                    render(rows, newIds);

                    updated.textContent = 'Diperbarui ' + new Date().toLocaleTimeString('id-ID', {
                        hour: '2-digit', minute: '2-digit', second: '2-digit',
                    }).replace(/\./g, ':');
                } catch (error) {
                    panel.dataset.state = 'error';
                    status.textContent = error.message;
                } finally {
                    loading = false;
                    panel.classList.remove('is-busy');
                    refreshButton.disabled = false;
                    restartBar();
                }
            };

            /* ---------- ciutkan / buka ---------- */
            function setCollapsed(value) {
                panel.dataset.collapsed = value ? 'true' : 'false';
                collapseButton.setAttribute('aria-expanded', value ? 'false' : 'true');
                try { localStorage.setItem('cf-sakti-collapsed', value ? '1' : '0'); } catch (e) { /* abaikan */ }
            }
            try { if (localStorage.getItem('cf-sakti-collapsed') === '1') setCollapsed(true); } catch (e) { /* abaikan */ }
            collapseButton.addEventListener('click', () => setCollapsed(panel.dataset.collapsed !== 'true'));

            /* ---------- aksi di tabel ---------- */
            body.addEventListener('click', (event) => {
                const toggle = event.target.closest('[data-toggle]');
                if (toggle) {
                    const id = Number(toggle.dataset.toggle);
                    const detail = body.querySelector('tr[data-detail-for="' + id + '"]');
                    const open = !expanded.has(id);
                    open ? expanded.add(id) : expanded.delete(id);
                    toggle.setAttribute('aria-expanded', open);
                    if (detail) detail.hidden = !open;
                    return;
                }

                const button = event.target.closest('[data-process-id]');
                if (button) openConfirm(Number(button.dataset.processId));
            });

            /* ---------- dialog konfirmasi ---------- */
            function openConfirm(id) {
                const row = rowsById.get(id);
                if (!row) return;
                pendingRow = row;
                processing = false;

                const route = routeKind(row.destination);
                const items = itemsOf(row);

                el('sakti-confirm-amount').textContent = 'Rp ' + row.approved_amount_format;
                el('sakti-confirm-number').textContent = row.request_number || '—';
                el('sakti-confirm-date').textContent = row.approved_at || '—';
                el('sakti-confirm-person').textContent = (row.customer || '—') + (row.no_pegawai ? ' · ' + row.no_pegawai : '');
                el('sakti-confirm-trx').textContent = row.transaction_id || '—';
                el('sakti-confirm-route').innerHTML =
                    '<span class="sakti-route sakti-route--' + route.kind + '"><i aria-hidden="true">' + route.icon + '</i>' +
                    escapeHtml(row.destination) + '</span>' +
                    '<span>Pengajuan akan diteruskan menjadi transaksi pada jalur ini.</span>';

                el('sakti-confirm-items-wrap').hidden = items.length === 0;
                el('sakti-confirm-items').innerHTML = itemsHtml(items);

                dlgError.hidden = true;
                dlgStatus.textContent = '';
                dlgSubmit.disabled = false;
                dlgSubmit.textContent = 'Ya, proses';
                dlg.dataset.kind = route.kind;

                dlg.showModal();
                setTimeout(() => dlgSubmit.focus(), 50);
            }

            dlg.querySelectorAll('[data-sakti-close]').forEach((b) => b.addEventListener('click', () => { if (!processing) dlg.close(); }));
            dlg.addEventListener('cancel', (e) => { if (processing) e.preventDefault(); });

            dlgForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (processing || !pendingRow) return;

                processing = true;
                dlgSubmit.disabled = true;
                dlgSubmit.textContent = 'Memproses…';
                dlgError.hidden = true;
                dlgStatus.textContent = 'Mohon tunggu, jangan tutup halaman.';

                try {
                    const response = await fetch(processUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: JSON.stringify({ id: Number(pendingRow.id) }),
                    });
                    const result = await response.json().catch(() => ({}));

                    if (!response.ok || result.status !== true) {
                        throw new Error(result.message || 'Pengajuan gagal diproses.');
                    }

                    dlgSubmit.textContent = 'Berhasil ✓';
                    dlgStatus.textContent = (result.message || 'Berhasil.') +
                        (result.data?.kode_transaksi ? ' Nomor transaksi: ' + result.data.kode_transaksi : '') +
                        ' Memuat ulang…';
                    showToast((result.message || 'Berhasil.') +
                        (result.data?.kode_transaksi ? ' Nomor transaksi: ' + result.data.kode_transaksi : ''), true);

                    setTimeout(() => window.location.reload(), 1000);
                } catch (error) {
                    processing = false;
                    dlgError.textContent = error.message;
                    dlgError.hidden = false;
                    dlgStatus.textContent = '';
                    dlgSubmit.disabled = false;
                    dlgSubmit.textContent = 'Coba lagi';
                }
            });

            /* ---------- umum ---------- */
            search.addEventListener('input', applyFilter);
            refreshButton.addEventListener('click', load);
            toastClose.addEventListener('click', () => { toast.hidden = true; });

            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') load();
            });

            // Chip di command bar + shortcut F9 -> loncat ke antrean
            const jump = () => {
                setCollapsed(false);
                panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
                panel.classList.add('is-flash');
                setTimeout(() => panel.classList.remove('is-flash'), 1600);
            };
            document.querySelectorAll('[data-cf-scroll="#sakti-inline-queue"]').forEach((b) => b.addEventListener('click', jump));
            document.addEventListener('keydown', (e) => {
                if (e.key === 'F9' && !document.querySelector('dialog[open]')) { e.preventDefault(); jump(); }
            });

            // Hitung mundur sinkronisasi
            setInterval(() => {
                if (document.visibilityState === 'hidden' || loading) return;
                countdown -= 1;
                if (countdown <= 0) load();
                else nextLabel.textContent = '· ' + countdown + ' dtk';
            }, 1000);

            load();
        })();
    </script>
@endpush