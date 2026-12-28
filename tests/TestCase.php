<?php

declare(strict_types=1);

namespace Tests;

use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Generate JWT token test dengan struktur claims SSO.
     *
     * @param  array<string, array{roles?: array<int, string>, admin?: bool, superadmin?: bool}>  $roles
     */
    protected function makeToken(
        array $roles = ['hr' => ['roles' => ['kasir'], 'superadmin' => true], 'api' => ['superadmin' => true]],
        string $username = 'tester',
    ): string {
        $payload = [
            'iss' => 'test',
            'iat' => time(),
            'exp' => time() + 3600,
            'user' => [
                'id' => 1,
                'username' => $username,
                'dept' => 'IT',
                'roles' => $roles,
            ],
        ];

        return JWT::encode($payload, (string) config('jwt.secret'), 'HS256');
    }

    /**
     * Header Authorization untuk request test.
     *
     * @return array<string, string>
     */
    protected function authHeader(?string $token = null): array
    {
        return [
            'Authorization' => 'Bearer '.($token ?? $this->makeToken()),
            'Accept' => 'application/json',
        ];
    }
}
