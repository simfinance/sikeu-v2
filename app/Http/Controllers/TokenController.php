<?php

namespace App\Http\Controllers;

use App\Mail\ApiClientCredentialsMail;
use App\Models\ApiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class TokenController extends Controller
{
    public function index(): View
    {
        $clients = ApiClient::query()
            ->latest()
            ->paginate(10);

        $totalClients = ApiClient::count();
        $activeCount = ApiClient::where('is_active', true)->count();
        $inactiveCount = ApiClient::where('is_active', false)->count();
        $failedCount = ApiClient::where('email_status', 'failed')->count();

        return view('tokens.index', compact(
            'clients',
            'totalClients',
            'activeCount',
            'inactiveCount',
            'failedCount'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'admin_email' => ['required', 'email', 'max:254'],
        ]);

        $clientId = (string) Str::uuid();
        $clientKey = bin2hex(random_bytes(32));

        $client = new ApiClient();
        $client->name = $validated['name'];
        $client->client_id = $clientId;
        $client->setClientKey($clientKey);
        $client->admin_email = $validated['admin_email'];
        $client->is_active = true;
        $client->email_status = 'pending';
        $client->created_by = $request->user()?->id;
        $client->save();

        $this->sendCredentialsEmail($client, $clientKey);

        if ($client->email_status === 'sent') {
            return redirect()
                ->route('token.index')
                ->with(
                    'success',
                    'Client berhasil dibuat dan email kredensial berhasil dikirim.'
                );
        }

        return redirect()
            ->route('token.index')
            ->with(
                'warning',
                'Client berhasil dibuat, tetapi email gagal dikirim. Silakan kirim ulang dari daftar client.'
            );
    }

    /**
     * Mengirim kredensial tanpa mencatat secret ke log.
     */
    private function sendCredentialsEmail(
        ApiClient $client,
        string $clientKey
    ): bool {
        try {
            Mail::to($client->admin_email)->send(
                new ApiClientCredentialsMail(
                    clientName: $client->name,
                    clientId: $client->client_id,
                    clientKey: $clientKey,
                )
            );

            $client->email_status = 'sent';
            $client->email_sent_at = now();
            $client->email_error = null;
            $client->save();

            return true;
        } catch (Throwable $exception) {
            $client->email_status = 'failed';
            $client->email_error =
                'Pengiriman email gagal. Periksa konfigurasi SMTP dan log aplikasi.';
            $client->save();

            report($exception);

            return false;
        }
    }

    /**
     * Mengirim ulang kredensial client yang sudah ada.
     */
    public function resend(ApiClient $token): RedirectResponse
    {
        if (! $token->is_active) {
            return redirect()
                ->route('token.index')
                ->with(
                    'warning',
                    'Client nonaktif. Aktifkan client sebelum mengirim kredensial.'
                );
        }

        try {
            $clientKey = $token->getClientKey();
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('token.index')
                ->with(
                    'error',
                    'Client key tidak dapat dibaca. Periksa konfigurasi enkripsi aplikasi.'
                );
        }

        $sent = $this->sendCredentialsEmail($token, $clientKey);

        if ($sent) {
            return redirect()
                ->route('token.index')
                ->with('success', 'Email kredensial berhasil dikirim ulang.');
        }

        return redirect()
            ->route('token.index')
            ->with('error', 'Pengiriman ulang email gagal.');
    }

    /**
     * Mengubah status client secara manual.
     */
    public function toggle(ApiClient $token): RedirectResponse
    {
        $token->is_active = ! $token->is_active;
        $token->save();

        return redirect()
            ->route('token.index')
            ->with(
                'success',
                $token->is_active
                    ? 'Client berhasil diaktifkan.'
                    : 'Client berhasil dinonaktifkan.'
            );
    }

    /**
     * Menghapus client dan mengembalikan statistik terbaru untuk AJAX.
     */
    public function destroy(ApiClient $token): JsonResponse
    {
        $token->delete();

        return response()->json([
            'message' => 'Token berhasil dihapus.',
            'stats' => [
                'total' => ApiClient::count(),
                'active' => ApiClient::where('is_active', true)->count(),
                'inactive' => ApiClient::where('is_active', false)->count(),
                'failed' => ApiClient::where('email_status', 'failed')->count(),
            ],
        ]);
    }
}
