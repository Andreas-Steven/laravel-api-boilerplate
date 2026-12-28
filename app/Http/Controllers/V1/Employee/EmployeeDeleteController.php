<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\Employee;

use App\Application\Employee\EmployeeApplicationService;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\ValueObject\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Employee Delete Controller
 *
 * DELETE /v1/employee/{id} — padanan EmployeeDeleteAction di proyek Yii3.
 * lock_version opsional dikirim lewat body.
 */
final class EmployeeDeleteController
{
    public function __construct(
        private EmployeeApplicationService $applicationService,
    ) {}

    public function __invoke(Request $request, int $id): JsonResponse
    {
        $response = $this->applicationService->delete(
            id: $id,
            lockVersion: $request->input('lock_version') !== null
                ? (int) $request->input('lock_version')
                : null,
        );

        return ApiResponseFactory::success(
            data: $response->toArray(),
            message: Message::create(
                key: 'resource.deleted',
                params: [
                    'resource' => $this->applicationService->getResource(),
                ]
            ),
        );
    }
}
