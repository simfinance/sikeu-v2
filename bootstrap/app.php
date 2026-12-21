<?php

use App\Http\Middleware\AuthenticateHmacApi;
use App\Services\ErrorLogger;
use App\Support\ErrorPage;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'api.hmac' => AuthenticateHmacApi::class,
        ]);

        $middleware->trustProxies(at: [
            '172.16.222.139',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Pencatatan. Callback ini hanya dipanggil untuk exception yang lolos filter bawaan Laravel
        // (404, 403, 401, 419, 422, 429, dan abort() tidak sampai ke sini).
        // return false = jangan tulis lagi ke log default, ErrorLogger sudah menangani
        // tabel log_error dan fallback ke log file.
        $exceptions->report(function (Throwable $e) {
            app(ErrorLogger::class)->report($e);

            return false;
        });

        // Respons JSON/AJAX yang seragam. Request biasa (HTML) memakai resources/views/errors.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            // Biarkan format bawaan untuk validasi (422) dan response yang sudah jadi
            if ($e instanceof ValidationException || $e instanceof HttpResponseException) {
                return null;
            }

            $isHttp = $e instanceof HttpExceptionInterface;
            $headers = $isHttp ? $e->getHeaders() : [];

            $status = match (true) {
                $e instanceof AuthenticationException => 401,
                $isHttp                               => $e->getStatusCode(),
                default                               => 500,
            };

            $page = ErrorPage::for($status, $headers);

            $body = [
                'status'  => $status,
                'message' => $page['message'],
                'hint'    => $page['hint'],
            ];

            if ($code = $request->attributes->get('error_code')) {
                $body['error_code'] = $code;
            }

            if (config('app.debug') && $status >= 500) {
                $body['debug'] = [
                    'exception' => $e::class,
                    'message'   => $e->getMessage(),
                    'file'      => $e->getFile(),
                    'line'      => $e->getLine(),
                ];
            }

            return response()->json($body, $status, $headers);
        });
    })->create();