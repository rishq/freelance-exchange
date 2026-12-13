<?php
/**
 * Личный кабинет. Содержимое зависит от роли пользователя.
 */

require __DIR__ . '/bootstrap.php';

$user = require_login();

$isCustomer = $user['role'] === 'customer';
$pageTitle = 'Кабинет';
$active = 'dashboard';

if ($isCustomer) {
    $stats = customer_stats((int) $user['id']);
    $myTasks = customer_tasks((int) $user['id']);
    $stmt = db($config)->prepare('SELECT id, title, revision, updated_at FROM task_drafts
        WHERE customer_id = ? ORDER BY updated_at DESC, id DESC');
    $stmt->execute([$user['id']]);
    $drafts = $stmt->fetchAll();
} else {
    $stats = freelancer_stats((int) $user['id']);
    $myResponses = freelancer_responses((int) $user['id']);
    $openTasks = array_slice(find_tasks(['sort' => 'new']), 0, 3);
}

require __DIR__ . '/includes/header.php';
?>

<section class="dash-head">
    <div class="container">
        <p class="eyebrow"><?= e(role_label($user['role'])) ?> · кабинет</p>

        <div class="dash-title-row">
            <div class="dash-person">
                <?= avatar($user['name'], $user['avatar']) ?>
                <div>
                    <h1 style="margin-bottom: 6px;"><?= e($user['name']) ?></h1>
                    <p class="muted" style="margin: 0; font-size: .9rem;">
                        <?= e($user['headline'] ?: ($isCustomer ? 'Публикуйте задания и выбирайте исполнителей' : 'Ищите задания и отправляйте отклики')) ?>
                    </p>
                </div>
            </div>

            <div class="flex gap-1 flex-wrap">
                <a class="btn btn--outline" href="profile.php"><?= icon('edit') ?> Изменить профиль</a>
                <?php if ($isCustomer): ?>
                    <?php if ($drafts): ?>
                        <a class="btn btn--outline" href="#drafts">Черновики · <?= count($drafts) ?></a>
                    <?php endif; ?>
                    <a class="btn btn--primary" href="task-new.php"><?= icon('plus') ?> Новое задание</a>
                <?php else: ?>
                    <a class="btn btn--dark" href="tasks.php"><?= icon('search') ?> Найти задание</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($isCustomer): ?>
            <div class="stat-grid">
                <div class="stat">
                    <div class="stat-label">Всего заданий</div>
                    <div class="stat-value"><?= (int) $stats['total'] ?></div>
                </div>
                <div class="stat">
                    <div class="stat-label">Открыто</div>
                    <div class="stat-value"><?= (int) $stats['open_count'] ?></div>
                </div>
                <div class="stat">
                    <div class="stat-label">В работе</div>
                    <div class="stat-value"><?= (int) $stats['progress_count'] ?></div>
                </div>
                <div class="stat">
                    <div class="stat-label">Завершено</div>
                    <div class="stat-value"><?= (int) $stats['done_count'] ?></div>
                </div>
            </div>

            <p class="muted" style="font-size: .84rem; margin-top: -20px; margin-bottom: 32px;">
                Получено откликов: <b><?= (int) $stats['responses_total'] ?></b> ·
                Суммарный бюджет заданий: <b><?= money($stats['budget_total']) ?></b>
            </p>
        <?php else: ?>
            <div class="stat-grid">
                <div class="stat">
                    <div class="stat-label">Всего откликов</div>
                    <div class="stat-value"><?= (int) $stats['total'] ?></div>
                </div>
                <div class="stat">
                    <div class="stat-label">На рассмотрении</div>
                    <div class="stat-value"><?= (int) $stats['pending_count'] ?></div>
                </div>
                <div class="stat">
                    <div class="stat-label">Принято</div>
                    <div class="stat-value"><?= (int) $stats['accepted_count'] ?></div>
                </div>
                <div class="stat">
                    <div class="stat-label">Работ завершено</div>
                    <div class="stat-value"><?= (int) $stats['completed'] ?></div>
                </div>
            </div>

            <p class="muted" style="font-size: .84rem; margin-top: -20px; margin-bottom: 32px;">
                Сейчас в работе: <b><?= (int) $stats['in_work'] ?></b> ·
                Отклонено: <b><?= (int) $stats['rejected_count'] ?></b>
            </p>
        <?php endif; ?>
    </div>
</section>

<section class="section section--tight">
    <div class="container">
        <?php if ($isCustomer): ?>
            <?php if ($drafts): ?>
                <section id="drafts" class="drafts">
                    <div class="section-head">
                        <div>
                            <p class="eyebrow">Видны только вам</p>
                            <h2>Черновики</h2>
                        </div>
                    </div>
                    <?php foreach ($drafts as $draft): ?>
                        <?php $url = 'task-new.php?draft=' . (int) $draft['id']; ?>
                        <article class="row-card">
                            <div>
                                <h3><a href="<?= $url ?>"><?= e($draft['title'] !== '' ? $draft['title'] : 'Без названия') ?></a></h3>
                                <div class="row-meta">Сохранено <?= e(datetime_label($draft['updated_at'])) ?></div>
                            </div>
                            <div class="row-actions">
                                <a class="btn btn--outline btn--sm" href="<?= $url ?>"><?= icon('edit') ?> Продолжить</a>
                                <form action="<?= $url ?>" method="post" data-confirm="Удалить черновик? Восстановить его не получится.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="revision" value="<?= (int) $draft['revision'] ?>">
                                    <button class="btn btn--ghost btn--sm" type="submit" name="action" value="delete">Удалить</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>
            <div class="section-head" style="margin-bottom: 20px;">
                <div>
                    <p class="eyebrow">Мои задания</p>
                    <h2 style="font-size: 1.9rem;">Публикации и отклики</h2>
                </div>
                <a class="link-arrow" href="task-new.php">Новое задание <?= icon('arrow-right') ?></a>
            </div>

            <?php if ($myTasks): ?>
                <?php foreach ($myTasks as $task): ?>
                    <?php
                    $status = task_status($task['status']);
                    $newResponses = (int) $task['responses_new'];
                    ?>
                    <article class="row-card">
                        <div>
                            <h3>
                                <a href="task.php?id=<?= (int) $task['id'] ?>"><?= e($task['title']) ?></a>
                                <?php if ($newResponses > 0): ?>
                                    <span class="badge-count" title="Новые отклики"><?= $newResponses ?></span>
                                <?php endif; ?>
                            </h3>
                            <div class="row-meta">
                                <span class="status <?= e($status['class']) ?>"><?= e($status['label']) ?></span>
                                <span><?= e($task['category_name']) ?></span>
                                <span><?= money($task['budget']) ?></span>
                                <span>срок <?= e(short_date($task['deadline'])) ?></span>
                                <span><?= (int) $task['responses_total'] ?> <?= e(plural((int) $task['responses_total'], ['отклик', 'отклика', 'откликов'])) ?></span>
                            </div>
                        </div>
                        <div class="row-actions">
                            <a class="btn btn--outline btn--sm" href="task.php?id=<?= (int) $task['id'] ?>">
                                <?= $task['status'] === 'open' ? 'Отклики' : 'Открыть' ?>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty">
                    <?= icon('briefcase', 'empty-icon') ?>
                    <h3>Пока нет заданий</h3>
                    <p>Опубликуйте первое — оно появится в каталоге, и исполнители смогут откликнуться.</p>
                    <a class="btn btn--primary" href="task-new.php"><?= icon('plus') ?> Создать задание</a>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="section-head" style="margin-bottom: 20px;">
                <div>
                    <p class="eyebrow">Мои отклики</p>
                    <h2 style="font-size: 1.9rem;">Отклики и их статусы</h2>
                </div>
                <a class="link-arrow" href="tasks.php">Все задания <?= icon('arrow-right') ?></a>
            </div>

            <?php if ($myResponses): ?>
                <?php foreach ($myResponses as $response): ?>
                    <?php $status = response_status($response['status']); ?>
                    <article class="row-card">
                        <div>
                            <h3><a href="task.php?id=<?= (int) $response['task_id'] ?>"><?= e($response['task_title']) ?></a></h3>
                            <div class="row-meta">
                                <span class="status <?= e($status['class']) ?>"><?= e($status['label']) ?></span>
                                <span><?= e($response['category_name']) ?></span>
                                <span>заказчик: <?= e($response['customer_name']) ?></span>
                                <span>ваша цена: <?= money($response['price']) ?></span>
                                <span>срок: <?= (int) $response['days'] ?> <?= e(plural((int) $response['days'], ['день', 'дня', 'дней'])) ?></span>
                                <span>отправлен <?= e(short_date($response['created_at'])) ?></span>
                            </div>
                        </div>
                        <div class="row-actions">
                            <a class="btn btn--outline btn--sm" href="task.php?id=<?= (int) $response['task_id'] ?>">Открыть</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty">
                    <?= icon('inbox', 'empty-icon') ?>
                    <h3>Вы ещё не откликались</h3>
                    <p>Найдите задание по своей специализации и отправьте первый отклик: сообщение, цена и срок.</p>
                    <a class="btn btn--primary" href="tasks.php"><?= icon('search') ?> Смотреть задания</a>
                </div>
            <?php endif; ?>

            <?php if ($openTasks): ?>
                <div class="section-head mt-4" style="margin-bottom: 20px;">
                    <div>
                        <p class="eyebrow">Подборка</p>
                        <h2 style="font-size: 1.5rem;">Свежие задания</h2>
                    </div>
                </div>
                <div class="grid grid--3">
                    <?php foreach ($openTasks as $task): ?>
                        <?php include __DIR__ . '/includes/task-card.php'; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
