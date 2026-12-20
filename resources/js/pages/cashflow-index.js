import $ from 'jquery';
import { confirmDialog, toast } from '../core/ui.js';

const tabs = [...document.querySelectorAll('[data-cashflow-tab]')];
const panels = [...document.querySelectorAll('[data-cashflow-panel]')];
const cashinBody = document.querySelector('#cashin-table-body');
const cashinCount = document.querySelector('#cashin-result-count');
const cashinLoading = document.querySelector('#cashin-loading');
const startCashin = document.querySelector('#start-cashin');
const endCashin = document.querySelector('#end-cashin');
const cashinDialog = document.querySelector('#cashin-dialog');
const cashinForm = document.querySelector('#cashin-form');
const cashinStatus = document.querySelector('#cashin-form-status');
const cashinSaveButton = document.querySelector('#cashin-save-button');
const cashinCustomer = document.querySelector('#cashin-customer');
const cashinAddCustomerRow = document.querySelector('#cashin-add-customer-row');

const endpoints = document.querySelector('#cashflow-endpoints');

const urls = {
    cashinData: endpoints.dataset.cashinData,
    customerData: endpoints.dataset.customerData,
    customerStore: endpoints.dataset.customerStore,
    cashinSubmit: endpoints.dataset.cashinSubmit,
    cashinDetail: endpoints.dataset.cashinDetail,
    cashinDelete: endpoints.dataset.cashinDelete,
    autoSort: endpoints.dataset.autoSort,
    printBase: endpoints.dataset.printBase,
};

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

function formatAmount(value)
{
    return new Intl.NumberFormat('id-ID').format(Number(value) || 0);
}

function requestJson(url, options = {})
{
    const method = options.method ?? 'GET';
    const headers = options.headers ?? {};
    const data = options.body ?? options.data;

    return new Promise((resolve, reject) =>
    {
        $.ajax({
            url,
            method,
            dataType: 'json',
            data,
            contentType: headers['Content-Type'] ?? 'application/x-www-form-urlencoded; charset=UTF-8',
            processData: typeof data === 'string' ? false : true,
            skipGlobalError: true,
        })
            .done(resolve)
            .fail((xhr) =>
            {
                const errors = xhr.responseJSON?.errors;
                const firstError = errors ? Object.values(errors)[0]?.[0] : null;
                const message = firstError
                    ?? xhr.responseJSON?.message
                    ?? 'Permintaan belum berhasil diproses.';

                reject(new Error(message));
            });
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
        const disabled = row.can_manage ? '' : 'disabled';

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
                            <button type="button" data-cashin-action="edit" data-cashin-id="${escapeHtml(row.id)}" ${disabled}>Ubah Data</button>
                            <button type="button" data-cashin-action="reload">Reload Data</button>
                            <button type="button" data-cashin-action="print" data-cashin-token="${escapeHtml(row.token)}">Cetak Nota</button>
                            <button type="button" data-cashin-action="detail" data-cashin-id="${escapeHtml(row.id)}">Lihat Detail</button>
                            <button type="button" data-cashin-action="delete" data-cashin-id="${escapeHtml(row.id)}" ${disabled}>Hapus</button>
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
        const rows = await requestJson(`${urls.cashinData}?${params.toString()}`);

        renderCashinRows(rows);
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

async function loadCustomers(selectedId = '')
{
    const customers = await requestJson(urls.customerData);

    cashinCustomer.innerHTML = '<option value="">Pilih Customer</option>';

    customers.forEach((customer) =>
    {
        const option = document.createElement('option');

        option.value = customer.id;
        option.textContent = customer.text;

        cashinCustomer.append(option);
    });

    if (selectedId !== '')
    {
        cashinCustomer.value = String(selectedId);
    }
}

function resetCashinForm()
{
    cashinForm.reset();
    document.querySelector('#cashin-id').value = 'none';
    document.querySelector('#cashin-total').value = '0';
    document.querySelector('#cashin-total-footer').value = '0';
    document.querySelector('#cashin-invoice').value = '';
    cashinStatus.textContent = '';
    cashinAddCustomerRow.hidden = true;

    document.querySelectorAll('[data-cashin-amount]').forEach((input) =>
    {
        input.value = '0';
    });
}

function calculateCashinTotal()
{
    const total = [...document.querySelectorAll('[data-cashin-amount]')]
        .reduce((sum, input) => sum + (Number(input.value) || 0), 0);

    document.querySelector('#cashin-total').value = formatAmount(total);
    document.querySelector('#cashin-total-footer').value = formatAmount(total);
}

function setCashinFormReadOnly(readOnly)
{
    cashinForm.querySelectorAll('input, select, textarea').forEach((field) =>
    {
        field.disabled = readOnly;
    });

    cashinSaveButton.hidden = readOnly;
    document.querySelector('#cashin-add-customer').hidden = readOnly;
}

async function openCashinForm(mode = 'create', id = null)
{
    resetCashinForm();
    setCashinFormReadOnly(false);

    await loadCustomers();

    document.querySelector('#cashin-dialog-title').textContent = mode === 'edit'
        ? 'Ubah BKM'
        : 'Create BKM';

    if (mode === 'edit' || mode === 'detail')
    {
        const data = await requestJson(urls.cashinDetail, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id }),
        });

        if (mode === 'edit' && Number(data.status) === 1)
        {
            toast('Transaksi sudah diproses dan tidak dapat diubah.', 'warning');

            return;
        }

        document.querySelector('#cashin-id').value = data.id;
        document.querySelector('#cashin-invoice').value = data.kode_transaksi ?? '';
        document.querySelector('#cashin-date').value = data.tanggal ?? '';
        document.querySelector('#cashin-description').value = data.keterangan ?? '';
        document.querySelector('#cashin-total').value = formatAmount(data.nominal);
        document.querySelector('#cashin-total-footer').value = formatAmount(data.nominal);

        const customerOption = [...cashinCustomer.options]
            .find((option) => option.textContent === data.customer);

        if (customerOption)
        {
            cashinCustomer.value = customerOption.value;
        }
        else
        {
            const option = document.createElement('option');

            option.value = data.customer;
            option.textContent = data.customer;
            cashinCustomer.append(option);
            cashinCustomer.value = data.customer;
        }

        (data.deskripsi ?? []).forEach((detail, index) =>
        {
            const number = index + 1;

            ['no_bukti', 'akun', 'deskripsi', 'nominal'].forEach((field) =>
            {
                const input = document.querySelector(`[data-cashin-field="${field}_${number}"]`);

                if (input)
                {
                    input.value = detail[`${field}_${number}`] ?? (field === 'nominal' ? 0 : '');
                }
            });
        });

        calculateCashinTotal();

        if (mode === 'edit')
        {
            cashinCustomer.disabled = true;
            document.querySelector('#cashin-add-customer').hidden = true;
        }

        if (mode === 'detail')
        {
            document.querySelector('#cashin-dialog-title').textContent = 'Detail BKM';
            setCashinFormReadOnly(true);
        }
    }

    cashinDialog.showModal();
}

async function saveCashin(event)
{
    event.preventDefault();

    if (!cashinForm.reportValidity())
    {
        return;
    }

    const customerOption = cashinCustomer.options[cashinCustomer.selectedIndex];

    if (!customerOption || !customerOption.value)
    {
        toast('Silakan pilih customer terlebih dahulu.', 'warning');

        return;
    }

    const payload = {
        id: document.querySelector('#cashin-id').value,
        no_invoice: document.querySelector('#cashin-invoice').value,
        tanggal: document.querySelector('#cashin-date').value,
        customer: customerOption.textContent,
        keterangan: document.querySelector('#cashin-description').value,
    };

    for (let number = 1; number <= 6; number += 1)
    {
        ['no_bukti', 'akun', 'deskripsi', 'nominal'].forEach((field) =>
        {
            payload[`${field}_${number}`] = document.querySelector(
                `[data-cashin-field="${field}_${number}"]`
            ).value;
        });
    }

    cashinSaveButton.disabled = true;
    cashinSaveButton.textContent = 'Sedang menyimpan...';

    try
    {
        const result = await requestJson(urls.cashinSubmit, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(payload),
        });

        toast(result.message, 'success');
        cashinDialog.close();
        await loadCashin();
    }
    catch (error)
    {
        cashinStatus.textContent = error.message;
        toast(error.message, 'error');
    }
    finally
    {
        cashinSaveButton.disabled = false;
        cashinSaveButton.textContent = 'Simpan Transaksi';
    }
}

async function deleteCashin(id)
{
    const confirmed = await confirmDialog({
        title: 'Hapus Transaksi?',
        message: 'Data yang dihapus tidak dapat dipulihkan. Lanjutkan?',
        confirmText: 'Ya, Lanjutkan!',
        cancelText: 'Batal',
        danger: true,
    });

    if (!confirmed)
    {
        return;
    }

    try
    {
        const result = await requestJson(urls.cashinDelete, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id }),
        });

        toast(result.message, 'success');
        await loadCashin();
    }
    catch (error)
    {
        toast(error.message, 'error');
    }
}

document.querySelector('#search-cashin')?.addEventListener('click', loadCashin);

document.querySelector('#create-cashin')?.addEventListener('click', () =>
{
    openCashinForm().catch((error) => toast(error.message, 'error'));
});

document.querySelectorAll('[data-cashin-close]').forEach((button) =>
{
    button.addEventListener('click', () =>
    {
        cashinDialog.close();
    });
});

cashinForm?.addEventListener('submit', saveCashin);

document.querySelectorAll('[data-cashin-amount]').forEach((input) =>
{
    input.addEventListener('input', calculateCashinTotal);
});

document.querySelector('#cashin-add-customer')?.addEventListener('click', () =>
{
    cashinAddCustomerRow.hidden = false;
    document.querySelector('#cashin-new-customer').focus();
});

document.querySelector('#cashin-cancel-customer')?.addEventListener('click', () =>
{
    cashinAddCustomerRow.hidden = true;
    document.querySelector('#cashin-new-customer').value = '';
});

document.querySelector('#cashin-save-customer')?.addEventListener('click', async () =>
{
    const name = document.querySelector('#cashin-new-customer').value.trim();

    if (!name)
    {
        toast('Nama customer harus diisi.', 'warning');

        return;
    }

    try
    {
        const result = await requestJson(urls.customerStore, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ nama_customer: name }),
        });

        await loadCustomers(result.id);
        cashinAddCustomerRow.hidden = true;
        document.querySelector('#cashin-new-customer').value = '';
        toast(result.message, 'success');
    }
    catch (error)
    {
        toast(error.message, 'error');
    }
});

document.querySelector('#auto-sort-bkm')?.addEventListener('click', async () =>
{
    const confirmed = await confirmDialog({
        title: 'Urutkan Nomor Transaksi?',
        message: 'Data yang diurutkan tidak dapat dipulihkan. Lanjutkan?',
        confirmText: 'Ya, Lanjutkan!',
        cancelText: 'Batal',
        danger: true,
    });

    if (!confirmed)
    {
        return;
    }

    try
    {
        const result = await requestJson(urls.autoSort, {
            method: 'POST',
        });

        toast(result.message, 'success');
        await loadCashin();
    }
    catch (error)
    {
        toast(error.message, 'error');
    }
});

cashinBody?.addEventListener('contextmenu', (event) =>
{
    const row = event.target.closest('tr[data-cashin-id]');

    if (!row)
    {
        return;
    }

    event.preventDefault();

    cashinBody.querySelectorAll('tr.is-selected').forEach((selectedRow) =>
    {
        selectedRow.classList.remove('is-selected');
    });

    row.classList.add('is-selected');

    const menu = row.querySelector('.cashin-row-menu');

    if (menu)
    {
        menu.open = true;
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
    const id = button.dataset.cashinId;

    if (action === 'add')
    {
        openCashinForm().catch((error) => toast(error.message, 'error'));
    }
    else if (action === 'edit')
    {
        if (!button.disabled)
        {
            openCashinForm('edit', id).catch((error) => toast(error.message, 'error'));
        }
    }
    else if (action === 'detail')
    {
        openCashinForm('detail', id).catch((error) => toast(error.message, 'error'));
    }
    else if (action === 'print')
    {
        window.open(`${urls.printBase}/${encodeURIComponent(button.dataset.cashinToken)}/print`, '_blank', 'noopener');
    }
    else if (action === 'delete')
    {
        if (!button.disabled)
        {
            deleteCashin(id);
        }
    }
    else if (action === 'reload')
    {
        loadCashin();
    }
});

loadCashin();
