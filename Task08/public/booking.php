<?php
require __DIR__ . '/../app.php';
require __DIR__ . '/../slots.php';
$services = query('SELECT * FROM services ORDER BY name')->fetchAll(PDO::FETCH_UNIQUE);
$cars = query("SELECT c.id,c.model || ' · ' || c.plate || ' · ' || p.full_name
    FROM cars c JOIN clients p ON c.client_id=p.id ORDER BY c.id")->fetchAll(PDO::FETCH_KEY_PAIR);
$service = field($_GET,'service');
$master = field($_GET,'master');
$car = field($_GET,'car');
if (!isset($services[$service])) $service = '';
$staff = query('SELECT e.id,e.full_name FROM employees e
    JOIN employee_services x ON x.employee_id=e.id
    WHERE x.service_id=? AND (e.dismissed_on IS NULL OR e.dismissed_on>=?)
    ORDER BY e.full_name',[$service,date('Y-m-d')])->fetchAll(PDO::FETCH_KEY_PAIR);
if (!isset($staff[$master])) $master = '';
if (!isset($cars[$car])) $car = '';

$error = save(function () use ($service,$master,$car,$db) {
    check($service!=='' && $master!=='' && $car!=='','Проверьте услугу, мастера и автомобиль.');
    $start = field($_POST,'slot');
    // Повторная проверка под блокировкой защищает от двух одновременных записей.
    $slots = freeSlots($service,$master,$car);
    check(isset($slots[$start]),'Это время недоступно. Выберите другой интервал.');
    query('INSERT INTO appointments(car_id,employee_id,starts_at,ends_at) VALUES(?,?,?,?)',
        [$car,$master,$start,$slots[$start]]);
    query('INSERT INTO appointment_services(appointment_id,service_id) VALUES(?,?)',[$db->lastInsertId(),$service]);
    return 'Запись сохранена на ' . date('d.m.Y H:i',strtotime($start)) . ' МСК.';
},'index.php');
headerPage('Предварительная запись',$error);
?>
<form method="get">
<label>1. Услуга
<select name="service" required onchange="this.form.master.value=''; this.form.submit()">
<option value="">Выберите услугу</option>
<?php foreach ($services as $id=>$item): ?>
<option value="<?= $id ?>" <?= (string)$id===$service?'selected':'' ?>><?= h($item['name']) ?> · <?= $item['duration_minutes'] ?> мин · <?= number_format($item['price']/100,2,',',' ') ?> ₽</option>
<?php endforeach; ?></select></label>
<label>2. Мастер
<select name="master" <?= $service===''?'disabled':'' ?> onchange="this.form.submit()">
<option value="">Выберите мастера</option>
<?php foreach ($staff as $id=>$name): ?>
<option value="<?= $id ?>" <?= (string)$id===$master?'selected':'' ?>><?= h($name) ?></option>
<?php endforeach; ?></select></label>
<label>3. Автомобиль клиента
<select name="car" <?= $master===''?'disabled':'' ?> onchange="this.form.submit()">
<option value="">Выберите автомобиль</option>
<?php foreach ($cars as $id=>$name): ?>
<option value="<?= $id ?>" <?= (string)$id===$car?'selected':'' ?>><?= h($name) ?></option>
<?php endforeach; ?></select></label>
<noscript><button>Продолжить</button></noscript>
</form>
<?php if ($service && !$staff): ?>
<p>Эту услугу пока некому выполнить. Добавьте мастера.</p>
<?php elseif ($master && $car): ?>
<?php $slots = freeSlots($service,$master,$car); ?>
<?php if (!$slots): ?>
<p>Нет свободного времени. Выберите другого мастера или <a href="schedule.php">добавьте смену</a>.</p>
<?php else: ?>
<form method="post">
<input type="hidden" name="token" value="<?= h($_SESSION['token']) ?>">
<label>4. Свободное время, МСК
<select name="slot" required><option value="">Выберите дату и время</option>
<?php foreach ($slots as $start=>$end): ?>
<option value="<?= h($start) ?>"><?= date('d.m.Y · H:i',strtotime($start)) ?>–<?= substr($end,11,5) ?></option>
<?php endforeach; ?></select></label>
<button>Подтвердить запись</button>
</form>
<?php endif; ?>
<?php endif; ?>
</main></body></html>
