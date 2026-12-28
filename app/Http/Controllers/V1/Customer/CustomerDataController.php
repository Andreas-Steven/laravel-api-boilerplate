<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\Customer;

use App\Application\Customer\CustomerApplicationService;
use App\Application\Shared\Factory\SearchCriteriaFactory;
use App\Http\Requests\V1\Customer\SearchCustomerRequest;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\Request\RequestParams;
use App\Shared\ValueObject\Message;
use Illuminate\Http\JsonResponse;

/**
 * Customer Data Controller
 *
 * GET|POST /v1/customer[/data] — list dengan filter, pagination, sort.
 */
final class CustomerDataController
{
    private const ALLOWED_SORT = [
        'id' => 'id',
        'name' => 'name',
        'status' => 'status',
    ];

    public function __construct(
        private SearchCriteriaFactory $factory,
        private CustomerApplicationService $applicationService,
    ) {}

    public function __invoke(SearchCustomerRequest $request): JsonResponse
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
