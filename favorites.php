<?php
require __DIR__ . '/bootstrap.php';

$user = require_login();
$pdo = db($config);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $taskId = (int) ($_POST['task_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($taskId < 1 || !in_array($action, ['add', 'remove'], true)) {
        http_response_code(400);
        exit('Некорректное действие.');
    }

    if ($action === 'add') {
        $stmt = $pdo->prepare(
            'INSERT INTO favorites (user_id, task_id)
             SELECT ?, id FROM tasks WHERE id = ?
             ON DUPLICATE KEY UPDATE task_id = favorites.task_id'
        );
        $stmt->execute([$user['id'], $taskId]);
        if (!$stmt->rowCount() && !find_task($taskId)) {
            http_response_code(404);
            exit('Задание не найдено.');
        }
    } else {
        $stmt = $pdo->prepare('DELETE FROM favorites WHERE user_id = ? AND task_id = ?');
        $stmt->execute([$user['id'], $taskId]);
    }

    if (($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json') {
        header('Content-Type: application/json');
        echo json_encode(['saved' => $action === 'add']);
        exit;
    }
    flash('success', $action === 'add' ? 'Задание добавлено в избранное.' : 'Задание удалено из избранного.');
    redirect('favorites.php');
}

$stmt = $pdo->prepare(
    'SELECT t.*, c.name AS category_name, 1 AS is_favorite,
            (SELECT COUNT(*) FROM responses r WHERE r.task_id = t.id) AS responses_total
     FROM favorites f
     JOIN tasks t ON t.id = f.task_id
     JOIN categories c ON c.id = t.category_id
     WHERE f.user_id = ?
     ORDER BY f.created_at DESC, f.task_id DESC'
);
$stmt->execute([$user['id']]);
$tasks = $stmt->fetchAll();

$pageTitle = 'Избранное';
$active = 'favorites';
require __DIR__ . '/includes/header.php';
?>
<section class="section section--tight">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">Моя подборка</p>
                <h1>Избранное</h1>
            </div>
            <a class="link-arrow" href="tasks.php">Все задания <?= icon('arrow-right') ?></a>
        </div>
        <div class="grid grid--3" data-favorites>
            <?php foreach ($tasks as $task): ?>
                <?php include __DIR__ . '/includes/task-card.php'; ?>
            <?php endforeach; ?>
        </div>
        <div class="empty" data-favorites-empty <?= $tasks ? 'hidden' : '' ?>>
            <?= icon('heart', 'empty-icon') ?>
            <h3>Пока нет избранных заданий</h3>
            <p>Нажмите на сердечко в карточке задания, чтобы сохранить его здесь.</p>
            <a class="btn btn--dark" href="tasks.php">Перейти в каталог</a>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
