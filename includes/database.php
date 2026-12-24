<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', cfg('DB_HOST', '127.0.0.1'), cfg('DB_PORT', '3306'), cfg('DB_NAME', 'greensphere_db'));
        $pdo = new PDO($dsn, cfg('DB_USER', 'root'), cfg('DB_PASS', ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '" . date('P') . "', sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO'");
    }
    return $pdo;
}

/** Run a prepared statement. Every query in the app goes through here. */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}
function one(string $sql, array $params = []): ?array
{
    return q($sql, $params)->fetch() ?: null;
}
function all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}
function val(string $sql, array $params = []): mixed
{
    return q($sql, $params)->fetchColumn();
}

/** Insert or update a row. Column names come from code, never from the request. */
function save(string $table, array $data, ?int $id = null): int
{
    $cols = array_keys($data);
    if ($id === null) {
        q("INSERT INTO `$table` (`" . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($data));
        return (int) db()->lastInsertId();
    }
    q("UPDATE `$table` SET " . implode(',', array_map(static fn($c) => "`$c`=?", $cols)) . ' WHERE id=?', [...array_values($data), $id]);
    return $id;
}

/** Run work atomically; any exception rolls everything back. */
function tx(callable $fn): mixed
{
    db()->beginTransaction();
    try {
        $result = $fn();
        db()->commit();
        return $result;
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $e;
    }
}
