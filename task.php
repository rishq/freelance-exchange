<?php
/**
 * Страница задания: описание, отклики, управление для заказчика.
 */

require __DIR__ . '/bootstrap.php';

$taskId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$task = $taskId > 0 ? find_task($taskId) : null;

if (!$task) {
    http_response_code(404);
    $pageTitle = 'Задание не найдено';
    require __DIR__ . '/includes/header.php';
    ?>
    <section class="section">
        <div class="container">
            <p class="eyebrow">Ошибка 404</p>
            <h1>Такого задания нет</h1>
            <p class="lead">Возможно, ссылка устарела или задание удалено. Откройте каталог — там всё актуальное.</p>
            <a class="btn btn--dark mt-2" href="tasks.php">К открытым заданиям <?= icon('arrow-right') ?></a>
        </div>
    </section>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$status = task_status($task['status']);
$isOwner = $user !== null && (int) $user['id'] === (int) $task['customer_id'];
$isFreelancer = $user !== null && $user['role'] === 'freelancer';
$myResponse = $isFreelancer ? freelancer_response($taskId, (int) $user['id']) : null;
$responses = $isOwner ? task_responses($taskId) : [];
$responseCount = (int) $task['responses_total'];

$formErrors = $_SESSION['response_errors'] ?? [];
$oldInput = $_SESSION['old'] ?? [];
unset($_SESSION['response_errors'], $_SESSION['old']);

$pageTitle = $task['title'];
$active = 'tasks';
$pageDescription = excerpt($task['description'], 155);

require __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div class="container">
        <nav class="breadcrumb" aria-label="Хлебные крошки">
            <a href="index.php">Главная</a>
            <?= icon('chevron-right') ?>
            <a href="tasks.php">Задания</a>
            <?= icon('chevron-right') ?>
            <a href="tasks.php?category=<?= e($task['category_slug']) ?>"><?= e($task['category_name']) ?></a>
            <?= icon('chevron-right') ?>
            <span class="mono">#<?= str_pad((string) $task['id'], 4, '0', STR_PAD_LEFT) ?></span>
        </nav>

        <div class="task-head-top">
            <span class="tag tag--accent"><?= e($task['category_name']) ?></span>
            <span class="status <?= e($status['class']) ?>"><?= e($status['label']) ?></span>
            <span class="mono muted">опубликовано <?= e(short_date($task['created_at'])) ?></span>
        </div>

        <h1 class="task-title"><?= e($task['title']) ?></h1>

        <dl class="task-meta-grid">
            <div class="task-meta-cell">
                <dt>Бюджет</dt>
                <dd><?= money($task['budget']) ?></dd>
            </div>
            <div class="task-meta-cell">
                <dt>Срок</dt>
                <dd><?= e(short_date($task['deadline'])) ?></dd>
            </div>
            <div class="task-meta-cell">
                <dt>Откликов</dt>
                <dd><?= $responseCount ?></dd>
            </div>
            <div class="task-meta-cell">
                <dt><?= $task['status'] === 'open' ? 'До срока' : 'Статус' ?></dt>
                <dd><?= e($task['status'] === 'open' ? deadline_hint($task['deadline'], 'open') : $status['label']) ?></dd>
            </div>
        </dl>
    </div>
</section>

<section class="section section--tight">
    <div class="container split">
        <div>
            <div class="prose">
                <h3 style="font-size: 1.05rem; font-family: var(--font-mono); letter-spacing: .12em; text-transform: uppercase; color: var(--color-text-muted);">
                    Описание работы
                </h3>
                <p><?= nl2br(e($task['description'])) ?></p>
            </div>

            <div class="panel mt-3">
                <p class="panel-title">Ожидаемый результат</p>
                <p style="margin: 0; font-size: .95rem; line-height: 1.65; color: var(--ink-700);">
                    <?= nl2br(e($task['expected_result'])) ?>
                </p>
            </div>

            <?php if ($isOwner && $responses): ?>
                <div class="mt-4" id="responses">
                    <div class="section-head" style="margin-bottom: 20px;">
                        <div>
                            <p class="eyebrow">Отклики</p>
                            <h2 style="font-size: 1.9rem;"><?= $responseCount ?> <?= e(plural($responseCount, ['отклик', 'отклика', 'откликов'])) ?></h2>
                        </div>
                    </div>

                    <?php foreach ($responses as $response): ?>
                        <?php $rStatus = response_status($response['status']); ?>
                        <article class="response<?= $response['status'] === 'accepted' ? ' is-accepted' : '' ?>">
                            <div class="response-head">
                                <div class="response-person">
                                    <span class="avatar" aria-hidden="true"><?= e(initials($response['freelancer_name'])) ?></span>
                                    <span>
                                        <span class="person-name"><?= e($response['freelancer_name']) ?></span>
                                        <span class="person-role"><?= e($response['freelancer_headline'] ?: 'Исполнитель') ?></span>
                                    </span>
                                </div>
                                <span class="status <?= e($rStatus['class']) ?>"><?= e($rStatus['label']) ?></span>
                            </div>

                            <p class="response-body"><?= e($response['message']) ?></p>

                            <div class="response-terms">
                                <span>Предлагает: <b><?= money($response['price']) ?></b></span>
                                <span>Срок: <b><?= (int) $response['days'] ?> <?= e(plural((int) $response['days'], ['день', 'дня', 'дней'])) ?></b></span>
                                <span>Отклик от <?= e(short_date($response['created_at'])) ?></span>
                            </div>

                            <?php if ($task['status'] === 'open' && $response['status'] === 'pending'): ?>
                                <div class="response-actions">
                                    <form action="response-accept.php" method="post" data-confirm="Выбрать этого исполнителя? Остальные отклики будут отклонены, приём новых закроется.">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="response_id" value="<?= (int) $response['id'] ?>">
                                        <input type="hidden" name="task_id" value="<?= $taskId ?>">
                                        <button class="btn btn--primary btn--sm" type="submit">
                                            <?= icon('check') ?> Выбрать исполнителя
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php elseif ($isOwner): ?>
                <div class="empty mt-4">
                    <?= icon('inbox', 'empty-icon') ?>
                    <h3>Откликов пока нет</h3>
                    <p>Задание опубликовано <?= e(short_date($task['created_at'])) ?>. Обычно первые отклики приходят в течение дня.</p>
                </div>
            <?php endif; ?>
        </div>

        <aside class="sidebar-sticky">
            <?php if ($isOwner): ?>
                <div class="panel">
                    <p class="panel-title">Управление заданием <span class="status <?= e($status['class']) ?>"><?= e($status['label']) ?></span></p>

                    <?php if ($task['status'] === 'open'): ?>
                        <p style="font-size: .92rem; color: var(--color-text-soft); margin-bottom: 14px;">
                            <?php if ($responseCount === 0): ?>
                                Откликов ещё нет. Как только они появятся, вы сможете выбрать исполнителя здесь.
                            <?php else: ?>
                                Выберите одного исполнителя из <?= $responseCount ?>. После выбора задание перейдёт в статус «В работе», а приём откликов закроется.
                            <?php endif; ?>
                        </p>
                        <?php if ($responseCount > 0): ?>
                            <a class="btn btn--outline btn--block" href="#responses">Перейти к откликам</a>
                        <?php else: ?>
                            <a class="btn btn--ghost btn--block" href="tasks.php">Смотреть другие задания</a>
                        <?php endif; ?>
                    <?php elseif ($task['status'] === 'in_progress'): ?>
                        <div class="person">
                            <span class="avatar" aria-hidden="true"><?= e(initials($task['freelancer_name'] ?? '—')) ?></span>
                            <span>
                                <span class="person-name"><?= e($task['freelancer_name']) ?></span>
                                <span class="person-role">Исполнитель · в работе с <?= e(short_date($task['started_at'])) ?></span>
                            </span>
                        </div>
                        <p style="font-size: .88rem; color: var(--color-text-muted);">
                            Приём новых откликов закрыт. Когда работа будет сдана, переведите задание в статус «Завершено».
                        </p>
                        <form action="task-complete.php" method="post" data-confirm="Завершить задание? Статус изменится на «Завершено», вернуть его в работу нельзя.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="task_id" value="<?= $taskId ?>">
                            <button class="btn btn--dark btn--block" type="submit"><?= icon('check') ?> Завершить работу</button>
                        </form>
                    <?php else: ?>
                        <p style="font-size: .92rem; color: var(--color-text-soft); margin-bottom: 14px;">
                            Работа завершена <?= e(short_date($task['completed_at'])) ?>. Исполнитель: <?= e($task['freelancer_name'] ?: '—') ?>.
                        </p>
                        <a class="btn btn--outline btn--block" href="task-new.php">Опубликовать новое задание</a>
                    <?php endif; ?>
                </div>

                <div class="panel">
                    <p class="panel-title">Заказчик</p>
                    <div class="person">
                        <span class="avatar" aria-hidden="true"><?= e(initials($task['customer_name'])) ?></span>
                        <span>
                            <span class="person-name"><?= e($task['customer_name']) ?></span>
                            <span class="person-role">на бирже с <?= e(short_date($task['customer_since'])) ?></span>
                        </span>
                    </div>
                    <dl class="def-list">
                        <div><dt>Всего откликов</dt><dd><?= $responseCount ?></dd></div>
                        <div><dt>Бюджет</dt><dd><?= money($task['budget']) ?></dd></div>
                        <div><dt>Срок</dt><dd><?= e(short_date($task['deadline'])) ?></dd></div>
                    </dl>
                </div>

            <?php elseif ($isFreelancer): ?>
                <?php if ($myResponse): ?>
                    <?php $myStatus = response_status($myResponse['status']); ?>
                    <div class="panel">
                        <p class="panel-title">Ваш отклик <span class="status <?= e($myStatus['class']) ?>"><?= e($myStatus['label']) ?></span></p>
                        <p class="response-body" style="margin-bottom: 12px;"><?= e($myResponse['message']) ?></p>
                        <dl class="def-list">
                            <div><dt>Ваша цена</dt><dd><?= money($myResponse['price']) ?></dd></div>
                            <div><dt>Срок</dt><dd><?= (int) $myResponse['days'] ?> <?= e(plural((int) $myResponse['days'], ['день', 'дня', 'дней'])) ?></dd></div>
                            <div><dt>Отправлен</dt><dd><?= e(datetime_label($myResponse['created_at'])) ?></dd></div>
                        </dl>
                        <a class="btn btn--outline btn--block mt-2" href="dashboard.php">Все мои отклики</a>
                    </div>
                <?php elseif ($task['status'] !== 'open'): ?>
                    <div class="panel">
                        <p class="panel-title">Приём откликов закрыт</p>
                        <p style="font-size: .92rem; color: var(--color-text-soft); margin-bottom: 14px;">
                            Задание уже <?= $task['status'] === 'in_progress' ? 'в работе' : 'завершено' ?>. Откликнуться на него нельзя.
                        </p>
                        <a class="btn btn--outline btn--block" href="tasks.php">Найти другое задание</a>
                    </div>
                <?php else: ?>
                    <div class="panel">
                        <p class="panel-title">Откликнуться на задание</p>

                        <?php if ($formErrors): ?>
                            <div class="alert alert--error" role="alert">
                                <?= icon('alert') ?>
                                <p>Проверьте поля формы: <?= count($formErrors) ?> <?= e(plural(count($formErrors), ['ошибка', 'ошибки', 'ошибок'])) ?>.</p>
                            </div>
                        <?php endif; ?>

                        <form action="response-create.php" method="post" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="task_id" value="<?= $taskId ?>">

                            <div class="field<?= isset($formErrors['message']) ? ' has-error' : '' ?>">
                                <label class="label" for="message">Сообщение заказчику <span class="req" aria-hidden="true">*</span></label>
                                <textarea class="textarea" id="message" name="message" rows="5" maxlength="1500"
                                          data-counter="message-counter" required
                                          placeholder="Что вы предлагаете, какой у вас опыт, как будете выполнять работу…"
                                          <?= isset($formErrors['message']) ? 'aria-invalid="true" aria-describedby="message-error"' : '' ?>><?= e((string) ($oldInput['message'] ?? '')) ?></textarea>
                                <div class="counter" id="message-counter">0 / 1500</div>
                                <?php if (isset($formErrors['message'])): ?>
                                    <span class="error-text" id="message-error"><?= icon('alert') ?> <?= e($formErrors['message']) ?></span>
                                <?php endif; ?>
                            </div>

                            <div class="field-row mt-2">
                                <div class="field<?= isset($formErrors['price']) ? ' has-error' : '' ?>">
                                    <label class="label" for="price">Ваша цена, ₸ <span class="req" aria-hidden="true">*</span></label>
                                    <input class="input" type="number" id="price" name="price" min="1" max="10000000" step="100"
                                           value="<?= e((string) ($oldInput['price'] ?? (int) round((float) $task['budget']))) ?>" required
                                           <?= isset($formErrors['price']) ? 'aria-invalid="true"' : '' ?>>
                                    <?php if (isset($formErrors['price'])): ?>
                                        <span class="error-text"><?= icon('alert') ?> <?= e($formErrors['price']) ?></span>
                                    <?php else: ?>
                                        <span class="hint">Бюджет заказчика: <?= money($task['budget']) ?></span>
                                    <?php endif; ?>
                                </div>

                                <div class="field<?= isset($formErrors['days']) ? ' has-error' : '' ?>">
                                    <label class="label" for="days">Срок, дней <span class="req" aria-hidden="true">*</span></label>
                                    <input class="input" type="number" id="days" name="days" min="1" max="365" step="1"
                                           value="<?= e((string) ($oldInput['days'] ?? '7')) ?>" required
                                           <?= isset($formErrors['days']) ? 'aria-invalid="true"' : '' ?>>
                                    <?php if (isset($formErrors['days'])): ?>
                                        <span class="error-text"><?= icon('alert') ?> <?= e($formErrors['days']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <button class="btn btn--primary btn--block mt-3" type="submit">
                                <?= icon('send') ?> Отправить отклик
                            </button>
                            <p class="hint mt-2" style="text-align: center;">
                                Один исполнитель может отправить только один отклик на задание.
                            </p>
                        </form>
                    </div>
                <?php endif; ?>

                <div class="panel">
                    <p class="panel-title">Заказчик</p>
                    <div class="person">
                        <span class="avatar" aria-hidden="true"><?= e(initials($task['customer_name'])) ?></span>
                        <span>
                            <span class="person-name"><?= e($task['customer_name']) ?></span>
                            <span class="person-role">на бирже с <?= e(short_date($task['customer_since'])) ?></span>
                        </span>
                    </div>
                    <dl class="def-list">
                        <div><dt>Откликов на задание</dt><dd><?= $responseCount ?></dd></div>
                        <div><dt>Бюджет</dt><dd><?= money($task['budget']) ?></dd></div>
                        <div><dt>Срок</dt><dd><?= e(short_date($task['deadline'])) ?></dd></div>
                    </dl>
                </div>

            <?php else: ?>
                <div class="panel">
                    <p class="panel-title"><?= $user ? 'Это чужое задание' : 'Чтобы откликнуться' ?></p>
                    <p style="font-size: .92rem; color: var(--color-text-soft); margin-bottom: 16px;">
                        <?php if ($user): ?>
                            Отклики отправляют исполнители. Вы вошли как заказчик — публикуйте свои задания и выбирайте людей из откликов.
                        <?php else: ?>
                            Войдите как исполнитель или создайте аккаунт. Роль выбирается при регистрации, отклик занимает пару минут.
                        <?php endif; ?>
                    </p>
                    <?php if ($user): ?>
                        <a class="btn btn--dark btn--block" href="task-new.php">Опубликовать задание</a>
                    <?php else: ?>
                        <a class="btn btn--primary btn--block" href="login.php">Войти</a>
                        <a class="btn btn--outline btn--block mt-2" href="register.php">Зарегистрироваться</a>
                    <?php endif; ?>
                </div>

                <div class="panel">
                    <p class="panel-title">Условия</p>
                    <dl class="def-list">
                        <div><dt>Бюджет</dt><dd><?= money($task['budget']) ?></dd></div>
                        <div><dt>Срок</dt><dd><?= e(short_date($task['deadline'])) ?></dd></div>
                        <div><dt>Откликов</dt><dd><?= $responseCount ?></dd></div>
                    </dl>
                </div>
            <?php endif; ?>
        </aside>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
