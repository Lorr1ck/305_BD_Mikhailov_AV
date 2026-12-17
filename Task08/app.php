<?php
declare(strict_types=1);
date_default_timezone_set('Europe/Moscow');
session_start();
$_SESSION['token'] ??= bin2hex(random_bytes(24));
$db = new PDO('sqlite:' . __DIR__ . '/data/sto.sqlite', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
]);
$db->exec('PRAGMA foreign_keys=ON; PRAGMA busy_timeout=4000');

function query(string $sql, array $params = []): PDOStatement
{
    global $db;
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

// Даты демонстрационных смен привязаны к первому запуску.
if (!query('SELECT 1 FROM work_schedule LIMIT 1')->fetchColumn()) {
    $db->exec('BEGIN IMMEDIATE');
    if (!query('SELECT 1 FROM work_schedule LIMIT 1')->fetchColumn()) {
        for ($i = 1; $i <= 3; $i++) {
            $day = date('Y-m-d', strtotime("+$i days"));
            foreach (query('SELECT id FROM employees') as $employee) {
                query('INSERT INTO work_schedule(employee_id,starts_at,ends_at) VALUES(?,?,?)',
                    [$employee['id'], "$day 09:00:00", "$day 18:00:00"]);
            }
        }
    }
    $db->exec('COMMIT');
}

function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function field(array $input, string $key): string
{
    return is_string($input[$key] ?? null) ? trim($input[$key]) : '';
}

function check(bool $valid, string $message): void
{
    if (!$valid) throw new InvalidArgumentException($message);
}

function save(callable $action, string $redirect): string
{
    global $db;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return '';
    if (!hash_equals($_SESSION['token'], field($_POST, 'token'))) return 'Обновите страницу и повторите ввод.';
    try {
        $db->exec('BEGIN IMMEDIATE');
        $message = $action();
        $db->exec('COMMIT');
        $_SESSION['notice'] = $message;
        header('Location: ' . $redirect, true, 303);
        exit;
    } catch (Throwable $e) {
        try { $db->exec('ROLLBACK'); } catch (PDOException) {}
        if ($e instanceof InvalidArgumentException) return $e->getMessage();
        error_log($e->getMessage());
        return 'Не удалось сохранить данные. Проверьте доступность времени и повторите попытку.';
    }
}

function headerPage(string $title, string $error = ''): void
{
    $notice = $_SESSION['notice'] ?? '';
    unset($_SESSION['notice']);
    require __DIR__ . '/header.php';
}
