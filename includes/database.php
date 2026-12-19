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

                // Connection profiles: only the live database (see config.php).
                // On the Hostinger server DB_HOST is 'localhost'; 127.0.0.1 is tried as it's loopback twin.
                // There is deliberately NO fallback to a local XAMPP database.
                $rawProfiles = [
                    [
                        'host' => DB_HOST,
                        'port' => DB_PORT,
                        'name' => DB_NAME,
                        'user' => DB_USER,
                        'pass' => DB_PASS
                    ]
                ];
                if (DB_HOST === 'localhost') {
                    $rawProfiles[] = [
                        'host' => '127.0.0.1',
                        'port' => DB_PORT,
                        'name' => DB_NAME,
                        'user' => DB_USER,
                        'pass' => DB_PASS
                    ];
                }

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
                    // Pre-flight check prevents frozen page loads if host is unreachable.
                    // Local hosts answer instantly; a remote host (e.g. srv1192.hstgr.io) needs longer.
                    $isLocalHost = in_array($prof['host'], ['localhost', '127.0.0.1'], true);
                    $sock = @fsockopen($prof['host'], (int)$prof['port'], $errno, $errstr, $isLocalHost ? 0.3 : 3.0);
                    if (!$sock) {
                        self::$connectionError = "Cannot reach {$prof['host']}:{$prof['port']} ({$errstr})";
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
                        // Remote MySQL (local XAMPP -> Hostinger) can take ~6s to log in: allow longer,
                        // and reuse the connection across requests (persistent) so the wait is paid once.
                        $profOptions = $options;
                        $profOptions[PDO::ATTR_TIMEOUT] = $isLocalHost ? 2 : 10;
                        if (!$isLocalHost) {
                            $profOptions[PDO::ATTR_PERSISTENT] = true;
                        }
                        self::$instance = new PDO($dsn, $prof['user'], $prof['pass'], $profOptions);
                        self::$instance->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;");
                        self::$activeDriver = 'mysql';
                        self::$connectionError = null;
                        return self::$instance;
                    } catch (PDOException $e) {
                        self::$connectionError = $e->getMessage();
                        // Try next profile
                    }
                }

                // MySQL selected but unreachable: never switch silently to another database
                self::failMysqlConnection();
                return null;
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

    /**
     * Stop the web request with a clear message when the live MySQL database cannot be reached.
     * (CLI scripts just get null back and can read getError().)
     */
    private static function failMysqlConnection(): void {
        $error = self::$connectionError ?? 'Unknown error';
        error_log('OrderPrintex DB connection failed: ' . $error);
        if (PHP_SAPI === 'cli') {
            return;
        }
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        if (!headers_sent()) {
            http_response_code(503);
            header('Content-Type: text/html; charset=utf-8');
            header('Retry-After: 60');
        }
        $isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
        echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Database unavailable</title></head>'
           . '<body style="font-family:system-ui,sans-serif;background:#0c0c0c;color:#F5F1E8;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0">'
           . '<div style="max-width:560px;padding:2rem;border:1px solid #40351E;border-radius:12px;background:#141414">'
           . '<h1 style="color:#FFD76A;font-size:1.4rem;margin:0 0 .75rem">Database connection failed</h1>'
           . '<p style="color:#B8B1A3;line-height:1.6;margin:0">The site could not connect to it's database. Please try again in a minute.</p>';
        if ($isLocal) {
            // Details only for the developer on this machine
            echo '<pre style="white-space:pre-wrap;margin:1rem 0 0;padding:.75rem;background:#0c0c0c;border-radius:6px;color:#fca5a5;font-size:.8rem">'
               . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</pre>'
               . '<p style="color:#B8B1A3;font-size:.85rem;line-height:1.6;margin:.75rem 0 0">Local check: hPanel &rarr; Databases &rarr; Remote MySQL &rarr; add your current IPv4.</p>';
        }
        echo '</div></body></html>';
        exit;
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

