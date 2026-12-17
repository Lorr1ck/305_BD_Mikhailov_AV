<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/database.php';

function textWidth(string $text): int
{
    return preg_match_all('/./u', $text);
}

function printTable(array $rows): void
{
    $widths = array_fill(0, count($rows[0]), 0);
    foreach ($rows as $row) {
        foreach ($row as $i => $cell) {
            $widths[$i] = max($widths[$i], textWidth($cell));
        }
    }
    $lines = array_map(fn($width) => str_repeat('─', $width + 2), $widths);
    print '┌' . implode('┬', $lines) . "┐\n";
    foreach ($rows as $index => $row) {
        print '│';
        foreach ($row as $i => $cell) {
            $padding = str_repeat(' ', $widths[$i] - textWidth($cell));
            print ' ' . ($i === 4 ? $padding . $cell : $cell . $padding) . ' │';
        }
        print PHP_EOL;
        if ($index === 0) {
            print '├' . implode('┼', $lines) . "┤\n";
        }
    }
    print '└' . implode('┴', $lines) . "┘\n";
}

try {
    $db = connectDatabase();
    $masters = getMasters($db);
    foreach ($masters as $id => $name) {
        print "$id — $name\n";
    }
    while (true) {
        print 'Номер мастера (Enter — все мастера): ';
        $line = fgets(STDIN);
        if ($line === false) {
            exit(1);
        }
        $masterId = trim($line);
        if (isValidMaster($masterId, $masters)) {
            break;
        }
        print "Неверный номер. Выберите мастера из списка.\n";
    }
    $jobs = getJobs($db, $masterId);
    if (!$jobs) {
        exit("Оказанных услуг нет.\n");
    }
    $rows = [['№ мастера', 'ФИО', 'Дата работы', 'Услуга', 'Стоимость, ₽']];
    foreach ($jobs as $job) {
        $rows[] = [(string) $job['master_id'], $job['full_name'], $job['work_date'],
                   $job['service'], formatPrice($job['price_kopecks'])];
    }
    printTable($rows);
} catch (RuntimeException $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
