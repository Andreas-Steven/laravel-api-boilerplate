<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Example\Repository\ExampleRepositoryInterface;
use App\Domain\TestModule\Repository\TestModuleRepositoryInterface;
use App\Infrastructure\Database\MongoDB\MongoDBService;
use App\Infrastructure\Persistence\Example\ExampleRepository;
use App\Infrastructure\Persistence\TestModule\TestModuleRepository;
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
        ExampleRepositoryInterface::class => ExampleRepository::class,
        TestModuleRepositoryInterface::class => TestModuleRepository::class,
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
