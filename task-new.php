<?php
/**
 * Публикация задания. Доступно только заказчикам.
 */

require __DIR__ . '/bootstrap.php';

$user = require_role('customer');

$errors = [];
$input = [
    'title' => '',
    'category_id' => (string) ($_GET['category'] ?? ''),
    'budget' => '',
    'deadline' => date('Y-m-d', strtotime('+14 days')),
    'description' => '',
    'expected_result' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    foreach (array_keys($input) as $key) {
        $input[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    $title = $input['title'];
    $description = $input['description'];
    $expected = $input['expected_result'];
    $budget = $input['budget'];
    $deadline = $input['deadline'];
    $categoryId = (int) $input['category_id'];

    if (mb_strlen($title) < 8) {
        $errors['title'] = 'Сформулируйте название конкретнее — минимум 8 символов.';
    } elseif (mb_strlen($title) > 160) {
        $errors['title'] = 'Название — до 160 символов.';
    }

    $categoryExists = false;
    foreach (categories() as $category) {
        if ((int) $category['id'] === $categoryId) {
            $categoryExists = true;
            break;
        }
    }
    if (!$categoryExists) {
        $errors['category_id'] = 'Выберите категорию из списка.';
    }

    if ($description === '' || mb_strlen($description) < 40) {
        $errors['description'] = 'Опишите работу подробнее — минимум 40 символов.';
    } elseif (mb_strlen($description) > 5000) {
        $errors['description'] = 'Описание — до 5000 символов.';
    }

    if (mb_strlen($expected) < 10) {
        $errors['expected_result'] = 'Опишите, что должно быть на выходе — минимум 10 символов.';
    } elseif (mb_strlen($expected) > 2000) {
        $errors['expected_result'] = 'Поле результата — до 2000 символов.';
    }

    if ($budget === '' || !is_numeric($budget)) {
        $errors['budget'] = 'Укажите бюджет числом, например 45000.';
    } else {
        $budgetValue = (float) $budget;
        if ($budgetValue <= 0) {
            $errors['budget'] = 'Бюджет должен быть больше нуля.';
        } elseif ($budgetValue > 10000000) {
            $errors['budget'] = 'Слишком большая сумма. Максимум — 10 000 000 ₸.';
        }
    }

    if ($deadline === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline)) {
        $errors['deadline'] = 'Укажите дату в формате ГГГГ-ММ-ДД.';
    } elseif ($deadline < date('Y-m-d')) {
        $errors['deadline'] = 'Срок не может быть в прошлом.';
    }

    if (!$errors) {
        $now = date('Y-m-d H:i:s');
        $stmt = db($config)->prepare(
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

        $newId = (int) db($config)->lastInsertId();
        flash('success', 'Задание опубликовано. Оно уже в каталоге — ждите отклики.');
        redirect('task.php?id=' . $newId);
    }
}

$pageTitle = 'Новое задание';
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
            <span>Новое задание</span>
        </nav>
        <p class="eyebrow">Публикация</p>
        <h1 style="max-width: 18ch;">Опишите задачу</h1>
        <p class="lead">Чем точнее описание и результат, тем меньше уточняющих вопросов и больше откликов по делу.</p>
    </div>
</section>

<section class="section section--tight">
    <div class="container split">
        <form class="form-card" action="task-new.php" method="post" novalidate>
            <?= csrf_field() ?>

            <?php if ($errors): ?>
                <div class="alert alert--error" role="alert">
                    <?= icon('alert') ?>
                    <div>
                        <strong>Задание не опубликовано.</strong>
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

            <div class="form-actions">
                <button class="btn btn--primary" type="submit"><?= icon('plus') ?> Опубликовать задание</button>
                <a class="btn btn--ghost" href="dashboard.php">Отмена</a>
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
