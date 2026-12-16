<?php
declare(strict_types=1);

function connectDatabase(): PDO
{
    $path = __DIR__ . '/sto.sqlite';
    if (!is_file($path)) {
        throw new RuntimeException('Сначала выполните php init.php');
    }
    $db = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $db->exec('PRAGMA query_only = ON');
    return $db;
}

function getMasters(PDO $db): array
{
    $query = $db->prepare("
        SELECT id, full_name FROM employees
        ORDER BY substr(full_name, instr(full_name, ' ') + 1), id
    ");
    $query->execute();
    return $query->fetchAll(PDO::FETCH_KEY_PAIR);
}

function isValidMaster(mixed $value, array $masters): bool
{
    return is_string($value) && ($value === '' ||
        (preg_match('/^[0-9]+$/D', $value) && isset($masters[$value])));
}

function getJobs(PDO $db, string $masterId): array
{
    $sql = "
        SELECT employee_id AS master_id, full_name,
               strftime('%d.%m.%Y', completed_at) AS work_date,
               service, revenue_kopecks AS price_kopecks
        FROM work_report";
    if ($masterId !== '') {
        $sql .= ' WHERE employee_id = :master_id';
    }
    // В Task06 ФИО хранится в формате «Имя Фамилия».
    $sql .= " ORDER BY substr(full_name, instr(full_name, ' ') + 1), completed_at, id";
    $query = $db->prepare($sql);
    if ($masterId !== '') {
        $query->bindValue(':master_id', (int) $masterId, PDO::PARAM_INT);
    }
    $query->execute();
    return $query->fetchAll();
}

function formatPrice(int $kopecks): string
{
    return sprintf('%d,%02d', intdiv($kopecks, 100), $kopecks % 100);
}
