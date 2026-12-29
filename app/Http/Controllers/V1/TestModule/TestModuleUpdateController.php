<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\TestModule;

use App\Application\TestModule\Command\UpdateTestModuleCommand;
use App\Application\TestModule\TestModuleApplicationService;
use App\Http\Requests\V1\TestModule\UpdateTestModuleRequest;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\Utility\Cast;
use App\Shared\ValueObject\Message;
use Illuminate\Http\JsonResponse;

/**
 * TestModule Update Controller
 *
 * PUT /v1/test-module/{id}
 */
final class TestModuleUpdateController
{
    public function __construct(
        private TestModuleApplicationService $applicationService,
    ) {}

    public function __invoke(UpdateTestModuleRequest $request, int $id): JsonResponse
    {
        $command = UpdateTestModuleCommand::create(
            id: $id,
            name: $request->validated('name'),
            status: Cast::intOrNull($request->validated('status')),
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
