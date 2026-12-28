<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\Customer;

use App\Application\Customer\CustomerApplicationService;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\ValueObject\Message;
use Illuminate\Http\JsonResponse;

/**
 * Customer View Controller
 *
 * GET /v1/customer/{id}
 */
final class CustomerViewController
{
    public function __construct(
        private CustomerApplicationService $applicationService,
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
