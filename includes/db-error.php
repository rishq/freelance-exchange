<?php
/** Страница ошибки подключения к базе данных. */
$dbError = $dbError ?? null;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Нет подключения к базе</title>
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<main id="main">
    <div class="container section">
        <p class="eyebrow">База данных недоступна</p>
        <h1 style="max-width: 20ch;">Приложение не может подключиться к MySQL</h1>
        <p class="lead">
            Проверьте, что сервер MySQL запущен, база создана, а параметры в <code>config.php</code> верны.
        </p>

        <div class="form-card mt-3" style="max-width: 640px;">
            <h3 style="font-size: 1.1rem;">Что сделать по шагам</h3>
            <ol style="font-size: .92rem; color: var(--color-text-soft); margin-bottom: 0;">
                <li>Запустить MySQL (XAMPP → MySQL → Start).</li>
                <li>Проверить <code>host</code>, <code>port</code>, <code>user</code>, <code>pass</code> в <code>config.php</code>.</li>
                <li>Для существующей базы выполнить <code>php database/migrate.php</code> с правом создания таблиц.</li>
                <li>Только для пустой базы использовать <code>php database/install.php</code>. Установщик удаляет прежние данные.</li>
            </ol>
        </div>

        <?php if ($dbError): ?>
            <p class="mono muted mt-3" style="font-size: .78rem; max-width: 80ch;">
                Техническая информация: <?= htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
