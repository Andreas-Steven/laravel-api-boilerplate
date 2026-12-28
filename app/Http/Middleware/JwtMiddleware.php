<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Infrastructure\Security\ActorProvider;
use App\Infrastructure\Security\CurrentUser;
use App\Infrastructure\Security\JwtService;
use App\Shared\Exception\UnauthorizedException;
use App\Shared\ValueObject\Message;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * JWT Authentication Middleware
 *
 * Memvalidasi JWT token dari Authorization header, mengekstrak user
 * claims, dan mengisi CurrentUser context. Path publik (/, /up)
 * dilewati tanpa autentikasi — padanan versi PSR-15 di proyek Yii3.
 */
final class JwtMiddleware
{
    /**
     * @var array<int, string>
     */
    private array $publicPaths = [
        '/',
        '/up',
        '/auth/login',
        '/auth/refresh',
    ];

    public function __construct(
        private JwtService $jwtService,
        private ActorProvider $actorProvider,
        private CurrentUser $currentUser,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $path = '/'.ltrim($request->path(), '/');

        // Skip JWT validation for public paths
        if ($this->isPublicPath($path)) {
            return $next($request);
        }

        $authHeader = $request->header('Authorization', '');
        if ($authHeader === '') {
            throw new UnauthorizedException(
                translate: Message::create(
                    key: 'auth.header_missing'
                )
            );
        }

        $token = str_replace('Bearer ', '', $authHeader);

        try {
            $claims = $this->jwtService->decode($token);
            $actor = $this->actorProvider->fromToken($claims);

            // Set actor in CurrentUser service for automatic injection
            $this->currentUser->setActor($actor);

            // Also inject actor to request attributes for backward compatibility
            $request->attributes->set('actor', $actor);
        } catch (UnauthorizedException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new UnauthorizedException(
                translate: Message::create(
                    key: 'auth.invalid_token',
                    params: ['error' => $e->getMessage()]
                )
            );
        }

        return $next($request);
    }

    private function isPublicPath(string $path): bool
    {
        return in_array($path, $this->publicPaths, true);
    }
}
