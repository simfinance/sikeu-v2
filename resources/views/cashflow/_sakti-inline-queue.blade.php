<section class="card cashflow-panel cf-panel cf-panel--sakti sakti-inline" id="sakti-inline-queue" aria-labelledby="sakti-inline-title">
    <div class="card-header cashin-header sakti-inline__header">
        <div class="cashin-heading">
            <span class="cf-panel-icon" aria-hidden="true">↻</span>
            <h2 id="sakti-inline-title" class="card-title">Pengajuan dari SAKTI</h2>
            <span class="badge badge-brand" id="sakti-inline-count">Memuat...</span>
        </div>

        <div class="sakti-inline__toolbar">
            <span class="sakti-inline__hint">Diperbarui otomatis setiap 15 detik</span>
            <button type="button" class="cashin-button cashin-button-search" id="sakti-inline-refresh">
                Muat ulang
            </button>
        </div>
    </div>

    <div class="sakti-inline__toast" id="sakti-inline-toast" role="status" aria-live="polite" hidden>
        <span class="sakti-inline__toast-icon" aria-hidden="true">●</span>
        <span id="sakti-inline-toast-message"></span>
        <button type="button" id="sakti-inline-toast-close" aria-label="Tutup notifikasi">×</button>
    </div>

    <div class="cashin-table-meta sakti-inline__meta">
        <span class="cf-meta-count">
            <i aria-hidden="true"></i>
            <span id="sakti-inline-status">Memeriksa pengajuan...</span>
        </span>
        <span class="sakti-inline__updated" id="sakti-inline-updated"></span>
    </div>

    <div class="table-wrap cashin-table-wrap sakti-inline__table-wrap">
        <table class="data-table cashin-table sakti-inline__table">
            <thead>
                <tr>
                    <th>Nomor Pengajuan</th>
                    <th>Tanggal Disetujui</th>
                    <th>Nama Pegawai</th>
                    <th>Jalur Pencairan</th>
                    <th class="text-right">Nominal Disetujui</th>
                    <th>Aksi</th>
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

@push('scripts')
    <script>
        (() =>
        {
            const panel = document.getElementById('sakti-inline-queue');

            if (!panel)
            {
                return;
            }

            const body = document.getElementById('sakti-inline-body');
            const count = document.getElementById('sakti-inline-count');
            const status = document.getElementById('sakti-inline-status');
            const updated = document.getElementById('sakti-inline-updated');
            const refreshButton = document.getElementById('sakti-inline-refresh');
            const toast = document.getElementById('sakti-inline-toast');
            const toastMessage = document.getElementById('sakti-inline-toast-message');
            const toastClose = document.getElementById('sakti-inline-toast-close');
            const dataUrl = @json(route('cashflow.sakti.data'));
            const processUrl = @json(route('cashflow.sakti.process'));
            const csrf = @json(csrf_token());

            let initialized = false;
            let loading = false;
            let previousIds = new Set();

            const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;',
            })[character]);

            const showToast = (message) =>
            {
                toastMessage.textContent = message;
                toast.hidden = false;
            };

            const render = (rows) =>
            {
                count.textContent = rows.length + ' menunggu';
                status.textContent = rows.length === 0
                    ? 'Tidak ada pengajuan SAKTI yang menunggu diproses.'
                    : rows.length + ' pengajuan menunggu diproses.';

                if (rows.length === 0)
                {
                    body.innerHTML = '<tr><td colspan="6" class="empty-state">Belum ada pengajuan SAKTI yang menunggu diproses.</td></tr>';
                    return;
                }

                body.innerHTML = rows.map((row) =>
                {
                    const details = (row.details || []).map((detail) =>
                    {
                        const item = [detail.item, detail.item_spesification]
                            .filter(Boolean)
                            .join(' ');

                        const quantity = Number(detail.qty || 0);
                        const unit = detail.unit_name ? ' ' + escapeHtml(detail.unit_name) : '';

                        return escapeHtml(item) + ' · ' + quantity + unit;
                    }).join('<br>');

                    return '<tr>' +
                        '<td><strong>' + escapeHtml(row.request_number) + '</strong>' +
                            '<div class="sakti-inline__detail">' + escapeHtml(row.transaction_id) + '</div></td>' +
                        '<td>' + escapeHtml(row.approved_at) + '</td>' +
                        '<td>' + escapeHtml(row.customer) +
                            '<div class="sakti-inline__detail">' + escapeHtml(row.no_pegawai) + '</div></td>' +
                        '<td><span class="sakti-inline__method">' + escapeHtml(row.destination) + '</span></td>' +
                        '<td class="text-right">Rp ' + escapeHtml(row.approved_amount_format) +
                            '<div class="sakti-inline__detail">' + details + '</div></td>' +
                        '<td><button type="button" class="sakti-inline__action" data-process-id="' +
                            Number(row.id) + '">Proses sesuai jalur</button></td>' +
                        '</tr>';
                }).join('');
            };

            const load = async () =>
            {
                if (loading || document.visibilityState === 'hidden')
                {
                    return;
                }

                loading = true;
                refreshButton.disabled = true;

                try
                {
                    const response = await fetch(dataUrl, {
                        cache: 'no-store',
                        headers: {
                            'Accept': 'application/json',
                        },
                    });

                    const result = await response.json();

                    if (!response.ok)
                    {
                        throw new Error(result.message || 'Gagal memuat pengajuan SAKTI.');
                    }

                    const rows = result.data || [];
                    const currentIds = new Set(rows.map((row) => String(row.id)));

                    if (initialized)
                    {
                        const newRows = rows.filter((row) => !previousIds.has(String(row.id)));

                        if (newRows.length > 0)
                        {
                            showToast(
                                newRows.length + ' pengajuan baru dari SAKTI masuk dan menunggu diproses.'
                            );
                        }
                    }

                    previousIds = currentIds;
                    initialized = true;

                    render(rows);
                    updated.textContent = 'Terakhir diperbarui ' +
                        new Date().toLocaleTimeString('id-ID', {
                            hour: '2-digit',
                            minute: '2-digit',
                            second: '2-digit',
                        });
                }
                catch (error)
                {
                    status.textContent = error.message;
                }
                finally
                {
                    loading = false;
                    refreshButton.disabled = false;
                }
            };

            body.addEventListener('click', async (event) =>
            {
                const button = event.target.closest('[data-process-id]');

                if (!button)
                {
                    return;
                }

                const row = button.closest('tr');
                const destination = row.querySelector('.sakti-inline__method')?.textContent || 'jalur yang ditentukan SAKTI';
                const confirmed = window.confirm(
                    'Teruskan pengajuan ini menjadi ' + destination + '?'
                );

                if (!confirmed)
                {
                    return;
                }

                button.disabled = true;
                button.textContent = 'Memproses...';

                try
                {
                    const response = await fetch(processUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: JSON.stringify({
                            id: Number(button.dataset.processId),
                        }),
                    });

                    const result = await response.json();

                    if (!response.ok || result.status !== true)
                    {
                        throw new Error(result.message || 'Pengajuan gagal diproses.');
                    }

                    showToast(
                        result.message + ' Nomor transaksi: ' + result.data.kode_transaksi
                    );

                    window.setTimeout(() =>
                    {
                        window.location.reload();
                    }, 1000);
                }
                catch (error)
                {
                    window.alert(error.message);
                    button.disabled = false;
                    button.textContent = 'Proses sesuai jalur';
                }
            });

            refreshButton.addEventListener('click', load);
            toastClose.addEventListener('click', () =>
            {
                toast.hidden = true;
            });

            document.addEventListener('visibilitychange', () =>
            {
                if (document.visibilityState === 'visible')
                {
                    load();
                }
            });

            load();
            window.setInterval(load, 15000);
        })();
    </script>
@endpush
