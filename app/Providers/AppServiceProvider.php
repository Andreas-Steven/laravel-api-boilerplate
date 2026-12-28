<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Shared\Contract\DateTimeProviderInterface;
use App\Domain\Shared\Security\AuthorizerInterface;
use App\Infrastructure\Database\MongoDB\MongoDBService;
use App\Infrastructure\Security\AccessChecker;
use App\Infrastructure\Security\CurrentUser;
use App\Infrastructure\Security\JwtService;
use App\Infrastructure\Security\PermissionChecker;
use App\Infrastructure\Security\RbacAuthorizer;
use App\Infrastructure\Time\AppDateTimeProvider;
use App\Shared\ValueObject\LockVersionConfig;
use Illuminate\Support\ServiceProvider;
use MongoDB\Client;

final class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Clock/time provider — dipakai DetailInfoFactory untuk change_log
        $this->app->bind(
            DateTimeProviderInterface::class,
            fn () => new AppDateTimeProvider(
                timezone: config('app.timezone', 'UTC')
            )
        );

        // Current user context — satu instance per request.
        // PHP-FPM berarti container hidup hanya selama satu request,
        // sehingga singleton di sini secara efektif request-scoped.
        $this->app->singleton(CurrentUser::class);

        // JWT service untuk SSO token validation
        $this->app->bind(
            JwtService::class,
            fn () => new JwtService(
                secret: (string) config('jwt.secret'),
                algo: (string) config('jwt.algorithm', 'HS256'),
                issuer: config('jwt.issuer') ?: null,
                audience: config('jwt.audience') ?: null,
            )
        );

        // MongoDB service — graceful degradation: bila koneksi gagal,
        // service dibuat disabled sehingga repository hanya menandai
        // sync_mdb tanpa melempar error.
        $this->app->singleton(
            MongoDBService::class,
            function () {
                $enabled = (bool) config('mongodb.enabled', true);
                $client = null;

                if ($enabled) {
                    try {
                        $client = new Client(
                            'mongodb://'.config('mongodb.dsn', 'localhost:27017'),
                            [
                                'connectTimeoutMS' => (int) config('mongodb.connect_timeout_ms', 500),
                                'socketTimeoutMS' => (int) config('mongodb.socket_timeout_ms', 500),
                                'readPreference' => config('mongodb.read_preference', 'nearest'),
                            ]
                        );
                    } catch (\Throwable) {
                        $client = null;
                        $enabled = false;
                    }
                }

                return new MongoDBService(
                    client: $client,
                    dbName: (string) config('mongodb.database', 'db_example'),
                    enabled: $enabled,
                );
            }
        );

        // Optimistic locking config
        $this->app->bind(
            LockVersionConfig::class,
            fn () => new LockVersionConfig(
                globalEnabled: (bool) config('optimistic_lock.global_enabled', true),
                disabledValidators: config('optimistic_lock.disabled_validators', []),
            )
        );

        // Access map dimuat dari file khusus — closure tidak bisa berada
        // di config/*.php karena merusak config:cache.
        $accessMap = require base_path('app/Infrastructure/Security/access-map.php');

        $this->app->bind(
            PermissionChecker::class,
            fn () => new PermissionChecker($accessMap)
        );

        $this->app->bind(
            AccessChecker::class,
            fn ($app) => new AccessChecker(
                currentUser: $app->make(CurrentUser::class),
                accessMap: $accessMap,
            )
        );

        // Authorizer untuk domain service permission guard
        $this->app->bind(
            AuthorizerInterface::class,
            RbacAuthorizer::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
