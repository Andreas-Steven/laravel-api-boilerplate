<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\Customer;

use App\Application\Customer\CustomerApplicationService;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\ValueObject\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Customer Delete Controller
 *
 * DELETE /v1/customer/{id} — soft delete.
 * lock_version opsional dikirim lewat body.
 */
final class CustomerDeleteController
{
    public function __construct(
        private CustomerApplicationService $applicationService,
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
