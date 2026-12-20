import { confirmDialog, toast } from '../core/ui.js';

const tabs = [...document.querySelectorAll('[data-cashflow-tab]')];
const panels = [...document.querySelectorAll('[data-cashflow-panel]')];
const cashinBody = document.querySelector('#cashin-table-body');
const cashinCount = document.querySelector('#cashin-result-count');
const cashinLoading = document.querySelector('#cashin-loading');
const startCashin = document.querySelector('#start-cashin');
const endCashin = document.querySelector('#end-cashin');

function activateTab(name)
{
    tabs.forEach((tab) =>
    {
        const active = tab.dataset.cashflowTab === name;

        tab.classList.toggle('is-active', active);
        tab.setAttribute('aria-selected', String(active));
        tab.tabIndex = active ? 0 : -1;
    });

    panels.forEach((panel) =>
    {
        panel.hidden = panel.dataset.cashflowPanel !== name;
    });
}

tabs.forEach((tab, index) =>
{
    tab.addEventListener('click', () =>
    {
        activateTab(tab.dataset.cashflowTab);
    });

    tab.addEventListener('keydown', (event) =>
    {
        if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key))
        {
            return;
        }

        event.preventDefault();

        let nextIndex = index;

        if (event.key === 'ArrowLeft')
        {
            nextIndex = (index - 1 + tabs.length) % tabs.length;
        }
        else if (event.key === 'ArrowRight')
        {
            nextIndex = (index + 1) % tabs.length;
        }
        else if (event.key === 'Home')
        {
            nextIndex = 0;
        }
        else if (event.key === 'End')
        {
            nextIndex = tabs.length - 1;
        }

        tabs[nextIndex].focus();
        activateTab(tabs[nextIndex].dataset.cashflowTab);
    });
});

function escapeHtml(value)
{
    return String(value ?? '').replace(/[&<>"']/g, (character) =>
    {
        const entities = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;',
        };

        return entities[character];
    });
}

function renderCashinRows(rows)
{
    if (!Array.isArray(rows) || rows.length === 0)
    {
        cashinBody.innerHTML = '<tr><td colspan="9" class="empty-state">Tidak ada BKM pada rentang tanggal ini.</td></tr>';
        cashinCount.textContent = '0 data BKM';
        return;
    }

    cashinCount.textContent = `${rows.length} data BKM`;

    cashinBody.innerHTML = rows.map((row, index) =>
    {
        const statusLabel = Number(row.status) === 1 ? 'Sudah diproses' : 'Belum diproses';
        const statusClass = Number(row.status) === 1 ? 'cashin-status-posted' : 'cashin-status-open';

        return `
            <tr data-cashin-id="${escapeHtml(row.id)}">
                <td class="cashin-row-number">${index + 1}</td>
                <td>
                    <button type="button" class="cashin-invoice" data-cashin-action="detail" data-cashin-id="${escapeHtml(row.id)}">
                        ${escapeHtml(row.kode_transaksi_plain)}
                    </button>
                </td>
                <td>${escapeHtml(row.tanggal_format)}</td>
                <td>${escapeHtml(row.customer)}</td>
                <td class="text-right cashin-amount">${escapeHtml(row.nominal_format)}</td>
                <td class="cashin-hidden-column">${escapeHtml(row.kasir)}</td>
                <td class="cashin-hidden-column">${escapeHtml(row.keterangan)}</td>
                <td class="cashin-hidden-column">
                    <span class="cashin-status ${statusClass}">${statusLabel}</span>
                </td>
                <td>
                    <details class="cashin-row-menu">
                        <summary aria-label="Pilihan transaksi">•••</summary>
                        <div class="cashin-row-menu-items">
                            <button type="button" data-cashin-action="add">Tambah Data</button>
                            <button type="button" data-cashin-action="edit" data-cashin-id="${escapeHtml(row.id)}" ${Number(row.status) === 1 ? 'disabled' : ''}>Ubah Data</button>
                            <button type="button" data-cashin-action="reload">Reload Data</button>
                            <button type="button" data-cashin-action="print" data-cashin-token="${escapeHtml(row.token)}">Cetak Nota</button>
                            <button type="button" data-cashin-action="detail" data-cashin-id="${escapeHtml(row.id)}">Lihat Detail</button>
                            <button type="button" data-cashin-action="delete" data-cashin-id="${escapeHtml(row.id)}" ${Number(row.status) === 1 ? 'disabled' : ''}>Hapus</button>
                        </div>
                    </details>
                </td>
            </tr>
        `;
    }).join('');
}

async function loadCashin()
{
    cashinLoading.hidden = false;
    cashinCount.textContent = 'Memuat data BKM...';

    const params = new URLSearchParams({
        start: startCashin.value,
        end: endCashin.value,
        user: 'all',
    });

    try
    {
        const response = await fetch(`/cashflow/data?${params.toString()}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (!response.ok)
        {
            throw new Error('Data BKM belum dapat dimuat.');
        }

        renderCashinRows(await response.json());
    }
    catch (error)
    {
        cashinBody.innerHTML = '<tr><td colspan="9" class="empty-state">Data BKM belum dapat dimuat. Silakan coba kembali.</td></tr>';
        cashinCount.textContent = 'Gagal memuat data';
        toast(error.message, 'error');
    }
    finally
    {
        cashinLoading.hidden = true;
    }
}

document.querySelector('#search-cashin')?.addEventListener('click', loadCashin);

document.querySelector('#create-cashin')?.addEventListener('click', () =>
{
    toast('Form BKM akan disambungkan pada bagian pengisian transaksi.', 'info');
});

document.querySelector('#auto-sort-bkm')?.addEventListener('click', async () =>
{
    const confirmed = await confirmDialog({
        title: 'Urutkan Nomor Transaksi?',
        message: 'Nomor BKM bulan berjalan akan diurutkan kembali. Lanjutkan?',
        confirmText: 'Ya, Lanjutkan',
        cancelText: 'Batal',
        danger: true,
    });

    if (!confirmed)
    {
        return;
    }

    try
    {
        const response = await fetch('/cashflow/auto-sort-bkm', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
            },
        });

        const result = await response.json();

        if (!response.ok)
        {
            throw new Error(result.message ?? 'Nomor BKM belum dapat diurutkan.');
        }

        toast(result.message, 'success');
        await loadCashin();
    }
    catch (error)
    {
        toast(error.message, 'error');
    }
});

cashinBody?.addEventListener('click', (event) =>
{
    const button = event.target.closest('[data-cashin-action]');

    if (!button)
    {
        return;
    }

    const action = button.dataset.cashinAction;

    if (action === 'reload')
    {
        loadCashin();
        return;
    }

    if (action === 'add')
    {
        document.querySelector('#create-cashin')?.click();
        return;
    }

    toast('Aksi ini akan disambungkan bersama form dan proses transaksi BKM.', 'info');
});

loadCashin();
