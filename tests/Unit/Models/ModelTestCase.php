<?php

namespace Tests\Unit\Models;

use PDO;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabase;

// Each model test runs inside a transaction that is rolled back afterwards,
// so tests start from the seed data and cannot affect each other.
abstract class ModelTestCase extends TestCase
{
    protected PDO $pdo;

    public static function setUpBeforeClass(): void
    {
        TestDatabase::reset();
    }

    protected function setUp(): void
    {
        $this->pdo = TestDatabase::pdo();
        $this->pdo->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    protected function rows(string $table, string $where = '1=1', array $params = []): int
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM $table WHERE $where");
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }
}
