<?php
/**
 * Отправка отклика. Только исполнитель, только на открытое чужое задание,
 * только один отклик на задание.
 */

require __DIR__ . '/bootstrap.php';

$user = require_role('freelancer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('tasks.php');
}

csrf_verify();

$taskId = (int) ($_POST['task_id'] ?? 0);
$task = $taskId > 0 ? find_task($taskId) : null;

if (!$task) {
    flash('error', 'Задание не найдено.');
    redirect('tasks.php');
}

$back = 'task.php?id=' . $taskId;

if ($task['status'] !== 'open') {
    flash('error', 'Приём откликов по этому заданию закрыт.');
    redirect($back);
}

if ((int) $task['customer_id'] === (int) $user['id']) {
    flash('error', 'Нельзя откликаться на собственное задание.');
    redirect($back);
}

if (freelancer_response($taskId, (int) $user['id'])) {
    flash('info', 'Вы уже отправили отклик на это задание.');
    redirect($back);
}

$message = trim((string) ($_POST['message'] ?? ''));
$priceRaw = trim((string) ($_POST['price'] ?? ''));
$daysRaw = trim((string) ($_POST['days'] ?? ''));

$errors = [];

if (mb_strlen($message) < 30) {
    $errors['message'] = 'Расскажите о подходе подробнее — минимум 30 символов.';
} elseif (mb_strlen($message) > 1500) {
    $errors['message'] = 'Сообщение — до 1500 символов.';
}

if ($priceRaw === '' || !is_numeric($priceRaw)) {
    $errors['price'] = 'Укажите цену числом.';
} else {
    $price = (float) $priceRaw;
    if ($price <= 0) {
        $errors['price'] = 'Цена должна быть больше нуля.';
    } elseif ($price > 10000000) {
        $errors['price'] = 'Максимум — 10 000 000 ₸.';
    }
}

if ($daysRaw === '' || !ctype_digit($daysRaw)) {
    $errors['days'] = 'Укажите срок целым числом дней.';
} else {
    $days = (int) $daysRaw;
    if ($days < 1 || $days > 365) {
        $errors['days'] = 'Срок — от 1 до 365 дней.';
    }
}

if ($errors) {
    $_SESSION['response_errors'] = $errors;
    $_SESSION['old'] = ['message' => $message, 'price' => $priceRaw, 'days' => $daysRaw];
    redirect($back);
}

try {
    $stmt = db($config)->prepare(
        'INSERT INTO responses (task_id, freelancer_id, message, price, days, status, created_at)
         VALUES (?, ?, ?, ?, ?, "pending", ?)'
    );
    $stmt->execute([
        $taskId,
        (int) $user['id'],
        $message,
        number_format((float) $priceRaw, 2, '.', ''),
        (int) $daysRaw,
        date('Y-m-d H:i:s'),
    ]);
} catch (PDOException $e) {
    // Страховка на случай гонки: уникальный индекс (task_id, freelancer_id).
    if ($e->getCode() === '23000') {
        flash('info', 'Отклик на это задание уже отправлен.');
        redirect($back);
    }
    throw $e;
}

flash('success', 'Отклик отправлен. Заказчик увидит его в списке откликов на задание.');
redirect($back);
