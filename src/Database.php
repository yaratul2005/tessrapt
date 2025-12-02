<?php

namespace Chatopia;

use PDO;
use PDOException;

/**
 * Database Connection Manager
 * Handles all database operations with security best practices
 */
class Database
{
    private static ?PDO $connection = null;
    private static array $config = [];

    /**
     * Initialize database connection
     */
    public static function initialize(array $config): void
    {
        self::$config = $config;
        self::connect();
    }

    /**
     * Get database connection
     */
    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            self::connect();
        }
        return self::$connection;
    }

    /**
     * Connect to database
     */
    private static function connect(): void
    {
        try {
            $dsn = sprintf(
                "mysql:host=%s;port=%d;dbname=%s;charset=%s",
                self::$config['host'] ?? 'localhost',
                self::$config['port'] ?? 3306,
                self::$config['database'] ?? 'chatopia',
                self::$config['charset'] ?? 'utf8mb4'
            );

            self::$connection = new PDO(
                $dsn,
                self::$config['username'] ?? 'root',
                self::$config['password'] ?? '',
                self::$config['options'] ?? []
            );
        } catch (PDOException $e) {
            throw new \RuntimeException('Database connection failed: ' . $e->getMessage());
        }
    }

    /**
     * Execute a query with prepared statement
     */
    public static function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = self::getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Fetch single row
     */
    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = self::query($sql, $params);
        return $stmt->fetch() ?: null;
    }

    /**
     * Fetch all rows
     */
    public static function fetchAll(string $sql, array $params = []): array
    {
        $stmt = self::query($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * Insert record and return last ID
     */
    public static function insert(string $table, array $data): string
    {
        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $table,
            implode(', ', $columns),
            implode(', ', $placeholders)
        );

        self::query($sql, array_values($data));
        return self::getConnection()->lastInsertId();
    }

    /**
     * Update records
     */
    public static function update(string $table, array $data, array $where): int
    {
        $setClauses = array_map(fn($k) => "$k = ?", array_keys($data));
        $whereExpressions = array_map(fn($k) => "$k = ?", array_keys($where));

        $sql = sprintf(
            'UPDATE %s SET %s WHERE %s',
            $table,
            implode(', ', $setClauses),
            implode(' AND ', $whereExpressions)
        );

        $params = array_merge(array_values($data), array_values($where));
        $stmt = self::query($sql, $params);

        return $stmt->rowCount();
    }

    /**
     * Delete records
     */
    public static function delete(string $table, array $where): int
    {
        $whereExpressions = array_map(fn($k) => "$k = ?", array_keys($where));

        $sql = sprintf(
            'DELETE FROM %s WHERE %s',
            $table,
            implode(' AND ', $whereExpressions)
        );

        $stmt = self::query($sql, array_values($where));
        return $stmt->rowCount();
    }

    /**
     * Start transaction
     */
    public static function beginTransaction(): void
    {
        self::getConnection()->beginTransaction();
    }

    /**
     * Commit transaction
     */
    public static function commit(): void
    {
        self::getConnection()->commit();
    }

    /**
     * Rollback transaction
     */
    public static function rollback(): void
    {
        self::getConnection()->rollback();
    }
}
