<?php
/**
 * Публикация задания. Доступно только заказчикам.
 */

require __DIR__ . '/bootstrap.php';

$user = require_role('customer');
$pdo = db($config);
$draftId = (int) ($_GET['draft'] ?? 0);
$revision = 0;
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($isPost) {
    csrf_verify();
}

$errors = [];
$input = [
    'title' => '',
    'category_id' => (string) ($_GET['category'] ?? ''),
    'budget' => '',
    'deadline' => date('Y-m-d', strtotime('+14 days')),
    'description' => '',
    'expected_result' => '',
];

if ($draftId) {
    $stmt = $pdo->prepare('SELECT title, fields, revision FROM task_drafts WHERE id = ? AND customer_id = ?');
    $stmt->execute([$draftId, $user['id']]);
    $draft = $stmt->fetch();
    if (!$draft) {
        flash('error', 'Черновик недоступен или уже опубликован.');
        redirect('dashboard.php#drafts');
    }
    $revision = (int) $draft['revision'];
    $input = ['title' => $draft['title']] + json_decode($draft['fields'], true, 8, JSON_THROW_ON_ERROR) + $input;
}

if ($isPost) {
    $action = $_POST['action'] ?? 'publish';
    if (!in_array($action, ['save', 'delete', 'publish'], true)) {
        http_response_code(400);
        exit('Неизвестное действие.');
    }
    $versionKey = [$draftId, $user['id'], (int) ($_POST['revision'] ?? 0)];
    if ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM task_drafts WHERE id = ? AND customer_id = ? AND revision = ?');
        $stmt->execute($versionKey);
        if ($stmt->rowCount()) {
            flash('success', 'Черновик удалён.');
        } else {
            flash('error', 'Черновик изменился. Проверьте последнюю версию.');
        }
        redirect('dashboard.php#drafts');
    }

    foreach (array_keys($input) as $key) {
        $input[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    $title = $input['title'];
    $description = $input['description'];
    $expected = $input['expected_result'];
    $budget = $input['budget'];
    $deadline = $input['deadline'];
    $categoryId = (int) $input['category_id'];

    $publish = $action === 'publish';
    if ($publish && mb_strlen($title) < 8) {
        $errors['title'] = 'Сформулируйте название конкретнее — минимум 8 символов.';
    } elseif (mb_strlen($title) > 160) {
        $errors['title'] = 'Название — до 160 символов.';
    }

    $categoryExists = false;
    foreach (categories() as $category) {
        if ((string) $category['id'] === $input['category_id']) {
            $categoryExists = true;
            break;
        }
    }
    if (!$categoryExists && ($publish || $input['category_id'] !== '')) {
        $errors['category_id'] = 'Выберите категорию из списка.';
    }

    if ($publish && mb_strlen($description) < 40) {
        $errors['description'] = 'Опишите работу подробнее — минимум 40 символов.';
    } elseif (mb_strlen($description) > 5000) {
        $errors['description'] = 'Описание — до 5000 символов.';
    }

    if ($publish && mb_strlen($expected) < 10) {
        $errors['expected_result'] = 'Опишите, что должно быть на выходе — минимум 10 символов.';
    } elseif (mb_strlen($expected) > 2000) {
        $errors['expected_result'] = 'Поле результата — до 2000 символов.';
    }

    if ($publish || $budget !== '') {
        if (!is_numeric($budget) || strlen($budget) > 32) {
            $errors['budget'] = 'Укажите бюджет числом, например 45000.';
        } elseif (round((float) $budget, 2) <= 0) {
            $errors['budget'] = 'Бюджет должен быть больше нуля.';
        } elseif ((float) $budget > 10000000) {
            $errors['budget'] = 'Слишком большая сумма. Максимум — 10 000 000 ₸.';
        }
    }

    if ($publish || $deadline !== '') {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $deadline, $parts)
            || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            $errors['deadline'] = 'Укажите дату в формате ГГГГ-ММ-ДД.';
        } elseif ($publish && $deadline < date('Y-m-d')) {
            $errors['deadline'] = 'Срок не может быть в прошлом.';
        }
    }

    if (!$publish && !$errors) {
        $fields = json_encode(array_diff_key($input, ['title' => true]), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if ($draftId) {
            $stmt = $pdo->prepare('UPDATE task_drafts SET title = ?, fields = ?, revision = revision + 1,
                updated_at = NOW() WHERE id = ? AND customer_id = ? AND revision = ?');
            $stmt->execute([$title, $fields, ...$versionKey]);
            if (!$stmt->rowCount()) {
                $errors['draft'] = 'Черновик изменён в другой вкладке. Скопируйте свои правки и откройте последнюю версию из кабинета.';
            }
        } else {
            $stmt = $pdo->prepare('INSERT INTO task_drafts (customer_id, title, fields) VALUES (?, ?, ?)');
            $stmt->execute([$user['id'], $title, $fields]);
            $draftId = (int) $pdo->lastInsertId();
        }
        if (!$errors) {
            flash('success', 'Черновик сохранён. Продолжить можно из личного кабинета.');
            redirect('task-new.php?draft=' . $draftId);
        }
    }

    if ($publish && !$errors && $draftId) {
        // Публикация и удаление той же версии черновика происходят вместе.
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('DELETE FROM task_drafts WHERE id = ? AND customer_id = ? AND revision = ?');
        $stmt->execute($versionKey);
        if (!$stmt->rowCount()) {
            $pdo->rollBack();
            $errors['draft'] = 'Черновик изменился. Откройте последнюю версию из кабинета.';
        }
    }
    if ($publish && !$errors) {
        $now = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare(
            'INSERT INTO tasks (customer_id, category_id, title, description, expected_result, budget, deadline,
                                status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, "open", ?, ?)'
        );
        $stmt->execute([
            (int) $user['id'],
            $categoryId,
            $title,
            $description,
            $expected,
            number_format((float) $budget, 2, '.', ''),
            $deadline,
            $now,
            $now,
        ]);

        $newId = (int) $pdo->lastInsertId();
        if ($draftId) {
            $pdo->commit();
        }
        flash('success', 'Задание опубликовано. Оно уже в каталоге — ждите отклики.');
        redirect('task.php?id=' . $newId);
    }
}

$pageTitle = $draftId ? 'Черновик задания' : 'Новое задание';
$active = 'new';
require __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div class="container">
        <nav class="breadcrumb" aria-label="Хлебные крошки">
            <a href="index.php">Главная</a>
            <?= icon('chevron-right') ?>
            <a href="dashboard.php">Кабинет</a>
            <?= icon('chevron-right') ?>
            <span><?= e($pageTitle) ?></span>
        </nav>
        <p class="eyebrow"><?= $draftId ? 'Черновик · виден только вам' : 'Публикация' ?></p>
        <h1 style="max-width: 18ch;"><?= $draftId ? 'Продолжить задание' : 'Опишите задачу' ?></h1>
        <p class="lead">Чем точнее описание и результат, тем меньше уточняющих вопросов и больше откликов по делу.</p>
    </div>
</section>

<section class="section section--tight">
    <div class="container split">
        <form class="form-card" action="task-new.php<?= $draftId ? '?draft=' . $draftId : '' ?>" method="post" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="revision" value="<?= $isPost ? (int) ($_POST['revision'] ?? 0) : $revision ?>">

            <?php if ($errors): ?>
                <div class="alert alert--error" role="alert">
                    <?= icon('alert') ?>
                    <div>
                        <strong><?= $publish ? 'Задание не опубликовано.' : 'Черновик не сохранён.' ?></strong>
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <div class="form-grid">
                <div class="field field--full<?= isset($errors['title']) ? ' has-error' : '' ?>">
                    <label class="label" for="title">Название задания <span class="req" aria-hidden="true">*</span></label>
                    <input class="input" type="text" id="title" name="title" maxlength="160" required
                           value="<?= e($input['title']) ?>" placeholder="Например: лендинг для мастерской мебели"
                           <?= isset($errors['title']) ? 'aria-invalid="true"' : '' ?>>
                    <?php if (isset($errors['title'])): ?>
                        <span class="error-text"><?= icon('alert') ?> <?= e($errors['title']) ?></span>
                    <?php else: ?>
                        <span class="hint">Коротко и по делу: что нужно сделать и для кого.</span>
                    <?php endif; ?>
                </div>

                <div class="field field--full<?= isset($errors['category_id']) ? ' has-error' : '' ?>">
                    <label class="label" for="category_id">Категория <span class="req" aria-hidden="true">*</span></label>
                    <select class="select" id="category_id" name="category_id" required>
                        <option value="">Выберите категорию</option>
                        <?php foreach (categories() as $category): ?>
                            <option value="<?= (int) $category['id'] ?>"
                                <?= (string) $category['id'] === $input['category_id'] ? 'selected' : '' ?>>
                                <?= e($category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['category_id'])): ?>
                        <span class="error-text"><?= icon('alert') ?> <?= e($errors['category_id']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="field<?= isset($errors['budget']) ? ' has-error' : '' ?>">
                    <label class="label" for="budget">Бюджет, ₸ <span class="req" aria-hidden="true">*</span></label>
                    <input class="input" type="number" id="budget" name="budget" min="1" step="100" required
                           value="<?= e($input['budget']) ?>" placeholder="225000"
                           <?= isset($errors['budget']) ? 'aria-invalid="true"' : '' ?>>
                    <?php if (isset($errors['budget'])): ?>
                        <span class="error-text"><?= icon('alert') ?> <?= e($errors['budget']) ?></span>
                    <?php else: ?>
                        <span class="hint">Исполнители увидят сумму в каталоге.</span>
                    <?php endif; ?>
                </div>

                <div class="field<?= isset($errors['deadline']) ? ' has-error' : '' ?>">
                    <label class="label" for="deadline">Срок сдачи <span class="req" aria-hidden="true">*</span></label>
                    <input class="input" type="date" id="deadline" name="deadline" required
                           min="<?= date('Y-m-d') ?>" value="<?= e($input['deadline']) ?>"
                           <?= isset($errors['deadline']) ? 'aria-invalid="true"' : '' ?>>
                    <?php if (isset($errors['deadline'])): ?>
                        <span class="error-text"><?= icon('alert') ?> <?= e($errors['deadline']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="field field--full<?= isset($errors['description']) ? ' has-error' : '' ?>">
                    <label class="label" for="description">Описание работы <span class="req" aria-hidden="true">*</span></label>
                    <textarea class="textarea" id="description" name="description" rows="7" maxlength="5000" required
                              data-counter="description-counter"
                              placeholder="Что нужно сделать, какие материалы есть, что важно учесть, как принимаете работу…"
                              <?= isset($errors['description']) ? 'aria-invalid="true"' : '' ?>><?= e($input['description']) ?></textarea>
                    <div class="counter" id="description-counter">0 / 5000</div>
                    <?php if (isset($errors['description'])): ?>
                        <span class="error-text"><?= icon('alert') ?> <?= e($errors['description']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="field field--full<?= isset($errors['expected_result']) ? ' has-error' : '' ?>">
                    <label class="label" for="expected_result">Ожидаемый результат <span class="req" aria-hidden="true">*</span></label>
                    <textarea class="textarea" id="expected_result" name="expected_result" rows="4" maxlength="2000" required
                              data-counter="result-counter"
                              placeholder="Например: PDF для печати с вылетами и исходник в InDesign, две итерации правок"
                              <?= isset($errors['expected_result']) ? 'aria-invalid="true"' : '' ?>><?= e($input['expected_result']) ?></textarea>
                    <div class="counter" id="result-counter">0 / 2000</div>
                    <?php if (isset($errors['expected_result'])): ?>
                        <span class="error-text"><?= icon('alert') ?> <?= e($errors['expected_result']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <p class="hint mt-2">Можно сохранить незаполненное задание. Поля со звёздочкой нужны для публикации.</p>
            <div class="form-actions draft-actions">
                <button class="btn btn--primary" type="submit" name="action" value="publish"><?= icon('plus') ?> Опубликовать задание</button>
                <button class="btn btn--outline" type="submit" name="action" value="save">Сохранить черновик</button>
                <a class="btn btn--ghost" href="dashboard.php">В кабинет</a>
            </div>
        </form>

        <aside>
            <div class="panel">
                <p class="panel-title">Что помогает получить отклики</p>
                <ul style="margin: 0; padding-left: 18px; font-size: 0.9rem; color: var(--color-text-soft); line-height: 1.7;">
                    <li>Конкретный результат: файлы, формат, количество правок.</li>
                    <li>Реальный бюджет — исполнители отсеивают задания по сумме.</li>
                    <li>Срок с запасом на согласование, а не «вчера».</li>
                    <li>Материалы: тексты, фото, доступы, ссылки на референсы.</li>
                </ul>
            </div>

            <div class="panel">
                <p class="panel-title">Что будет дальше</p>
                <ol style="margin: 0; padding-left: 18px; font-size: 0.9rem; color: var(--color-text-soft); line-height: 1.7;">
                    <li>Задание появится в каталоге со статусом «Открыто».</li>
                    <li>Исполнители пришлют отклики: сообщение, цену и срок.</li>
                    <li>Вы выберете одного — задание станет «В работе».</li>
                    <li>После сдачи переведёте его в «Завершено».</li>
                </ol>
            </div>

            <div class="alert alert--info" style="margin-top: 16px;">
                <?= icon('info') ?>
                <p>Пока задание открыто и исполнитель не выбран, приём откликов продолжается. Отменить отдельный отклик нельзя — можно только выбрать другого исполнителя.</p>
            </div>
        </aside>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
