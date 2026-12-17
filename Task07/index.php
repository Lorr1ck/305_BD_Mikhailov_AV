<?php
declare(strict_types=1);
require_once __DIR__ . '/database.php';

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$masters = [];
$jobs = [];
$error = '';
$masterId = $_GET['master_id'] ?? '';
try {
    $db = connectDatabase();
    $masters = getMasters($db);
    if (isValidMaster($masterId, $masters)) {
        $jobs = getJobs($db, $masterId);
    } else {
        http_response_code(400);
        $error = 'Неверный номер. Выберите мастера из списка.';
    }
} catch (RuntimeException $exception) {
    http_response_code(500);
    error_log($exception->getMessage());
    $error = 'Не удалось прочитать базу. Проверьте, выполнена ли команда php init.php.';
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Оказанные услуги · СТО</title>
    <style>
        * { box-sizing: border-box }
        body { margin: 0; font: 16px/1.5 system-ui, sans-serif; color: #172d3e; background: #f3f6f8 }
        main { width: min(1100px, 94%); margin: 6vh auto }
        small { color: #00685d; font-weight: 700; letter-spacing: .1em }
        h1 { margin: 6px 0 24px; font-size: clamp(26px, 4vw, 40px) }
        form { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; margin-bottom: 26px }
        select, button { max-width: 100%; font: inherit; padding: 9px 15px; border-radius: 7px }
        select { background: white; border: 1px solid #afbdc8; color: inherit }
        button { background: #00685d; color: white; border: 0; cursor: pointer }
        button:hover { background: #004f47 }
        section { overflow-x: auto; background: white; border-radius: 12px; border: 1px solid #dce4ea }
        table { width: 100%; border-collapse: collapse; text-align: left }
        th, td { padding: 15px; white-space: nowrap }
        th { background: #20394c; color: white; font-size: 14px }
        td { border-top: 1px solid #e2e9ee }
        tr:hover { background: #eef9f6 }
        :is(th,td):last-child { text-align: right; font-variant-numeric: tabular-nums }
        [role=alert] { color: #a12624 }
    </style>
</head>
<body>
<main>
    <small>СТО / ЖУРНАЛ РАБОТ</small>
    <h1>Оказанные услуги</h1>
    <form method="get">
        <label for="master">Мастер</label>
        <select id="master" name="master_id">
            <option value="">Все мастера</option>
            <?php foreach ($masters as $id => $name): ?>
                <option value="<?= (int) $id ?>" <?= (string) $id === $masterId ? 'selected' : '' ?>>
                    № <?= (int) $id ?> — <?= escape($name) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Показать</button>
    </form>
    <?php if ($error !== ''): ?>
        <p role="alert"><?= escape($error) ?></p>
    <?php elseif (!$jobs): ?>
        <p>Оказанных услуг нет.</p>
    <?php else: ?>
        <section aria-label="Список оказанных услуг">
            <table>
                <thead>
                <tr>
                    <th>№ мастера</th><th>ФИО</th><th>Дата работы</th><th>Услуга</th><th>Стоимость, ₽</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($jobs as $job): ?>
                    <tr>
                        <td><?= (int) $job['master_id'] ?></td>
                        <td><?= escape($job['full_name']) ?></td>
                        <td><?= escape($job['work_date']) ?></td>
                        <td><?= escape($job['service']) ?></td>
                        <td><?= formatPrice($job['price_kopecks']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
        <p>Количество услуг — <?= count($jobs) ?></p>
    <?php endif; ?>
</main>
</body>
</html>
