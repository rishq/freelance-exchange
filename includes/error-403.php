<?php
/**
 * Страница 403. Самодостаточная разметка: файл подключается из функции,
 * поэтому не рассчитывает на переменные страницы.
 */
$forbiddenText = $forbidden_message ?? 'У вас нет прав на эту страницу.';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 — Доступ запрещён</title>
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="index.php">
            <span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span><span></span></span>
            <span><span class="brand-name">Подряд</span><span class="brand-tag">фриланс-биржа</span></span>
        </a>
    </div>
</header>
<main id="main">
    <div class="container section">
        <p class="eyebrow">Ошибка 403</p>
        <h1 style="max-width: 18ch;">Доступ запрещён</h1>
        <p class="lead"><?= htmlspecialchars($forbiddenText, ENT_QUOTES, 'UTF-8') ?></p>
        <p class="muted" style="font-size: .9rem; max-width: 52ch;">
            Проверка роли выполняется на сервере: страница не откроется, даже если ввести адрес вручную.
        </p>
        <div class="flex gap-1 flex-wrap mt-3">
            <a class="btn btn--dark" href="dashboard.php">В свой кабинет</a>
            <a class="btn btn--outline" href="tasks.php">К заданиям</a>
        </div>
    </div>
</main>
</body>
</html>
