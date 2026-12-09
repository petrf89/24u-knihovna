<?php

declare(strict_types=1);

namespace App\Model\User;

/** Default login shown on the sign-in page until the administrator password is changed. */
final readonly class DemoCredentials
{
	public function __construct(
		public string $username,
		public string $password,
		public bool $visible,
	) {
	}
}
