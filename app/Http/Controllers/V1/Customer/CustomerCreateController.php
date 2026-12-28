<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\Customer;

use App\Application\Customer\Command\CreateCustomerCommand;
use App\Application\Customer\CustomerApplicationService;
use App\Http\Requests\V1\Customer\CreateCustomerRequest;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\ValueObject\Message;
use Illuminate\Http\JsonResponse;

/**
 * Customer Create Controller
 *
 * POST /v1/customer/create
 */
final class CustomerCreateController
{
    public function __construct(
        private CustomerApplicationService $applicationService,
    ) {}

    public function __invoke(CreateCustomerRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $command = CreateCustomerCommand::create(
            name: (string) $validated['name'],
            status: (int) $validated['status'],
            detailInfo: null
        );

        $resource = $this->applicationService->getResource();
        $response = $this->applicationService->create(command: $command);

        return ApiResponseFactory::success(
            data: $response->toArray(),
            message: Message::create(
                key: 'resource.created',
                params: [
                    'resource' => $resource,
                ]
            )
        );
    }
}
