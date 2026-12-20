@forelse ($rows as $index => $row)
    <tr data-cashtemp-id="{{ $row['id'] }}">
        <td class="cashin-row-number">{{ $index + 1 }}</td>
        <td>
            <button
                type="button"
                class="cashin-invoice"
                data-cashtemp-action="detail"
                data-cashtemp-id="{{ $row['id'] }}"
            >
                {{ $row['kode_transaksi_plain'] }}
            </button>
        </td>
        <td>{{ $row['tanggal_format'] }}</td>
        <td>
            <span>{{ $row['customer_plain'] }}</span>
            <span class="cashin-hidden-column">{{ $row['customer'] }}</span>
        </td>
        <td>{{ $row['keterangan'] }}</td>
        <td class="text-right cashin-amount">{{ $row['nominal_format'] }}</td>
        <td class="text-right cashin-amount">{{ $row['sisa_format'] }}</td>
        <td class="cashin-hidden-column">{{ $row['kasir'] }}</td>
        <td class="cashin-hidden-column">
            <span class="cashin-status cashin-status-open">Belum selesai</span>
        </td>
        <td>
            <details class="cashin-row-menu">
                <summary aria-label="Pilihan transaksi">•••</summary>
                <div class="cashin-row-menu-items">
                    <button type="button" data-cashtemp-action="add">Tambah Data</button>
                    <button
                        type="button"
                        data-cashtemp-action="edit"
                        data-cashtemp-id="{{ $row['id'] }}"
                        @disabled(! $row['can_manage'])
                    >
                        Ubah Data
                    </button>
                    <button type="button" data-cashtemp-action="reload">Reload Data</button>
                    <button
                        type="button"
                        data-cashtemp-action="print"
                        data-cashtemp-token="{{ $row['token'] }}"
                    >
                        Cetak Nota
                    </button>
                    <button
                        type="button"
                        data-cashtemp-action="accept"
                        data-cashtemp-id="{{ $row['id'] }}"
                        @disabled(! $row['can_manage'])
                    >
                        Terima Laporan
                    </button>
                    <button
                        type="button"
                        data-cashtemp-action="detail"
                        data-cashtemp-id="{{ $row['id'] }}"
                    >
                        Lihat Detail
                    </button>
                    <button
                        type="button"
                        data-cashtemp-action="delete"
                        data-cashtemp-id="{{ $row['id'] }}"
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
        <td colspan="10" class="empty-state">Tidak ada transaksi kas sementara pada rentang tanggal ini.</td>
    </tr>
@endforelse
