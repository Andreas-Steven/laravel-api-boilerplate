<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\Example;

use App\Application\Example\Command\CreateExampleCommand;
use App\Application\Example\ExampleApplicationService;
use App\Http\Requests\V1\Example\CreateExampleRequest;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\ValueObject\Message;
use Illuminate\Http\JsonResponse;

/**
 * Example Create Controller
 *
 * POST /v1/example/create
 */
final class ExampleCreateController
{
    public function __construct(
        private ExampleApplicationService $applicationService,
    ) {}

    public function __invoke(CreateExampleRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $command = CreateExampleCommand::create(
            name: (string) $validated['name'],
            status: (int) $validated['status'],
            contact: $validated['contact'] ?? null,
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
