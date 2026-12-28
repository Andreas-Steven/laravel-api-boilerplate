<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\Employee;

use App\Application\Employee\EmployeeApplicationService;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\ValueObject\Message;
use Illuminate\Http\JsonResponse;

/**
 * Employee Restore Controller
 *
 * POST /v1/employee/{id}/restore — padanan EmployeeRestoreAction
 * di proyek Yii3. Mengembalikan employee yang soft-deleted.
 */
final class EmployeeRestoreController
{
    public function __construct(
        private EmployeeApplicationService $applicationService,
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
