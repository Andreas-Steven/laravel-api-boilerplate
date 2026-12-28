<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Shared\Request\RequestDataParser;
use App\Shared\Request\RequestParams;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Request Params Middleware
 *
 * Membangun RequestParams (payload, filter, pagination, sort) dari
 * query string + body request dan menyimpannya sebagai request attribute
 * 'payload' — padanan versi PSR-15 di proyek Yii3.
 */
final class RequestParamsMiddleware
{
    public const ATTRIBUTE_NAME = 'payload';

    public function handle(Request $request, Closure $next): Response
    {
        $parser = new RequestDataParser($request);

        $params = new RequestParams($parser);

        $request->attributes->set(self::ATTRIBUTE_NAME, $params);

        return $next($request);
    }
}
