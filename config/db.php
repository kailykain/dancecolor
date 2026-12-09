<?php
$passwordFile = getenv('DB_PASSWORD_FILE');
return [
    'class'    => \yii\db\Connection::class,
    'dsn'      => 'mysql:host=' . getenv('DB_HOST') . ';port=' . getenv('DB_PORT') . ';dbname=' . getenv('DB_NAME'),
    'username' => getenv('DB_USER'),
    'password' => $passwordFile && is_readable($passwordFile) ? trim(file_get_contents($passwordFile)) : getenv('DB_PASSWORD'),
    'charset'  => 'utf8mb4',

    // Schema cache options (for production environment)
    //'enableSchemaCache' => true,
    //'schemaCacheDuration' => 60,
    //'schemaCache' => 'cache',
];
