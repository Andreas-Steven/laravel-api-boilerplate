<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\TestModule;

use App\Application\TestModule\TestModuleApplicationService;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\ValueObject\Message;
use Illuminate\Http\JsonResponse;

/**
 * TestModule Restore Controller
 *
 * POST /v1/test-module/{id}/restore — mengembalikan record soft-deleted.
 */
final class TestModuleRestoreController
{
    public function __construct(
        private TestModuleApplicationService $applicationService,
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
