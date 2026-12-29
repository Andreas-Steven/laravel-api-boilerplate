<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\TestModule;

use App\Application\TestModule\TestModuleApplicationService;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\ValueObject\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * TestModule Delete Controller
 *
 * DELETE /v1/test-module/{id} — soft delete.
 * lock_version opsional dikirim lewat body.
 */
final class TestModuleDeleteController
{
    public function __construct(
        private TestModuleApplicationService $applicationService,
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
