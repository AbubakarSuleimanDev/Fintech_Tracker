<?php
/**
 * mysqli bootstrap and query helpers.
 */

// Dynamically load the correct config file based on the environment
$host = $_SERVER['HTTP_HOST'] ?? '';
if (strpos($host, 'localhost') !== false || strpos($host, '127.0.0.1') !== false) {
    // Local development (XAMPP)
    require_once __DIR__ . '/t_config.php';
} else {
    // Live production (InfinityFree)
    require_once __DIR__ . '/config.php';
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/**
 * Shared mysqli connection. Returns a cached handle per request.
 */
function db(): mysqli
{
    static $conn = null;
    if ($conn instanceof mysqli) {
        return $conn;
    }

    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        $conn->set_charset(DB_CHARSET);

        // Strict SQL mode: reject invalid data rather than silently truncate.
        $conn->query("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
        // Force Lagos timezone (+01:00, no DST) so DATETIME defaults match PHP.
        $conn->query("SET time_zone = '+01:00'");

        // Fail loudly if mysqlnd is missing (get_result() depends on it).
        if (stripos(mysqli_get_client_info(), 'mysqlnd') === false) {
            throw new RuntimeException(
                'mysqlnd driver is required. Enable extension=mysqli with mysqlnd in php.ini.'
            );
        }
    } catch (Throwable $e) {
        error_log('DB connection failed: ' . $e->getMessage());
        http_response_code(500);
        exit('Database unavailable. Please try again later.');
    }

    return $conn;
}

/**
 * Prepare, bind, execute, return statement.
 *
 * @param string $sql    SQL containing ? placeholders.
 * @param string $types  bind_param type string ('i','d','s','b').
 * @param array  $params Values in order.
 */
function db_execute(string $sql, string $types = '', array $params = []): mysqli_stmt
{
    $conn = db();
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        throw new RuntimeException('Prepare failed: ' . $conn->error);
    }
    if ($types !== '') {
        if (strlen($types) !== count($params)) {
            throw new InvalidArgumentException(
                "Type length ({$types}) != param count (" . count($params) . ")"
            );
        }
        // bind_param requires references — build a reference array.
        $refs = [];
        foreach ($params as $k => $v) {
            $refs[$k] = &$params[$k];
        }
        array_unshift($refs, $types);
        call_user_func_array([$stmt, 'bind_param'], $refs);
    }
    $stmt->execute();
    return $stmt;
}

/**
 * Fetch one row as assoc array, or null.
 */
function db_fetch_one(string $sql, string $types = '', array $params = []): ?array
{
    $stmt   = db_execute($sql, $types, $params);
    $result = $stmt->get_result();
    $row    = $result->fetch_assoc();
    $result->free();
    $stmt->close();
    return $row ?: null;
}

/**
 * Fetch all rows as assoc array.
 */
function db_fetch_all(string $sql, string $types = '', array $params = []): array
{
    $stmt   = db_execute($sql, $types, $params);
    $result = $stmt->get_result();
    $rows   = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
    $stmt->close();
    return $rows;
}

/**
 * Fetch a single scalar value (first column of first row).
 */
function db_fetch_value(string $sql, string $types = '', array $params = [])
{
    $stmt   = db_execute($sql, $types, $params);
    $result = $stmt->get_result();
    $row    = $result->fetch_row();
    $result->free();
    $stmt->close();
    return $row ? $row[0] : null;
}

/**
 * Execute a non-SELECT statement. Returns affected row count.
 */
function db_exec(string $sql, string $types = '', array $params = []): int
{
    $stmt     = db_execute($sql, $types, $params);
    $affected = $stmt->affected_rows;
    $stmt->close();
    return $affected;
}

/**
 * Last auto-increment id from the shared connection.
 */
function db_last_id(): int
{
    return (int) db()->insert_id;
}