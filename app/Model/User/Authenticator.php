<?php

declare(strict_types=1);

namespace App\Model\User;

use Nette\Security\AuthenticationException;
use Nette\Security\IIdentity;
use Nette\Security\Passwords;
use Nette\Security\SimpleIdentity;

final class Authenticator implements \Nette\Security\Authenticator
{
	public const ROLE_ADMIN = 'admin';


	public function __construct(
		private readonly UserRepository $users,
		private readonly Passwords $passwords,
	) {
	}


	public function authenticate(string $username, string $password): IIdentity
	{
		$user = $this->users->findByUsername($username);

		if ($user === null || !$this->passwords->verify($password, (string) $user['password_hash'])) {
			throw new AuthenticationException('Nesprávné uživatelské jméno nebo heslo.');
		}

		$id = (int) $user['id'];

		if ($this->passwords->needsRehash((string) $user['password_hash'])) {
			$this->users->updatePasswordHash($id, $this->passwords->hash($password));
		}

		return new SimpleIdentity($id, [self::ROLE_ADMIN], ['username' => (string) $user['username']]);
	}
}
