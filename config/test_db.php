<?php

$db = require __DIR__ . '/db.php';
// Тестовая БД — отдельная схема dance_test на том же сервере, что и приложение.
// Параметры подключения берутся из переменных окружения (см. config/db.php).
$db['dsn'] = 'mysql:host=' . getenv('DB_HOST') . ';port=' . getenv('DB_PORT') . ';dbname=dance_test';

return $db;
