<?php

declare(strict_types=1);

namespace App\Model\User;

/** Login hint shown while ADMIN_PASSWORD keeps its default. */
final readonly class DemoCredentials
{
    public function __construct(
        public string $username,
        public string $password,
        public bool $visible,
    ) {
    }
}
