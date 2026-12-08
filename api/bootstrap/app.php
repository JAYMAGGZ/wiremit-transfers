<?php

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: '',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Always answer with JSON, never an HTML error page
        $exceptions->shouldRenderJsonWhen(fn ($request, $e) => true);

        // The brief requires 400 for invalid input (Laravel's default is 422)
        $exceptions->render(function (ValidationException $e, Request $request) {
            return response()->json([
                'message' => 'Invalid input.',
                'errors'  => $e->errors(),
            ], 400);
        });

        // Clean 404 messages, e.g. "Transfer not found."
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            $previous = $e->getPrevious();

            $message = $previous instanceof ModelNotFoundException
                ? class_basename($previous->getModel()) . ' not found.'
                : 'Not found.';

            return response()->json(['message' => $message], 404);
        });
    })
    ->create();