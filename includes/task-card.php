<?php
/**
 * Карточка задания. Ожидает $task (строка из find_tasks()).
 */
$status = task_status($task['status']);
$responses = (int) ($task['responses_total'] ?? 0);
?>
<article class="task-card reveal">
    <div class="task-card-top">
        <span class="tag"><?= e($task['category_name']) ?></span>
        <?php if (current_user()): ?>
            <?php include __DIR__ . '/favorite.php'; ?>
        <?php else: ?>
            <span class="mono muted">#<?= str_pad((string) $task['id'], 4, '0', STR_PAD_LEFT) ?></span>
        <?php endif; ?>
    </div>

    <h3><a href="task.php?id=<?= (int) $task['id'] ?>"><?= e($task['title']) ?></a></h3>
    <p><?= e(excerpt($task['description'], 128)) ?></p>

    <div class="task-card-meta">
        <span class="task-card-price"><?= money($task['budget']) ?></span>
        <?php if ($task['status'] === 'open'): ?>
            <span class="meta-item"><?= icon('clock') ?> <?= e(deadline_short($task['deadline'])) ?></span>
        <?php else: ?>
            <span class="status <?= e($status['class']) ?>"><?= e($status['label']) ?></span>
        <?php endif; ?>
        <span class="meta-item"><?= icon('users') ?>
            <?= $responses ?> <?= e(plural($responses, ['отклик', 'отклика', 'откликов'])) ?>
        </span>
    </div>
</article>
