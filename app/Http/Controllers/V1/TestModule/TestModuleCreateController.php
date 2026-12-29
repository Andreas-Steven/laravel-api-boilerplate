<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\TestModule;

use App\Application\TestModule\Command\CreateTestModuleCommand;
use App\Application\TestModule\TestModuleApplicationService;
use App\Http\Requests\V1\TestModule\CreateTestModuleRequest;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\ValueObject\Message;
use Illuminate\Http\JsonResponse;

/**
 * TestModule Create Controller
 *
 * POST /v1/test-module/create
 */
final class TestModuleCreateController
{
    public function __construct(
        private TestModuleApplicationService $applicationService,
    ) {}

    public function __invoke(CreateTestModuleRequest $request): JsonResponse
    {
        $command = CreateTestModuleCommand::create(
            name: (string) $request->validated('name'),
            status: (int) $request->validated('status'),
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
