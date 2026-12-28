<?php

declare(strict_types=1);

use App\Http\Middleware\JwtMiddleware;
use App\Http\Middleware\PermissionMiddleware;
use App\Http\Middleware\RequestParamsMiddleware;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\Exception\HttpException;
use App\Shared\ValueObject\Message;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'jwt' => JwtMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'request-params' => RequestParamsMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Domain HTTP exceptions — envelope konsisten dengan status code
        // yang dibawa exception itu sendiri. Tidak ada kebocoran pesan
        // internal: message selalu diterjemahkan dari Message VO.
        $exceptions->render(function (HttpException $e, Request $request) {
            return ApiResponseFactory::fail(
                message: $e->getTranslateMessage(),
                code: $e->getHttpStatusCode(),
                data: $e->getErrors() !== null
                    ? ['errors' => $e->getErrors()]
                    : $e->getData(),
            );
        });

        // Laravel form request validation failures
        $exceptions->render(function (
            ValidationException $e,
            Request $request
        ) {
            return ApiResponseFactory::validationFailed(
                errors: $e->errors(),
            );
        });
    })->create();
