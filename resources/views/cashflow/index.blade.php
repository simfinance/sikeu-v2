<x-layouts.app title="Cashflow" :subtitle="$subtitle">
    <div class="cashflow-sakti-entry" style="display: flex; justify-content: flex-end; margin-bottom: 1rem;">
        <a href="{{ route('cashflow.sakti.index') }}" class="cashin-button cashin-button-create">
            Antrean Pengajuan SAKTI
        </a>
    </div>
    @push('styles')
        @vite('resources/css/pages/cashflow.css')
    @endpush

    @push('scripts')
        @vite('resources/js/pages/cashflow-index.js')
        <script>
            (() => {
                const $ = (s, r = document) => r.querySelector(s);
                const $$ = (s, r = document) => [...r.querySelectorAll(s)];

                /* Jam & tanggal */
                const clock = $('#cf-clock');
                const tick = () => {
                    if (!clock) return;
                    const d = new Date();
                    clock.textContent =
                        d.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'short', year: 'numeric' }) +
                        ' · ' +
                        d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }).replace('.', ':');
                };
                tick();
                setInterval(tick, 15000);

                /* Tombol cepat -> klik tombol asli */
                $$('[data-cf-trigger]').forEach((btn) => {
                    btn.addEventListener('click', () => $(btn.dataset.cfTrigger)?.click());
                });

                const anyDialogOpen = () => $$('dialog[open]').length > 0;

                /* Shortcut keyboard */
                const keys = { F2: '#create-cashin', F4: '#create-cashout', F8: '#create-cashtemp' };
                document.addEventListener('keydown', (e) => {
                    if (keys[e.key] && !anyDialogOpen()) {
                        e.preventDefault();
                        $(keys[e.key])?.click();
                        return;
                    }
                    const typing = /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement?.tagName || '');
                    if (e.key === '/' && !typing && !anyDialogOpen()) {
                        e.preventDefault();
                        $('#cf-search-cashin')?.focus();
                    }
                    // Ctrl/Cmd + Enter = simpan form di dialog
                    if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
                        const form = document.activeElement?.closest('dialog[open] form');
                        if (form) { e.preventDefault(); form.requestSubmit(); }
                    }
                });

                /* Fokus otomatis saat dialog dibuka */
                const focusMap = {
                    'cashin-dialog': '#cashin-customer',
                    'cashout-dialog': '#cashout-customer',
                    'cashtemp-dialog': '#cashtemp-customer-type',
                    'cashtemp-report-dialog': '#cashtemp-report-amount',
                };
                $$('dialog.cashin-dialog').forEach((dlg) => {
                    new MutationObserver(() => {
                        if (dlg.open) setTimeout(() => $(focusMap[dlg.id] || 'input', dlg)?.focus(), 60);
                    }).observe(dlg, { attributes: true, attributeFilter: ['open'] });
                });

                /* Input angka: pilih semua isi saat fokus (tidak perlu hapus "0") */
                document.addEventListener('focusin', (e) => {
                    if (e.target.matches?.('input[type="number"]')) e.target.select();
                });

                /* Rentang tanggal cepat */
                const iso = (d) => d.toLocaleDateString('sv-SE');
                const setRange = (from, to) => {
                    ['cashin', 'cashout', 'cashtemp'].forEach((k) => {
                        const s = $('#start-' + k), t = $('#end-' + k);
                        if (s) s.value = from;
                        if (t) t.value = to;
                        $('#' + k + '-filter-form')?.requestSubmit();
                    });
                };
                $$('[data-cf-range]').forEach((chip) => {
                    chip.addEventListener('click', () => {
                        const now = new Date();
                        const type = chip.dataset.cfRange;
                        let from = new Date(now);
                        if (type === 'week') from.setDate(now.getDate() - 6);
                        if (type === 'month') from = new Date(now.getFullYear(), now.getMonth(), 1);
                        setRange(iso(from), iso(now));
                        $$('[data-cf-range]').forEach((c) => c.classList.toggle('is-active', c === chip));
                    });
                });

                /* Pencarian cepat di tabel (sisi tampilan saja) */
                $$('[data-cf-filter]').forEach((input) => {
                    const body = $(input.dataset.cfFilter);
                    if (!body) return;
                    const apply = () => {
                        const q = input.value.trim().toLowerCase();
                        $$('tr', body).forEach((tr) => {
                            if (tr.querySelector('td[colspan]')) { tr.hidden = false; return; }
                            tr.hidden = q !== '' && !tr.textContent.toLowerCase().includes(q);
                        });
                    };
                    input.addEventListener('input', apply);
                    new MutationObserver(apply).observe(body, { childList: true });
                });
            })();
        </script>

        {{-- Searchable select (tanpa dependensi, memicu event change native) --}}
        <script>
            (() => {
                const init = () => {
                    const root = document.querySelector('.cf');
                    if (!root) return;

                    const valDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
                    const idxDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'selectedIndex');
                    const chevron = '<svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 8l5 5 5-5"/></svg>';
                    let current = null;

                    const enhance = (select) => {
                        if (select.dataset.cfSelect || select.multiple) return;
                        select.dataset.cfSelect = '1';

                        const wrap = document.createElement('div');
                        wrap.className = 'cf-select';

                        const trigger = document.createElement('button');
                        trigger.type = 'button';
                        trigger.className = 'cf-select-trigger';
                        trigger.setAttribute('role', 'combobox');
                        trigger.setAttribute('aria-haspopup', 'listbox');
                        trigger.setAttribute('aria-expanded', 'false');
                        trigger.innerHTML = '<span class="cf-select-label"></span><span class="cf-select-chevron">' + chevron + '</span>';
                        const label = trigger.firstChild;

                        select.parentNode.insertBefore(wrap, select);
                        wrap.append(trigger, select);
                        select.classList.add('cf-select-native');
                        select.tabIndex = -1;
                        select.setAttribute('aria-hidden', 'true');

                        const panel = document.createElement('div');
                        panel.className = 'cf-select-panel';
                        panel.innerHTML =
                            '<div class="cf-select-search"><span aria-hidden="true">⌕</span>' +
                            '<input type="text" placeholder="Cari…" autocomplete="off" spellcheck="false"></div>' +
                            '<ul class="cf-select-list" role="listbox"></ul>';
                        const search = panel.querySelector('input');
                        const list = panel.querySelector('ul');
                        let items = [];
                        let active = -1;

                        const refresh = () => {
                            const opt = select.options[idxDesc.get.call(select)];
                            label.textContent = opt ? opt.text.trim() : '';
                            trigger.classList.toggle('is-placeholder', !opt || opt.value === '');
                            trigger.disabled = select.disabled;
                            wrap.classList.toggle('is-disabled', select.disabled);
                        };

                        const setActive = (i, scroll = true) => {
                            if (items[active]) items[active].classList.remove('is-active');
                            active = i;
                            if (items[i]) {
                                items[i].classList.add('is-active');
                                if (scroll) items[i].scrollIntoView({ block: 'nearest' });
                            }
                        };

                        const render = () => {
                            const q = search.value.trim().toLowerCase();
                            const selected = idxDesc.get.call(select);
                            list.innerHTML = '';
                            items = [];
                            [...select.options].forEach((opt, i) => {
                                if (q && !opt.text.toLowerCase().includes(q)) return;
                                const li = document.createElement('li');
                                li.className = 'cf-select-option';
                                li.setAttribute('role', 'option');
                                li.dataset.index = i;
                                li.textContent = opt.text.trim();
                                if (opt.disabled) li.classList.add('is-disabled');
                                if (opt.value === '') li.classList.add('is-empty');
                                if (i === selected) { li.classList.add('is-selected'); li.setAttribute('aria-selected', 'true'); }
                                list.appendChild(li);
                                items.push(li);
                            });
                            if (!items.length) {
                                const li = document.createElement('li');
                                li.className = 'cf-select-none';
                                li.textContent = 'Tidak ada hasil';
                                list.appendChild(li);
                            }
                            const sel = items.findIndex((li) => li.classList.contains('is-selected'));
                            const first = items.findIndex((li) => !li.classList.contains('is-disabled'));
                            active = -1;
                            setActive(q ? first : (sel >= 0 ? sel : first));
                        };

                        const place = () => {
                            const r = trigger.getBoundingClientRect();
                            const vh = window.innerHeight;
                            const below = vh - r.bottom;
                            const openDown = below >= 260 || below >= r.top;
                            const avail = (openDown ? below : r.top) - 80;
                            list.style.maxHeight = Math.max(140, Math.min(300, avail)) + 'px';
                            const w = Math.max(r.width, 230);
                            panel.style.width = w + 'px';
                            panel.style.left = Math.max(8, Math.min(r.left, window.innerWidth - w - 8)) + 'px';
                            const h = panel.offsetHeight;
                            panel.style.top = (openDown ? r.bottom + 6 : Math.max(8, r.top - h - 6)) + 'px';
                        };

                        const api = { panel, trigger };

                        const close = (restore = true) => {
                            if (current !== api) return;
                            panel.classList.remove('is-open');
                            panel.remove();
                            trigger.setAttribute('aria-expanded', 'false');
                            current = null;
                            if (restore) trigger.focus({ preventScroll: true });
                        };
                        api.close = close;

                        const open = (prefill = '') => {
                            if (select.disabled) return;
                            if (current && current !== api) current.close(false);
                            (trigger.closest('dialog') || root).appendChild(panel);
                            panel.classList.add('is-open');
                            search.value = prefill;
                            render();
                            place();
                            trigger.setAttribute('aria-expanded', 'true');
                            current = api;
                            search.focus({ preventScroll: true });
                            if (prefill) search.setSelectionRange(prefill.length, prefill.length);
                        };

                        const choose = (li) => {
                            if (!li || li.classList.contains('is-disabled')) return;
                            idxDesc.set.call(select, Number(li.dataset.index));
                            refresh();
                            trigger.classList.remove('is-invalid');
                            select.dispatchEvent(new Event('input', { bubbles: true }));
                            select.dispatchEvent(new Event('change', { bubbles: true }));
                            close();
                        };

                        const move = (dir) => {
                            if (!items.length) return;
                            let i = active;
                            do { i = (i + dir + items.length) % items.length; }
                            while (items[i].classList.contains('is-disabled') && i !== active);
                            setActive(i);
                        };

                        trigger.addEventListener('click', () => (current === api ? close() : open()));
                        trigger.addEventListener('keydown', (e) => {
                            if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(e.key)) {
                                e.preventDefault();
                                open();
                            } else if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
                                e.preventDefault();
                                open(e.key);
                            }
                        });
                        search.addEventListener('input', render);
                        search.addEventListener('keydown', (e) => {
                            if (e.key === 'ArrowDown') { e.preventDefault(); move(1); }
                            else if (e.key === 'ArrowUp') { e.preventDefault(); move(-1); }
                            else if (e.key === 'Enter') { e.preventDefault(); e.stopPropagation(); choose(items[active]); }
                            else if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); close(); }
                            else if (e.key === 'Tab') { e.preventDefault(); close(); }
                        });
                        list.addEventListener('click', (e) => choose(e.target.closest('.cf-select-option')));
                        list.addEventListener('mousemove', (e) => {
                            const li = e.target.closest('.cf-select-option');
                            const i = items.indexOf(li);
                            if (li && i !== active && !li.classList.contains('is-disabled')) setActive(i, false);
                        });

                        // Sinkron dengan perubahan dari JS aplikasi
                        Object.defineProperty(select, 'value', {
                            configurable: true,
                            get() { return valDesc.get.call(this); },
                            set(v) { valDesc.set.call(this, v); refresh(); },
                        });
                        Object.defineProperty(select, 'selectedIndex', {
                            configurable: true,
                            get() { return idxDesc.get.call(this); },
                            set(v) { idxDesc.set.call(this, v); refresh(); },
                        });
                        new MutationObserver(() => { refresh(); if (current === api) render(); })
                            .observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled', 'selected'] });
                        select.form?.addEventListener('reset', () => setTimeout(refresh, 0));
                        select.addEventListener('change', refresh);
                        select.addEventListener('invalid', () => {
                            trigger.classList.add('is-invalid');
                            if (!document.querySelector('.cf-select-trigger.is-focused-invalid')) trigger.focus({ preventScroll: false });
                        });

                        refresh();
                    };

                    root.querySelectorAll('select').forEach(enhance);

                    new MutationObserver((records) => {
                        records.forEach((rec) => rec.addedNodes.forEach((n) => {
                            if (n.nodeType !== 1) return;
                            if (n.tagName === 'SELECT') enhance(n);
                            else n.querySelectorAll?.('select').forEach(enhance);
                        }));
                    }).observe(root, { childList: true, subtree: true });

                    document.addEventListener('pointerdown', (e) => {
                        if (current && !current.panel.contains(e.target) && !current.trigger.contains(e.target)) current.close(false);
                    }, true);
                    document.addEventListener('scroll', (e) => {
                        if (current && !current.panel.contains(e.target)) current.close(false);
                    }, true);
                    window.addEventListener('resize', () => current && current.close(false));
                    document.addEventListener('cancel', (e) => {
                        if (current) { e.preventDefault(); current.close(); }
                    }, true);
                    document.addEventListener('close', () => current && current.close(false), true);
                };
                if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
                else init();
            })();
        </script>

        {{-- Menu aksi di tabel: tombol ikon + popover (tidak melebarkan baris) --}}
        <script>
            (() => {
                const root = () => document.querySelector('.cf');
                const svg = (p) => '<svg class="cf-ico" viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + p + '</svg>';
                const ICONS = {
                    plus: '<path d="M10 4v12M4 10h12"/>',
                    edit: '<path d="M4 16l1-4 8.5-8.5a1.4 1.4 0 012 2L7 14l-3 2z"/>',
                    refresh: '<path d="M16 10a6 6 0 10-1.8 4.2M16 4v4h-4"/>',
                    print: '<path d="M6 8V3h8v5M6 14H4V8h12v6h-2M6 12h8v5H6z"/>',
                    trash: '<path d="M4 6h12M8 6V4h4v2M6 6l1 10h6l1-10"/>',
                    check: '<path d="M4 10l4 4 8-8"/>',
                    eye: '<path d="M2 10s3-6 8-6 8 6 8 6-3 6-8 6-8-6-8-6z"/><circle cx="10" cy="10" r="2"/>',
                    dot: '<circle cx="10" cy="10" r="1.6"/>',
                };
                const iconFor = (t) => {
                    t = t.toLowerCase();
                    if (/hapus|delete/.test(t)) return 'trash';
                    if (/tambah|buat|create|baru/.test(t)) return 'plus';
                    if (/ubah|edit/.test(t)) return 'edit';
                    if (/reload|muat|refresh|ulang/.test(t)) return 'refresh';
                    if (/cetak|print/.test(t)) return 'print';
                    if (/terima|setuju|approve|selesai/.test(t)) return 'check';
                    if (/detail|lihat/.test(t)) return 'eye';
                    return 'dot';
                };

                const build = (d) => {
                    let menu = d.querySelector(':scope > .cf-menu');
                    if (menu) return menu;
                    menu = document.createElement('div');
                    menu.className = 'cf-menu';
                    menu.setAttribute('role', 'menu');
                    [...d.children].filter((c) => c.tagName !== 'SUMMARY').forEach((c) => menu.appendChild(c));
                    d.appendChild(menu);
                    let actions = menu.querySelectorAll('a, button, [role="menuitem"]');
                    if (!actions.length) actions = menu.children;
                    [...actions].forEach((el) => {
                        const kind = iconFor(el.textContent || '');
                        if (kind === 'trash') el.classList.add('is-danger');
                        if (!el.querySelector('.cf-ico')) el.insertAdjacentHTML('afterbegin', svg(ICONS[kind]));
                    });
                    menu.addEventListener('click', (e) => {
                        if (e.target.closest('a, button, [role="menuitem"]')) setTimeout(() => { d.open = false; }, 0);
                    });
                    return menu;
                };

                const place = (d, menu) => {
                    const s = d.querySelector('summary').getBoundingClientRect();
                    const mw = menu.offsetWidth, mh = menu.offsetHeight;
                    const left = Math.max(8, Math.min(s.right - mw, window.innerWidth - mw - 8));
                    const down = window.innerHeight - s.bottom >= mh + 12 || s.top < mh + 12;
                    menu.style.left = left + 'px';
                    menu.style.top = (down ? s.bottom + 6 : s.top - mh - 6) + 'px';
                };

                const closeAll = (except) => {
                    document.querySelectorAll('.cf .cashin-table details[open]').forEach((o) => { if (o !== except) o.open = false; });
                };

                // Buka/tutup ditangani sinkron saat klik (sebelum browser menggambar),
                // sehingga menu langsung muncul di posisi akhirnya tanpa kedip.
                document.addEventListener('click', (e) => {
                    const s = e.target.closest?.('.cf .cashin-table details > summary');
                    if (!s) return;
                    e.preventDefault();
                    const d = s.parentElement;
                    if (d.open) { d.open = false; return; }
                    closeAll(d);
                    d.open = true;
                    const menu = build(d);
                    place(d, menu);
                    s.setAttribute('aria-label', 'Aksi');
                    s.setAttribute('title', 'Aksi');
                }, true);

                document.addEventListener('pointerdown', (e) => {
                    if (!e.target.closest('.cf .cashin-table details')) closeAll();
                }, true);
                document.addEventListener('scroll', (e) => {
                    if (!e.target.closest?.('.cf-menu')) closeAll();
                }, true);
                window.addEventListener('resize', () => closeAll());
                document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeAll(); });
            })();
        </script>

        {{-- Ringkasan bulan berjalan --}}
        <script>
            (() => {
                const init = () => {
                    const sec = document.getElementById('cf-summary');
                    if (!sec) return;

                    const $ = (s, r = document) => r.querySelector(s);
                    const $$ = (s, r = document) => [...r.querySelectorAll(s)];
                    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    const NUM_LOCALE = 'en-US'; // sama dengan format angka pada tabel
                    const fmt = (v) => Math.round(v).toLocaleString(NUM_LOCALE);
                    const money = (v) => 'Rp ' + fmt(v);
                    const pad = (n) => String(n).padStart(2, '0');
                    const iso = (d) => d.toLocaleDateString('sv-SE');

                    /* ---------- periode ---------- */
                    const now = new Date();
                    const y = now.getFullYear();
                    const m = now.getMonth();
                    const today0 = new Date(y, m, now.getDate());
                    const mStart = new Date(y, m, 1);
                    const mEnd = new Date(y, m + 1, 0);
                    const pStart = new Date(y, m - 1, 1);
                    const pEnd = new Date(y, m, 0);
                    const daysInMonth = mEnd.getDate();
                    const monthLabel = now.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
                    const monthShort = now.toLocaleDateString('id-ID', { month: 'short' });
                    $('#cf-sum-month').textContent = monthLabel;

                    /* ---------- parser ---------- */
                    const parseMoney = (raw) => {
                        let s = String(raw ?? '').replace(/[^\d.,-]/g, '');
                        if (!s) return NaN;
                        const lc = s.lastIndexOf(','), ld = s.lastIndexOf('.');
                        if (lc > -1 && ld > -1) {
                            s = lc > ld ? s.replace(/\./g, '').replace(',', '.') : s.replace(/,/g, '');
                        } else if (lc > -1) {
                            s = s.split(',').slice(1).every((p) => p.length === 3) ? s.replace(/,/g, '') : s.replace(',', '.');
                        } else if (ld > -1 && s.split('.').length > 2 || (ld > -1 && s.split('.').slice(1).every((p) => p.length === 3))) {
                            s = s.replace(/\./g, '');
                        }
                        const n = parseFloat(s);
                        return Number.isNaN(n) ? NaN : n;
                    };
                    const parseDate = (raw) => {
                        const s = String(raw ?? '');
                        let r = s.match(/(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4})/);
                        if (r) return new Date(+r[3], +r[2] - 1, +r[1]);
                        r = s.match(/(\d{4})-(\d{2})-(\d{2})/);
                        return r ? new Date(+r[1], +r[2] - 1, +r[3]) : null;
                    };

                    /* ---------- sumber data ---------- */
                    const ep = document.getElementById('cashflow-endpoints')?.dataset || {};
                    const cfg = {
                        in: { url: $('#cashin-filter-form')?.dataset.url, table: '#data-cashin', body: '#cashin-table-body', start: '#start-cashin', end: '#end-cashin' },
                        out: { url: $('#cashout-filter-form')?.dataset.url, table: '#data-cashout', body: '#cashout-table-body', start: '#start-cashout', end: '#end-cashout' },
                        temp: { url: ep.cashtempData, table: '#data-cashtemp', body: '#cashtemp-table-body', start: '#start-cashtemp', end: '#end-cashtemp' },
                    };

                    const headerIndex = (table) => {
                        const ths = $$(table + ' thead th').map((t) => t.textContent.trim().toLowerCase());
                        const f = (n) => ths.indexOf(n);
                        return { date: f('tanggal'), nominal: f('nominal'), sisa: f('sisa bon'), status: f('status') };
                    };
                    const toRecords = (rows, idx) => rows.map((c) => ({
                        date: idx.date >= 0 ? parseDate(c[idx.date]) : null,
                        nominal: idx.nominal >= 0 ? parseMoney(c[idx.nominal]) : NaN,
                        sisa: idx.sisa >= 0 ? parseMoney(c[idx.sisa]) : NaN,
                        status: idx.status >= 0 ? String(c[idx.status] || '').toLowerCase() : '',
                    }));
                    const fromHtml = (html, key) => {
                        const doc = new DOMParser().parseFromString('<table><tbody>' + html + '</tbody></table>', 'text/html');
                        const rows = [...doc.querySelectorAll('tbody > tr')]
                            .filter((tr) => !tr.querySelector('td[colspan]'))
                            .map((tr) => [...tr.children].map((td) => td.textContent.trim()));
                        return toRecords(rows, headerIndex(cfg[key].table));
                    };
                    const findHtml = (v) => {
                        if (typeof v === 'string') return v.includes('<tr') ? v : null;
                        if (v && typeof v === 'object') {
                            for (const k of Object.keys(v)) { const r = findHtml(v[k]); if (r !== null) return r; }
                        }
                        return null;
                    };
                    const pick = (o, keys) => { for (const k of keys) if (o[k] !== undefined && o[k] !== null) return o[k]; return undefined; };
                    const fromJson = (j) => {
                        const arr = Array.isArray(j) ? j : (j.data || j.rows || j.items || j.transactions);
                        if (!Array.isArray(arr)) return null;
                        return arr.map((o) => ({
                            date: parseDate(pick(o, ['tanggal', 'tgl', 'date', 'trx_date', 'tanggal_transaksi'])),
                            nominal: parseMoney(pick(o, ['nominal', 'total', 'amount', 'jumlah', 'total_nominal'])),
                            sisa: parseMoney(pick(o, ['sisa_bon', 'sisa', 'balance', 'remaining'])),
                            status: String(pick(o, ['status']) ?? '').toLowerCase(),
                        }));
                    };
                    const domRecords = (key) => {
                        const c = cfg[key];
                        const rows = $$(c.body + ' tr')
                            .filter((tr) => !tr.querySelector('td[colspan]'))
                            .map((tr) => [...tr.children].map((td) => td.textContent.trim()));
                        return toRecords(rows, headerIndex(c.table));
                    };
                    const load = async (key, from, to) => {
                        const c = cfg[key];
                        if (!c.url) throw new Error('no-url');
                        const p = new URLSearchParams(location.search); // teruskan filter unit dari URL
                        p.set('start', iso(from));
                        p.set('end', iso(to));
                        const res = await fetch(c.url + (c.url.includes('?') ? '&' : '?') + p, {
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json, text/html;q=0.9' },
                            credentials: 'same-origin',
                        });
                        if (!res.ok) throw new Error('http-' + res.status);
                        const text = (await res.text()).trim();
                        let records;
                        if (text[0] === '{' || text[0] === '[') {
                            const j = JSON.parse(text);
                            const html = findHtml(j);
                            records = html !== null ? fromHtml(html, key) : fromJson(j);
                        } else {
                            records = fromHtml(text, key);
                        }
                        if (!records) throw new Error('format');
                        if (records.length && !records.some((r) => !Number.isNaN(r.nominal))) throw new Error('format');
                        return records;
                    };

                    /* ---------- statistik ---------- */
                    const statsFlow = (recs) => {
                        const perDay = Array(daysInMonth).fill(0);
                        let total = 0, count = 0, pending = 0;
                        recs.forEach((r) => {
                            if (Number.isNaN(r.nominal)) return;
                            if (r.date && (r.date < mStart || r.date > mEnd)) return;
                            total += r.nominal; count++;
                            if (r.status.includes('belum')) pending++;
                            if (r.date) perDay[r.date.getDate() - 1] += r.nominal;
                        });
                        let peak = { v: 0, d: 0 };
                        perDay.forEach((v, i) => { if (v > peak.v) peak = { v, d: i + 1 }; });
                        return { total, count, pending, perDay, peak };
                    };
                    const prevSum = (recs) => {
                        const limit = new Date(y, m - 1, Math.min(now.getDate(), pEnd.getDate()));
                        return recs.reduce((a, r) => (
                            !Number.isNaN(r.nominal) && r.date && r.date >= pStart && r.date <= limit ? a + r.nominal : a
                        ), 0);
                    };
                    const statsTemp = (recs) => {
                        const open = recs.filter((r) => (!Number.isNaN(r.sisa) ? r.sisa > 0 : r.status.includes('belum')));
                        const age = [{ n: 0, v: 0 }, { n: 0, v: 0 }, { n: 0, v: 0 }];
                        let sisa = 0, issued = 0, oldest = 0;
                        open.forEach((r) => {
                            const s = Number.isNaN(r.sisa) ? (Number.isNaN(r.nominal) ? 0 : r.nominal) : r.sisa;
                            sisa += s;
                            issued += Number.isNaN(r.nominal) ? 0 : r.nominal;
                            if (r.date) {
                                const d = Math.max(0, Math.floor((today0 - r.date) / 864e5));
                                oldest = Math.max(oldest, d);
                                const b = d <= 7 ? 0 : d <= 30 ? 1 : 2;
                                age[b].n++; age[b].v += s;
                            }
                        });
                        const pct = issued ? Math.max(0, Math.min(100, ((issued - sisa) / issued) * 100)) : 0;
                        return { count: open.length, sisa, issued, pct, age, oldest };
                    };

                    /* ---------- render ---------- */
                    const f = (card, name) => card.querySelector('[data-field="' + name + '"]');
                    const animateTo = (el, to, format = fmt) => {
                        if (!el) return;
                        const from = el._v ?? 0;
                        el._v = to;
                        cancelAnimationFrame(el._raf);
                        if (reduce || from === to) { el.textContent = format(to); return; }
                        const t0 = performance.now(), dur = 700;
                        const step = (t) => {
                            const k = Math.min(1, (t - t0) / dur);
                            el.textContent = format(from + (to - from) * (1 - Math.pow(1 - k, 3)));
                            if (k < 1) el._raf = requestAnimationFrame(step);
                        };
                        el._raf = requestAnimationFrame(step);
                    };
                    const blank = (card) => {
                        $$('[data-field="total"], [data-field="count"]', card).forEach((el) => { el._v = 0; el.textContent = '—'; });
                    };

                    const renderFlow = (key, res) => {
                        const card = $('[data-sum="' + key + '"]');
                        if (!res) { blank(card); return; }
                        const s = res.stats;
                        animateTo(f(card, 'total'), s.total);
                        animateTo(f(card, 'count'), s.count);
                        f(card, 'pending-wrap').hidden = s.pending === 0;
                        animateTo(f(card, 'pending'), s.pending);

                        const del = f(card, 'delta');
                        if (res.prev === null || res.prev === undefined || (res.prev === 0 && s.total === 0)) {
                            del.hidden = true;
                        } else if (res.prev === 0) {
                            del.hidden = false; del.className = 'cf-delta is-flat'; del.textContent = '● baru bulan ini';
                            del.title = 'Belum ada transaksi di periode yang sama bulan lalu';
                        } else {
                            const pct = ((s.total - res.prev) / res.prev) * 100;
                            const flat = Math.abs(pct) < 0.05;
                            const good = card.dataset.good === 'up' ? pct >= 0 : pct <= 0;
                            del.hidden = false;
                            del.className = 'cf-delta ' + (flat ? 'is-flat' : good ? 'is-good' : 'is-bad');
                            del.textContent = (flat ? '● ' : pct > 0 ? '▲ ' : '▼ ') + Math.abs(pct).toFixed(1).replace('.', ',') + '% vs bln lalu';
                            del.title = 'Dibanding periode yang sama bulan lalu (' + money(res.prev) + ')';
                        }

                        const spark = f(card, 'spark');
                        const max = Math.max(...s.perDay, 1);
                        spark.innerHTML = '';
                        for (let d = 1; d <= daysInMonth; d++) {
                            const v = s.perDay[d - 1] || 0;
                            const bar = document.createElement('span');
                            bar.style.setProperty('--h', Math.max(v ? 10 : 4, (v / max) * 100) + '%');
                            bar.style.setProperty('--i', d);
                            if (!v) bar.classList.add('is-zero');
                            if (d === now.getDate()) bar.classList.add('is-today');
                            if (d > now.getDate()) bar.classList.add('is-future');
                            bar.title = pad(d) + ' ' + monthShort + ': ' + money(v);
                            spark.appendChild(bar);
                        }
                        f(card, 'avg').textContent = 'Rata-rata / hari ' + money(s.total / Math.max(1, now.getDate()));
                        f(card, 'peak').textContent = s.peak.v ? 'Tertinggi ' + money(s.peak.v) + ' · tgl ' + pad(s.peak.d) : '';
                        f(card, 'source').hidden = res.source !== 'table';
                    };

                    const renderTemp = (res) => {
                        const card = $('[data-sum="temp"]');
                        const s = res.stats;
                        animateTo(f(card, 'total'), s.sisa);
                        animateTo(f(card, 'count'), s.count);
                        f(card, 'issued-wrap').hidden = !s.issued;
                        f(card, 'issued').textContent = money(s.issued);
                        const bar = f(card, 'progress');
                        bar.style.setProperty('--p', s.pct.toFixed(1) + '%');
                        bar.setAttribute('aria-valuenow', Math.round(s.pct));
                        f(card, 'pct').textContent = 'Terlapor ' + Math.round(s.pct) + '%';
                        s.age.forEach((a, i) => {
                            animateTo(f(card, 'age-n-' + i), a.n);
                            f(card, 'age-v-' + i).textContent = money(a.v);
                        });
                        const old = f(card, 'oldest');
                        old.textContent = s.count ? 'Terlama ' + s.oldest + ' hari' : 'Semua sudah close';
                        old.classList.toggle('is-bad', s.oldest > 30);
                        f(card, 'source').hidden = res.source !== 'table';
                    };

                    const renderNet = (a, b) => {
                        const el = $('#cf-sum-net');
                        const val = $('#cf-sum-net-value');
                        if (!a || !b) { el.dataset.state = 'flat'; val.textContent = '—'; return; }
                        const net = a.stats.total - b.stats.total;
                        el.dataset.state = net > 0 ? 'up' : net < 0 ? 'down' : 'flat';
                        val.textContent = (net > 0 ? '+' : net < 0 ? '−' : '') + money(Math.abs(net));
                    };

                    /* ---------- orkestrasi ---------- */
                    const tableCoversMonth = (key) => {
                        const s = $(cfg[key].start)?.value, e = $(cfg[key].end)?.value;
                        return !!s && !!e && s <= iso(mStart) && e >= iso(today0);
                    };
                    const fetchFlow = async (key) => {
                        try {
                            const [cur, prev] = await Promise.all([
                                load(key, mStart, mEnd),
                                load(key, pStart, pEnd).catch(() => null),
                            ]);
                            return { stats: statsFlow(cur), prev: prev ? prevSum(prev) : null, source: 'server' };
                        } catch (e) {
                            return tableCoversMonth(key)
                                ? { stats: statsFlow(domRecords(key)), prev: null, source: 'table' }
                                : null;
                        }
                    };
                    const fetchTemp = async () => {
                        const dom = statsTemp(domRecords('temp'));
                        try {
                            const st = statsTemp(await load('temp', new Date(2000, 0, 1), mEnd));
                            if (st.count < dom.count) throw new Error('inconsistent');
                            return { stats: st, source: 'server' };
                        } catch (e) {
                            return { stats: dom, source: 'table' };
                        }
                    };

                    let busy = false, queued = false;
                    const refresh = async () => {
                        if (busy) { queued = true; return; }
                        busy = true;
                        sec.classList.add('is-busy');
                        try {
                            const [a, b, t] = await Promise.all([fetchFlow('in'), fetchFlow('out'), fetchTemp()]);
                            renderFlow('in', a);
                            renderFlow('out', b);
                            renderTemp(t);
                            renderNet(a, b);
                            const d = new Date();
                            $('#cf-sum-updated').textContent = 'Diperbarui ' + pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
                        } finally {
                            sec.classList.remove('is-loading', 'is-busy');
                            busy = false;
                            if (queued) { queued = false; refresh(); }
                        }
                    };

                    let timer;
                    const schedule = () => { clearTimeout(timer); timer = setTimeout(refresh, 900); };
                    Object.keys(cfg).forEach((k) => {
                        const body = $(cfg[k].body);
                        if (body) new MutationObserver(schedule).observe(body, { childList: true });
                    });
                    $('#cf-sum-refresh')?.addEventListener('click', refresh);
                    document.addEventListener('visibilitychange', () => { if (!document.hidden) schedule(); });
                    setInterval(refresh, 5 * 60 * 1000);
                    setTimeout(refresh, 250);
                };
                if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
                else init();
            })();
        </script>
    @endpush

    <div
        id="cashflow-endpoints"
        data-customer-data="{{ route('cashflow.customer.data') }}"
        data-customer-store="{{ route('cashflow.customer.store') }}"
        data-cashin-submit="{{ route('cashflow.submit') }}"
        data-cashin-detail="{{ route('cashflow.detail') }}"
        data-cashin-delete="{{ route('cashflow.delete') }}"
        data-auto-sort="{{ route('cashflow.auto-sort-bkm') }}"
        data-print-base="{{ url('/cashflow') }}"
        data-cashout-submit="{{ route('cashflow.bkk.submit') }}"
        data-cashout-detail="{{ route('cashflow.bkk.detail') }}"
        data-cashout-delete="{{ route('cashflow.bkk.delete') }}"
        data-cashout-auto-sort="{{ route('cashflow.bkk.auto-sort') }}"
        data-cashout-print-base="{{ url('/cashflow/bkk') }}"
        data-cashtemp-data="{{ route('cashflow.cashtemp.data') }}"
        data-cashtemp-customers="{{ route('cashflow.cashtemp.customers') }}"
        data-cashtemp-check="{{ route('cashflow.cashtemp.check') }}"
        data-cashtemp-submit="{{ route('cashflow.cashtemp.submit') }}"
        data-cashtemp-detail="{{ route('cashflow.cashtemp.detail') }}"
        data-cashtemp-delete="{{ route('cashflow.cashtemp.delete') }}"
        data-cashtemp-accept="{{ route('cashflow.cashtemp.accept') }}"
        data-cashtemp-report-history="{{ route('cashflow.cashtemp.report-history') }}"
        data-cashtemp-report-update="{{ route('cashflow.cashtemp.report-update') }}"
        data-cashtemp-report-delete="{{ route('cashflow.cashtemp.report-delete') }}"
        data-cashtemp-print-base="{{ url('/cashflow/kas-sementara') }}"
        hidden
    ></div>

    <div class="cf">
        {{-- ============ COMMAND BAR ============ --}}
        <div class="cf-command" role="toolbar" aria-label="Aksi cepat kasir">
            <div class="cf-command-info">
                <span class="cf-live-dot" aria-hidden="true"></span>
                <div>
                    <strong>Kasir Aktif</strong>
                    <span class="cf-clock">Tekan <kbd>/</kbd> untuk cari cepat</span>
                </div>
            </div>

            <div class="cf-quick-actions">
                <button type="button" class="cf-quick cf-quick--in" data-cf-trigger="#create-cashin">
                    <span class="cf-quick-icon" aria-hidden="true">↓</span>
                    <span class="cf-quick-text"><b>BKM Baru</b><small>Uang masuk</small></span>
                    <kbd>F2</kbd>
                </button>
                <button type="button" class="cf-quick cf-quick--out" data-cf-trigger="#create-cashout">
                    <span class="cf-quick-icon" aria-hidden="true">↑</span>
                    <span class="cf-quick-text"><b>BKK Baru</b><small>Uang keluar</small></span>
                    <kbd>F4</kbd>
                </button>
                <button type="button" class="cf-quick cf-quick--temp" data-cf-trigger="#create-cashtemp">
                    <span class="cf-quick-icon" aria-hidden="true">◷</span>
                    <span class="cf-quick-text"><b>KBS Baru</b><small>Kas sementara</small></span>
                    <kbd>F8</kbd>
                </button>
            </div>

            <div class="cf-range" role="group" aria-label="Rentang tanggal cepat">
                <span class="cf-range-label">Rentang</span>
                <button type="button" class="cf-chip" data-cf-range="today">Hari ini</button>
                <button type="button" class="cf-chip" data-cf-range="week">7 hari</button>
                <button type="button" class="cf-chip" data-cf-range="month">Bulan ini</button>
            </div>

            @if ($isSuperAdmin)
                <div class="cashflow-unit-filter">
                    <label class="cashin-filter" for="cashflow-kode-unit">
                        <span>Unit Transaksi / Filter</span>
                        <select id="cashflow-kode-unit" class="cashin-select">
                            <option value="">Semua Unit</option>
                            @foreach ($unitOptions as $unit)
                                <option value="{{ $unit }}" @selected($selectedUnit === (string) $unit)>{{ $unit }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
            @endif
        </div>

        {{-- ============ RINGKASAN BULAN BERJALAN ============ --}}
        <section class="cf-summary is-loading" id="cf-summary" aria-label="Ringkasan bulan berjalan">
            <div class="cf-summary-head">
                <div class="cf-summary-title">
                    <span class="cf-summary-kicker">Ringkasan</span>
                    <h2>Bulan <span id="cf-sum-month">—</span></h2>
                </div>
                <div class="cf-summary-tools">
                    <span class="cf-net" id="cf-sum-net" data-state="flat" title="Kas masuk dikurangi kas keluar bulan ini">
                        <small>Selisih bersih</small>
                        <b id="cf-sum-net-value">—</b>
                    </span>
                    <span class="cf-updated" id="cf-sum-updated">Memuat…</span>
                    <button type="button" class="cf-refresh" id="cf-sum-refresh" aria-label="Muat ulang ringkasan" title="Muat ulang ringkasan">↻</button>
                </div>
            </div>

            <div class="cf-summary-grid">
                {{-- Kas masuk --}}
                <article class="cf-sum cf-sum--in" data-sum="in" data-good="up">
                    <header class="cf-sum-top">
                        <span class="cf-sum-icon" aria-hidden="true">↓</span>
                        <div class="cf-sum-heading">
                            <h3>Kas Masuk</h3>
                            <p>Total BKM bulan ini</p>
                        </div>
                        <span class="badge badge-green">BKM</span>
                    </header>
                    <div class="cf-sum-value"><span class="cf-cur">Rp</span><span data-field="total">0</span></div>
                    <div class="cf-sum-meta">
                        <span class="cf-pill"><b data-field="count">0</b> transaksi</span>
                        <span class="cf-pill cf-pill--warn" data-field="pending-wrap" hidden><b data-field="pending">0</b> belum diproses</span>
                        <span class="cf-delta" data-field="delta" hidden></span>
                    </div>
                    <div class="cf-spark" data-field="spark" aria-hidden="true"></div>
                    <footer class="cf-sum-foot">
                        <span data-field="avg">Rata-rata / hari —</span>
                        <span data-field="peak"></span>
                        <span class="cf-source" data-field="source" hidden></span>
                    </footer>
                </article>

                {{-- Kas keluar --}}
                <article class="cf-sum cf-sum--out" data-sum="out" data-good="down">
                    <header class="cf-sum-top">
                        <span class="cf-sum-icon" aria-hidden="true">↑</span>
                        <div class="cf-sum-heading">
                            <h3>Kas Keluar</h3>
                            <p>Total BKK bulan ini</p>
                        </div>
                        <span class="badge badge-amber">BKK</span>
                    </header>
                    <div class="cf-sum-value"><span class="cf-cur">Rp</span><span data-field="total">0</span></div>
                    <div class="cf-sum-meta">
                        <span class="cf-pill"><b data-field="count">0</b> transaksi</span>
                        <span class="cf-pill cf-pill--warn" data-field="pending-wrap" hidden><b data-field="pending">0</b> belum diproses</span>
                        <span class="cf-delta" data-field="delta" hidden></span>
                    </div>
                    <div class="cf-spark" data-field="spark" aria-hidden="true"></div>
                    <footer class="cf-sum-foot">
                        <span data-field="avg">Rata-rata / hari —</span>
                        <span data-field="peak"></span>
                        <span class="cf-source" data-field="source" hidden></span>
                    </footer>
                </article>

                {{-- Kas sementara belum close --}}
                <article class="cf-sum cf-sum--temp" data-sum="temp">
                    <header class="cf-sum-top">
                        <span class="cf-sum-icon" aria-hidden="true">◷</span>
                        <div class="cf-sum-heading">
                            <h3>Kas Sementara</h3>
                            <p>Sisa bon belum tuntas</p>
                        </div>
                        <span class="badge badge-brand">KBS</span>
                    </header>
                    <div class="cf-sum-value"><span class="cf-cur">Rp</span><span data-field="total">0</span></div>
                    <div class="cf-sum-meta">
                        <span class="cf-pill"><b data-field="count">0</b> transaksi belum close</span>
                        <span class="cf-pill" data-field="issued-wrap" hidden>dari <b data-field="issued">Rp 0</b></span>
                    </div>
                    <div class="cf-progress-wrap">
                        <div class="cf-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" data-field="progress"><i></i></div>
                        <span class="cf-progress-label" data-field="pct">Terlapor 0%</span>
                    </div>
                    <div class="cf-aging">
                        <div class="cf-age cf-age--ok"><small>≤ 7 hari</small><b data-field="age-n-0">0</b><em data-field="age-v-0">Rp 0</em></div>
                        <div class="cf-age cf-age--warn"><small>8–30 hari</small><b data-field="age-n-1">0</b><em data-field="age-v-1">Rp 0</em></div>
                        <div class="cf-age cf-age--bad"><small>&gt; 30 hari</small><b data-field="age-n-2">0</b><em data-field="age-v-2">Rp 0</em></div>
                    </div>
                    <footer class="cf-sum-foot">
                        <span data-field="oldest">Terlama —</span>
                        <span class="cf-source" data-field="source" hidden></span>
                    </footer>
                </article>
            </div>
        </section>

        {{-- ============ BKM + BKK ============ --}}
        <div class="cashflow-grid cashflow-grid-top">
            <section class="card cashflow-panel cf-panel cf-panel--in" aria-labelledby="cashin-title">
                <div class="card-header cashin-header">
                    <div class="cashin-heading">
                        <span class="cf-panel-icon" aria-hidden="true">↓</span>
                        <h2 id="cashin-title" class="card-title">Transaksi Masuk</h2>
                        <span class="badge badge-green">BKM</span>
                    </div>

                    <form
                        id="cashin-filter-form"
                        method="GET"
                        action="{{ route('cashflow.index') }}"
                        data-url="{{ route('cashflow.data') }}"
                        class="cashin-toolbar"
                        role="search"
                    >
                        <label class="cashin-filter">
                            <span>Dari</span>
                            <input id="start-cashin" name="start" type="date" value="{{ $start }}">
                        </label>

                        <label class="cashin-filter">
                            <span>Sampai</span>
                            <input id="end-cashin" name="end" type="date" value="{{ $end }}">
                        </label>

                        <button type="submit" class="cashin-button cashin-button-search" id="search-cashin" aria-label="Cari BKM">
                            <span aria-hidden="true">⌕</span>
                            Cari
                        </button>

                        <button type="button" class="cashin-button cashin-button-create" id="create-cashin">
                            <span aria-hidden="true">＋</span>
                            Create BKM
                        </button>

                        <button type="button" class="cashin-button cashin-button-sort" id="auto-sort-bkm">
                            <span aria-hidden="true">↻</span>
                            Auto Sort
                        </button>
                    </form>
                </div>

                <div class="cashin-table-meta">
                    <span class="cf-meta-count"><i aria-hidden="true"></i><span id="cashin-result-count">{{ count($cashinRows) }} data BKM</span></span>
                    <span id="cashin-loading" class="cf-loading" hidden>Memuat...</span>
                    <label class="cf-search">
                        <span aria-hidden="true">⌕</span>
                        <input id="cf-search-cashin" type="search" placeholder="Cari invoice / customer…  ( / )" data-cf-filter="#cashin-table-body" autocomplete="off">
                    </label>
                </div>

                <div class="table-wrap cashin-table-wrap">
                    <table class="data-table cashin-table" id="data-cashin">
                        <thead>
                            <tr>
                                <th class="cashin-row-number">No.</th>
                                <th>No. Invoice</th>
                                <th>Tanggal</th>
                                <th>Customer</th>
                                <th class="text-right">Nominal</th>
                                <th class="cashin-hidden-column">Kasir</th>
                                <th class="cashin-hidden-column">Keterangan</th>
                                <th class="cashin-hidden-column">Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="cashin-table-body">
                            @include('cashflow._cashin-rows', ['rows' => $cashinRows])
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card cashflow-panel cf-panel cf-panel--out" aria-labelledby="cashout-title">
                <div class="card-header cashin-header">
                    <div class="cashin-heading">
                        <span class="cf-panel-icon" aria-hidden="true">↑</span>
                        <h2 id="cashout-title" class="card-title">Transaksi Keluar</h2>
                        <span class="badge badge-amber">BKK</span>
                    </div>

                    <form
                        id="cashout-filter-form"
                        method="GET"
                        action="{{ route('cashflow.index') }}"
                        data-url="{{ route('cashflow.bkk.data') }}"
                        class="cashin-toolbar"
                        role="search"
                    >
                        <label class="cashin-filter">
                            <span>Dari</span>
                            <input id="start-cashout" name="start" type="date" value="{{ $start }}">
                        </label>

                        <label class="cashin-filter">
                            <span>Sampai</span>
                            <input id="end-cashout" name="end" type="date" value="{{ $end }}">
                        </label>

                        <button type="submit" class="cashin-button cashin-button-search" id="search-cashout" aria-label="Cari BKK">
                            <span aria-hidden="true">⌕</span>
                            Cari
                        </button>

                        <button type="button" class="cashin-button cashin-button-create" id="create-cashout">
                            <span aria-hidden="true">＋</span>
                            Create BKK
                        </button>

                        <button type="button" class="cashin-button cashin-button-sort" id="auto-sort-bkk">
                            <span aria-hidden="true">↻</span>
                            Auto Sort
                        </button>
                    </form>
                </div>

                <div class="cashin-table-meta">
                    <span class="cf-meta-count"><i aria-hidden="true"></i><span id="cashout-result-count">{{ count($cashoutRows) }} data BKK</span></span>
                    <span id="cashout-loading" class="cf-loading" hidden>Memuat...</span>
                    <label class="cf-search">
                        <span aria-hidden="true">⌕</span>
                        <input type="search" placeholder="Cari invoice / customer…" data-cf-filter="#cashout-table-body" autocomplete="off">
                    </label>
                </div>

                <div class="table-wrap cashin-table-wrap">
                    <table class="data-table cashin-table" id="data-cashout">
                        <thead>
                            <tr>
                                <th class="cashin-row-number">No.</th>
                                <th>No. Invoice</th>
                                <th>Tanggal</th>
                                <th>Customer</th>
                                <th class="text-right">Nominal</th>
                                <th class="cashin-hidden-column">Kasir</th>
                                <th class="cashin-hidden-column">Keterangan</th>
                                <th class="cashin-hidden-column">Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="cashout-table-body">
                            @include('cashflow._cashout-rows', ['rows' => $cashoutRows])
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        {{-- ============ DIALOG BKM ============ --}}
        <dialog class="cashin-dialog cf-dialog cf-dialog--in" id="cashin-dialog" aria-labelledby="cashin-dialog-title">
            <form id="cashin-form" class="cashin-form">
                <div class="cashin-dialog-header">
                    <div>
                        <h2 id="cashin-dialog-title">Create BKM</h2>
                        <p>Lengkapi data penerimaan dan rincian transaksi. <kbd>Ctrl</kbd>+<kbd>Enter</kbd> untuk simpan.</p>
                    </div>
                    <button type="button" class="cashin-dialog-close" data-cashin-close aria-label="Tutup">×</button>
                </div>

                <div class="cashin-dialog-body">
                    <input type="hidden" id="cashin-id" value="none">

                    <div class="cashin-form-grid">
                        <label class="cashin-form-field">
                            <span>No. Invoice</span>
                            <input type="text" id="cashin-invoice" autocomplete="off" placeholder="Nomor dibuat otomatis saat menyimpan">
                        </label>

                        <label class="cashin-form-field">
                            <span>Tanggal</span>
                            <input type="date" id="cashin-date" value="{{ now()->format('Y-m-d') }}" required>
                        </label>

                        <label class="cashin-form-field cashin-customer-field">
                            <span>Customer</span>
                            <div class="cashin-customer-control">
                                <select id="cashin-customer" required>
                                    <option value="">Pilih Customer</option>
                                </select>
                                <button type="button" id="cashin-add-customer" class="cashin-small-button">＋ Customer</button>
                            </div>
                            <div class="cashin-add-customer-row" id="cashin-add-customer-row" hidden>
                                <input type="text" id="cashin-new-customer" placeholder="Nama customer baru">
                                <button type="button" id="cashin-save-customer" class="cashin-small-button">Simpan</button>
                                <button type="button" id="cashin-cancel-customer" class="cashin-small-button cashin-small-button-muted">Batal</button>
                            </div>
                        </label>

                        <label class="cashin-form-field cf-field-total">
                            <span>Nominal</span>
                            <input type="text" id="cashin-total" value="0" readonly disabled tabindex="-1" title="Dihitung otomatis dari rincian transaksi">
                        </label>

                        <label class="cashin-form-field cashin-description-field">
                            <span>Keterangan</span>
                            <textarea id="cashin-description" rows="2"></textarea>
                        </label>
                    </div>

                    <div class="cashin-detail-heading">
                        <h3>Rincian Transaksi</h3>
                        <span>Isi maksimal 6 baris</span>
                    </div>

                    <div class="table-wrap cashin-detail-table-wrap">
                        <table class="data-table cashin-detail-table">
                            <thead>
                                <tr>
                                    <th>No. Bukti</th>
                                    <th>Akun</th>
                                    <th>Deskripsi</th>
                                    <th class="text-right">Nominal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @for ($number = 1; $number <= 6; $number++)
                                    <tr>
                                        <td><input type="text" data-cashin-field="no_bukti_{{ $number }}" autocomplete="off"></td>
                                        <td><input type="text" data-cashin-field="akun_{{ $number }}" autocomplete="off"></td>
                                        <td><input type="text" data-cashin-field="deskripsi_{{ $number }}" autocomplete="off"></td>
                                        <td><input type="number" min="0" max="999999999999" step="1" value="0" inputmode="numeric" data-cashin-field="nominal_{{ $number }}" data-cashin-amount></td>
                                    </tr>
                                @endfor
                                <tr class="cf-total-row">
                                    <td colspan="3" class="cashin-total-label">Total</td>
                                    <td><input type="text" id="cashin-total-footer" value="0" readonly disabled tabindex="-1"></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="cashin-dialog-footer">
                    <span id="cashin-form-status" role="status"></span>
                    <div>
                        <button type="button" class="cashin-button cashin-button-sort" data-cashin-close>Batal</button>
                        <button type="submit" class="cashin-button cashin-button-create" id="cashin-save-button">Simpan Transaksi</button>
                    </div>
                </div>
            </form>
        </dialog>

        {{-- ============ DIALOG BKK ============ --}}
        <dialog class="cashin-dialog cf-dialog cf-dialog--out" id="cashout-dialog" aria-labelledby="cashout-dialog-title">
            <form id="cashout-form" class="cashin-form">
                <div class="cashin-dialog-header">
                    <div>
                        <h2 id="cashout-dialog-title">Create BKK</h2>
                        <p>Lengkapi data pengeluaran dan rincian transaksi. <kbd>Ctrl</kbd>+<kbd>Enter</kbd> untuk simpan.</p>
                    </div>
                    <button type="button" class="cashin-dialog-close" data-cashout-close aria-label="Tutup">×</button>
                </div>

                <div class="cashin-dialog-body">
                    <input type="hidden" id="cashout-id" value="none">

                    <div class="cashin-form-grid">
                        <label class="cashin-form-field">
                            <span>No. Invoice</span>
                            <input type="text" id="cashout-invoice" autocomplete="off" placeholder="Nomor dibuat otomatis saat menyimpan">
                        </label>

                        <label class="cashin-form-field">
                            <span>Tanggal</span>
                            <input type="date" id="cashout-date" value="{{ now()->format('Y-m-d') }}" required>
                        </label>

                        <label class="cashin-form-field cashin-customer-field">
                            <span>Customer</span>
                            <div class="cashin-customer-control">
                                <select id="cashout-customer" required>
                                    <option value="">Pilih Customer</option>
                                </select>
                                <button type="button" id="cashout-add-customer" class="cashin-small-button">＋ Customer</button>
                            </div>
                            <div class="cashin-add-customer-row" id="cashout-add-customer-row" hidden>
                                <input type="text" id="cashout-new-customer" placeholder="Nama customer baru">
                                <button type="button" id="cashout-save-customer" class="cashin-small-button">Simpan</button>
                                <button type="button" id="cashout-cancel-customer" class="cashin-small-button cashin-small-button-muted">Batal</button>
                            </div>
                        </label>

                        <label class="cashin-form-field cf-field-total">
                            <span>Nominal</span>
                            <input type="text" id="cashout-total" value="0" readonly disabled tabindex="-1" title="Dihitung otomatis dari rincian transaksi">
                        </label>

                        <label class="cashin-form-field cashin-description-field">
                            <span>Keterangan</span>
                            <textarea id="cashout-description" rows="2"></textarea>
                        </label>
                    </div>

                    <div class="cashin-detail-heading">
                        <h3>Rincian Transaksi</h3>
                        <span>Isi maksimal 6 baris</span>
                    </div>

                    <div class="table-wrap cashin-detail-table-wrap">
                        <table class="data-table cashin-detail-table cashout-detail-table">
                            <thead>
                                <tr>
                                    <th>Divisi</th>
                                    <th>Deskripsi</th>
                                    <th class="text-right">Nominal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @for ($number = 1; $number <= 6; $number++)
                                    <tr>
                                        <td>
                                            <select data-cashout-field="unit_{{ $number }}">
                                                <option value="">Pilih Divisi</option>
                                                @foreach ($cashoutDivisions as $division)
                                                    <option value="{{ $division['id'] }}">{{ $division['label'] }}</option>
                                                @endforeach
                                            </select>
                                            <input type="hidden" data-cashout-field="no_bukti_{{ $number }}">
                                            <input type="hidden" data-cashout-field="akun_{{ $number }}">
                                        </td>
                                        <td>
                                            <input type="text" data-cashout-field="deskripsi_{{ $number }}" autocomplete="off">
                                        </td>
                                        <td>
                                            <input type="number" min="0" max="999999999999" step="1" value="0" inputmode="numeric" data-cashout-field="nominal_{{ $number }}" data-cashout-amount>
                                        </td>
                                    </tr>
                                @endfor
                                <tr class="cf-total-row">
                                    <td colspan="2" class="cashin-total-label">Total</td>
                                    <td><input type="text" id="cashout-total-footer" value="0" readonly disabled tabindex="-1"></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="cashin-dialog-footer">
                    <span id="cashout-form-status" role="status"></span>
                    <div>
                        <button type="button" class="cashin-button cashin-button-sort" data-cashout-close>Batal</button>
                        <button type="submit" class="cashin-button cashin-button-create" id="cashout-save-button">Simpan Transaksi</button>
                    </div>
                </div>
            </form>
        </dialog>

        {{-- ============ DIALOG KAS SEMENTARA ============ --}}
        <dialog class="cashin-dialog cf-dialog cf-dialog--temp" id="cashtemp-dialog" aria-labelledby="cashtemp-dialog-title">
            <form id="cashtemp-form" class="cashin-form">
                <div class="cashin-dialog-header">
                    <div>
                        <h2 id="cashtemp-dialog-title">Create Kas Sementara</h2>
                        <p>Lengkapi informasi penerima dan kebutuhan kas sementara. <kbd>Ctrl</kbd>+<kbd>Enter</kbd> untuk simpan.</p>
                    </div>
                    <button type="button" class="cashin-dialog-close" data-cashtemp-close aria-label="Tutup">×</button>
                </div>

                <div class="cashin-dialog-body">
                    <input type="hidden" id="cashtemp-id" value="none">

                    <div class="cashin-form-grid">
                        <label class="cashin-form-field">
                            <span>Tanggal</span>
                            <input type="date" id="cashtemp-date" value="{{ now()->format('Y-m-d') }}" required>
                        </label>

                        <label class="cashin-form-field">
                            <span>Jenis Customer</span>
                            <select id="cashtemp-customer-type" required>
                                <option value="">Pilih Jenis Customer</option>
                                <option value="usk">Ustadz / Staff / Karyawan</option>
                                <option value="santri">Santri</option>
                            </select>
                        </label>

                        <label class="cashin-form-field cashin-description-field">
                            <span>Customer</span>
                            <select id="cashtemp-customer" required disabled>
                                <option value="">Pilih jenis customer terlebih dahulu</option>
                            </select>
                        </label>

                        <label class="cashin-form-field cf-field-total">
                            <span>Nominal</span>
                            <input type="number" id="cashtemp-nominal" min="1" step="1" required>
                        </label>

                        <label class="cashin-form-field cashin-description-field">
                            <span>Keperluan</span>
                            <textarea id="cashtemp-description" rows="3" maxlength="2000" required></textarea>
                        </label>
                    </div>
                </div>

                <div class="cashin-dialog-footer">
                    <span id="cashtemp-form-status" role="status"></span>
                    <div>
                        <button type="button" class="cashin-button cashin-button-sort" data-cashtemp-close>Batal</button>
                        <button type="submit" class="cashin-button cashin-button-create" id="cashtemp-save-button">Simpan Transaksi</button>
                    </div>
                </div>
            </form>
        </dialog>

        <dialog class="cashin-dialog cf-dialog cf-dialog--temp" id="cashtemp-report-dialog" aria-labelledby="cashtemp-report-title">
            <form id="cashtemp-report-form" class="cashin-form">
                <div class="cashin-dialog-header">
                    <div>
                        <h2 id="cashtemp-report-title">Terima Laporan Kas Sementara</h2>
                        <p>Masukkan jumlah laporan yang diterima.</p>
                    </div>
                    <button type="button" class="cashin-dialog-close" data-cashtemp-report-close aria-label="Tutup">×</button>
                </div>

                <div class="cashin-dialog-body">
                    <input type="hidden" id="cashtemp-report-id">
                    <input type="hidden" id="cashtemp-report-record-id">

                    <div class="cashin-form-grid">
                        <label class="cashin-form-field">
                            <span>Tanggal Transaksi</span>
                            <input type="date" id="cashtemp-report-date" disabled>
                        </label>

                        <label class="cashin-form-field">
                            <span>Customer</span>
                            <input type="text" id="cashtemp-report-customer" disabled>
                        </label>

                        <label class="cashin-form-field">
                            <span>Nominal Kas</span>
                            <input type="text" id="cashtemp-report-original" disabled>
                        </label>

                        <label class="cashin-form-field cf-field-total">
                            <span>Sisa Bon</span>
                            <input type="text" id="cashtemp-report-balance" disabled>
                        </label>

                        <label class="cashin-form-field">
                            <span>Tanggal Pelaporan</span>
                            <input type="date" id="cashtemp-report-date-input" value="{{ now()->format('Y-m-d') }}" required>
                        </label>

                        <label class="cashin-form-field">
                            <span>Nominal Laporan</span>
                            <input type="number" id="cashtemp-report-amount" min="1" step="1" required>
                        </label>

                        <label class="cashin-form-field cashin-description-field">
                            <span>Pelapor</span>
                            <input type="text" id="cashtemp-report-reporter" maxlength="255" required>
                        </label>

                        <label class="cashin-form-field cashin-description-field">
                            <span>Keterangan Laporan</span>
                            <textarea id="cashtemp-report-description" rows="2" maxlength="2000"></textarea>
                        </label>
                    </div>

                    <div class="cashin-detail-heading">
                        <h3>Riwayat Pelaporan</h3>
                        <span id="cashtemp-report-history-total">Total laporan: Rp 0</span>
                    </div>

                    <div class="table-wrap cashin-detail-table-wrap">
                        <table class="data-table cashin-detail-table">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Pelapor</th>
                                    <th>Keterangan</th>
                                    <th class="text-right">Nominal</th>
                                    <th>Diterima Oleh</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="cashtemp-report-history-body">
                                <tr>
                                    <td colspan="6" class="empty-state">Belum ada riwayat pelaporan.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="cashin-dialog-footer">
                    <span id="cashtemp-report-status" role="status"></span>
                    <div>
                        <button type="button" class="cashin-button cashin-button-sort" data-cashtemp-report-close>Batal</button>
                        <button type="submit" class="cashin-button cashin-button-create" id="cashtemp-report-save">Terima Laporan</button>
                    </div>
                </div>
            </form>
        </dialog>

        {{-- ============ KAS SEMENTARA ============ --}}
        <div class="cashflow-grid cashflow-grid-bottom">
            <section class="card cashflow-panel cf-panel cf-panel--temp" aria-labelledby="cashtemp-title">
                <div class="card-header cashin-header">
                    <div class="cashin-heading">
                        <span class="cf-panel-icon" aria-hidden="true">◷</span>
                        <h2 id="cashtemp-title" class="card-title">Transaksi Kas Sementara</h2>
                        <span class="badge badge-brand">KBS</span>
                    </div>

                    <form
                        id="cashtemp-filter-form"
                        class="cashin-toolbar"
                        role="search"
                    >
                        <label class="cashin-filter">
                            <span>Dari</span>
                            <input id="start-cashtemp" type="date" value="{{ $start }}">
                        </label>

                        <label class="cashin-filter">
                            <span>Sampai</span>
                            <input id="end-cashtemp" type="date" value="{{ $end }}">
                        </label>

                        <button type="submit" class="cashin-button cashin-button-search" id="search-cashtemp" aria-label="Cari kas sementara">
                            <span aria-hidden="true">⌕</span>
                            Cari
                        </button>

                        <button type="button" class="cashin-button cashin-button-create" id="create-cashtemp">
                            <span aria-hidden="true">＋</span>
                            Create KBS
                        </button>
                    </form>
                </div>

                <div class="cashin-table-meta">
                    <span class="cf-meta-count"><i aria-hidden="true"></i><span id="cashtemp-result-count">{{ count($cashtempRows) }} data Kas Sementara</span></span>
                    <span id="cashtemp-loading" class="cf-loading" hidden>Memuat...</span>
                    <label class="cf-search">
                        <span aria-hidden="true">⌕</span>
                        <input type="search" placeholder="Cari kode / customer…" data-cf-filter="#cashtemp-table-body" autocomplete="off">
                    </label>
                </div>

                <div class="table-wrap cashin-table-wrap">
                    <table class="data-table cashin-table cashtemp-table" id="data-cashtemp">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Kode Trx</th>
                                <th>Tanggal</th>
                                <th>Customer</th>
                                <th>Keterangan</th>
                                <th class="text-right">Nominal</th>
                                <th class="text-right">Sisa Bon</th>
                                <th class="cashin-hidden-column">Kasir</th>
                                <th class="cashin-hidden-column">Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="cashtemp-table-body">
                            @include('cashflow._cashtemp-rows', ['rows' => $cashtempRows])
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-layouts.app>