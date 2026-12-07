<?php

namespace Tests\Support;

use RuntimeException;

final class TestDatabaseGuard
{
    public static function ensureDisposable(array $connection, bool $allowMysql): void
    {
        if (! empty($connection['url']) || isset($connection['read']) || isset($connection['write'])) {
            throw new RuntimeException('Tests do not accept database URLs or read/write connection overrides.');
        }

        $driver = $connection['driver'] ?? null;
        $database = $connection['database'] ?? '';

        if ($driver === 'sqlite' && $database === ':memory:') {
            return;
        }

        if (in_array($driver, ['mysql', 'mariadb'], true) && $allowMysql
            && ($connection['host'] ?? null) === '127.0.0.1'
            && empty($connection['unix_socket'])
            && preg_match('/^[a-z0-9_]+_test$/iD', $database)
            && ! in_array(strtolower($connection['username'] ?? ''), ['', 'root'], true)) {
            return;
        }

        throw new RuntimeException(
            'Tests require in-memory SQLite or a disposable loopback MySQL/MariaDB database ending in _test '
            .'with a dedicated user and RUN_MYSQL_TESTS=1.',
        );
    }
}
