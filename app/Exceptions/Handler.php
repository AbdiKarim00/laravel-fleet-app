<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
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

    /**
     * Render an exception into an HTTP response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Throwable  $exception
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function render($request, Throwable $exception): Response
    {
        $response = parent::render($request, $exception);

        if ($response->getStatusCode() === 403) {
            return Inertia::render('Errors/403', [
                'status' => 403,
                'message' => 'You do not have permission to access this resource.',
            ])
            ->toResponse($request)
            ->setStatusCode(403);
        }

        if ($response->getStatusCode() === 404) {
            return Inertia::render('Errors/403', [
                'status' => 404,
                'message' => 'The page you are looking for could not be found.',
            ])
            ->toResponse($request)
            ->setStatusCode(404);
        }

        if ($response->getStatusCode() === 500 && !app()->environment('local')) {
            return Inertia::render('Errors/403', [
                'status' => 500,
                'message' => 'Whoops, something went wrong on our servers.',
            ])
            ->toResponse($request)
            ->setStatusCode(500);
        }

        return $response;
    }
} 