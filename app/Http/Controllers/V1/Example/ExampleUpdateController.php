<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\Example;

use App\Application\Example\Command\UpdateExampleCommand;
use App\Application\Example\ExampleApplicationService;
use App\Http\Requests\V1\Example\UpdateExampleRequest;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\ValueObject\Message;
use Illuminate\Http\JsonResponse;

/**
 * Example Update Controller
 *
 * PUT /v1/example/{id}
 */
final class ExampleUpdateController
{
    public function __construct(
        private ExampleApplicationService $applicationService,
    ) {}

    public function __invoke(UpdateExampleRequest $request, int $id): JsonResponse
    {
        $validated = $request->validated();

        $command = UpdateExampleCommand::create(
            id: $id,
            name: $validated['name'] ?? null,
            status: isset($validated['status']) ? (int) $validated['status'] : null,
            contact: $validated['contact'] ?? null,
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
