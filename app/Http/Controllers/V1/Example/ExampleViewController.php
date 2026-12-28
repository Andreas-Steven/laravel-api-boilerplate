<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\Example;

use App\Application\Example\ExampleApplicationService;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\ValueObject\Message;
use Illuminate\Http\JsonResponse;

/**
 * Example View Controller
 *
 * GET /v1/example/{id}
 */
final class ExampleViewController
{
    public function __construct(
        private ExampleApplicationService $applicationService,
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
