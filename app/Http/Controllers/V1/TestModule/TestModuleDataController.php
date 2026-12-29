<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\TestModule;

use App\Application\Shared\Factory\SearchCriteriaFactory;
use App\Application\TestModule\TestModuleApplicationService;
use App\Http\Requests\V1\TestModule\SearchTestModuleRequest;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\Request\RequestParams;
use App\Shared\ValueObject\Message;
use Illuminate\Http\JsonResponse;

/**
 * TestModule Data Controller
 *
 * GET|POST /v1/test-module[/data] — list dengan filter, pagination, sort.
 */
final class TestModuleDataController
{
    private const ALLOWED_SORT = [
        'id' => 'id',
        'name' => 'name',
        'status' => 'status',
    ];

    public function __construct(
        private SearchCriteriaFactory $factory,
        private TestModuleApplicationService $applicationService,
    ) {}

    public function __invoke(SearchTestModuleRequest $request): JsonResponse
    {
        $payload = RequestParams::fromRequest($request);

        $criteria = $this->factory->createFromRequest(
            params: $payload,
            allowedSort: self::ALLOWED_SORT
        );

        $resource = $this->applicationService->getResource();
        $result = $this->applicationService->list(criteria: $criteria);

        return ApiResponseFactory::successWithMeta(
            data: $result->data,
            meta: $result->getMeta(),
            message: Message::create(
                key: 'resource.list_retrieved',
                params: [
                    'resource' => $resource,
                ]
            ),
        );
    }
}
