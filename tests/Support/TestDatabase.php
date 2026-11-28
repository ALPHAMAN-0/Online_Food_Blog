<?php

namespace Tests\Support;

use PDO;

// A throwaway MySQL database for the tests. Every run starts from schema.sql +
// hosting.sql + seed.sql, exactly like a fresh install.
final class TestDatabase
{
    private static ?PDO $pdo = null;

    // the same tables the app uses, children first
    public const TABLES = [
        'food_experience_comments', 'food_experience_posts', 'restaurant_reviews', 'reviews',
        'menu_items', 'restaurants', 'users', 'app_sessions', 'app_uploads',
    ];

    public static function env(): array
    {
        return [
            'DB_HOST' => getenv('TEST_DB_HOST') ?: '127.0.0.1',
            'DB_PORT' => getenv('TEST_DB_PORT') ?: '3399',
            'DB_USER' => getenv('TEST_DB_USER') ?: 'root',
            'DB_PASS' => getenv('TEST_DB_PASS') !== false ? getenv('TEST_DB_PASS') : 'testroot',
            'DB_NAME' => getenv('TEST_DB_NAME') ?: 'foodly_test',
            // TEST_DB_SSL=true to run the suite against a cloud database (e.g. TiDB)
            'DB_SSL'  => getenv('TEST_DB_SSL') ?: 'false',
        ];
    }

    // same connection code as the app (MVC/config/db.php)
    private static function connect(bool $with_db): PDO
    {
        $e = self::env();
        return db_connect([
            'host' => $e['DB_HOST'], 'port' => (int)$e['DB_PORT'], 'name' => $e['DB_NAME'],
            'user' => $e['DB_USER'], 'pass' => $e['DB_PASS'],
            'ssl' => filter_var($e['DB_SSL'], FILTER_VALIDATE_BOOLEAN), 'ssl_ca' => null,
        ], $with_db);
    }

    // drop + create the database and install everything (once per test run)
    public static function create(): void
    {
        $name = self::env()['DB_NAME'];
        if (!preg_match('/^[a-z0-9_]*test[a-z0-9_]*$/i', $name)) {
            throw new \RuntimeException("Refusing to wipe '$name': test database names must contain 'test'.");
        }
        $server = self::connect(false);
        $server->exec("DROP DATABASE IF EXISTS `$name`");
        $server->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        self::$pdo = null;
        (new \Installer(self::pdo(), self::installDir()))->install(true);
    }

    public static function pdo(): PDO
    {
        return self::$pdo ??= self::connect(true);
    }

    // back to the seeded state: empty every table, reset ids, load seed.sql again
    public static function reset(): void
    {
        $pdo = self::pdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach (self::TABLES as $t) {
            $pdo->exec("TRUNCATE TABLE `$t`");
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        (new \Installer($pdo, self::installDir()))->run_file('seed.sql');
    }

    public static function installDir(): string
    {
        return dirname(__DIR__, 2) . '/MVC/database';
    }

    public static function scalar(string $sql, array $params = []): mixed
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    public static function row(string $sql, array $params = []): array|false
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }
}
