<?php

declare(strict_types=1);

namespace App\Model\User;

use Dibi\Connection;
use Dibi\Row;

/** Database access for administrator accounts. */
final class UserRepository
{
	private const TABLE = 'users';


	public function __construct(
		private readonly Connection $db,
	) {
	}


	public function findByUsername(string $username): ?Row
	{
		return $this->db->fetch('SELECT * FROM %n WHERE username = %s', self::TABLE, $username);
	}


	public function exists(string $username): bool
	{
		return $this->findByUsername($username) !== null;
	}


	public function create(string $username, string $passwordHash): void
	{
		$this->db->query('INSERT INTO %n %v', self::TABLE, [
			'username' => $username,
			'password_hash' => $passwordHash,
		]);
	}


	public function updatePasswordHash(int $id, string $passwordHash): void
	{
		$this->db->query('UPDATE %n SET %a WHERE id = %i', self::TABLE, ['password_hash' => $passwordHash], $id);
	}
}
