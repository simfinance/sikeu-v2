<x-layouts.app

    title="Token Access"

    subtitle="Kelola kredensial API, keamanan integrasi, dan distribusi akses antar-sistem."

>

    {{-- Flash Messages --}}

    @if (session('success'))

        <div class="mb-5 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">

            {{ svg('heroicon-o-check-circle', 'size-5 shrink-0') }}

            <p>{{ session('success') }}</p>

        </div>

    @endif

    @if (session('warning'))

        <div class="mb-5 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">

            {{ svg('heroicon-o-exclamation-triangle', 'size-5 shrink-0') }}

            <p>{{ session('warning') }}</p>

        </div>

    @endif

    @if (session('error'))

        <div class="mb-5 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">

            {{ svg('heroicon-o-x-circle', 'size-5 shrink-0') }}

            <p>{{ session('error') }}</p>

        </div>

    @endif

    {{-- Ringkasan Statistik --}}

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <div class="card relative overflow-hidden p-5">

            <div class="absolute right-0 top-0 h-20 w-20 rounded-bl-full bg-sky-50"></div>

            <div class="relative flex items-start justify-between gap-3">

                <div>

                    <p class="text-sm font-medium text-slate-500">Total Client</p>

                    <p class="mt-2 text-3xl font-semibold tracking-tight text-slate-900" data-token-stat="total">

                        {{ number_format($totalClients) }}

                    </p>

                    <p class="mt-2 text-xs text-slate-500">Seluruh kredensial terdaftar</p>

                </div>

                <div class="rounded-xl border border-sky-100 bg-sky-50 p-3 text-sky-700">

                    {{ svg('heroicon-o-squares-2x2', 'size-5') }}

                </div>

            </div>

        </div>

        <div class="card relative overflow-hidden p-5">

            <div class="absolute right-0 top-0 h-20 w-20 rounded-bl-full bg-emerald-50"></div>

            <div class="relative flex items-start justify-between gap-3">

                <div>

                    <p class="text-sm font-medium text-slate-500">Client Aktif</p>

                    <p class="mt-2 text-3xl font-semibold tracking-tight text-slate-900" data-token-stat="active">

                        {{ number_format($activeCount) }}

                    </p>

                    <p class="mt-2 text-xs text-slate-500">Siap digunakan untuk integrasi</p>

                </div>

                <div class="rounded-xl border border-emerald-100 bg-emerald-50 p-3 text-emerald-700">

                    {{ svg('heroicon-o-shield-check', 'size-5') }}

                </div>

            </div>

        </div>

        <div class="card relative overflow-hidden p-5">

            <div class="absolute right-0 top-0 h-20 w-20 rounded-bl-full bg-slate-100"></div>

            <div class="relative flex items-start justify-between gap-3">

                <div>

                    <p class="text-sm font-medium text-slate-500">Client Nonaktif</p>

                    <p class="mt-2 text-3xl font-semibold tracking-tight text-slate-900" data-token-stat="inactive">

                        {{ number_format($inactiveCount) }}

                    </p>

                    <p class="mt-2 text-xs text-slate-500">Akses dinonaktifkan manual</p>

                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-100 p-3 text-slate-600">

                    {{ svg('heroicon-o-shield-exclamation', 'size-5') }}

                </div>

            </div>

        </div>

        <div class="card relative overflow-hidden p-5">

            <div class="absolute right-0 top-0 h-20 w-20 rounded-bl-full bg-amber-50"></div>

            <div class="relative flex items-start justify-between gap-3">

                <div>

                    <p class="text-sm font-medium text-slate-500">Email Bermasalah</p>

                    <p class="mt-2 text-3xl font-semibold tracking-tight text-slate-900" data-token-stat="failed">

                        {{ number_format($failedCount) }}

                    </p>

                    <p class="mt-2 text-xs text-slate-500">Perlu pemeriksaan pengiriman</p>

                </div>

                <div class="rounded-xl border border-amber-100 bg-amber-50 p-3 text-amber-700">

                    {{ svg('heroicon-o-envelope', 'size-5') }}

                </div>

            </div>

        </div>

    </div>

    {{-- Form Tambah Client --}}

    <div id="form-token" class="card mb-6 scroll-mt-6">

        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4">

            <div class="rounded-lg bg-slate-900 p-2 text-white">

                {{ svg('heroicon-o-key', 'size-5') }}

            </div>

            <div>

                <h2 class="font-semibold text-slate-900">Registrasi Client Baru</h2>

                <p class="mt-1 text-sm text-slate-500">

                    Buat kredensial integrasi dan kirimkan otomatis kepada administrator sistem penerima.

                </p>

            </div>

        </div>

        <form action="{{ route('tokens.store') }}" method="POST" class="p-5"  data-loading-form>

            @csrf

            <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">

                <div>

                    <label for="name" class="mb-2 block text-sm font-medium text-slate-700">

                        Nama Client <span class="text-red-500">*</span>

                    </label>

                    <input

                        type="text"

                        id="name"

                        name="name"

                        value="{{ old('name') }}"

                        maxlength="100"

                        required

                        autocomplete="off"

                        placeholder="Contoh: Integrasi Sistem ERP"

                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100"

                        @error('name') aria-invalid="true" aria-describedby="name-error" @enderror

                    >

                    @error('name')

                        <p id="name-error" class="mt-1.5 text-sm text-red-600">{{ $message }}</p>

                    @enderror

                    <p class="mt-1.5 text-xs text-slate-500">

                        Nama sistem eksternal yang akan terhubung ke API.

                    </p>

                </div>

                <div>

                    <label for="admin_email" class="mb-2 block text-sm font-medium text-slate-700">

                        Email Administrator <span class="text-red-500">*</span>

                    </label>

                    <input

                        type="email"

                        id="admin_email"

                        name="admin_email"

                        value="{{ old('admin_email') }}"

                        maxlength="254"

                        required

                        autocomplete="email"

                        placeholder="admin@perusahaan.com"

                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100"

                        @error('admin_email') aria-invalid="true" aria-describedby="admin-email-error" @enderror

                    >

                    @error('admin_email')

                        <p id="admin-email-error" class="mt-1.5 text-sm text-red-600">{{ $message }}</p>

                    @enderror

                    <p class="mt-1.5 text-xs text-slate-500">

                        Penerima client ID, client key, dan petunjuk keamanan.

                    </p>

                </div>

            </div>

            <div class="mt-5 flex items-start gap-3 rounded-lg border border-sky-100 bg-sky-50/70 p-4">

                <div class="mt-0.5 text-sky-700">

                    {{ svg('heroicon-o-information-circle', 'size-5') }}

                </div>

                <div class="text-sm">

                    <p class="font-medium text-slate-800">Kredensial dibuat otomatis</p>

                    <p class="mt-1 leading-6 text-slate-600">

                        Client langsung aktif. Sistem membuat client ID dan client key,

                        menyimpan key dalam bentuk terenkripsi, lalu mengirimkan kredensial melalui email.

                    </p>

                </div>

            </div>

            <div class="mt-5 flex justify-end">

                <button type="submit" class="btn btn-primary">

                    {{ svg('heroicon-o-paper-airplane', 'size-4') }}

                    Buat Client & Kirim Email

                </button>

            </div>

        </form>

    </div>

    {{-- Daftar Client --}}

    <div class="card">

        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">

            <div class="flex items-start gap-3">

                <div class="rounded-lg border border-slate-200 bg-slate-50 p-2 text-slate-700">

                    {{ svg('heroicon-o-server-stack', 'size-5') }}

                </div>

                <div>

                    <h2 class="font-semibold text-slate-900">Daftar API Client</h2>

                    <p class="mt-1 text-sm text-slate-500">

                        Identitas, status akses, dan distribusi kredensial.

                    </p>

                </div>

            </div>

            <span class="badge badge-gray" data-token-stat="list-total">
                {{ number_format($totalClients) }} client terdaftar

            </span>

        </div>

        <div class="table-wrap">

            <table class="data-table">

                <thead>

                    <tr>

                        <th>Client</th>

                        <th>Administrator</th>

                        <th>Status Akses</th>

                        <th>Status Email</th>

                        <th>Aktivitas</th>

                        <th class="text-center">Aksi</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($clients as $client)

                        <tr>

                            <td>

                                <div class="flex min-w-0 items-start gap-3">

                                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-sky-100 bg-sky-50 text-sky-700">

                                        {{ svg('heroicon-o-cube-transparent', 'size-5') }}

                                    </div>

                                    <div class="min-w-0">

                                        <p class="font-semibold text-slate-800">

                                            {{ $client->name }}

                                        </p>

                                        <p class="mt-1 text-xs text-slate-500">Client ID</p>

                                        <code class="mt-0.5 block break-all font-mono text-xs text-slate-600">

                                            {{ $client->client_id }}

                                        </code>

                                        <p class="mt-1.5 text-xs text-slate-400">

                                            Dibuat {{ $client->created_at?->format('d M Y, H:i') ?? '—' }}

                                        </p>

                                    </div>

                                </div>

                            </td>

                            <td>

                                <span class="break-all text-sm text-slate-700">

                                    {{ $client->admin_email }}

                                </span>

                            </td>

                            <td>

                                <div class="flex flex-col items-start gap-2">

                                    @if ($client->is_active)

                                        <span class="badge badge-brand">

                                            {{ svg('heroicon-o-check-circle', 'size-3') }}

                                            Aktif

                                        </span>

                                    @else

                                        <span class="badge badge-gray">

                                            {{ svg('heroicon-o-no-symbol', 'size-3') }}

                                            Nonaktif

                                        </span>

                                    @endif

                                    <form

                                        action="{{ route('tokens.toggle', $client) }}"

                                        method="POST"

                                        onsubmit="return confirm('Yakin ingin mengubah status client ini?')"

                                    >

                                        @csrf

                                        @method('PATCH')

                                        <button

                                            type="submit"

                                            class="text-xs font-medium {{ $client->is_active ? 'text-red-600 hover:text-red-800' : 'text-emerald-700 hover:text-emerald-900' }}"

                                        >

                                            {{ $client->is_active ? 'Nonaktifkan client' : 'Aktifkan client' }}

                                        </button>

                                    </form>

                                </div>

                            </td>

                            <td>

                                @if ($client->email_status === 'sent')

                                    <span class="badge badge-brand">

                                        {{ svg('heroicon-o-check-circle', 'size-3') }}

                                        Terkirim

                                    </span>

                                    <p class="mt-1.5 text-xs text-slate-500">

                                        {{ $client->email_sent_at?->format('d M Y, H:i') ?? 'Waktu tidak tersedia' }}

                                    </p>

                                @elseif ($client->email_status === 'failed')

                                    <span class="badge badge-red">

                                        {{ svg('heroicon-o-exclamation-circle', 'size-3') }}

                                        Gagal

                                    </span>

                                    <p class="mt-1.5 text-xs text-slate-500">

                                        Pengiriman email perlu diperiksa.

                                    </p>

                                @else

                                    <span class="badge badge-amber">

                                        {{ svg('heroicon-o-clock', 'size-3') }}

                                        Menunggu

                                    </span>

                                    <p class="mt-1.5 text-xs text-slate-500">

                                        Belum ada konfirmasi pengiriman.

                                    </p>

                                @endif

                            </td>

                            <td>

                                <p class="text-sm text-slate-700">

                                    {{ $client->last_used_at?->format('d M Y, H:i') ?? 'Belum digunakan' }}

                                </p>

                                <p class="mt-1 text-xs text-slate-400">

                                    {{ $client->last_used_at ? 'Terakhir digunakan' : 'Menunggu request API' }}

                                </p>

                            </td>

                            <td>

                                <div class="flex flex-wrap items-center justify-center gap-1.5">

                                    <form

                                        action="{{ route('tokens.resend', $client) }}"

                                        method="POST"

                                        onsubmit="return confirm('Kirim ulang kredensial ke alamat email administrator client ini?')"

                                    >

                                        @csrf

                                        <button

                                            type="submit"

                                            class="btn btn-secondary btn-sm"

                                            @disabled(! $client->is_active)

                                            title="{{ $client->is_active ? 'Kirim ulang kredensial melalui email' : 'Aktifkan client sebelum mengirim kredensial' }}"

                                        >

                                            {{ svg('heroicon-o-paper-airplane', 'size-3.5') }}

                                            Kirim Ulang

                                        </button>

                                    </form>

                                    <form

                                        action="{{ route('tokens.destroy', $client) }}"

                                        method="POST"

                                        data-loading-form

                                        data-confirm="Yakin ingin menghapus token {{ $client->name }}? Token ini tidak dapat digunakan lagi setelah dihapus."

                                    >

                                        @csrf

                                        @method('DELETE')

                                        <button

                                            type="button"

                                            class="btn btn-danger btn-sm"

                                            data-token-delete

                                            data-url="{{ route('tokens.destroy', $client) }}"

                                            data-name="{{ $client->name }}"

                                        >

                                        {{ svg('heroicon-o-trash', 'size-3.5') }}

                                            Hapus

                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="6" class="empty-state">

                                Belum ada API client. Klik <strong>Tambah Client</strong>

                                untuk membuat kredensial integrasi pertama.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        @if ($clients->hasPages())

            <div class="border-t border-slate-100 px-5 py-4">

                {{ $clients->links() }}

            </div>

        @endif

        <div class="border-t border-slate-100 bg-slate-50/70 px-5 py-3">

            <div class="flex items-start gap-2 text-xs leading-5 text-slate-500">

                {{ svg('heroicon-o-shield-check', 'size-4 shrink-0 text-slate-400') }}

                <p>

                    Client key disimpan terenkripsi dan tidak ditampilkan pada tabel.

                    Autentikasi API wajib memeriksa status client sebelum menerima request.

                </p>

            </div>

        </div>

    </div>

    @push('scripts')

        @vite('resources/js/pages/tokens-index.js')

    @endpush

</x-layouts.app>
