<?php

declare(strict_types=1);

namespace BlendShelf\Data;

use PDO;
use PDOStatement;
use Throwable;

final class Database
{
    private PDO $pdo;

    public function __construct(string $filename)
    {
        $driver = class_exists(\Pdo\Sqlite::class) ? \Pdo\Sqlite::class : PDO::class;
        $this->pdo = new $driver('sqlite:' . $filename, options: [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->pdo->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000;');
        $fold = static fn (string $text): string => mb_strtolower($text, 'UTF-8');
        $compatible = static fn (?string $min, string $version): bool =>
            $min !== null && version_compare($min, $version . '.9999', '<=');
        if ($this->pdo instanceof \Pdo\Sqlite) {
            $this->pdo->createFunction('fold', $fold, 1);
            $this->pdo->createFunction('compatible', $compatible, 2);
        } else {
            $this->pdo->sqliteCreateFunction('fold', $fold, 1);
            $this->pdo->sqliteCreateFunction('compatible', $compatible, 2);
        }
    }

    public function run(string $sql, array $parameters = []): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        foreach (array_values($parameters) as $index => $value) {
            $type = match (true) {
                $value === null => PDO::PARAM_NULL,
                is_int($value) => PDO::PARAM_INT,
                default => PDO::PARAM_STR,
            };
            $statement->bindValue($index + 1, $value, $type);
        }
        $statement->execute();

        return $statement;
    }

    public function one(string $sql, array $parameters = [], ?string $model = null): array|object|null
    {
        $row = $this->run($sql, $parameters)->fetch();

        return $row === false ? null : ($model === null ? $row : new $model(...$row));
    }

    public function many(string $sql, array $parameters = [], ?string $model = null): array
    {
        $rows = $this->run($sql, $parameters)->fetchAll();

        return $model === null ? $rows : array_map(static fn (array $row) => new $model(...$row), $rows);
    }

    public function insert(string $sql, array $parameters = []): int
    {
        $this->run($sql, $parameters);

        return (int) $this->pdo->lastInsertId();
    }

    public function transaction(callable $operation): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $result = $operation();
            $this->pdo->commit();
            return $result;
        } catch (Throwable $failure) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $failure;
        }
    }

    public function initialize(string $schema): void
    {
        $this->changeSchema(0, Schema::VERSION, fn () => $this->pdo->exec($schema));
    }

    public function changeSchema(int $from, int $to, callable $operation): void
    {
        if ($this->schemaVersion() !== $from) {
            return;
        }
        $this->pdo->exec('BEGIN IMMEDIATE');
        try {
            if ($this->schemaVersion() === $from) {
                $operation();
                $this->pdo->exec('PRAGMA user_version = ' . $to);
            }
            $this->pdo->exec('COMMIT');
        } catch (Throwable $failure) {
            $this->pdo->exec('ROLLBACK');
            throw $failure;
        }
    }

    private function schemaVersion(): int
    {
        return (int) $this->pdo->query('PRAGMA user_version')->fetchColumn();
    }
}
