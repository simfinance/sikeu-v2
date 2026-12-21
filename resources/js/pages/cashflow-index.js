import $ from 'jquery';
import { confirmDialog, toast } from '../core/ui.js';

const tabs = [...document.querySelectorAll('[data-cashflow-tab]')];
const panels = [...document.querySelectorAll('[data-cashflow-panel]')];
const cashinBody = document.querySelector('#cashin-table-body');
const cashoutBody = document.querySelector('#cashout-table-body');
const cashtempBody = document.querySelector('#cashtemp-table-body');
const $cashtempForm = $('#cashtemp-filter-form');
const $cashinForm = $('#cashin-filter-form');
const $cashoutForm = $('#cashout-filter-form');
const cashinDataUrl = String($cashinForm.data('url'));
const cashoutDataUrl = String($cashoutForm.data('url'));

let currentCashinRequest = null;
let currentCashoutRequest = null;
const cashinCount = document.querySelector('#cashin-result-count');
const cashinLoading = document.querySelector('#cashin-loading');
const startCashin = document.querySelector('#start-cashin');
const endCashin = document.querySelector('#end-cashin');
const startCashout = document.querySelector('#start-cashout');
const endCashout = document.querySelector('#end-cashout');
const cashoutCount = document.querySelector('#cashout-result-count');
const cashoutLoading = document.querySelector('#cashout-loading');
const startCashtemp = document.querySelector('#start-cashtemp');
const endCashtemp = document.querySelector('#end-cashtemp');
const cashtempCount = document.querySelector('#cashtemp-result-count');
const cashtempLoading = document.querySelector('#cashtemp-loading');
const cashtempDialog = document.querySelector('#cashtemp-dialog');
const cashtempEntryForm = document.querySelector('#cashtemp-form');
const cashtempSaveButton = document.querySelector('#cashtemp-save-button');
const cashtempStatus = document.querySelector('#cashtemp-form-status');
const cashtempCustomerType = document.querySelector('#cashtemp-customer-type');
const cashtempCustomer = document.querySelector('#cashtemp-customer');
const cashtempReportDialog = document.querySelector('#cashtemp-report-dialog');
const cashtempReportForm = document.querySelector('#cashtemp-report-form');
const cashtempReportSaveButton = document.querySelector('#cashtemp-report-save');
const cashtempReportStatus = document.querySelector('#cashtemp-report-status');
const cashtempReportHistoryBody = document.querySelector('#cashtemp-report-history-body');
const cashtempReportHistoryTotal = document.querySelector('#cashtemp-report-history-total');
const cashflowUnitFilter = document.querySelector('#cashflow-kode-unit');
const cashinDialog = document.querySelector('#cashin-dialog');
const cashinForm = document.querySelector('#cashin-form');
const cashinStatus = document.querySelector('#cashin-form-status');
const cashinSaveButton = document.querySelector('#cashin-save-button');
const cashinCustomer = document.querySelector('#cashin-customer');
const cashinAddCustomerRow = document.querySelector('#cashin-add-customer-row');
const cashoutDialog = document.querySelector('#cashout-dialog');
const cashoutForm = document.querySelector('#cashout-form');
const cashoutStatus = document.querySelector('#cashout-form-status');
const cashoutSaveButton = document.querySelector('#cashout-save-button');
const cashoutCustomer = document.querySelector('#cashout-customer');
const cashoutAddCustomerRow = document.querySelector('#cashout-add-customer-row');

const endpoints = document.querySelector('#cashflow-endpoints');

const urls = {
    customerData: endpoints.dataset.customerData,
    customerStore: endpoints.dataset.customerStore,
    cashinSubmit: endpoints.dataset.cashinSubmit,
    cashinDetail: endpoints.dataset.cashinDetail,
    cashinDelete: endpoints.dataset.cashinDelete,
    autoSort: endpoints.dataset.autoSort,
    printBase: endpoints.dataset.printBase,
    cashoutSubmit: endpoints.dataset.cashoutSubmit,
    cashoutDetail: endpoints.dataset.cashoutDetail,
    cashoutDelete: endpoints.dataset.cashoutDelete,
    cashoutAutoSort: endpoints.dataset.cashoutAutoSort,
    cashoutPrintBase: endpoints.dataset.cashoutPrintBase,
    cashtempData: endpoints.dataset.cashtempData,
    cashtempCustomers: endpoints.dataset.cashtempCustomers,
    cashtempCheck: endpoints.dataset.cashtempCheck,
    cashtempSubmit: endpoints.dataset.cashtempSubmit,
    cashtempDetail: endpoints.dataset.cashtempDetail,
    cashtempDelete: endpoints.dataset.cashtempDelete,
    cashtempAccept: endpoints.dataset.cashtempAccept,
    cashtempReportHistory: endpoints.dataset.cashtempReportHistory,
    cashtempReportUpdate: endpoints.dataset.cashtempReportUpdate,
    cashtempReportDelete: endpoints.dataset.cashtempReportDelete,
    cashtempPrintBase: endpoints.dataset.cashtempPrintBase,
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

function formatAmount(value)
{
    return new Intl.NumberFormat('id-ID').format(Number(value) || 0);
}

function showSaveSuccess(result, transactionType)
{
    const transactionCode = result.kode_transaksi
        ? 'Nomor transaksi: ' + result.kode_transaksi
        : 'Data transaksi telah tersimpan.';
    const amount = result.nominal !== undefined
        ? 'Nominal: Rp ' + formatAmount(result.nominal)
        : '';

    toast(result.message || 'Transaksi berhasil disimpan.', 'success', {
        title: result.title || transactionType + ' berhasil disimpan',
        hint: [transactionCode, amount].filter(Boolean).join(' • '),
        duration: 7000,
    });
}

function showSaveError(error, transactionType)
{
    toast(error.message || 'Transaksi belum berhasil disimpan.', 'error', {
        title: transactionType + ' belum berhasil disimpan',
        hint: error.hint || 'Data Anda belum tersimpan. Periksa kembali isian dan unit transaksi, lalu coba lagi.',
        code: error.code,
        duration: 10000,
    });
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
                const error = new Error(message);

                error.status = xhr.status;
                error.hint = xhr.responseJSON?.hint;
                error.code = xhr.responseJSON?.error_code;

                reject(error);
            });
    });
}

function loadCashin()
{
    currentCashinRequest?.abort();

    cashinLoading.hidden = false;
    cashinCount.textContent = 'Memuat data BKM...';

    const request = $.ajax({
        url: cashinDataUrl,
        method: 'POST',
        dataType: 'json',
        data: {
            start: startCashin.value,
            end: endCashin.value,
            user: 'all',
            kode_unit: cashflowUnitFilter?.value ?? '',
        },
    });

    currentCashinRequest = request;

    request
        .done((response) => {
            cashinBody.innerHTML = response.html;
            cashinCount.textContent = response.status;
            $('.page-subtitle').text(response.subtitle);
        })
        .fail((xhr, status) => {
            if (status === 'abort') {
                return;
            }

            const message = xhr.responseJSON?.message
                ?? 'Data BKM belum dapat dimuat. Silakan coba kembali.';

            cashinBody.innerHTML = '<tr><td colspan="9" class="empty-state">Data BKM belum dapat dimuat. Silakan coba kembali.</td></tr>';
            cashinCount.textContent = 'Gagal memuat data';
            toast(message, 'error');
        })
        .always(() => {
            if (currentCashinRequest === request) {
                currentCashinRequest = null;
                cashinLoading.hidden = true;
            }
        });

    return request;
}


function loadCashout()
{
    currentCashoutRequest?.abort();

    cashoutLoading.hidden = false;
    cashoutCount.textContent = 'Memuat data BKK...';

    const request = $.ajax({
        url: cashoutDataUrl,
        method: 'POST',
        dataType: 'json',
        data: {
            start: startCashout.value,
            end: endCashout.value,
            user: 'all',
            kode_unit: cashflowUnitFilter?.value ?? '',
        },
    });

    currentCashoutRequest = request;

    request
        .done((response) => {
            cashoutBody.innerHTML = response.html;
            cashoutCount.textContent = response.status;
        })
        .fail((xhr, status) => {
            if (status === 'abort') {
                return;
            }

            const message = xhr.responseJSON?.message
                ?? 'Data BKK belum dapat dimuat. Silakan coba kembali.';

            cashoutBody.innerHTML = '<tr><td colspan="9" class="empty-state">Data BKK belum dapat dimuat. Silakan coba kembali.</td></tr>';
            cashoutCount.textContent = 'Gagal memuat data';
            toast(message, 'error');
        })
        .always(() => {
            if (currentCashoutRequest === request) {
                currentCashoutRequest = null;
                cashoutLoading.hidden = true;
            }
        });

    return request;
}

async function loadCustomers(selectedId = '', targetSelect = cashinCustomer)
{
    const response = await requestJson(urls.customerData, {
        method: 'POST',
    });
    const customers = response.data;

    targetSelect.innerHTML = '<option value="">Pilih Customer</option>';

    customers.forEach((customer) =>
    {
        const option = document.createElement('option');

        option.value = customer.id;
        option.textContent = customer.text;

        targetSelect.append(option);
    });

    if (selectedId !== '')
    {
        targetSelect.value = String(selectedId);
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


function resetCashoutForm()
{
    cashoutForm.reset();
    document.querySelector('#cashout-id').value = 'none';
    document.querySelector('#cashout-total').value = '0';
    document.querySelector('#cashout-total-footer').value = '0';
    document.querySelector('#cashout-invoice').value = '';
    cashoutStatus.textContent = '';
    cashoutAddCustomerRow.hidden = true;

    document.querySelectorAll('[data-cashout-amount]').forEach((input) =>
    {
        input.value = '0';
    });
}

function calculateCashoutTotal()
{
    const total = [...document.querySelectorAll('[data-cashout-amount]')]
        .reduce((sum, input) => sum + (Number(input.value) || 0), 0);

    document.querySelector('#cashout-total').value = formatAmount(total);
    document.querySelector('#cashout-total-footer').value = formatAmount(total);
}

function setCashoutFormReadOnly(readOnly)
{
    cashoutForm.querySelectorAll('input, select, textarea').forEach((field) =>
    {
        field.disabled = readOnly;
    });

    cashoutSaveButton.hidden = readOnly;
    document.querySelector('#cashout-add-customer').hidden = readOnly;
}

async function openCashoutForm(mode = 'create', id = null)
{
    resetCashoutForm();
    setCashoutFormReadOnly(false);

    await loadCustomers('', cashoutCustomer);

    document.querySelector('#cashout-dialog-title').textContent = mode === 'edit'
        ? 'Ubah BKK'
        : 'Create BKK';

    if (mode === 'edit' || mode === 'detail')
    {
        const data = await requestJson(urls.cashoutDetail, {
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

        document.querySelector('#cashout-id').value = data.id;
        document.querySelector('#cashout-invoice').value = data.kode_transaksi ?? '';
        document.querySelector('#cashout-date').value = data.tanggal ?? '';
        document.querySelector('#cashout-description').value = data.keterangan ?? '';
        document.querySelector('#cashout-total').value = formatAmount(data.nominal);
        document.querySelector('#cashout-total-footer').value = formatAmount(data.nominal);

        const customerOption = [...cashoutCustomer.options]
            .find((option) => option.textContent === data.customer);

        if (customerOption)
        {
            cashoutCustomer.value = customerOption.value;
        }
        else
        {
            const option = document.createElement('option');

            option.value = data.customer;
            option.textContent = data.customer;
            cashoutCustomer.append(option);
            cashoutCustomer.value = data.customer;
        }

        (data.deskripsi ?? []).forEach((detail, index) =>
        {
            const number = index + 1;

            ['no_bukti', 'akun', 'deskripsi', 'nominal', 'unit'].forEach((field) =>
            {
                const input = document.querySelector('[data-cashout-field="' + field + '_' + number + '"]');

                if (input)
                {
                    input.value = detail[field + '_' + number] ?? (field === 'nominal' ? 0 : '');
                }
            });
        });

        calculateCashoutTotal();

        if (mode === 'edit')
        {
            cashoutCustomer.disabled = true;
            document.querySelector('#cashout-add-customer').hidden = true;
        }

        if (mode === 'detail')
        {
            document.querySelector('#cashout-dialog-title').textContent = 'Detail BKK';
            setCashoutFormReadOnly(true);
        }
    }

    cashoutDialog.showModal();
}

async function saveCashout(event)
{
    event.preventDefault();

    if (!cashoutForm.reportValidity())
    {
        return;
    }

    const customerOption = cashoutCustomer.options[cashoutCustomer.selectedIndex];

    if (!customerOption || !customerOption.value)
    {
        toast('Silakan pilih customer terlebih dahulu.', 'warning');

        return;
    }

    const payload = {
        id: document.querySelector('#cashout-id').value,
        kode_unit: cashflowUnitFilter?.value || null,
        no_invoice: document.querySelector('#cashout-invoice').value,
        tanggal: document.querySelector('#cashout-date').value,
        customer: customerOption.textContent,
        keterangan: document.querySelector('#cashout-description').value,
    };

    for (let number = 1; number <= 6; number += 1)
    {
        ['no_bukti', 'akun', 'deskripsi', 'nominal', 'unit'].forEach((field) =>
        {
            const input = document.querySelector('[data-cashout-field="' + field + '_' + number + '"]');

            payload[field + '_' + number] = input.value === '' ? null : input.value;
        });
    }

    cashoutSaveButton.disabled = true;
    cashoutSaveButton.textContent = 'Sedang menyimpan...';

    try
    {
        const result = await requestJson(urls.cashoutSubmit, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(payload),
        });

        showSaveSuccess(result, 'BKK');
        cashoutDialog.close();
        await loadCashout();
    }
    catch (error)
    {
        cashoutStatus.textContent = error.message;
        showSaveError(error, 'BKK');
    }
    finally
    {
        cashoutSaveButton.disabled = false;
        cashoutSaveButton.textContent = 'Simpan Transaksi';
    }
}

async function deleteCashout(id)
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
        const result = await requestJson(urls.cashoutDelete, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id }),
        });

        toast(result.message, 'success');
        await loadCashout();
    }
    catch (error)
    {
        toast(error.message, 'error');
    }
}


function loadCashtemp()
{
    cashtempLoading.hidden = false;
    cashtempCount.textContent = 'Memuat data kas sementara...';

    return requestJson(urls.cashtempData, {
        method: 'POST',
        data: {
            start: startCashtemp.value,
            end: endCashtemp.value,
            kode_unit: cashflowUnitFilter?.value ?? '',
        },
    })
        .then((response) =>
        {
            cashtempBody.innerHTML = response.html;
            cashtempCount.textContent = response.status;
        })
        .catch((error) =>
        {
            cashtempBody.innerHTML = '<tr><td colspan="10" class="empty-state">Data kas sementara belum dapat dimuat.</td></tr>';
            cashtempCount.textContent = 'Gagal memuat data';
            toast(error.message, 'error');
        })
        .finally(() =>
        {
            cashtempLoading.hidden = true;
        });
}


function resetCashtempForm()
{
    cashtempEntryForm.reset();
    document.querySelector('#cashtemp-id').value = 'none';
    cashtempCustomer.innerHTML = '<option value="">Pilih jenis customer terlebih dahulu</option>';
    cashtempCustomer.disabled = true;
    cashtempStatus.textContent = '';
}

async function loadCashtempCustomers(type, selectedId = '')
{
    if (!type)
    {
        cashtempCustomer.innerHTML = '<option value="">Pilih jenis customer terlebih dahulu</option>';
        cashtempCustomer.disabled = true;

        return;
    }

    const response = await requestJson(urls.cashtempCustomers, {
        method: 'POST',
        data: {
            jenis_cust: type,
        },
    });

    cashtempCustomer.innerHTML = '<option value="">Pilih Customer</option>';

    response.data.forEach((customer) =>
    {
        const option = document.createElement('option');

        option.value = customer.id;
        option.textContent = customer.text;

        cashtempCustomer.append(option);
    });

    cashtempCustomer.disabled = false;

    if (selectedId !== '')
    {
        cashtempCustomer.value = String(selectedId);
    }
}

function setCashtempFormReadOnly(readOnly)
{
    cashtempEntryForm.querySelectorAll('input, select, textarea').forEach((field) =>
    {
        field.disabled = readOnly;
    });

    cashtempSaveButton.hidden = readOnly;
}

async function openCashtempForm(mode = 'create', id = null)
{
    resetCashtempForm();
    setCashtempFormReadOnly(false);

    document.querySelector('#cashtemp-dialog-title').textContent = mode === 'edit'
        ? 'Ubah Kas Sementara'
        : 'Create Kas Sementara';

    if (mode === 'edit' || mode === 'detail')
    {
        const data = await requestJson(urls.cashtempDetail, {
            method: 'POST',
            data: {
                id,
            },
        });

        if (mode === 'edit' && Number(data.status) === 1)
        {
            toast('Transaksi sudah selesai dilaporkan dan tidak dapat diubah.', 'warning');

            return;
        }

        document.querySelector('#cashtemp-id').value = data.id;
        document.querySelector('#cashtemp-date').value = data.tanggal;
        document.querySelector('#cashtemp-customer-type').value = data.jenis_cust;
        await loadCashtempCustomers(data.jenis_cust, data.customer);
        document.querySelector('#cashtemp-nominal').value = data.nominal;
        document.querySelector('#cashtemp-description').value = data.keterangan ?? '';

        if (mode === 'detail')
        {
            document.querySelector('#cashtemp-dialog-title').textContent = 'Detail Kas Sementara';
            setCashtempFormReadOnly(true);
        }
    }

    cashtempDialog.showModal();
}

async function saveCashtemp(event)
{
    event.preventDefault();

    if (!cashtempEntryForm.reportValidity())
    {
        return;
    }

    const payload = {
        id: document.querySelector('#cashtemp-id').value,
        kode_unit: cashflowUnitFilter?.value || null,
        tanggal: document.querySelector('#cashtemp-date').value,
        jenis_cust: cashtempCustomerType.value,
        customer: cashtempCustomer.value,
        nominal: document.querySelector('#cashtemp-nominal').value,
        keterangan: document.querySelector('#cashtemp-description').value,
    };

    if (payload.id === 'none')
    {
        try
        {
            const check = await requestJson(urls.cashtempCheck, {
                method: 'POST',
                data: {
                    jenis_cust: payload.jenis_cust,
                    customer: payload.customer,
                },
            });

            if (Number(check.jumlah_transaksi) > 0)
            {
                const confirmed = await confirmDialog({
                    title: 'Customer Memiliki Transaksi Tertunda',
                    message: check.jumlah_transaksi + ' transaksi belum selesai dilaporkan. Tetap lanjutkan?',
                    confirmText: 'Ya, Lanjutkan!',
                    cancelText: 'Batal',
                    danger: false,
                });

                if (!confirmed)
                {
                    return;
                }
            }
        }
        catch (error)
        {
            toast(error.message, 'error');

            return;
        }
    }

    cashtempSaveButton.disabled = true;
    cashtempSaveButton.textContent = 'Sedang menyimpan...';

    try
    {
        const result = await requestJson(urls.cashtempSubmit, {
            method: 'POST',
            data: payload,
        });

        showSaveSuccess(result, 'Kas Sementara');
        cashtempDialog.close();
        await loadCashtemp();
    }
    catch (error)
    {
        cashtempStatus.textContent = error.message;
        showSaveError(error, 'Kas Sementara');
    }
    finally
    {
        cashtempSaveButton.disabled = false;
        cashtempSaveButton.textContent = 'Simpan Transaksi';
    }
}

async function deleteCashtemp(id)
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
        const result = await requestJson(urls.cashtempDelete, {
            method: 'POST',
            data: {
                id,
            },
        });

        toast(result.message, 'success');
        await loadCashtemp();
    }
    catch (error)
    {
        toast(error.message, 'error');
    }
}

async function loadCashtempReportHistory(id)
{
    const response = await requestJson(urls.cashtempReportHistory, {
        method: 'POST',
        data: {
            id,
        },
    });

    const reports = Array.isArray(response.data) ? response.data : [];
    const historyBody = document.querySelector('#cashtemp-report-history-body');
    const historyTotal = document.querySelector('#cashtemp-report-history-total');
    const balanceInput = document.querySelector('#cashtemp-report-balance');
    const amountInput = document.querySelector('#cashtemp-report-amount');
    const recordIdInput = document.querySelector('#cashtemp-report-record-id');

    if (!historyBody || !historyTotal || !balanceInput || !amountInput || !recordIdInput)
    {
        throw new Error('Bagian riwayat pelaporan belum tersedia. Muat ulang halaman lalu coba kembali.');
    }

    historyTotal.textContent = 'Total laporan: Rp ' + formatAmount(response.nominal_report ?? 0);
    balanceInput.value = formatAmount(response.sisa ?? 0);

    if (!recordIdInput.value)
    {
        amountInput.value = response.sisa ?? 0;
    }

    if (!reports.length)
    {
        historyBody.innerHTML = '<tr><td colspan="6" class="empty-state">Belum ada riwayat pelaporan.</td></tr>';

        return;
    }

    historyBody.innerHTML = reports.map((report) => {
        return '<tr>'
            + '<td>' + escapeHtml(report.tanggal_format || '-') + '</td>'
            + '<td>' + escapeHtml(report.pelapor || '-') + '</td>'
            + '<td>' + escapeHtml(report.keterangan || '-') + '</td>'
            + '<td class="text-right">Rp ' + formatAmount(report.nominal ?? 0) + '</td>'
            + '<td>' + escapeHtml(report.diterima_oleh || '-') + '</td>'
            + '<td><div class="flex gap-1">'
            + '<button type="button" class="cashin-small-button" data-cashtemp-report-edit="' + Number(report.id) + '">Ubah</button>'
            + '<button type="button" class="cashin-small-button cashin-small-button-muted" data-cashtemp-report-delete="' + Number(report.id) + '">Hapus</button>'
            + '</div></td>'
            + '</tr>';
    }).join('');
}

function escapeHtml(value)
{
    return String(value ?? '').replace(/[&<>"']/g, (character) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;',
    })[character]);
}

function resetCashtempReportEntry()
{
    document.querySelector('#cashtemp-report-record-id').value = '';
    document.querySelector('#cashtemp-report-date-input').value = document.querySelector('#cashtemp-report-date-input').defaultValue;
    document.querySelector('#cashtemp-report-amount').value = '';
    document.querySelector('#cashtemp-report-reporter').value = document.querySelector('#cashtemp-report-customer').value;
    document.querySelector('#cashtemp-report-description').value = '';
    cashtempReportSaveButton.textContent = 'Terima Laporan';
}

async function openCashtempReport(id)
{
    const data = await requestJson(urls.cashtempDetail, {
        method: 'POST',
        data: {
            id,
        },
    });

    document.querySelector('#cashtemp-report-id').value = data.id;
    document.querySelector('#cashtemp-report-date').value = data.tanggal;
    document.querySelector('#cashtemp-report-customer').value = data.customer_plain;
    document.querySelector('#cashtemp-report-original').value = formatAmount(data.nominal);
    document.querySelector('#cashtemp-report-balance').value = formatAmount(data.sisa);
    cashtempReportStatus.textContent = '';
    resetCashtempReportEntry();
    await loadCashtempReportHistory(data.id);

    cashtempReportDialog.showModal();
}

async function saveCashtempReport(event)
{
    event.preventDefault();

    if (!cashtempReportForm.reportValidity())
    {
        return;
    }

    cashtempReportSaveButton.disabled = true;
    cashtempReportSaveButton.textContent = 'Sedang memproses...';

    const recordId = document.querySelector('#cashtemp-report-record-id').value;
    const endpoint = recordId ? urls.cashtempReportUpdate : urls.cashtempAccept;

    try
    {
        const result = await requestJson(endpoint, {
            method: 'POST',
            data: {
                id: recordId || document.querySelector('#cashtemp-report-id').value,
                tanggal_report: document.querySelector('#cashtemp-report-date-input').value,
                nominal_report: document.querySelector('#cashtemp-report-amount').value,
                pelapor: document.querySelector('#cashtemp-report-reporter').value,
                keterangan: document.querySelector('#cashtemp-report-description').value,
            },
        });

        toast(result.message, 'success');
        resetCashtempReportEntry();
        await loadCashtempReportHistory(document.querySelector('#cashtemp-report-id').value);
        await loadCashtemp();
    }
    catch (error)
    {
        cashtempReportStatus.textContent = error.message;
        toast(error.message, 'error');
    }
    finally
    {
        cashtempReportSaveButton.disabled = false;
        cashtempReportSaveButton.textContent = document.querySelector('#cashtemp-report-record-id').value
            ? 'Simpan Perubahan'
            : 'Terima Laporan';
    }
}

async function deleteCashtempReport(id)
{
    const confirmed = await confirmDialog({
        title: 'Hapus Riwayat Laporan?',
        message: 'Riwayat akan dihapus dari daftar aktif dan sisa bon akan dihitung ulang.',
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal',
        danger: true,
    });

    if (!confirmed)
    {
        return;
    }

    try
    {
        const result = await requestJson(urls.cashtempReportDelete, {
            method: 'POST',
            data: {
                id,
            },
        });

        toast(result.message, 'success');
        resetCashtempReportEntry();
        await loadCashtempReportHistory(document.querySelector('#cashtemp-report-id').value);
        await loadCashtemp();
    }
    catch (error)
    {
        toast(error.message, 'error');
    }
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
        kode_unit: cashflowUnitFilter?.value || null,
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

        showSaveSuccess(result, 'BKM');
        cashinDialog.close();
        await loadCashin();
    }
    catch (error)
    {
        cashinStatus.textContent = error.message;
        showSaveError(error, 'BKM');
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

$cashinForm.on('submit', (event) => {
    event.preventDefault();
    loadCashin();
});

$cashoutForm.on('submit', (event) => {
    event.preventDefault();
    loadCashout();
});

cashflowUnitFilter?.addEventListener('change', () => {
    loadCashin();
    loadCashout();
});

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


document.querySelector('#create-cashout')?.addEventListener('click', () =>
{
    openCashoutForm().catch((error) => toast(error.message, 'error'));
});

document.querySelectorAll('[data-cashout-close]').forEach((button) =>
{
    button.addEventListener('click', () =>
    {
        cashoutDialog.close();
    });
});

cashoutForm?.addEventListener('submit', saveCashout);

document.querySelectorAll('[data-cashout-amount]').forEach((input) =>
{
    input.addEventListener('input', calculateCashoutTotal);
});

document.querySelector('#cashout-add-customer')?.addEventListener('click', () =>
{
    cashoutAddCustomerRow.hidden = false;
    document.querySelector('#cashout-new-customer').focus();
});

document.querySelector('#cashout-cancel-customer')?.addEventListener('click', () =>
{
    cashoutAddCustomerRow.hidden = true;
    document.querySelector('#cashout-new-customer').value = '';
});

document.querySelector('#cashout-save-customer')?.addEventListener('click', async () =>
{
    const name = document.querySelector('#cashout-new-customer').value.trim();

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

        await loadCustomers(result.id, cashoutCustomer);
        cashoutAddCustomerRow.hidden = true;
        document.querySelector('#cashout-new-customer').value = '';
        toast(result.message, 'success');
    }
    catch (error)
    {
        toast(error.message, 'error');
    }
});

document.querySelector('#auto-sort-bkk')?.addEventListener('click', async () =>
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
        const result = await requestJson(urls.cashoutAutoSort, {
            method: 'POST',
            data: {
                kode_unit: cashflowUnitFilter?.value ?? '',
            },
        });

        toast(result.message, 'success');
        await loadCashout();
    }
    catch (error)
    {
        toast(error.message, 'error');
    }
});


$cashtempForm.on('submit', (event) =>
{
    event.preventDefault();
    loadCashtemp();
});

document.querySelector('#create-cashtemp')?.addEventListener('click', () =>
{
    openCashtempForm().catch((error) => toast(error.message, 'error'));
});

document.querySelectorAll('[data-cashtemp-close]').forEach((button) =>
{
    button.addEventListener('click', () =>
    {
        cashtempDialog.close();
    });
});

document.querySelectorAll('[data-cashtemp-report-close]').forEach((button) =>
{
    button.addEventListener('click', () =>
    {
        cashtempReportDialog.close();
    });
});

cashtempCustomerType?.addEventListener('change', () =>
{
    loadCashtempCustomers(cashtempCustomerType.value)
        .catch((error) => toast(error.message, 'error'));
});

cashtempEntryForm?.addEventListener('submit', saveCashtemp);
cashtempReportForm?.addEventListener('submit', saveCashtempReport);

cashtempReportHistoryBody?.addEventListener('click', (event) =>
{
    const editButton = event.target.closest('[data-cashtemp-report-edit]');
    const deleteButton = event.target.closest('[data-cashtemp-report-delete]');

    if (editButton)
    {
        const reportId = editButton.dataset.cashtempReportEdit;

        requestJson(urls.cashtempReportHistory, {
            method: 'POST',
            data: {
                id: document.querySelector('#cashtemp-report-id').value,
            },
        }).then((response) =>
        {
            const report = response.data.find((item) => String(item.id) === String(reportId));

            if (!report)
            {
                toast('Riwayat laporan tidak ditemukan.', 'warning');

                return;
            }

            document.querySelector('#cashtemp-report-record-id').value = report.id;
            document.querySelector('#cashtemp-report-date-input').value = report.tanggal;
            document.querySelector('#cashtemp-report-amount').value = report.nominal;
            document.querySelector('#cashtemp-report-reporter').value = report.pelapor;
            document.querySelector('#cashtemp-report-description').value = report.keterangan ?? '';
            cashtempReportSaveButton.textContent = 'Simpan Perubahan';
            document.querySelector('#cashtemp-report-date-input').focus();
        }).catch((error) => toast(error.message, 'error'));
    }
    else if (deleteButton)
    {
        deleteCashtempReport(deleteButton.dataset.cashtempReportDelete);
    }
});

cashflowUnitFilter?.addEventListener('change', () =>
{
    loadCashtemp();
});

cashtempBody?.addEventListener('contextmenu', (event) =>
{
    const row = event.target.closest('tr[data-cashtemp-id]');

    if (!row)
    {
        return;
    }

    event.preventDefault();

    cashtempBody.querySelectorAll('tr.is-selected').forEach((selectedRow) =>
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

cashtempBody?.addEventListener('click', (event) =>
{
    const button = event.target.closest('[data-cashtemp-action]');

    if (!button)
    {
        return;
    }

    const action = button.dataset.cashtempAction;
    const id = button.dataset.cashtempId;

    if (action === 'add')
    {
        openCashtempForm().catch((error) => toast(error.message, 'error'));
    }
    else if (action === 'edit')
    {
        if (!button.disabled)
        {
            openCashtempForm('edit', id).catch((error) => toast(error.message, 'error'));
        }
    }
    else if (action === 'detail')
    {
        openCashtempForm('detail', id).catch((error) => toast(error.message, 'error'));
    }
    else if (action === 'print')
    {
        window.open(urls.cashtempPrintBase + '/' + encodeURIComponent(button.dataset.cashtempToken) + '/print', '_blank', 'noopener');
    }
    else if (action === 'accept')
    {
        if (!button.disabled)
        {
            openCashtempReport(id).catch((error) => toast(error.message, 'error'));
        }
    }
    else if (action === 'delete')
    {
        if (!button.disabled)
        {
            deleteCashtemp(id);
        }
    }
    else if (action === 'reload')
    {
        loadCashtemp();
    }
});

cashoutBody?.addEventListener('contextmenu', (event) =>
{
    const row = event.target.closest('tr[data-cashout-id]');

    if (!row)
    {
        return;
    }

    event.preventDefault();

    cashoutBody.querySelectorAll('tr.is-selected').forEach((selectedRow) =>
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

cashoutBody?.addEventListener('click', (event) =>
{
    const button = event.target.closest('[data-cashout-action]');

    if (!button)
    {
        return;
    }

    const action = button.dataset.cashoutAction;
    const id = button.dataset.cashoutId;

    if (action === 'add')
    {
        openCashoutForm().catch((error) => toast(error.message, 'error'));
    }
    else if (action === 'edit')
    {
        if (!button.disabled)
        {
            openCashoutForm('edit', id).catch((error) => toast(error.message, 'error'));
        }
    }
    else if (action === 'detail')
    {
        openCashoutForm('detail', id).catch((error) => toast(error.message, 'error'));
    }
    else if (action === 'print')
    {
        window.open(urls.cashoutPrintBase + '/' + encodeURIComponent(button.dataset.cashoutToken) + '/print', '_blank', 'noopener');
    }
    else if (action === 'delete')
    {
        if (!button.disabled)
        {
            deleteCashout(id);
        }
    }
    else if (action === 'reload')
    {
        loadCashout();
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

