<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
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
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
        });

        $this->renderable(function (ThrottleRequestsException $e, Request $request) {
            if ($request->inertia() || !$request->expectsJson()) {
                $headers = $e->getHeaders();

                return Inertia::render('Error', [
                    'status'     => 429,
                    'retryAfter' => isset($headers['Retry-After']) ? (int) $headers['Retry-After'] : null,
                ])->toResponse($request)->setStatusCode(429)->withHeaders($headers);
            }

            return null;
        });
    }
}
