<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Services\SessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Profil user yang sedang login. Route sistem (statis) di routes/web.php, tidak terikat menu,
 * sehingga semua user dapat mengakses akunnya sendiri apa pun rolenya.
 */
class ProfileController extends Controller
{
    public function __construct(private readonly SessionService $sessions)
    {
    }

    public function edit(Request $request): View
    {
        $user = $request->user()->loadMissing('role');

        return view('profile.edit', [
            'user'            => $user,
            'canListSessions' => $this->sessions->supported(),
            'sessions'        => $this->sessions->activeFor($user, $request->session()->getId()),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->update($request->validated());

        return redirect()
            ->route('profile.edit')
            ->with($user->wasChanged() ? 'success' : 'status', $user->wasChanged() ? 'Profil berhasil diperbarui.' : 'Tidak ada perubahan untuk disimpan.');
    }

    public function password(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        // Password di-hash oleh cast 'hashed'. Token "Ingat saya" diputar agar cookie lama tidak berlaku lagi.
        $user->forceFill([
            'password'       => $request->validated('password'),
            'remember_token' => Str::random(60),
        ])->save();

        // ID sesi diganti dan yang lama dihapus (mencegah pemakaian ulang ID lama), lalu sesi lain diakhiri
        $request->session()->regenerate(true);
        $ended = $this->sessions->endOthers($user, $request->session()->getId());

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Password berhasil diubah.'.($ended > 0 ? " {$ended} sesi di perangkat lain diakhiri." : ''));
    }

    /** Akhiri semua sesi di perangkat lain (AJAX). Sesi yang sedang dipakai tetap aktif. */
    public function endSessions(Request $request): JsonResponse
    {
        if (! $this->sessions->supported()) {
            return response()->json([
                'message' => 'Pengelolaan sesi hanya tersedia untuk SESSION_DRIVER=database.',
            ], 422);
        }

        $count = $this->sessions->endOthers($request->user(), $request->session()->getId());

        $message = $count > 0
            ? "{$count} sesi di perangkat lain diakhiri."
            : 'Tidak ada sesi lain yang aktif.';

        // Pesan tampil setelah halaman dimuat ulang oleh JavaScript
        session()->flash('success', $message);

        return response()->json(['message' => $message, 'count' => $count]);
    }
}