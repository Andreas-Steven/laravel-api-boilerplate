<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Branch\Repository\BranchRepositoryInterface;
use App\Domain\Customer\Repository\CustomerRepositoryInterface;
use App\Domain\Employee\Repository\EmployeeRepositoryInterface;
use App\Domain\EmployeeDivision\Repository\EmployeeDivisionRepositoryInterface;
use App\Domain\EmployeeGrade\Repository\EmployeeGradeRepositoryInterface;
use App\Domain\EmployeePosition\Repository\EmployeePositionRepositoryInterface;
use App\Domain\EmployeeType\Repository\EmployeeTypeRepositoryInterface;
use App\Infrastructure\Database\MongoDB\MongoDBService;
use App\Infrastructure\Persistence\Branch\BranchRepository;
use App\Infrastructure\Persistence\Customer\CustomerRepository;
use App\Infrastructure\Persistence\Employee\EmployeeRepository;
use App\Infrastructure\Persistence\EmployeeDivision\EmployeeDivisionRepository;
use App\Infrastructure\Persistence\EmployeeGrade\EmployeeGradeRepository;
use App\Infrastructure\Persistence\EmployeePosition\EmployeePositionRepository;
use App\Infrastructure\Persistence\EmployeeType\EmployeeTypeRepository;
use App\Infrastructure\Security\CurrentUser;
use App\Shared\Query\QueryConditionApplier;
use App\Shared\ValueObject\LockVersionConfig;
use Illuminate\Support\ServiceProvider;

// [module-generator:imports]

/**
 * Repository Service Provider
 *
 * Binding interface domain repository → implementasi PostgreSQL,
 * lengkap dengan setter injection LockVersionConfig + CurrentUser —
 * padanan config/common/repository.php di proyek Yii3.
 */
final class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    private const REPOSITORIES = [
        EmployeeRepositoryInterface::class => EmployeeRepository::class,
        BranchRepositoryInterface::class => BranchRepository::class,
        EmployeeDivisionRepositoryInterface::class => EmployeeDivisionRepository::class,
        EmployeePositionRepositoryInterface::class => EmployeePositionRepository::class,
        EmployeeTypeRepositoryInterface::class => EmployeeTypeRepository::class,
        EmployeeGradeRepositoryInterface::class => EmployeeGradeRepository::class,
        CustomerRepositoryInterface::class => CustomerRepository::class,
        // [module-generator:bindings]
    ];

    public function register(): void
    {
        foreach (self::REPOSITORIES as $interface => $concrete) {
            $this->app->bind($interface, function ($app) use ($concrete) {
                $repository = new $concrete(
                    $app['db']->connection(),
                    $app->make(QueryConditionApplier::class),
                    $app->make(MongoDBService::class),
                );

                // Setter injection — padanan 'setLockVersionConfig()'/
                // 'setCurrentUser()' di DI config Yii3
                $repository->setLockVersionConfig(
                    $app->make(LockVersionConfig::class)
                );
                $repository->setCurrentUser(
                    $app->make(CurrentUser::class)
                );

                return $repository;
            });
        }
    }
}
