<x-layouts.app title="Dashboard" subtitle="Ringkasan akan ditambahkan pada tahap berikutnya.">
    <div class="card">
        <div class="card-body">
            <p class="text-sm text-slate-600">Selamat datang kembali,</p>
            <p class="mt-1 text-lg font-semibold text-slate-900">{{ auth()->user()->name }}</p>
            <p class="mt-3">
                <span class="badge badge-brand">{{ auth()->user()->role->name }}</span>
            </p>
        </div>
    </div>
</x-layouts.app>