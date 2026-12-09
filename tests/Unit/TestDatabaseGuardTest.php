<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\TestDatabaseGuard;

class TestDatabaseGuardTest extends TestCase
{
    private const MYSQL = [
        'driver' => 'mysql',
        'host' => '127.0.0.1',
        'database' => 'meu_saldo_certo_test',
        'username' => 'laravel_test',
    ];

    public function test_disposable_databases_are_allowed(): void
    {
        TestDatabaseGuard::ensureDisposable(['driver' => 'sqlite', 'database' => ':memory:'], false);
        TestDatabaseGuard::ensureDisposable(self::MYSQL, true);
        TestDatabaseGuard::ensureDisposable(['driver' => 'mariadb'] + self::MYSQL, true);
        $this->addToAssertionCount(3);
    }

    #[DataProvider('unsafeConnections')]
    public function test_unsafe_connections_are_rejected(array $connection, bool $allowMysql): void
    {
        $this->expectException(RuntimeException::class);

        TestDatabaseGuard::ensureDisposable($connection, $allowMysql);
    }

    public static function unsafeConnections(): array
    {
        return [
            'SQLite database file' => [['driver' => 'sqlite', 'database' => '/existing.sqlite'], false],
            'MySQL not opted in' => [self::MYSQL, false],
            'MariaDB not opted in' => [['driver' => 'mariadb'] + self::MYSQL, false],
            'remote MariaDB' => [['driver' => 'mariadb', 'host' => 'database.internal'] + self::MYSQL, true],
            'remote server' => [['host' => 'database.internal'] + self::MYSQL, true],
            'non-test schema' => [['database' => 'meu_saldo_certo'] + self::MYSQL, true],
            'root account' => [['username' => 'root'] + self::MYSQL, true],
            'socket override' => [['unix_socket' => '/tmp/mysql.sock'] + self::MYSQL, true],
            'database URL override' => [['url' => 'mysql://database.internal/saldo'] + self::MYSQL, true],
            'write connection override' => [['write' => ['host' => 'database.internal']] + self::MYSQL, true],
        ];
    }
}
