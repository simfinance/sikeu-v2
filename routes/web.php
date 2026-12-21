<?php

use App\Http\Controllers\CashflowController;
use App\Http\Controllers\SaktiDisbursementQueueController;
use App\Http\Controllers\TokenController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Pengaturan\LogAuthController;
use App\Http\Controllers\Pengaturan\LogActivityController;
use App\Http\Controllers\Pengaturan\LogErrorController;
use App\Http\Controllers\Pengaturan\MenuController;
use App\Http\Controllers\Pengaturan\RoleController;
use App\Http\Controllers\Pengaturan\UserController;
use App\Http\Middleware\EnsureMenuAccess;
use App\Http\Middleware\EnsureUserIsActive;
use App\Support\DynamicRoutes;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Route sistem (statis)
|--------------------------------------------------------------------------
| login, logout, dan dashboard sengaja tidak dinamis: jika data menu salah,
| semua user (termasuk super admin) tidak boleh terkunci dari aplikasi.
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::middleware(['auth', EnsureUserIsActive::class, EnsureMenuAccess::class])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::view('/', 'dashboard')->name('dashboard');

    /*
    |----------------------------------------------------------------------
    | Route backend (manual)
    |----------------------------------------------------------------------
    | POST/PUT/PATCH/DELETE, AJAX (jQuery), export, upload, dan sejenisnya
    | ditulis di sini, BUKAN di tabel menus.
    |
    | ATURAN:
    | 1. Nama route WAJIB berawalan prefix menu pemiliknya. Menu 'menus.index'
    |    memiliki 'menus.*', sehingga 'menus.store' dan 'menus.toggle' otomatis
    |    dijaga EnsureMenuAccess. Route tanpa nama ditolak (403) untuk non-super-admin.
    | 2. Tulis di atas DynamicRoutes::register() agar segmen tetap seperti
    |    'pengaturan/menu/xxx' tidak tertelan route show 'pengaturan/menu/{menu}'.
    | 3. Daftar yang dicari, difilter, atau dipaginasi tanpa mengubah URL memakai
    |    route GET '{modul}.data' yang mengembalikan JSON (lihat users.data).
    */

    // Management Menu (menu 'menus.index', uri pengaturan/menu)
    Route::resource('pengaturan/menu', MenuController::class)
        ->only(['store', 'update', 'destroy'])
        ->names('menus');
    Route::patch('pengaturan/menu/{menu}/toggle', [MenuController::class, 'toggle'])->name('menus.toggle');

    // Management Role (menu 'roles.index', uri pengaturan/role)
    Route::resource('pengaturan/role', RoleController::class)
        ->only(['store', 'update', 'destroy'])
        ->names('roles');

    // Management User (menu 'users.index', uri pengaturan/user)
    Route::get('pengaturan/user/data', [UserController::class, 'data'])->name('users.data');
    Route::get('pengaturan/user/pegawai', [UserController::class, 'employeeOptions'])->name('users.pegawai');
    Route::resource('pengaturan/user', UserController::class)
        ->only(['store', 'update', 'destroy'])
        ->names('users');
    Route::patch('pengaturan/user/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');

    // Log Error (menu 'log-error.index', uri pengaturan/log-error). Halaman detail ('log-error.show') terdaftar otomatis.
    Route::get('pengaturan/log-error/data', [LogErrorController::class, 'data'])->name('log-error.data');
    Route::patch('pengaturan/log-error/{log_error}/status', [LogErrorController::class, 'status'])->name('log-error.status');

    // Log Aktivitas (menu 'log-activity.index', uri pengaturan/log-aktivitas). Halaman detail ('log-activity.show') terdaftar otomatis.
    Route::get('pengaturan/log-aktivitas/data', [LogActivityController::class, 'data'])->name('log-activity.data');

    // Log Auth (menu 'log-auth.index', uri pengaturan/log-auth). Halaman detail ('log-auth.show') terdaftar otomatis.
    Route::get('pengaturan/log-auth/data', [LogAuthController::class, 'data'])->name('log-auth.data');

    // Profil pengguna (route sistem: berlaku untuk semua user yang login, tidak terikat menu).
    // Namanya berawalan 'profile.', yang tidak dimiliki menu mana pun, sehingga lolos EnsureMenuAccess.
    Route::get('profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('profil/password', [ProfileController::class, 'password'])->middleware('throttle:6,1')->name('profile.password');
    Route::delete('profil/sesi', [ProfileController::class, 'endSessions'])->name('profile.sessions.destroy');

    // Antrean persetujuan pencairan dari SAKTI
    Route::get('cashflow/pengajuan-sakti', [SaktiDisbursementQueueController::class, 'index'])->name('cashflow.sakti.index');
    Route::get('cashflow/pengajuan-sakti/data', [SaktiDisbursementQueueController::class, 'data'])->name('cashflow.sakti.data');
    Route::post('cashflow/pengajuan-sakti/process', [SaktiDisbursementQueueController::class, 'process'])->name('cashflow.sakti.process');

    // Transaksi Masuk (BKM)
    Route::post('cashflow/data', [CashflowController::class, 'cashinData'])->name('cashflow.data');
    Route::post('cashflow/bkk/data', [CashflowController::class, 'cashoutData'])->name('cashflow.bkk.data');
    Route::post('cashflow/bkk/submit', [CashflowController::class, 'cashoutSubmit'])->name('cashflow.bkk.submit');
    Route::post('cashflow/bkk/detail', [CashflowController::class, 'cashoutDetail'])->name('cashflow.bkk.detail');
    Route::post('cashflow/bkk/delete', [CashflowController::class, 'cashoutDelete'])->name('cashflow.bkk.delete');
    Route::post('cashflow/bkk/auto-sort', [CashflowController::class, 'autoSortBkk'])->name('cashflow.bkk.auto-sort');
    Route::get('cashflow/bkk/{token}/print', [CashflowController::class, 'cashoutPrint'])->name('cashflow.bkk.print');
    Route::post('cashflow/kas-sementara/data', [CashflowController::class, 'cashtempData'])->name('cashflow.cashtemp.data');
    Route::post('cashflow/kas-sementara/customers', [CashflowController::class, 'cashtempCustomerData'])->name('cashflow.cashtemp.customers');
    Route::post('cashflow/kas-sementara/check', [CashflowController::class, 'cashtempCheck'])->name('cashflow.cashtemp.check');
    Route::post('cashflow/kas-sementara/submit', [CashflowController::class, 'cashtempSubmit'])->name('cashflow.cashtemp.submit');
    Route::post('cashflow/kas-sementara/detail', [CashflowController::class, 'cashtempDetail'])->name('cashflow.cashtemp.detail');
    Route::post('cashflow/kas-sementara/delete', [CashflowController::class, 'cashtempDelete'])->name('cashflow.cashtemp.delete');
    Route::post('cashflow/kas-sementara/report-history', [CashflowController::class, 'cashtempReportHistory'])->name('cashflow.cashtemp.report-history');
    Route::post('cashflow/kas-sementara/accept', [CashflowController::class, 'cashtempAccept'])->name('cashflow.cashtemp.accept');
    Route::post('cashflow/kas-sementara/report-update', [CashflowController::class, 'cashtempReportUpdate'])->name('cashflow.cashtemp.report-update');
    Route::post('cashflow/kas-sementara/report-delete', [CashflowController::class, 'cashtempReportDelete'])->name('cashflow.cashtemp.report-delete');
    Route::get('cashflow/kas-sementara/{token}/print', [CashflowController::class, 'cashtempPrint'])->name('cashflow.cashtemp.print');
    Route::post('cashflow/customer/data', [CashflowController::class, 'customerData'])->name('cashflow.customer.data');
    Route::post('cashflow/customer', [CashflowController::class, 'customerSubmit'])->name('cashflow.customer.store');
    Route::post('cashflow/submit', [CashflowController::class, 'cashinSubmit'])->name('cashflow.submit');
    Route::post('cashflow/detail', [CashflowController::class, 'cashinDetail'])->name('cashflow.detail');
    Route::post('cashflow/delete', [CashflowController::class, 'cashinDelete'])->name('cashflow.delete');
    Route::post('cashflow/auto-sort-bkm', [CashflowController::class, 'autoSortBkm'])->name('cashflow.auto-sort-bkm');
    Route::get('cashflow/{token}/print', [CashflowController::class, 'cashinPrint'])->name('cashflow.print');

    // Management Token
    Route::resource('pengaturan/token-access', TokenController::class)->only(['store'])->names('tokens');
    Route::post('pengaturan/token-access/{token}/resend', [TokenController::class, 'resend'])->name('tokens.resend');
    Route::patch('pengaturan/token-access/{token}/toggle', [TokenController::class, 'toggle'])->name('tokens.toggle');
    Route::delete('pengaturan/token-access/{token}', [TokenController::class, 'destroy'])->name('tokens.destroy');

    /*
    |----------------------------------------------------------------------
    | Route halaman (dinamis dari tabel menus, hanya GET)
    |----------------------------------------------------------------------
    | Jangan menambah route halaman manual di sini. Buat controller,
    | lalu daftarkan sebagai baris di tabel menus (uri + controller).
    | Method yang didaftarkan: index, create, show, edit (jika ada di controller).
    */
    DynamicRoutes::register();
});

/*
|--------------------------------------------------------------------------
| Fallback 404
|--------------------------------------------------------------------------
| Tanpa route ini, URL yang tidak dikenal tidak melewati middleware 'web'
| (tidak ada session), sehingga halaman 404 tidak tahu siapa user-nya dan
| tidak bisa menyarankan menu. Letaknya di luar group auth agar tamu yang
| salah alamat tetap melihat 404, bukan diarahkan ke login.
*/
Route::fallback(fn () => abort(404));