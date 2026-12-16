<?php
require __DIR__ . '/../app.php';
headerPage('Управление станцией');
?>
<div class="cards">
<a href="masters.php"><small>01 / Персонал</small><strong>Мастера →</strong>Добавить мастера и выбрать услуги</a>
<a href="schedule.php"><small>02 / Смены</small><strong>График →</strong>Указать рабочие дни и часы</a>
<a href="booking.php"><small>03 / Клиенты</small><strong>Запись →</strong>Подобрать свободное время</a>
</div>
<h2>Предстоящие записи</h2>
<?php
$bookings = query("SELECT a.*, e.full_name, s.name, c.model, c.plate FROM appointments a
    JOIN employees e ON e.id=a.employee_id JOIN cars c ON c.id=a.car_id
    JOIN appointment_services x ON x.appointment_id=a.id JOIN services s ON s.id=x.service_id
    WHERE a.status='planned' AND a.ends_at>? ORDER BY a.starts_at", [date('Y-m-d H:i:s')])->fetchAll();
?>
<?php if (!$bookings): ?><p>Пока нет записей. Выберите услугу в разделе «Запись».</p>
<?php else: ?>
<section><table><tr><th>Дата и время, МСК</th><th>Услуга</th><th>Мастер</th><th>Автомобиль</th></tr>
<?php foreach ($bookings as $b): ?>
<tr><td><?= date('d.m.Y H:i', strtotime($b['starts_at'])) ?>–<?= substr($b['ends_at'],11,5) ?></td>
<td><?= h($b['name']) ?></td><td><?= h($b['full_name']) ?></td><td><?= h($b['model'].' · '.$b['plate']) ?></td></tr>
<?php endforeach; ?></table></section>
<?php endif; ?>
</main></body></html>
