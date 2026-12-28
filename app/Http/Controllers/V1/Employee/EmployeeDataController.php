<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\Employee;

use App\Application\Employee\EmployeeApplicationService;
use App\Application\Shared\Factory\SearchCriteriaFactory;
use App\Http\Requests\V1\Employee\SearchEmployeeRequest;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\Request\RequestParams;
use App\Shared\ValueObject\Message;
use Illuminate\Http\JsonResponse;

/**
 * Employee Data Controller
 *
 * GET|POST /v1/employee[/data] — list dengan filter, pagination, sort.
 * Padanan EmployeeDataAction di proyek Yii3.
 */
final class EmployeeDataController
{
    private const ALLOWED_SORT = [
        'id' => 'id',
        'name' => 'name',
        'nik' => 'nik',
        'birth_date' => 'birth_date',
        'date_start' => 'date_start',
        'contract_end_date' => 'contract_end_date',
        'date_resign' => 'date_resign',
        'status' => 'status',
    ];

    public function __construct(
        private SearchCriteriaFactory $factory,
        private EmployeeApplicationService $applicationService,
    ) {}

    public function __invoke(SearchEmployeeRequest $request): JsonResponse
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
