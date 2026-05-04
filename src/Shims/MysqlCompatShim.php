<?php

declare(strict_types=1);

namespace Neuraldev\MysqlToPdo\Shims;

/**
 * Compatibility shims for gradual migration from mysql_* to PDO.
 *
 * These shims provide backward compatibility during the migration process,
 * allowing old code to continue working while new code uses PDO.
 *
 * ⚠️ IMPORTANT: These are TEMPORARY. Use only during migration.
 * Remove all shim usage once migration is complete.
 */
class MysqlCompatShim
{
    private static ?\PDO $pdo = null;
    private static ?array $lastResult = null;

    /**
     * Initialize the shim with a PDO connection.
     */
    public static function init(\PDO $pdo): void
    {
        self::$pdo = $pdo;
    }

    /**
     * Shim for mysql_connect().
     *
     * @deprecated Use new PDO() directly
     */
    public static function connect(string $host, string $user, string $pass): bool
    {
        try {
            self::$pdo = new \PDO("mysql:host={$host}", $user, $pass);
            return true;
        } catch (\PDOException $e) {
            trigger_error($e->getMessage(), E_USER_WARNING);
            return false;
        }
    }

    /**
     * Shim for mysql_select_db().
     *
     * @deprecated Specify dbname in DSN
     */
    public static function selectDb(string $dbname): bool
    {
        if (self::$pdo === null) {
            return false;
        }
        return self::$pdo->exec("USE {$dbname}") !== false;
    }

    /**
     * Shim for mysql_query() — converts to PDO::query().
     *
     * @deprecated Use PDO::query() or prepared statements
     */
    public static function query(string $sql): mixed
    {
        if (self::$pdo === null) {
            return false;
        }

        $result = self::$pdo->query($sql);

        if ($result === false) {
            return false;
        }

        self::$lastResult = $result->fetchAll(\PDO::FETCH_ASSOC);

        return !empty(self::$lastResult);
    }

    /**
     * Shim for mysql_fetch_assoc().
     *
     * @deprecated Use PDOStatement::fetch(PDO::FETCH_ASSOC)
     */
    public static function fetchAssoc(): ?array
    {
        if (self::$lastResult === null || empty(self::$lastResult)) {
            return null;
        }

        return array_shift(self::$lastResult);
    }

    /**
     * Shim for mysql_num_rows().
     *
     * @deprecated Use PDOStatement::rowCount()
     */
    public static function numRows(): int
    {
        return self::$lastResult ? count(self::$lastResult) : 0;
    }

    /**
     * Shim for mysql_real_escape_string().
     *
     * @deprecated Use prepared statements instead
     */
    public static function escapeString(string $value): string
    {
        if (self::$pdo === null) {
            return addslashes($value);
        }
        return self::$pdo->quote($value);
    }
}
