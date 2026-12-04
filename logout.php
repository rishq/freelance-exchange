<?php
/**
 * Выход. Только POST с CSRF-токеном — ссылкой аккаунт не разлогинить.
 */

require __DIR__ . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

csrf_verify();
logout_user();

flash('success', 'Вы вышли из аккаунта.');
redirect('index.php');
