<?php
/**
 * Настройки приложения.
 *
 * Для XAMPP/OpenServer обычно достаточно изменить только port (3306)
 * и, при необходимости, логин/пароль пользователя MySQL.
 */

return [
    'db' => [
        'host'    => getenv('DB_HOST') ?: '127.0.0.1',
        'port'    => (int) (getenv('DB_PORT') ?: 3306),
        'name'    => getenv('DB_NAME') ?: 'freelance_exchange',
        'user'    => getenv('DB_USER') ?: 'freelance',
        'pass'    => getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'freelance',
        'charset' => 'utf8mb4',
    ],

    'app' => [
        'name'    => 'Подряд',
        'tagline' => 'Фриланс-биржа',
        'debug'   => true,
    ],
];
