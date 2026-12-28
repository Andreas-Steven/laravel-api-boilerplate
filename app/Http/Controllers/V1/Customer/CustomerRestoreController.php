<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\Customer;

use App\Application\Customer\CustomerApplicationService;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\ValueObject\Message;
use Illuminate\Http\JsonResponse;

/**
 * Customer Restore Controller
 *
 * POST /v1/customer/{id}/restore — mengembalikan record soft-deleted.
 */
final class CustomerRestoreController
{
    public function __construct(
        private CustomerApplicationService $applicationService,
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
