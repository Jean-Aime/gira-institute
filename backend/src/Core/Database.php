<?php

declare(strict_types=1);

namespace Gira\Core;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Thin PDO wrapper. Every query in the application goes through prepared
 * statements; identifiers are only ever interpolated from whitelisted names.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }
        try {
            self::$pdo = new PDO(DB_DSN, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            Response::error('The application database is unavailable.', 503);
        }
        return self::$pdo;
    }

    /** @return array<string,mixed>|null */
    public static function one(string $sql, array $params = []): ?array
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** @return list<array<string,mixed>> */
    public static function all(string $sql, array $params = []): array
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function scalar(string $sql, array $params = []): mixed
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        $value = $stmt->fetchColumn();
        return $value === false ? null : $value;
    }

    public static function execute(string $sql, array $params = []): int
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /** @return int inserted id */
    public static function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        $placeholders = array_map(static fn (string $c): string => ':' . $c, $columns);
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            self::identifier($table),
            implode(', ', array_map([self::class, 'identifier'], $columns)),
            implode(', ', $placeholders)
        );
        self::execute($sql, self::params($data));
        return (int) self::pdo()->lastInsertId();
    }

    /** @param array<string,mixed> $data */
    public static function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        if ($data === []) {
            return 0;
        }
        // Positional placeholders are used here because callers pass WHERE
        // clauses as "id = ?"; PDO cannot mix named and positional parameters
        // in a single prepared statement.
        $assignments = [];
        $values = [];
        foreach ($data as $column => $value) {
            $assignments[] = self::identifier((string) $column) . ' = ?';
            if (is_bool($value)) {
                $value = $value ? 1 : 0;
            } elseif (is_array($value)) {
                $value = self::encode($value);
            }
            $values[] = $value;
        }
        $sql = sprintf(
            'UPDATE %s SET %s WHERE %s',
            self::identifier($table),
            implode(', ', $assignments),
            $where
        );
        return self::execute($sql, array_merge($values, $whereParams));
    }

    public static function transaction(callable $callback): mixed
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function identifier(string $name): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
            throw new RuntimeException('Invalid SQL identifier: ' . $name);
        }
        return "`$name`";
    }

    /** @param array<string,mixed> $data @return array<string,mixed> */
    private static function params(array $data): array
    {
        $params = [];
        foreach ($data as $key => $value) {
            if (is_bool($value)) {
                $value = $value ? 1 : 0;
            }
            if (is_array($value)) {
                $value = self::encode($value);
            }
            $params[':' . $key] = $value;
        }
        return $params;
    }

    /**
     * Encode a column value as JSON.
     *
     * json_encode() returns false on malformed UTF-8, and false would otherwise
     * be written as the number 0 into a text column: the failure has to be an
     * error, never silent data loss.
     */
    private static function encode(array $value): string
    {
        try {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new RuntimeException('Could not encode a value for storage: ' . $e->getMessage());
        }
    }

    /** Column names of a table (used to keep generic CRUD honest). @return list<string> */
    public static function columns(string $table): array
    {
        static $cache = [];
        if (!isset($cache[$table])) {
            $rows = self::all(
                'SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
                [$table]
            );
            $cache[$table] = array_column($rows, 'COLUMN_NAME');
        }
        return $cache[$table];
    }
}
