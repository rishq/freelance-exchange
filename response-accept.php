<?php
/**
 * Выбор исполнителя. Задание переходит в «В работе», остальные отклики отклоняются.
 * Всё в одной транзакции: либо приняли одного и закрыли приём, либо ничего не изменилось.
 */

require __DIR__ . '/bootstrap.php';

$user = require_role('customer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}

csrf_verify();

$taskId = (int) ($_POST['task_id'] ?? 0);
$responseId = (int) ($_POST['response_id'] ?? 0);
$task = $taskId > 0 ? find_task($taskId) : null;

if (!$task) {
    flash('error', 'Задание не найдено.');
    redirect('dashboard.php');
}

$back = 'task.php?id=' . $taskId;

// Право собственности проверяем на сервере, а не в интерфейсе.
if ((int) $task['customer_id'] !== (int) $user['id']) {
    http_response_code(403);
    flash('error', 'Выбирать исполнителя может только автор задания.');
    redirect('dashboard.php');
}

if ($task['status'] !== 'open') {
    flash('error', 'Задание уже не в статусе «Открыто»: приём откликов закрыт.');
    redirect($back);
}

$stmt = db($config)->prepare('SELECT * FROM responses WHERE id = ? AND task_id = ? LIMIT 1');
$stmt->execute([$responseId, $taskId]);
$response = $stmt->fetch();

if (!$response || $response['status'] !== 'pending') {
    flash('error', 'Этот отклик недоступен для выбора.');
    redirect($back);
}

$pdo = db($config);
$pdo->beginTransaction();

try {
    $now = date('Y-m-d H:i:s');

    $accept = $pdo->prepare('UPDATE responses SET status = "accepted" WHERE id = ? AND status = "pending"');
    $accept->execute([$responseId]);

    if ($accept->rowCount() !== 1) {
        throw new RuntimeException('Отклик уже обработан.');
    }

    $reject = $pdo->prepare(
        'UPDATE responses SET status = "rejected" WHERE task_id = ? AND id <> ? AND status = "pending"'
    );
    $reject->execute([$taskId, $responseId]);

    $update = $pdo->prepare(
        'UPDATE tasks
         SET status = "in_progress", freelancer_id = ?, started_at = ?, updated_at = ?
         WHERE id = ? AND status = "open"'
    );
    $update->execute([(int) $response['freelancer_id'], $now, $now, $taskId]);

    if ($update->rowCount() !== 1) {
        throw new RuntimeException('Задание уже изменилось.');
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    flash('error', 'Не удалось выбрать исполнителя: ' . $e->getMessage());
    redirect($back);
}

flash('success', 'Исполнитель выбран. Задание перешло в статус «В работе», приём откликов закрыт.');
redirect($back);
