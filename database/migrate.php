<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../lib/db.php';
$pdo = db(require __DIR__ . '/../config.php');
ensure_feature_tables($pdo);
echo "Таблицы избранного и черновиков готовы.\n";
