<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\Employee;

use App\Application\Employee\EmployeeApplicationService;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\ValueObject\Message;
use Illuminate\Http\JsonResponse;

/**
 * Employee View Controller
 *
 * GET /v1/employee/{id} — padanan EmployeeViewAction di proyek Yii3.
 */
final class EmployeeViewController
{
    public function __construct(
        private EmployeeApplicationService $applicationService,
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
