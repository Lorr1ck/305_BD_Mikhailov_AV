<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$path = __DIR__ . '/sto.sqlite';
if (file_exists($path)) {
    exit("База уже существует. Данные сохранены.\n");
}
$sql = file_get_contents(__DIR__ . '/db_init.sql');
if ($sql === false) {
    exit(1);
}
try {
    $db = new PDO('sqlite:' . $path);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec($sql);
    print "База СТО создана.\n";
} catch (PDOException $error) {
    unset($db);
    if (is_file($path)) {
        unlink($path);
    }
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
