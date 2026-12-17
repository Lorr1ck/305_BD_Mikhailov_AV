<?php
require __DIR__ . '/../app.php';
$services = query('SELECT id,name FROM services ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
$name = field($_POST,'name');
$percent = field($_POST,'percent');
$skills = is_array($_POST['skills'] ?? null) ? $_POST['skills'] : [];
$error = save(function () use ($services,$name,$percent,$skills,$db) {
    check((bool)preg_match("/^[\\p{L}’'-]+(?: +[\\p{L}’'-]+){1,4}$/u", $name) && strlen($name)<=240, 'Укажите имя и фамилию.');
    check(filter_var($percent,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>100]])!==false, 'Укажите процент от 0 до 100.');
    check(count($skills)>0,'Выберите хотя бы одну услугу.');
    query('INSERT INTO employees(full_name,hired_on,salary_percent) VALUES(?,?,?)',[$name,date('Y-m-d'),$percent]);
    $id = $db->lastInsertId();
    foreach ($skills as $skill) {
        check(is_string($skill) && isset($services[$skill]),'Неизвестная услуга.');
        query('INSERT INTO employee_services VALUES(?,?)',[$id,$skill]);
    }
    return 'Мастер добавлен. Теперь назначьте ему смену в разделе «График».';
},'masters.php');
headerPage('Мастера',$error);
?>
<form method="post">
<input type="hidden" name="token" value="<?= h($_SESSION['token']) ?>">
<label>Имя и фамилия<input required name="name" placeholder="Иван Петров" maxlength="100" value="<?= h($name) ?>"></label>
<label>Доля от выручки, %<input type="number" name="percent" min="0" max="100" required value="<?= h($percent) ?>"></label>
<fieldset><legend>Услуги мастера</legend>
<?php foreach ($services as $id=>$service): ?>
<label><input type="checkbox" name="skills[]" value="<?= $id ?>" <?= in_array((string)$id,$skills,true)?'checked':'' ?>> <?= h($service) ?></label>
<?php endforeach; ?></fieldset>
<button>Добавить мастера</button>
</form>
<h2>Сотрудники и услуги</h2>
<section><table><tr><th>Мастер</th><th>Доля</th><th>Услуги</th></tr>
<?php foreach (query("SELECT e.*,group_concat(s.name, ', ') AS skills FROM employees e
JOIN employee_services x ON x.employee_id=e.id JOIN services s ON s.id=x.service_id
GROUP BY e.id ORDER BY e.id DESC") as $row): ?>
<tr><td><?= h($row['full_name']) ?></td><td><?= $row['salary_percent'] ?>%</td><td><?= h($row['skills']) ?></td></tr>
<?php endforeach; ?></table></section>
</main></body></html>
