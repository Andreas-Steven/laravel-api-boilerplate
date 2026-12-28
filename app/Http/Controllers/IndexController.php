<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * Index Controller — GET /
 *
 * Endpoint publik berisi info API.
 */
final class IndexController
{
    public function __invoke(): JsonResponse
    {
        return new JsonResponse([
            'code' => 200,
            'success' => true,
            'message' => 'HR API service is running',
            'data' => [
                'name' => config('app.name'),
                'version' => '1.0.0',
            ],
        ]);
    }
}
