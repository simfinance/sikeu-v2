@forelse ($rows as $index => $row)
    @php
        $statusLabel = (int) $row['status'] === 1 ? 'Sudah diproses' : 'Belum diproses';
        $statusClass = (int) $row['status'] === 1 ? 'cashin-status-posted' : 'cashin-status-open';
    @endphp
    <tr data-cashout-id="{{ $row['id'] }}">
        <td class="cashin-row-number">{{ $index + 1 }}</td>
        <td>{{ $row['kode_transaksi_plain'] }}</td>
        <td>{{ $row['tanggal_format'] }}</td>
        <td>{{ $row['customer'] }}</td>
        <td class="text-right cashin-amount">{{ $row['nominal_format'] }}</td>
        <td class="cashin-hidden-column">{{ $row['kasir'] }}</td>
        <td class="cashin-hidden-column">{{ $row['keterangan'] }}</td>
        <td class="cashin-hidden-column">
            <span class="cashin-status {{ $statusClass }}">{{ $statusLabel }}</span>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="8" class="empty-state">Tidak ada BKK pada rentang tanggal ini.</td>
    </tr>
@endforelse
