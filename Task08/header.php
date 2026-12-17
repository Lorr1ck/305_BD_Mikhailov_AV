<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · СТО</title>
<link href="style.css" rel="stylesheet">
</head>
<body>
<nav><a href="index.php">СТО / Сервис</a><a href="masters.php">Мастера</a><a href="schedule.php">График</a><a href="booking.php">Запись</a></nav>
<main>
<h1><?= h($title) ?></h1>
<?php if ($notice): ?><p class="notice" role="status"><?= h($notice) ?></p><?php endif; ?>
<?php if ($error): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>
