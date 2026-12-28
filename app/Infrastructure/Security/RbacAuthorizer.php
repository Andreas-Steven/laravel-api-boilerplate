<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Domain\Shared\Security\AuthorizerInterface;

/**
 * RBAC Authorizer
 *
 * Adaptasi Laravel: bergantung pada CurrentUser (request-scoped) alih-alih
 * Actor langsung, karena Actor hanya ada setelah JWT middleware berjalan.
 */
final class RbacAuthorizer implements AuthorizerInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private PermissionChecker $checker
    ) {}

    public function can(string $permission): bool
    {
        $actor = $this->currentUser->getActor();

        if (! $actor instanceof Actor) {
            return false;
        }

        return $this->checker->can($actor, $permission);
    }
}
