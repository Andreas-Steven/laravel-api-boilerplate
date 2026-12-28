<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\Example;

use App\Application\Example\ExampleApplicationService;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\ValueObject\Message;
use Illuminate\Http\JsonResponse;

/**
 * Example Restore Controller
 *
 * POST /v1/example/{id}/restore — mengembalikan record soft-deleted.
 */
final class ExampleRestoreController
{
    public function __construct(
        private ExampleApplicationService $applicationService,
    ) {}

    public function __invoke(int $id): JsonResponse
    {
        $response = $this->applicationService->restore(
            id: $id
        );

        return ApiResponseFactory::success(
            data: $response->toArray(),
            message: Message::create(
                key: 'resource.restored',
                params: [
                    'resource' => $this->applicationService->getResource(),
                ]
            ),
        );
    }
}
