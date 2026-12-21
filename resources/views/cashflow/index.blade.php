<x-layouts.app title="Cashflow" :subtitle="$subtitle">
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
                    <p class="text-xs text-slate-500">Untuk membuat transaksi baru, pilih unit terlebih dahulu.</p>
                </div>
            @endif
        </div>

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
                            <input type="number" id="cashtemp-nominal" min="0.01" step="1" required>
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
                            <input type="number" id="cashtemp-report-amount" min="0.01" step="1" required>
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