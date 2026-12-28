<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

/**
 * Access Checker
 *
 * Mengevaluasi permission terhadap access map (closure per permission).
 * Versi standalone — tidak lagi mengimplementasikan interface vendor.
 */
final class AccessChecker
{
    public function __construct(
        private CurrentUser $currentUser,
        private array $accessMap
    ) {}

    public function userHasPermission(
        \Stringable|string|int|null $userId,
        string $permissionName,
        array $parameters = []
    ): bool {
        // Ignore $userId and use the current actor from CurrentUser
        $actor = $this->currentUser->getActor();

        if ($actor === null) {
            return false;
        }

        $rule = $this->accessMap[$permissionName] ?? null;

        if ($rule === null) {
            return false;
        }

        // If rule is array, execute each with OR logic
        if (\is_array($rule)) {
            foreach ($rule as $singleRule) {
                if (\is_callable($singleRule) && (bool) $singleRule($actor)) {
                    return true;
                }
            }

            return false;
        }

        if (\is_callable($rule)) {
            return (bool) $rule($actor);
        }

        return false;
    }
}
