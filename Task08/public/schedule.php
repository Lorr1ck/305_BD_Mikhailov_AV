<?php
require __DIR__ . '/../app.php';
$today = date('Y-m-d');
$staff = query('SELECT id,full_name FROM employees WHERE dismissed_on IS NULL ORDER BY full_name')->fetchAll(PDO::FETCH_KEY_PAIR);
$master = field($_POST,'master');
$day = isset($_POST['day']) ? field($_POST,'day') : date('Y-m-d', strtotime('tomorrow'));
$start = isset($_POST['start']) ? field($_POST,'start') : '09:00';
$end = isset($_POST['end']) ? field($_POST,'end') : '18:00';
$error = save(function () use ($staff,$master,$day,$today,$start,$end) {
    check(isset($staff[$master]), 'Выберите мастера.');
    $date = DateTimeImmutable::createFromFormat('!Y-m-d',$day);
    check($date && $date->format('Y-m-d')===$day && $day >= $today,'Укажите корректную дату с сегодняшнего дня.');
    foreach ([$start,$end] as $time) {
        check((bool)preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/D',$time),'Проверьте часы и минуты.');
    }
    check($start < $end, 'Смена должна закончиться позже начала.');
    $from = "$day $start:00";
    $to = "$day $end:00";
    check($to > date('Y-m-d H:i:s'),'Смена уже закончилась.');
    check(!query('SELECT 1 FROM work_schedule WHERE employee_id=? AND starts_at<? AND ends_at>?',[$master,$to,$from])->fetchColumn(),
        'Смена пересекается с существующей.');
    query('INSERT INTO work_schedule(employee_id,starts_at,ends_at) VALUES(?,?,?)',[$master,$from,$to]);
    return 'Смена добавлена. Свободные часы доступны в разделе «Запись».';
},'schedule.php');
headerPage('График работы',$error);
?>
<form method="post">
<input type="hidden" name="token" value="<?= h($_SESSION['token']) ?>">
<label>Мастер<select name="master" required><option value="">Выберите мастера</option>
<?php foreach ($staff as $id=>$name): ?>
<option value="<?= $id ?>" <?= (string)$id===$master?'selected':'' ?>><?= h($name) ?></option>
<?php endforeach; ?></select></label>
<label>Дата смены<input type="date" name="day" min="<?= $today ?>" value="<?= h($day) ?>" required></label>
<label>Начало, МСК<input type="time" name="start" required value="<?= h($start) ?>"></label>
<label>Конец, МСК<input type="time" name="end" required value="<?= h($end) ?>"></label>
<button>Добавить смену</button>
</form>
<h2>Текущие и будущие смены</h2>
<section><table><tr><th>Дата</th><th>Мастер</th><th>Часы, МСК</th></tr>
<?php foreach (query('SELECT w.*, e.full_name FROM work_schedule w JOIN employees e ON w.employee_id=e.id
WHERE w.ends_at>? ORDER BY w.starts_at,e.full_name',[date('Y-m-d H:i:s')]) as $shift): ?>
<tr><td><?= date('d.m.Y',strtotime($shift['starts_at'])) ?></td><td><?= h($shift['full_name']) ?></td>
<td><?= substr($shift['starts_at'],11,5) ?>–<?= substr($shift['ends_at'],11,5) ?></td></tr>
<?php endforeach; ?></table></section>
</main></body></html>
