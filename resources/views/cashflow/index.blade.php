<x-layouts.app title="Cashflow" :subtitle="$subtitle">
    @push('styles')
        @vite('resources/css/pages/cashflow.css')
    @endpush

    @push('scripts')
        @vite('resources/js/pages/cashflow-index.js')
    @endpush

    <div class="cashflow-grid cashflow-grid-top">
        <section class="card cashflow-panel" aria-labelledby="cashin-title">
            <div class="card-header cashin-header">
                <div class="cashin-heading">
                    <h2 id="cashin-title" class="card-title">Transaksi Masuk</h2>
                    <span class="badge badge-green">BKM</span>
                </div>

                <div class="cashin-toolbar">
                    <label class="cashin-filter">
                        <span>Date From</span>
                        <input id="start-cashin" type="date" value="{{ now()->startOfMonth()->format('Y-m-d') }}">
                    </label>

                    <label class="cashin-filter">
                        <span>To</span>
                        <input id="end-cashin" type="date" value="{{ now()->format('Y-m-d') }}">
                    </label>

                    <button type="button" class="cashin-button cashin-button-search" id="search-cashin" aria-label="Cari BKM">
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
                </div>
            </div>

            <div class="cashin-table-meta">
                <span id="cashin-result-count">Memuat data BKM...</span>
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
                        <tr>
                            <td colspan="9" class="empty-state">Memuat data BKM...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card cashflow-panel" aria-labelledby="cashout-title">
            <div class="card-header">
                <h2 id="cashout-title" class="card-title">Transaksi Keluar</h2>
                <span class="badge badge-amber">BKK</span>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>No. Invoice</th>
                            <th>Tanggal</th>
                            <th>Customer</th>
                            <th class="text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="4" class="empty-state">Belum ada data untuk ditampilkan.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="cashflow-grid cashflow-grid-bottom">
        <section class="card cashflow-panel" aria-labelledby="cashtemp-title">
            <div class="card-header">
                <h2 id="cashtemp-title" class="card-title">Transaksi Kas Sementara</h2>
                <span class="badge badge-brand">KBS</span>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode Trx</th>
                            <th>Tanggal</th>
                            <th>Customer</th>
                            <th>Keterangan</th>
                            <th class="text-right">Nominal</th>
                            <th class="text-right">Sisa Bon</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="6" class="empty-state">Belum ada data untuk ditampilkan.</td>
                        </tr>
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
