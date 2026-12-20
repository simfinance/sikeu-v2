@forelse ($rows as $index => $row)
    @php
        $statusLabel = (int) $row['status'] === 1 ? 'Sudah diproses' : 'Belum diproses';
        $statusClass = (int) $row['status'] === 1 ? 'cashin-status-posted' : 'cashin-status-open';
    @endphp
    <tr data-cashout-id="{{ $row['id'] }}">
        <td class="cashin-row-number">{{ $index + 1 }}</td>
        <td>
            <button
                type="button"
                class="cashin-invoice"
                data-cashout-action="detail"
                data-cashout-id="{{ $row['id'] }}"
            >
                {{ $row['kode_transaksi_plain'] }}
            </button>
        </td>
        <td>{{ $row['tanggal_format'] }}</td>
        <td>{{ $row['customer'] }}</td>
        <td class="text-right cashin-amount">{{ $row['nominal_format'] }}</td>
        <td class="cashin-hidden-column">{{ $row['kasir'] }}</td>
        <td class="cashin-hidden-column">{{ $row['keterangan'] }}</td>
        <td class="cashin-hidden-column">
            <span class="cashin-status {{ $statusClass }}">{{ $statusLabel }}</span>
        </td>
        <td>
            <details class="cashin-row-menu">
                <summary aria-label="Pilihan transaksi">•••</summary>
                <div class="cashin-row-menu-items">
                    <button type="button" data-cashout-action="add">Tambah Data</button>
                    <button
                        type="button"
                        data-cashout-action="edit"
                        data-cashout-id="{{ $row['id'] }}"
                        @disabled(! $row['can_manage'])
                    >
                        Ubah Data
                    </button>
                    <button type="button" data-cashout-action="reload">Reload Data</button>
                    <button
                        type="button"
                        data-cashout-action="print"
                        data-cashout-token="{{ $row['token'] }}"
                    >
                        Cetak Nota
                    </button>
                    <button
                        type="button"
                        data-cashout-action="detail"
                        data-cashout-id="{{ $row['id'] }}"
                    >
                        Lihat Detail
                    </button>
                    <button
                        type="button"
                        data-cashout-action="delete"
                        data-cashout-id="{{ $row['id'] }}"
                        @disabled(! $row['can_manage'])
                    >
                        Hapus
                    </button>
                </div>
            </details>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="9" class="empty-state">Tidak ada BKK pada rentang tanggal ini.</td>
    </tr>
@endforelse
