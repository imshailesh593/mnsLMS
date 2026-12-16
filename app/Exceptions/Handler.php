<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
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
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    function render($request, Throwable $exception)
    {
        // APIs always get JSON with the real status code
        if ($request->is('api/*') || $request->expectsJson()) {
            return parent::render($request, $exception);
        }

        if ($this->isHttpException($exception)) {
            $status = $exception->getStatusCode();
            // keep the real status code (403/404/419/429/5xx) - previously every error page was returned as HTTP 200
            return response()->view($status == 404 ? 'errors.404' : 'errors.500', [], $status);
        }
        return parent::render($request, $exception);
    }
}
