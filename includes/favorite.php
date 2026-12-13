<?php
if (!current_user()) {
    return;
}
$saved = !empty($task['is_favorite']);
$label = $saved ? 'Убрать из избранного' : 'Добавить в избранное';
?>
<form class="favorite-form" action="favorites.php" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="task_id" value="<?= (int) $task['id'] ?>">
    <input type="hidden" name="action" value="<?= $saved ? 'remove' : 'add' ?>">
    <button class="favorite-button" type="submit" aria-pressed="<?= $saved ? 'true' : 'false' ?>"
            title="<?= $label ?>" aria-label="<?= e($label . ' — ' . $task['title']) ?>">
        <?= icon('heart') ?>
    </button>
</form>
