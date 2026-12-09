<?php

declare(strict_types=1);

namespace App\Model\User;

/** Default login hint for the sign-in page, shown while ADMIN_PASSWORD keeps its default value. */
final readonly class DemoCredentials
{
	public function __construct(
		public string $username,
		public string $password,
		public bool $visible,
	) {
	}
}
