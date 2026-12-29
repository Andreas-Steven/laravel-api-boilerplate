<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\TestModule;

use App\Application\TestModule\Command\UpdateTestModuleCommand;
use App\Application\TestModule\TestModuleApplicationService;
use App\Http\Requests\V1\TestModule\UpdateTestModuleRequest;
use App\Http\Responses\ApiResponseFactory;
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
        $status = $request->validated('status');
        $lockVersion = $request->validated('lock_version');

        $command = UpdateTestModuleCommand::create(
            id: $id,
            name: $request->validated('name'),
            status: $status !== null ? (int) $status : null,
            detailInfo: null,
            lockVersion: $lockVersion !== null ? (int) $lockVersion : null,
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
