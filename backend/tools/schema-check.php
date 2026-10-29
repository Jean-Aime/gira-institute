<?php
/**
 * Schema and query drift check.
 *
 *   php backend/tools/schema-check.php            # schema + API SQL
 *   php backend/tools/schema-check.php --all      # also legacy PHP pages
 *   php backend/tools/schema-check.php --verbose  # list unverifiable statements
 *   php backend/tools/schema-check.php --schema   # schema comparison only
 *
 * Point it at another database (a staging or production host) without editing
 * config/database.php:
 *
 *   php backend/tools/schema-check.php \
 *       --host=db.example.com --db=gira_elearning --user=gira_ro --password=...
 *
 * Prefer GIRA_DB_PASSWORD in the environment over --password, which lands in
 * shell history. Use a read-only account: the checker only reads metadata and
 * runs EXPLAIN, but a least-privilege login is the right habit for production.
 *
 * Two independent checks:
 *
 *   1. Structure — `backend/migrations/000_baseline.sql` plus every numbered
 *      migration is the schema this checkout expects. Every table and column it
 *      declares must exist in the connected database.
 *
 *   2. Queries — every literal SQL statement in the API (and, with --all, the
 *      legacy pages) is parsed by MySQL with EXPLAIN. A column or table the
 *      code names but the database does not have fails here, which is exactly
 *      the class of bug that made the React profile and resource screens fatal.
 *
 * Exit code 0 when both checks pass, 1 when anything drifted. Statements built
 * at runtime are reported as unverifiable rather than failed: they cannot be
 * checked without executing the page.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once __DIR__ . '/../../config/database.php';

$root = realpath(__DIR__ . '/../..');
$options = getopt('', ['all', 'verbose', 'schema', 'host::', 'db::', 'user::', 'password::', 'port::']);
$scanAll = isset($options['all']);
$verbose = isset($options['verbose']);
$schemaOnly = isset($options['schema']);

/**
 * Connect to the configured database, or to the one named on the command line.
 * Without overrides this is the same connection every other page uses.
 */
function connect(array $options): ?PDO
{
    $host = $options['host'] ?? null;
    $name = $options['db'] ?? null;
    $user = $options['user'] ?? null;
    $pass = $options['password'] ?? (getenv('GIRA_DB_PASSWORD') ?: null);
    $port = $options['port'] ?? null;

    if ($host === null && $name === null && $user === null) {
        return (new Database())->getConnection();
    }

    $dsn = 'mysql:host=' . ($host ?: 'localhost');
    if ($port !== null) {
        $dsn .= ';port=' . (int)$port;
    }
    $dsn .= ';dbname=' . ($name ?: 'gira_elearning');

    try {
        $pdo = new PDO($dsn, $user ?: 'root', $pass ?? '');
        $pdo->exec('set names utf8');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch (PDOException $e) {
        fwrite(STDERR, 'Cannot connect to ' . $dsn . ': ' . $e->getMessage() . "\n");
        return null;
    }
}

$db = connect($options);
if (!$db) {
    fwrite(STDERR, "Cannot connect to the database.\n");
    exit(1);
}

$targetName = $db->query('SELECT DATABASE()')->fetchColumn();
$targetHost = $db->query('SELECT @@hostname')->fetchColumn();
echo "Database: {$targetName} @ {$targetHost}\n";

$failures = 0;
$warnings = 0;

/* ---------------------------------------------------------------- structure */

/**
 * Columns the baseline + migrations declare, keyed by table.
 *
 * @return array<string, array<string, true>>
 */
function expected_schema(string $root): array
{
    $files = [__DIR__ . '/../migrations/000_baseline.sql'];
    foreach (glob(__DIR__ . '/../migrations/[0-9][0-9][0-9]_*.sql') as $file) {
        if (!str_contains($file, '000_baseline')) {
            $files[] = $file;
        }
    }

    $schema = [];
    foreach ($files as $file) {
        $sql = file_get_contents($file);
        if ($sql === false) {
            continue;
        }

        // Comments describe migrations ("... ran this ALTER TABLE on every
        // page"); parsing them invents tables. Strip them first.
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);
        $sql = preg_replace('/\/\*.*?\*\//s', '', $sql);

        // CREATE TABLE `name` ( ... ) — capture column definition lines.
        if (preg_match_all('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?([a-z0-9_]+)`?\s*\((.*?)\n\)\s*ENGINE/is', $sql, $tables, PREG_SET_ORDER)) {
            foreach ($tables as $table) {
                $name = strtolower($table[1]);
                $schema[$name] = $schema[$name] ?? [];
                foreach (explode("\n", $table[2]) as $line) {
                    // Skip table constraints; accept quoted or bare column names.
                    if (preg_match('/^\s*(?:PRIMARY\s+KEY|UNIQUE|KEY|INDEX|CONSTRAINT|FOREIGN)\b/i', $line)) {
                        continue;
                    }
                    if (preg_match('/^\s*`?([a-z0-9_]+)`?\s+(?:INT|BIGINT|SMALLINT|TINYINT|VARCHAR|CHAR|TEXT|LONGTEXT|MEDIUMTEXT|DATETIME|TIMESTAMP|DATE|DECIMAL|FLOAT|DOUBLE|ENUM|SET|JSON|BLOB|LONGBLOB|MEDIUMBLOB|TIME|YEAR|BIT|VARBINARY|BINARY)/i', $line, $col)) {
                        $schema[$name][strtolower($col[1])] = true;
                    }
                }
            }
        }

        // ALTER TABLE `name` ADD [COLUMN] `col` ...
        if (preg_match_all('/ALTER\s+TABLE\s+`?([a-z0-9_]+)`?\s+([^;]+);/i', $sql, $alters, PREG_SET_ORDER)) {
            foreach ($alters as $alter) {
                $name = strtolower($alter[1]);
                $schema[$name] = $schema[$name] ?? [];
                if (preg_match_all('/\bADD\s+(?:COLUMN\s+)?(?:IF\s+NOT\s+EXISTS\s+)?(?!CONSTRAINT\b|KEY\b|INDEX\b|UNIQUE\b|PRIMARY\b|FOREIGN\b)`?([a-z0-9_]+)`?\s+/i', $alter[2], $added)) {
                    foreach ($added[1] as $col) {
                        $schema[$name][strtolower($col)] = true;
                    }
                }
            }
        }
    }

    return $schema;
}

echo "== structure ==\n";

$expected = expected_schema($root);
$liveTables = [];
foreach ($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
    $liveTables[strtolower($table)] = true;
}

$missingTables = array_diff(array_keys($expected), array_keys($liveTables));
foreach ($missingTables as $table) {
    echo "  MISSING TABLE  $table\n";
    $failures++;
}

foreach ($expected as $table => $columns) {
    if (!isset($liveTables[$table])) {
        continue;
    }
    $liveColumns = [];
    $stmt = $db->prepare(
        'SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $stmt->execute([$table]);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $col) {
        $liveColumns[strtolower($col)] = true;
    }

    foreach (array_keys($columns) as $col) {
        if (!isset($liveColumns[$col])) {
            echo "  MISSING COLUMN $table.$col\n";
            $failures++;
        }
    }

    foreach (array_keys($liveColumns) as $col) {
        if (!isset($columns[$col])) {
            echo "  EXTRA COLUMN   $table.$col (not in baseline or migrations)\n";
            $warnings++;
        }
    }
}

echo "  " . count($expected) . " tables, " . array_sum(array_map('count', $expected)) . " columns expected\n";
echo "  " . $failures . " missing, " . $warnings . " unexpected\n\n";

if ($schemaOnly) {
    echo $failures === 0 ? "OK\n" : "DRIFT\n";
    exit($failures === 0 ? 0 : 1);
}

/* ------------------------------------------------------------------ queries */

/**
 * Literal SQL statements in a PHP file.
 *
 * token_get_all() is used rather than a regex so a quote inside a comment or a
 * variable interpolated into a string is visible: those statements are skipped
 * as unverifiable instead of producing nonsense.
 *
 * @return string[]
 */
function sql_statements(string $file): array
{
    $tokens = @token_get_all(file_get_contents($file));
    $strings = [];

    for ($i = 0, $n = count($tokens); $i < $n; $i++) {
        $token = $tokens[$i];

        if (is_array($token) && $token[0] === T_CONSTANT_ENCAPSED_STRING) {
            $strings[] = substr($token[1], 1, -1);
            continue;
        }
        if (is_array($token) && $token[0] === T_ENCAPSED_AND_WHITESPACE) {
            $strings[] = $token[1];
            continue;
        }
        if (is_array($token) && $token[0] === T_START_HEREDOC) {
            $body = '';
            for ($j = $i + 1; $j < $n && !(is_array($tokens[$j]) && $tokens[$j][0] === T_END_HEREDOC); $j++) {
                $body .= is_array($tokens[$j]) ? $tokens[$j][1] : $tokens[$j];
            }
            $strings[] = $body;
            $i = $j;
        }
    }

    $statements = [];
    foreach ($strings as $string) {
        // Interpolated or concatenated: not a literal statement.
        if (preg_match('/\$|\{\s*\$|\?\s*>/', $string)) {
            $statements[] = ['raw' => $string, 'verifiable' => false];
            continue;
        }
        foreach (explode(';', $string) as $part) {
            $trimmed = trim($part);
            if ($trimmed === '') {
                continue;
            }
            if (preg_match('/^(SELECT|INSERT|UPDATE|DELETE|REPLACE)\b/i', $trimmed)) {
                $statements[] = ['raw' => $trimmed, 'verifiable' => true];
            }
        }
    }

    return $statements;
}

/**
 * Replace placeholders with values that let MySQL resolve every identifier.
 */
function for_explain(string $sql): string
{
    $sql = preg_replace('/\bLIMIT\s+\?/i', 'LIMIT 1', $sql);
    $sql = preg_replace('/\bOFFSET\s+\?/i', 'OFFSET 0', $sql);
    $sql = preg_replace('/:[a-zA-Z_][a-zA-Z0-9_]*/', 'NULL', $sql);
    $sql = preg_replace('/\?/', 'NULL', $sql);
    return $sql;
}

$files = [];
if ($scanAll) {
    foreach (['backend/api', 'backend/student', 'backend/admin', 'api', 'student', 'admin'] as $dir) {
        foreach (glob(__DIR__ . '/../../' . $dir . '/*.php') ?: [] as $file) {
            $files[] = $file;
        }
        if ($dir === 'backend/api') {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../api'));
            foreach ($iterator as $file) {
                if ($file->isFile() && $file->getExtension() === 'php') {
                    $files[] = $file->getPathname();
                }
            }
        }
    }
} else {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../api'));
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }
}

$files = array_values(array_unique(array_map(function (string $file): string {
    return realpath($file) ?: $file;
}, $files)));
sort($files);

// Endpoints kept only for rollback: they were written against a schema shape
// that never shipped (the old lesson-progress model and shared_documents).
// They are unreachable from the SPA and are documented as legacy in
// docs/frontend-migration-inventory.md, so their SQL is not a contract.
$legacyOnly = [
    'backend/api/content-api.php',
    'backend/api/mark-downloaded.php',
];

$files = array_values(array_filter($files, function (string $file) use ($root, $legacyOnly): bool {
    $relative = str_replace('\\', '/', substr($file, strlen($root) + 1));
    return !in_array($relative, $legacyOnly, true);
}));

echo "== queries ==\n";

$checked = 0;
$unverifiable = 0;
$unknown = 0;
$byFile = [];
$legacyByFile = [];

foreach ($files as $file) {
    $relative = str_replace('\\', '/', substr($file, strlen($root) + 1));
    $isLegacy = !str_starts_with($relative, 'backend/api/');
    foreach (sql_statements($file) as $statement) {
        if (!$statement['verifiable']) {
            $unverifiable++;
            if ($verbose) {
                $snippet = preg_replace('/\s+/', ' ', trim(substr($statement['raw'], 0, 90)));
                echo "  unverifiable  $relative  $snippet\n";
            }
            continue;
        }

        $sql = for_explain($statement['raw']);
        try {
            $db->query('EXPLAIN ' . $sql);
            $checked++;
        } catch (Throwable $e) {
            $code = (string)$e->getCode();
            $message = $e->getMessage();

            if (str_starts_with($code, '42S22') || str_starts_with($code, '42S02')) {
                $unknown++;
                $snippet = preg_replace('/\s+/', ' ', substr($statement['raw'], 0, 120));
                if ($isLegacy) {
                    $legacyByFile[$relative][] = "$message\n      $snippet";
                } else {
                    $byFile[$relative][] = "$message\n      $snippet";
                }
            } elseif (str_starts_with($code, '42000') || str_starts_with($code, 'HY000')) {
                // Dynamic fragments, non-MySQL syntax, or a statement that needs
                // a value rather than NULL. Not drift.
                $unverifiable++;
                if ($verbose) {
                    $snippet = preg_replace('/\s+/', ' ', substr($statement['raw'], 0, 90));
                    echo "  unverifiable  $relative  $snippet\n      " . preg_replace('/\s+/', ' ', $message) . "\n";
                }
            } else {
                $unverifiable++;
                if ($verbose) {
                    echo "  unverifiable  $relative  " . preg_replace('/\s+/', ' ', $message) . "\n";
                }
            }
        }
    }
}

foreach ($byFile as $file => $messages) {
    echo "  UNKNOWN COLUMN/TABLE  $file\n";
    foreach ($messages as $message) {
        echo "      " . preg_replace('/\s+/', ' ', $message) . "\n";
    }
    $failures += count($messages);
}

if ($scanAll && $legacyByFile) {
    $legacyCount = array_sum(array_map('count', $legacyByFile));
    echo "\n  -- legacy pages (informational: superseded screens, not in the request path) --\n";
    foreach ($legacyByFile as $file => $messages) {
        echo "  LEGACY DRIFT  $file\n";
        foreach ($messages as $message) {
            echo "      " . preg_replace('/\s+/', ' ', $message) . "\n";
        }
    }
    echo "  $legacyCount statement(s) in superseded pages still name a column or table that no longer exists.\n";
    echo "  They are reported for visibility only; the React routes use backend/api/.\n";
}

echo "\n  $checked statements resolved, " . array_sum(array_map('count', $byFile)) . " in the API naming unknown columns/tables, $unverifiable unverifiable\n\n";

echo $failures === 0 ? "OK — schema and API queries match the database.\n" : "DRIFT — $failures problem(s) found.\n";
exit($failures === 0 ? 0 : 1);
