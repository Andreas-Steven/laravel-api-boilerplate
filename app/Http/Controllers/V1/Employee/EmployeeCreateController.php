<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\Employee;

use App\Application\Employee\Command\CreateEmployeeCommand;
use App\Application\Employee\EmployeeApplicationService;
use App\Domain\Shared\Enums\EmployeeDefault;
use App\Http\Requests\V1\Employee\CreateEmployeeRequest;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\ValueObject\Message;
use Illuminate\Http\JsonResponse;

/**
 * Employee Create Controller
 *
 * POST /v1/employee/create — padanan EmployeeCreateAction di proyek Yii3.
 */
final class EmployeeCreateController
{
    public function __construct(
        private EmployeeApplicationService $applicationService,
    ) {}

    public function __invoke(CreateEmployeeRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $command = CreateEmployeeCommand::create(
            name: (string) $validated['name'],
            username: (string) $validated['username'],
            ssoId: (int) $validated['sso_id'],
            divisionId: EmployeeDefault::DIVISION_ID,
            positionId: EmployeeDefault::POSITION_ID,
            employeeTypeId: EmployeeDefault::EMPLOYEE_TYPE_ID,
            branchId: EmployeeDefault::BRANCH_ID,
            gradeId: EmployeeDefault::GRADE_ID,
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
