<?php
if (PHP_SAPI !== 'cli') exit;
$file = __DIR__ . '/data/sto.sqlite';
if (file_exists($file)) exit("База уже существует.\n");
$db = new PDO('sqlite:' . $file);
$db->exec(file_get_contents(__DIR__ . '/data/schema.sql'));
print "База создана.\n";
