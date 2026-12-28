<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Infrastructure\Security\AccessChecker;
use App\Shared\Exception\ForbiddenException;
use App\Shared\Exception\UnauthorizedException;
use App\Shared\ValueObject\Message;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Permission Middleware (RBAC)
 *
 * Padanan AccessMiddleware di proyek Yii3, tetapi memanfaatkan route
 * middleware Laravel: permission dideklarasikan sebagai parameter
 * middleware di definisi route, misal:
 *
 *   Route::post('/employee/create', ...)
 *       ->middleware('permission:employee.create');
 *
 * Middleware berjalan setelah route resolution sehingga tidak perlu
 * mencocokkan URL secara manual seperti versi Yii3.
 */
final class PermissionMiddleware
{
    public function __construct(
        private AccessChecker $accessChecker,
    ) {}

    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $actor = $request->attributes->get('actor');

        if ($actor === null) {
            throw new UnauthorizedException(
                translate: Message::create(
                    key: 'auth.unauthenticated'
                )
            );
        }

        if (! $this->accessChecker->userHasPermission(null, $permission)) {
            throw new ForbiddenException(
                translate: Message::create(
                    key: 'auth.forbidden',
                    params: ['permission' => $permission]
                )
            );
        }

        return $next($request);
    }
}
