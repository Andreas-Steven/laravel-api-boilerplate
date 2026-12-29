<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\TestModule;

use App\Application\TestModule\TestModuleApplicationService;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\ValueObject\Message;
use Illuminate\Http\JsonResponse;

/**
 * TestModule View Controller
 *
 * GET /v1/test-module/{id}
 */
final class TestModuleViewController
{
    public function __construct(
        private TestModuleApplicationService $applicationService,
    ) {}

    public function __invoke(int $id): JsonResponse
    {
        $response = $this->applicationService->view(
            id: $id
        );

        return ApiResponseFactory::success(
            data: $response->toArray(),
            message: Message::create(
                key: 'resource.details_retrieved',
                params: [
                    'resource' => $this->applicationService->getResource(),
                ]
            ),
        );
    }
}
