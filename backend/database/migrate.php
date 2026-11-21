<?php

declare(strict_types=1);

/**
 * Ordered, idempotent migration runner.
 *
 *   php backend/database/migrate.php          # apply pending migrations
 *   php backend/database/migrate.php --status # show what is pending
 *
 * The institution's existing schema is the baseline; files here only add to it.
 */

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../src/Core/Database.php';
require __DIR__ . '/../src/Core/Response.php';

use Gira\Core\Database;

Database::execute(
    'CREATE TABLE IF NOT EXISTS `schema_migrations` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `migration` varchar(255) NOT NULL,
        `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_schema_migrations` (`migration`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
);

$applied = array_column(Database::all('SELECT migration FROM schema_migrations'), 'migration');
$files = glob(__DIR__ . '/migrations/*.sql') ?: [];
sort($files);

$statusOnly = in_array('--status', $argv ?? [], true);
$pending = 0;

foreach ($files as $file) {
    $name = basename($file);
    if (in_array($name, $applied, true)) {
        continue;
    }
    $pending++;
    if ($statusOnly) {
        echo "PENDING  $name\n";
        continue;
    }

    $sql = str_replace(["\r\n", "\r"], "\n", (string) file_get_contents($file));
    // Strip line comments, then split statements. The migrations intentionally
    // avoid stored routines and delimiter changes.
    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
    $statements = array_filter(
        array_map('trim', preg_split('/;\s*\n/', $sql) ?: []),
        static fn (string $s): bool => $s !== ''
    );

    // MySQL/MariaDB implicitly commit DDL, so migrations are applied statement
    // by statement and every migration is written to be safely re-runnable
    // (CREATE TABLE IF NOT EXISTS / idempotent INSERT ... ON DUPLICATE KEY).
    try {
        foreach ($statements as $statement) {
            $statement = rtrim(trim($statement), ';');
            if ($statement !== '') {
                // Some statements (EXECUTE of a prepared SELECT, for example)
                // return a result set. It must be drained before the next
                // statement runs, otherwise MySQL fails the following query
                // with "Cannot execute queries while other unbuffered queries
                // are active" and the migration is left half-applied.
                $result = Database::pdo()->query($statement);
                if ($result instanceof \PDOStatement) {
                    $result->fetchAll();
                    $result->closeCursor();
                }
            }
        }
        Database::insert('schema_migrations', ['migration' => $name]);
        echo "APPLIED  $name\n";
    } catch (\Throwable $e) {
        fwrite(STDERR, "FAILED   $name\n  " . $e->getMessage() . "\n");
        exit(1);
    }
}

if ($statusOnly) {
    echo $pending === 0 ? "All migrations are applied.\n" : "$pending migration(s) pending.\n";
} else {
    echo $pending === 0 ? "Database is up to date.\n" : "Applied $pending migration(s).\n";
}
