<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\Customer;

use App\Application\Customer\Command\UpdateCustomerCommand;
use App\Application\Customer\CustomerApplicationService;
use App\Http\Requests\V1\Customer\UpdateCustomerRequest;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\ValueObject\Message;
use Illuminate\Http\JsonResponse;

/**
 * Customer Update Controller
 *
 * PUT /v1/customer/{id}
 */
final class CustomerUpdateController
{
    public function __construct(
        private CustomerApplicationService $applicationService,
    ) {}

    public function __invoke(UpdateCustomerRequest $request, int $id): JsonResponse
    {
        $validated = $request->validated();

        $command = UpdateCustomerCommand::create(
            id: $id,
            name: $validated['name'] ?? null,
            status: isset($validated['status']) ? (int) $validated['status'] : null,
            detailInfo: null,
            lockVersion: isset($validated['lock_version']) ? (int) $validated['lock_version'] : null,
        );

        $resource = $this->applicationService->getResource();
        $response = $this->applicationService->update(
            id: $id,
            command: $command
        );

        return ApiResponseFactory::success(
            data: $response->toArray(),
            message: Message::create(
                key: 'resource.updated',
                params: [
                    'resource' => $resource,
                ]
            ),
        );
    }
}
