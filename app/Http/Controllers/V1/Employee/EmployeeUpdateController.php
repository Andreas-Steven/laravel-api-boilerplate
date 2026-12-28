<?php

declare(strict_types=1);

namespace App\Http\Controllers\V1\Employee;

use App\Application\Employee\Command\UpdateEmployeeCommand;
use App\Application\Employee\EmployeeApplicationService;
use App\Http\Requests\V1\Employee\UpdateEmployeeRequest;
use App\Http\Responses\ApiResponseFactory;
use App\Shared\ValueObject\Message;
use Illuminate\Http\JsonResponse;

/**
 * Employee Update Controller
 *
 * PUT /v1/employee/{id} — padanan EmployeeUpdateAction di proyek Yii3.
 */
final class EmployeeUpdateController
{
    public function __construct(
        private EmployeeApplicationService $applicationService,
    ) {}

    public function __invoke(UpdateEmployeeRequest $request, int $id): JsonResponse
    {
        $validated = $request->validated();

        $command = UpdateEmployeeCommand::create(
            id: $id,
            name: $validated['name'] ?? null,
            username: $validated['username'] ?? null,
            divisionId: isset($validated['division_id']) ? (int) $validated['division_id'] : null,
            positionId: isset($validated['position_id']) ? (int) $validated['position_id'] : null,
            employeeTypeId: isset($validated['employee_type_id']) ? (int) $validated['employee_type_id'] : null,
            branchId: isset($validated['branch_id']) ? (int) $validated['branch_id'] : null,
            gradeId: isset($validated['grade_id']) ? (int) $validated['grade_id'] : null,
            nik: $validated['nik'] ?? null,
            email: $validated['email'] ?? null,
            birthDate: $validated['birth_date'] ?? null,
            dateStart: $validated['date_start'] ?? null,
            contractEndDate: $validated['contract_end_date'] ?? null,
            dateResign: $validated['date_resign'] ?? null,
            contact: $validated['contact'] ?? null,
            image: $validated['image'] ?? null,
            status: isset($validated['status']) ? (int) $validated['status'] : null,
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
