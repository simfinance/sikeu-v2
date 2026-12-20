<x-layouts.app title="Cashflow" :subtitle="$subtitle">
    @push('styles')
        @vite('resources/css/pages/cashflow.css')
    @endpush

    @push('scripts')
        @vite('resources/js/pages/cashflow-index.js')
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
        data-cashtemp-print-base="{{ url('/cashflow/kas-sementara') }}"
        hidden
    ></div>

    @if ($isSuperAdmin)
        <div class="cashflow-unit-filter">
            <label class="cashin-filter" for="cashflow-kode-unit">
                <span>Filter Kode Unit</span>
                <select id="cashflow-kode-unit" class="cashin-select">
                    <option value="">Semua Unit</option>
                    @foreach ($unitOptions as $unit)
                        <option value="{{ $unit }}" @selected($selectedUnit === (string) $unit)>{{ $unit }}</option>
                    @endforeach
                </select>
            </label>
        </div>
    @endif

    <div class="cashflow-grid cashflow-grid-top">
        <section class="card cashflow-panel" aria-labelledby="cashin-title">
            <div class="card-header cashin-header">
                <div class="cashin-heading">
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
                        <span>Date From</span>
                        <input id="start-cashin" name="start" type="date" value="{{ $start }}">
                    </label>

                    <label class="cashin-filter">
                        <span>To</span>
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
                <span id="cashin-result-count">{{ count($cashinRows) }} data BKM</span>
                <span id="cashin-loading" hidden>Memuat...</span>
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

        <section class="card cashflow-panel" aria-labelledby="cashout-title">
            <div class="card-header cashin-header">
                <div class="cashin-heading">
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
                        <span>Date From</span>
                        <input id="start-cashout" name="start" type="date" value="{{ $start }}">
                    </label>

                    <label class="cashin-filter">
                        <span>To</span>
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
                <span id="cashout-result-count">{{ count($cashoutRows) }} data BKK</span>
                <span id="cashout-loading" hidden>Memuat...</span>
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


    <dialog class="cashin-dialog" id="cashin-dialog" aria-labelledby="cashin-dialog-title">
        <form id="cashin-form" class="cashin-form">
            <div class="cashin-dialog-header">
                <div>
                    <h2 id="cashin-dialog-title">Create BKM</h2>
                    <p>Lengkapi data penerimaan dan rincian transaksi.</p>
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

                    <label class="cashin-form-field">
                        <span>Nominal</span>
                        <input type="text" id="cashin-total" value="0" readonly>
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
                            
                                    <tr>
                                        <td><input type="text" data-cashin-field="no_bukti_1" autocomplete="off"></td>
                                        <td><input type="text" data-cashin-field="akun_1" autocomplete="off"></td>
                                        <td><input type="text" data-cashin-field="deskripsi_1" autocomplete="off"></td>
                                        <td><input type="number" min="0" step="1" value="0" data-cashin-field="nominal_1" data-cashin-amount></td>
                                    </tr>
                                
                                    <tr>
                                        <td><input type="text" data-cashin-field="no_bukti_2" autocomplete="off"></td>
                                        <td><input type="text" data-cashin-field="akun_2" autocomplete="off"></td>
                                        <td><input type="text" data-cashin-field="deskripsi_2" autocomplete="off"></td>
                                        <td><input type="number" min="0" step="1" value="0" data-cashin-field="nominal_2" data-cashin-amount></td>
                                    </tr>
                                
                                    <tr>
                                        <td><input type="text" data-cashin-field="no_bukti_3" autocomplete="off"></td>
                                        <td><input type="text" data-cashin-field="akun_3" autocomplete="off"></td>
                                        <td><input type="text" data-cashin-field="deskripsi_3" autocomplete="off"></td>
                                        <td><input type="number" min="0" step="1" value="0" data-cashin-field="nominal_3" data-cashin-amount></td>
                                    </tr>
                                
                                    <tr>
                                        <td><input type="text" data-cashin-field="no_bukti_4" autocomplete="off"></td>
                                        <td><input type="text" data-cashin-field="akun_4" autocomplete="off"></td>
                                        <td><input type="text" data-cashin-field="deskripsi_4" autocomplete="off"></td>
                                        <td><input type="number" min="0" step="1" value="0" data-cashin-field="nominal_4" data-cashin-amount></td>
                                    </tr>
                                
                                    <tr>
                                        <td><input type="text" data-cashin-field="no_bukti_5" autocomplete="off"></td>
                                        <td><input type="text" data-cashin-field="akun_5" autocomplete="off"></td>
                                        <td><input type="text" data-cashin-field="deskripsi_5" autocomplete="off"></td>
                                        <td><input type="number" min="0" step="1" value="0" data-cashin-field="nominal_5" data-cashin-amount></td>
                                    </tr>
                                
                                    <tr>
                                        <td><input type="text" data-cashin-field="no_bukti_6" autocomplete="off"></td>
                                        <td><input type="text" data-cashin-field="akun_6" autocomplete="off"></td>
                                        <td><input type="text" data-cashin-field="deskripsi_6" autocomplete="off"></td>
                                        <td><input type="number" min="0" step="1" value="0" data-cashin-field="nominal_6" data-cashin-amount></td>
                                    </tr>
                                
                            <tr>
                                <td colspan="3" class="cashin-total-label">Total</td>
                                <td><input type="text" id="cashin-total-footer" value="0" readonly></td>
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


    <dialog class="cashin-dialog" id="cashout-dialog" aria-labelledby="cashout-dialog-title">
        <form id="cashout-form" class="cashin-form">
            <div class="cashin-dialog-header">
                <div>
                    <h2 id="cashout-dialog-title">Create BKK</h2>
                    <p>Lengkapi data pengeluaran dan rincian transaksi.</p>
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

                    <label class="cashin-form-field">
                        <span>Nominal</span>
                        <input type="text" id="cashout-total" value="0" readonly>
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
                                        <input type="number" min="0" step="1" value="0" data-cashout-field="nominal_{{ $number }}" data-cashout-amount>
                                    </td>
                                </tr>
                            @endfor
                            <tr>
                                <td colspan="2" class="cashin-total-label">Total</td>
                                <td><input type="text" id="cashout-total-footer" value="0" readonly></td>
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


    <dialog class="cashin-dialog" id="cashtemp-dialog" aria-labelledby="cashtemp-dialog-title">
        <form id="cashtemp-form" class="cashin-form">
            <div class="cashin-dialog-header">
                <div>
                    <h2 id="cashtemp-dialog-title">Create Kas Sementara</h2>
                    <p>Lengkapi informasi penerima dan kebutuhan kas sementara.</p>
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

                    <label class="cashin-form-field">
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

    <dialog class="cashin-dialog" id="cashtemp-report-dialog" aria-labelledby="cashtemp-report-title">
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
                <input type="hidden" id="cashtemp-report-nominal">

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

                    <label class="cashin-form-field">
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

    <div class="cashflow-grid cashflow-grid-bottom">
        <section class="card cashflow-panel" aria-labelledby="cashtemp-title">
            <div class="card-header cashin-header">
                <div class="cashin-heading">
                    <h2 id="cashtemp-title" class="card-title">Transaksi Kas Sementara</h2>
                    <span class="badge badge-brand">KBS</span>
                </div>

                <form
                    id="cashtemp-filter-form"
                    class="cashin-toolbar"
                    role="search"
                >
                    <label class="cashin-filter">
                        <span>Date From</span>
                        <input id="start-cashtemp" type="date" value="{{ $start }}">
                    </label>

                    <label class="cashin-filter">
                        <span>To</span>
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
                <span id="cashtemp-result-count">{{ count($cashtempRows) }} data Kas Sementara</span>
                <span id="cashtemp-loading" hidden>Memuat...</span>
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

        <section class="card cashflow-panel cashflow-request-panel" aria-label="Pengajuan anggaran">
            <div class="cashflow-tabs" role="tablist" aria-label="Daftar pengajuan">
                <button
                    type="button"
                    id="cashflow-tab-request"
                    class="cashflow-tab is-active"
                    role="tab"
                    aria-selected="true"
                    aria-controls="cashflow-panel-request"
                    data-cashflow-tab="request"
                >
                    Pencairan Anggaran
                </button>

                <button
                    type="button"
                    id="cashflow-tab-report"
                    class="cashflow-tab"
                    role="tab"
                    aria-selected="false"
                    aria-controls="cashflow-panel-report"
                    tabindex="-1"
                    data-cashflow-tab="report"
                >
                    Laporan KBS RAB
                </button>
            </div>

            <div
                id="cashflow-panel-request"
                class="cashflow-tab-panel"
                role="tabpanel"
                aria-labelledby="cashflow-tab-request"
                data-cashflow-panel="request"
            >
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Kode Trx</th>
                                <th>Pemohon</th>
                                <th class="text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="3" class="empty-state">Belum ada data untuk ditampilkan.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div
                id="cashflow-panel-report"
                class="cashflow-tab-panel"
                role="tabpanel"
                aria-labelledby="cashflow-tab-report"
                data-cashflow-panel="report"
                hidden
            >
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Kode KBS</th>
                                <th>Pelapor</th>
                                <th class="text-right">Nominal KBS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="3" class="empty-state">Belum ada data untuk ditampilkan.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</x-layouts.app>
