<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\Example;

use App\Application\Example\ExampleApplicationService;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\ValueObject\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Example Delete Controller
 *
 * DELETE /v1/example/{id} — soft delete.
 * lock_version opsional dikirim lewat body.
 */
final class ExampleDeleteController
{
    public function __construct(
        private ExampleApplicationService $applicationService,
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
