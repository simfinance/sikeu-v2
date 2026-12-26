<x-layouts.app title="Antrean Pengajuan SAKTI" subtitle="Pengajuan yang telah disetujui SAKTI dan menunggu diproses kasir.">
    @push('styles')
        <style>
            .sakti-queue {
                display: grid;
                gap: 1rem;
            }

            .sakti-queue__header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 1rem;
                flex-wrap: wrap;
            }

            .sakti-queue__table-wrap {
                overflow-x: auto;
            }

            .sakti-queue__table {
                width: 100%;
                border-collapse: collapse;
            }

            .sakti-queue__table th,
            .sakti-queue__table td {
                padding: .75rem;
                border-bottom: 1px solid var(--border, #e5e7eb);
                text-align: left;
                vertical-align: middle;
            }

            .sakti-queue__table th:last-child,
            .sakti-queue__table td:last-child {
                text-align: right;
                white-space: nowrap;
            }

            .sakti-queue__method {
                display: inline-flex;
                padding: .25rem .55rem;
                border-radius: 999px;
                background: var(--surface-muted, #f3f4f6);
                font-size: .8rem;
                font-weight: 600;
            }

            .sakti-queue__empty {
                padding: 2rem 1rem;
                text-align: center;
                color: var(--text-muted, #6b7280);
            }

            .sakti-queue__detail {
                margin-top: .5rem;
                color: var(--text-muted, #6b7280);
                font-size: .82rem;
            }

            .sakti-queue__action {
                border: 0;
                border-radius: .5rem;
                padding: .55rem .8rem;
                cursor: pointer;
                background: var(--brand, #1f6f50);
                color: white;
                font-weight: 600;
            }

            .sakti-queue__action:disabled {
                opacity: .6;
                cursor: wait;
            }

            .sakti-queue__notice {
                color: var(--text-muted, #6b7280);
                font-size: .9rem;
            }
        </style>
    @endpush

    <section class="card sakti-queue">
        <div class="sakti-queue__header">
            <div>
                <h2 class="card-title">Pengajuan menunggu pencairan</h2>
                <p class="sakti-queue__notice">Jalur pencairan mengikuti metode yang ditetapkan SAKTI dan tidak dapat diubah oleh kasir.</p>
            </div>
            <button type="button" class="sakti-queue__action" id="sakti-queue-refresh">Muat Ulang</button>
        </div>

        <div class="sakti-queue__table-wrap">
            <table class="sakti-queue__table">
                <thead>
                    <tr>
                        <th>Nomor Pengajuan</th>
                        <th>Tanggal Disetujui</th>
                        <th>Nama Pegawai</th>
                        <th>Unit</th>
                        <th>Jalur</th>
                        <th>Nominal Disetujui</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="sakti-queue-body">
                    <tr>
                        <td colspan="7" class="sakti-queue__empty">Memuat pengajuan...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    @push('scripts')
        <script>
            (() =>
            {
                const body = document.getElementById('sakti-queue-body');
                const refreshButton = document.getElementById('sakti-queue-refresh');
                const dataUrl = @json(route('cashflow.sakti.data'));
                const processUrl = @json(route('cashflow.sakti.process'));
                const csrf = @json(csrf_token());

                const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;',
                })[character]);

                const render = (rows) =>
                {
                    if (!rows.length)
                    {
                        body.innerHTML = '<tr><td colspan="7" class="sakti-queue__empty">Belum ada pengajuan SAKTI yang menunggu diproses.</td></tr>';
                        return;
                    }

                    body.innerHTML = rows.map((row) =>
                    {
                        const details = (row.details || []).map((detail) =>
                        {
                            const name = escapeHtml(detail.item || '');
                            const qty = Number(detail.qty || 0);
                            const price = Number(detail.price_suggestion || 0);
                            return name + ' · ' + qty + ' × Rp ' + new Intl.NumberFormat('id-ID').format(price);
                        }).join('<br>');

                        return '<tr>' +
                            '<td><strong>' + escapeHtml(row.request_number) + '</strong><div class="sakti-queue__detail">' + escapeHtml(row.transaction_id) + '</div></td>' +
                            '<td>' + escapeHtml(row.approved_at) + '</td>' +
                            '<td>' + escapeHtml(row.customer) + '<div class="sakti-queue__detail">' + escapeHtml(row.no_pegawai) + '</div></td>' +
                            '<td>' + escapeHtml(row.kode_unit) + '</td>' +
                            '<td><span class="sakti-queue__method">' + escapeHtml(row.destination) + '</span>' + (row.is_lpj ? '<div class="sakti-queue__detail">Menutup KBS: ' + escapeHtml(row.lpj_kbs_request_number || '-') + '</div>' : '') + '</td>' +
                            '<td>Rp ' + escapeHtml(row.approved_amount_format) + '<div class="sakti-queue__detail">' + details + '</div></td>' +
                            '<td><button type="button" class="sakti-queue__action" data-process-id="' + Number(row.id) + '">' + (row.notification_pending ? 'Kirim ulang notifikasi DONE' : 'Proses sesuai jalur') + '</button></td>' +
                            '</tr>';
                    }).join('');
                };

                const load = async () =>
                {
                    refreshButton.disabled = true;
                    try
                    {
                        const response = await fetch(dataUrl, {
                            headers: {
                                'Accept': 'application/json',
                            },
                        });
                        const result = await response.json();

                        if (!response.ok)
                        {
                            throw new Error(result.message || 'Gagal memuat pengajuan.');
                        }

                        window.saktiQueueRows = result.data || [];
                        render(window.saktiQueueRows);
                    }
                    catch (error)
                    {
                        body.innerHTML = '<tr><td colspan="7" class="sakti-queue__empty">' + escapeHtml(error.message) + '</td></tr>';
                    } finally {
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

                    const row = (window.saktiQueueRows || []).find((item) => Number(item.id) === Number(button.dataset.processId));
                    const confirmed = window.confirm(row && row.notification_pending
                        ? 'Kirim ulang notifikasi status DONE ke SAKTI?'
                        : row && row.is_lpj
                            ? 'Terbitkan BKK baru dari LPJ sekaligus terima laporan dan tutup KBS asal di SIKEU?'
                            : 'Teruskan pengajuan ke jalur yang telah ditentukan SAKTI?');
                    if (!confirmed)
                    {
                        return;
                    }

                    button.disabled = true;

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

                        window.alert(result.message + ' Nomor transaksi: ' + result.data.kode_transaksi);
                        await load();
                    }
                    catch (error)
                    {
                        window.alert(error.message);
                        button.disabled = false;
                    }
                });

                refreshButton.addEventListener('click', load);
                load();
            })();
        </script>
    @endpush
</x-layouts.app>
