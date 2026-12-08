<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /**
     * Halaman error tidak pernah menampilkan query SQL, path server, atau stack trace,
     * kecuali APP_SHOW_DEBUG_PAGE=true (khusus lokal). Detail tetap tercatat di storage/logs.
     */
    protected function prepareResponse($request, Throwable $e)
    {
        if (!config('app.show_debug_page')) {
            if (!$this->isHttpException($e)) {
                $e = new HttpException(500, 'Terjadi kesalahan pada server.', $e);
            }

            return $this->toIlluminateResponse($this->renderHttpException($e), $e)->prepare($request);
        }

        return parent::prepareResponse($request, $e);
    }

    protected function prepareJsonResponse($request, Throwable $e)
    {
        if (config('app.show_debug_page')) {
            return parent::prepareJsonResponse($request, $e);
        }

        $status = $this->isHttpException($e) ? $e->getStatusCode() : 500;

        return new JsonResponse(
            ['message' => $status >= 500 ? 'Terjadi kesalahan pada server.' : $e->getMessage()],
            $status,
            $this->isHttpException($e) ? $e->getHeaders() : [],
            JSON_UNESCAPED_UNICODE
        );
    }
}
