<?php

declare(strict_types=1);

namespace App\Model\User;

use App\Model\Convert;
use Dibi\Connection;

/** Blocks an IP address for a while after too many failed sign-ins. */
final class LoginThrottle
{
    private const MAX_FAILURES = 5;
    private const WINDOW_MINUTES = 15;
    private const TABLE = 'login_failures';

    public function __construct(
        private readonly Connection $db,
    ) {
    }

    public function isBlocked(string $ip): bool
    {
        $failures = $this->db->fetchSingle(
            'SELECT COUNT(*) FROM %n WHERE ip = %s AND attempted_at > NOW() - INTERVAL %i MINUTE',
            self::TABLE,
            $ip,
            self::WINDOW_MINUTES,
        );

        return Convert::toInt($failures) >= self::MAX_FAILURES;
    }

    public function recordFailure(string $ip): void
    {
        $this->db->query(
            'DELETE FROM %n WHERE attempted_at < NOW() - INTERVAL %i MINUTE',
            self::TABLE,
            self::WINDOW_MINUTES,
        );
        $this->db->query('INSERT INTO %n %v', self::TABLE, ['ip' => $ip]);
    }

    public function reset(string $ip): void
    {
        $this->db->query('DELETE FROM %n WHERE ip = %s', self::TABLE, $ip);
    }
}
