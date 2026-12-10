<?php

declare(strict_types=1);

namespace App\Model\User;

use App\Model\Convert;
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

        if ($user === null || !$this->passwords->verify($password, Convert::toString($user['password_hash']))) {
            throw new AuthenticationException('sign.error.invalid');
        }

        return new SimpleIdentity(
            Convert::toInt($user['id']),
            [self::ROLE_ADMIN],
            ['username' => Convert::toString($user['username'])],
        );
    }
}
