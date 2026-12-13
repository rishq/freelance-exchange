<?php
/**
 * Подключение к MySQL через PDO.
 */

declare(strict_types=1);

function db(array $config): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = $config['db'];
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $cfg['host'],
        $cfg['port'],
        $cfg['name'],
        $cfg['charset']
    );

    $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    return $pdo;
}

/** Проверяем старую установку один раз за сессию. На обновлённой базе права CREATE не нужны. */
function ensure_feature_tables(PDO $pdo): void
{
    $count = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name IN ('favorites', 'task_drafts')"
    )->fetchColumn();
    if ((int) $count < 2) {
        $pdo->exec(file_get_contents(__DIR__ . '/../database/features.sql'));
    }
}
