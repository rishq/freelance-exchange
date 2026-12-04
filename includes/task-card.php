<?php
/**
 * Карточка задания. Ожидает $task (строка из find_tasks()).
 */
$status = task_status($task['status']);
$responses = (int) ($task['responses_total'] ?? 0);
?>
<a class="task-card reveal" href="task.php?id=<?= (int) $task['id'] ?>">
    <div class="task-card-top">
        <span class="tag"><?= e($task['category_name']) ?></span>
        <span class="mono muted">#<?= str_pad((string) $task['id'], 4, '0', STR_PAD_LEFT) ?></span>
    </div>

    <h3><?= e($task['title']) ?></h3>
    <p><?= e(excerpt($task['description'], 128)) ?></p>

    <div class="task-card-meta">
        <span class="task-card-price"><?= e(money($task['budget'])) ?></span>
        <span class="meta-item"><?= icon('clock') ?> <?= e(deadline_short($task['deadline'])) ?></span>
        <span class="meta-item"><?= icon('users') ?>
            <?= $responses ?> <?= e(plural($responses, ['отклик', 'отклика', 'откликов'])) ?>
        </span>
    </div>
</a>
