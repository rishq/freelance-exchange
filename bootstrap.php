<?php
/**
 * Точка входа для всех страниц: сессия, настройки, подключение к БД.
 */

declare(strict_types=1);

mb_internal_encoding('UTF-8');
date_default_timezone_set('Europe/Moscow');

$config = require __DIR__ . '/config.php';
$GLOBALS['config'] = $config;

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'path' => '/',
]);
session_name('podryad_session');
session_start();

require_once __DIR__ . '/lib/helpers.php';
require_once __DIR__ . '/lib/icons.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/data.php';

try {
    $pdo = db($config);
    if (empty($_SESSION['features_ready'])) {
        ensure_feature_tables($pdo);
        $_SESSION['features_ready'] = true;
    }
} catch (PDOException $e) {
    http_response_code(500);
    $dbError = $config['app']['debug'] ? $e->getMessage() : null;
    include __DIR__ . '/includes/db-error.php';
    exit;
}

$user = current_user();
