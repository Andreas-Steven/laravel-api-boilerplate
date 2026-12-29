<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\Example;

use App\Application\Example\Command\UpdateExampleCommand;
use App\Application\Example\ExampleApplicationService;
use App\Http\Requests\V1\Example\UpdateExampleRequest;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\Utility\Cast;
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
        $command = UpdateExampleCommand::create(
            id: $id,
            name: $request->validated('name'),
            status: Cast::intOrNull($request->validated('status')),
            contact: $request->validated('contact'),
            detailInfo: null,
            lockVersion: Cast::intOrNull($request->validated('lock_version')),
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
