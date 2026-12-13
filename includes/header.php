<?php
/**
 * Шапка сайта. Ожидает: $pageTitle, $active (необязательно), $pageDescription.
 */

$pageTitle = $pageTitle ?? $config['app']['name'];
$active = $active ?? '';
$headerUser = current_user();
$flashMessages = flash_pull();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> — <?= e($config['app']['name']) ?></title>
    <meta name="description" content="<?= e($pageDescription ?? 'Фриланс-биржа «Подряд»: заказчики публикуют задания, исполнители отправляют отклики и получают работу.') ?>">
    <meta name="theme-color" content="#f6f3ec">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;450;500;600&family=JetBrains+Mono:wght@400;500&family=Lora:ital,wght@0,400;0,500;0,600;1,400;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/app.css">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' fill='%2312100e'/%3E%3Crect x='7' y='7' width='8' height='8' fill='%23f6f3ec'/%3E%3Crect x='17' y='7' width='8' height='8' fill='%23b23a1f'/%3E%3Crect x='7' y='17' width='8' height='8' fill='%23b23a1f'/%3E%3C/svg%3E">
</head>
<body>
<a class="skip-link" href="#main">Перейти к содержимому</a>

<header class="site-header" data-header>
    <div class="container header-inner">
        <a class="brand" href="index.php" aria-label="Подряд — на главную">
            <span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span><span></span></span>
            <span>
                <span class="brand-name">Подряд</span>
                <span class="brand-tag">фриланс-биржа</span>
            </span>
        </a>

        <nav class="nav" id="primary-nav" aria-label="Основная навигация">
            <a href="tasks.php"<?= $active === 'tasks' ? ' aria-current="page"' : '' ?>>Задания</a>
            <?php if ($headerUser): ?>
                <a href="favorites.php"<?= $active === 'favorites' ? ' aria-current="page"' : '' ?>>Избранное</a>
                <a class="nav-auth" href="profile.php"<?= $active === 'profile' ? ' aria-current="page"' : '' ?>>Мой профиль</a>
            <?php else: ?>
                <a href="index.php#how">Как это работает</a>
            <?php endif; ?>
            <?php if ($headerUser && $headerUser['role'] === 'customer'): ?>
                <a href="task-new.php"<?= $active === 'new' ? ' aria-current="page"' : '' ?>>Опубликовать задание</a>
            <?php endif; ?>
            <?php if ($headerUser): ?>
                <a href="dashboard.php"<?= $active === 'dashboard' ? ' aria-current="page"' : '' ?>>Мой кабинет</a>
            <?php else: ?>
                <a class="nav-auth" href="login.php"<?= $active === 'login' ? ' aria-current="page"' : '' ?>>Войти</a>
                <a class="nav-auth" href="register.php"<?= $active === 'register' ? ' aria-current="page"' : '' ?>>Регистрация</a>
            <?php endif; ?>
        </nav>

        <div class="header-actions">
            <?php if ($headerUser): ?>
                <a class="user-chip" href="profile.php" aria-label="Мой профиль" title="Мой профиль">
                    <?= avatar($headerUser['name'], $headerUser['avatar']) ?>
                    <span>
                        <span class="user-chip-name"><?= e($headerUser['name']) ?></span>
                        <span class="user-chip-role"><?= e(role_label($headerUser['role'])) ?></span>
                    </span>
                </a>
                <form class="inline-form" action="logout.php" method="post">
                    <?= csrf_field() ?>
                    <button class="btn btn--ghost btn--sm" type="submit" title="Выйти из аккаунта">
                        <?= icon('logout') ?>
                        <span class="visually-hidden">Выйти</span>
                    </button>
                </form>
            <?php else: ?>
                <a class="btn btn--ghost btn--sm btn--header-login" href="login.php">Войти</a>
                <a class="btn btn--primary btn--sm" href="register.php">Регистрация</a>
            <?php endif; ?>

            <button class="nav-toggle" type="button" aria-label="Меню" aria-expanded="false" aria-controls="primary-nav" data-nav-toggle>
                <span></span>
            </button>
        </div>
    </div>
</header>

<main id="main">
    <?php if ($flashMessages): ?>
        <div class="container" style="padding-top: 20px;">
            <?php foreach ($flashMessages as $message): ?>
                <?php
                $alertIcon = match ($message['type']) {
                    'success' => 'check-circle',
                    'error' => 'alert',
                    'warning' => 'alert',
                    default => 'info',
                };
                ?>
                <div class="alert alert--<?= e($message['type']) ?>" role="status">
                    <?= icon($alertIcon) ?>
                    <p><?= e($message['message']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
