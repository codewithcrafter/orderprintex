<?php
/**
 * OrderPrintex - Database Connection & Helper Functions
 * PDO Prepared Statements with full SQL injection prevention.
 */

require_once __DIR__ . '/config.php';

class Database {
    private static ?PDO $instance = null;
    private static ?string $connectionError = null;
    private static string $activeDriver = 'sqlite';

    public static function getInstance(): ?PDO {
        if (self::$instance === null) {
            $driver = defined('DB_DRIVER') ? strtolower(DB_DRIVER) : 'sqlite';

            // Attempt MySQL if explicitly selected
            if ($driver === 'mysql') {
                $options = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::ATTR_TIMEOUT            => 2,
                ];

                // Connection profiles:
                // 1. Primary: Hostinger internal localhost (fastest & reliable on Hostinger server)
                // 2. Hostinger internal 127.0.0.1 loopback
                // 3. Configured DB_HOST (e.g. srv1192.hstgr.io for remote MySQL access)
                // 4. Local XAMPP fallback profiles
                $rawProfiles = [
                    [
                        'host' => 'localhost',
                        'port' => DB_PORT,
                        'name' => DB_NAME,
                        'user' => DB_USER,
                        'pass' => DB_PASS
                    ],
                    [
                        'host' => '127.0.0.1',
                        'port' => DB_PORT,
                        'name' => DB_NAME,
                        'user' => DB_USER,
                        'pass' => DB_PASS
                    ],
                    [
                        'host' => DB_HOST,
                        'port' => DB_PORT,
                        'name' => DB_NAME,
                        'user' => DB_USER,
                        'pass' => DB_PASS
                    ],
                    [
                        'host' => '127.0.0.1',
                        'port' => '3306',
                        'name' => 'orderprintex',
                        'user' => 'root',
                        'pass' => ''
                    ],
                    [
                        'host' => 'localhost',
                        'port' => '3306',
                        'name' => 'orderprintex',
                        'user' => 'root',
                        'pass' => ''
                    ],
                    [
                        'host' => '127.0.0.1',
                        'port' => '3306',
                        'name' => 'u836031502_orderprintex',
                        'user' => 'root',
                        'pass' => ''
                    ]
                ];

                // Deduplicate profiles by host+user+name
                $profilesToTry = [];
                $seen = [];
                foreach ($rawProfiles as $p) {
                    $key = $p['host'] . ':' . $p['port'] . ':' . $p['user'] . ':' . $p['name'];
                    if (!isset($seen[$key])) {
                        $seen[$key] = true;
                        $profilesToTry[] = $p;
                    }
                }

                foreach ($profilesToTry as $prof) {
                    // Pre-flight check (0.3s) prevents frozen page loads if host is unreachable
                    $sock = @fsockopen($prof['host'], (int)$prof['port'], $errno, $errstr, 0.3);
                    if (!$sock) {
                        continue;
                    }
                    fclose($sock);

                    try {
                        $dsn = sprintf(
                            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                            $prof['host'],
                            $prof['port'],
                            $prof['name'],
                            DB_CHARSET
                        );
                        self::$instance = new PDO($dsn, $prof['user'], $prof['pass'], $options);
                        self::$instance->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;");
                        self::$activeDriver = 'mysql';
                        self::$connectionError = null;
                        return self::$instance;
                    } catch (PDOException $e) {
                        self::$connectionError = $e->getMessage();
                        // Try next profile or fall through to SQLite
                    }
                }
            }

            // SQLite (Local zero-config or fallback)
            try {
                $sqlitePath = defined('DB_SQLITE_PATH') ? DB_SQLITE_PATH : (__DIR__ . '/../database/orderprintex.sqlite');
                if (!file_exists($sqlitePath)) {
                    // Auto-migrate if needed
                    $migrator = __DIR__ . '/../database/migrate.php';
                    if (file_exists($migrator)) {
                        require_once $migrator;
                    }
                }

                $pdo = new PDO('sqlite:' . $sqlitePath, null, null, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
                $pdo->exec("PRAGMA foreign_keys = ON;");
                self::$instance = $pdo;
                self::$activeDriver = 'sqlite';
                self::$connectionError = null;
            } catch (PDOException $e) {
                self::$connectionError = $e->getMessage();
                return null;
            }
        }
        return self::$instance;
    }

    public static function getActiveDriver(): string {
        if (self::$instance === null) {
            self::getInstance();
        }
        return self::$activeDriver;
    }

    public static function getError(): ?string {
        return self::$connectionError;
    }

    public static function isConnected(): bool {
        return self::getInstance() !== null;
    }
}

/**
 * Execute a prepared SQL statement with automatic SQLite/MySQL dialect compatibility
 */
function db_query(string $sql, array $params = []): ?PDOStatement {
    $db = Database::getInstance();
    if (!$db) {
        return null;
    }

    if (Database::getActiveDriver() === 'sqlite') {
        // Normalize common MySQL syntax to SQLite
        if (stripos($sql, 'SHOW TABLES') !== false) {
            $sql = "SELECT name as Tables_in_orderprintex, name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'";
        } elseif (preg_match('/^DESCRIBE\s+`?([a-zA-Z0-9_]+)`?/i', trim($sql), $m)) {
            $sql = "PRAGMA table_info(" . $m[1] . ")";
        }
    }

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/**
 * Fetch a single row
 */
function db_fetch_one(string $sql, array $params = []): ?array {
    $stmt = db_query($sql, $params);
    if (!$stmt) {
        return null;
    }
    $result = $stmt->fetch();
    return $result ?: null;
}

/**
 * Fetch all matching rows
 */
function db_fetch_all(string $sql, array $params = []): array {
    $stmt = db_query($sql, $params);
    if (!$stmt) {
        return [];
    }
    return $stmt->fetchAll();
}

/**
 * Execute an INSERT and return lastInsertId
 */
function db_insert(string $table, array $data): int {
    $db = Database::getInstance();
    if (!$db) {
        return 0;
    }
    $columns = array_keys($data);
    $placeholders = array_map(fn($col) => ':' . $col, $columns);

    $sql = sprintf(
        'INSERT INTO `%s` (`%s`) VALUES (%s)',
        $table,
        implode('`, `', $columns),
        implode(', ', $placeholders)
    );

    $stmt = $db->prepare($sql);
    $stmt->execute($data);
    return (int) $db->lastInsertId();
}

/**
 * Execute an UPDATE statement
 */
function db_update(string $table, array $data, string $whereClause, array $whereParams = []): int {
    $db = Database::getInstance();
    if (!$db) {
        return 0;
    }
    $setParts = [];
    $params = [];
    foreach ($data as $col => $val) {
        $setParts[] = sprintf('`%s` = :set_%s', $col, $col);
        $params['set_' . $col] = $val;
    }

    $sql = sprintf(
        'UPDATE `%s` SET %s WHERE %s',
        $table,
        implode(', ', $setParts),
        $whereClause
    );

    $mergedParams = array_merge($params, $whereParams);
    $stmt = $db->prepare($sql);
    $stmt->execute($mergedParams);
    return $stmt->rowCount();
}

/**
 * Execute a DELETE statement
 */
function db_delete(string $table, string $whereClause, array $whereParams = []): int {
    $db = Database::getInstance();
    if (!$db) {
        return 0;
    }
    $sql = sprintf('DELETE FROM `%s` WHERE %s', $table, $whereClause);
    $stmt = $db->prepare($sql);
    $stmt->execute($whereParams);
    return $stmt->rowCount();
}

/**
 * Database Transaction Helpers
 */
function db_begin_transaction(): bool {
    $db = Database::getInstance();
    return $db ? $db->beginTransaction() : false;
}

function db_commit(): bool {
    $db = Database::getInstance();
    return $db ? $db->commit() : false;
}

function db_rollback(): bool {
    $db = Database::getInstance();
    return $db ? $db->rollBack() : false;
}

