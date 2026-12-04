<?php
/**
 * Завершение работы. Доступно автору задания и только из статуса «В работе».
 */

require __DIR__ . '/bootstrap.php';

$user = require_role('customer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}

csrf_verify();

$taskId = (int) ($_POST['task_id'] ?? 0);
$task = $taskId > 0 ? find_task($taskId) : null;

if (!$task) {
    flash('error', 'Задание не найдено.');
    redirect('dashboard.php');
}

$back = 'task.php?id=' . $taskId;

if ((int) $task['customer_id'] !== (int) $user['id']) {
    http_response_code(403);
    flash('error', 'Завершить задание может только его автор.');
    redirect('dashboard.php');
}

if ($task['status'] !== 'in_progress') {
    flash('error', 'Завершить можно только задание в статусе «В работе».');
    redirect($back);
}

$now = date('Y-m-d H:i:s');
$stmt = db($config)->prepare(
    'UPDATE tasks SET status = "completed", completed_at = ?, updated_at = ? WHERE id = ? AND status = "in_progress"'
);
$stmt->execute([$now, $now, $taskId]);

if ($stmt->rowCount() !== 1) {
    flash('error', 'Статус задания уже изменился. Обновите страницу.');
    redirect($back);
}

flash('success', 'Работа завершена. Задание закрыто, исполнитель видит результат в своём кабинете.');
redirect($back);
