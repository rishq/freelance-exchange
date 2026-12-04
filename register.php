<?php
/**
 * Регистрация. Роль (заказчик или исполнитель) выбирается один раз.
 */

require __DIR__ . '/bootstrap.php';

if ($user) {
    redirect('dashboard.php');
}

$errors = [];
$input = [
    'name' => '',
    'email' => '',
    'role' => $_GET['role'] ?? 'freelancer',
    'headline' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $input['name'] = trim((string) ($_POST['name'] ?? ''));
    $input['email'] = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $input['role'] = (string) ($_POST['role'] ?? '');
    $input['headline'] = trim((string) ($_POST['headline'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

    if (mb_strlen($input['name']) < 2) {
        $errors['name'] = 'Укажите имя — минимум 2 символа.';
    } elseif (mb_strlen($input['name']) > 120) {
        $errors['name'] = 'Имя слишком длинное: до 120 символов.';
    }

    if ($input['email'] === '' || !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Введите корректный e-mail, например name@mail.ru.';
    } else {
        $stmt = db($config)->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$input['email']]);
        if ($stmt->fetch()) {
            $errors['email'] = 'Этот e-mail уже зарегистрирован. Войдите или используйте другой.';
        }
    }

    if (!in_array($input['role'], ['customer', 'freelancer'], true)) {
        $errors['role'] = 'Выберите роль: заказчик или исполнитель.';
    }

    if (mb_strlen($password) < 8) {
        $errors['password'] = 'Пароль должен быть не короче 8 символов.';
    } elseif ($password !== $passwordConfirm) {
        $errors['password_confirm'] = 'Пароли не совпадают.';
    }

    if (mb_strlen($input['headline']) > 160) {
        $errors['headline'] = 'Специализация — до 160 символов.';
    }

    if (!$errors) {
        $stmt = db($config)->prepare(
            'INSERT INTO users (name, email, password_hash, role, headline, created_at) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $input['name'],
            $input['email'],
            password_hash($password, PASSWORD_DEFAULT),
            $input['role'],
            $input['headline'] !== '' ? $input['headline'] : null,
            date('Y-m-d H:i:s'),
        ]);

        login_user((int) db($config)->lastInsertId());
        flash('success', 'Аккаунт создан. Роль «' . role_label($input['role']) . '» закреплена за вами.');
        redirect('dashboard.php');
    }
}

$pageTitle = 'Регистрация';
require __DIR__ . '/includes/header.php';
?>

<div class="auth-shell">
    <div class="auth-form-col">
        <div class="auth-form">
            <p class="eyebrow">Новый аккаунт</p>
            <h1>Присоединиться к бирже</h1>
            <p class="lead">Одна учётная запись — одна роль. Выберите сторону, на которой будете работать.</p>

            <?php if ($errors): ?>
                <div class="alert alert--error" role="alert">
                    <?= icon('alert') ?>
                    <div>
                        <strong>Форма не отправлена.</strong>
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <form action="register.php" method="post" novalidate>
                <?= csrf_field() ?>

                <div class="field<?= isset($errors['role']) ? ' has-error' : '' ?>">
                    <span class="label">Роль <span class="req" aria-hidden="true">*</span></span>
                    <div class="role-picker">
                        <label class="role-option">
                            <input type="radio" name="role" value="customer" <?= $input['role'] === 'customer' ? 'checked' : '' ?>>
                            <span class="role-option-body">
                                <strong>Заказчик</strong>
                                <span>Публикую задания и выбираю исполнителей</span>
                            </span>
                        </label>
                        <label class="role-option">
                            <input type="radio" name="role" value="freelancer" <?= $input['role'] === 'freelancer' ? 'checked' : '' ?>>
                            <span class="role-option-body">
                                <strong>Исполнитель</strong>
                                <span>Ищу задания и отправляю отклики</span>
                            </span>
                        </label>
                    </div>
                    <?php if (isset($errors['role'])): ?>
                        <span class="error-text"><?= icon('alert') ?> <?= e($errors['role']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="field mt-2<?= isset($errors['name']) ? ' has-error' : '' ?>">
                    <label class="label" for="name">Имя или название <span class="req" aria-hidden="true">*</span></label>
                    <input class="input" type="text" id="name" name="name" value="<?= e($input['name']) ?>"
                           autocomplete="name" required maxlength="120" placeholder="Илья Ковалёв"
                           <?= isset($errors['name']) ? 'aria-invalid="true"' : '' ?>>
                    <?php if (isset($errors['name'])): ?>
                        <span class="error-text"><?= icon('alert') ?> <?= e($errors['name']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="field mt-2<?= isset($errors['email']) ? ' has-error' : '' ?>">
                    <label class="label" for="email">E-mail <span class="req" aria-hidden="true">*</span></label>
                    <input class="input" type="email" id="email" name="email" value="<?= e($input['email']) ?>"
                           autocomplete="email" required placeholder="name@mail.ru"
                           <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>>
                    <?php if (isset($errors['email'])): ?>
                        <span class="error-text"><?= icon('alert') ?> <?= e($errors['email']) ?></span>
                    <?php else: ?>
                        <span class="hint">По нему вы будете входить в аккаунт.</span>
                    <?php endif; ?>
                </div>

                <div class="field mt-2<?= isset($errors['headline']) ? ' has-error' : '' ?>">
                    <label class="label" for="headline">Специализация <span class="muted" style="font-weight:400;">— необязательно</span></label>
                    <input class="input" type="text" id="headline" name="headline" value="<?= e($input['headline']) ?>"
                           maxlength="160" placeholder="Frontend-разработчик, 6 лет опыта">
                    <span class="hint">Показывается рядом с вашими откликами.</span>
                </div>

                <div class="field-row mt-2">
                    <div class="field<?= isset($errors['password']) ? ' has-error' : '' ?>">
                        <label class="label" for="password">Пароль <span class="req" aria-hidden="true">*</span></label>
                        <input class="input" type="password" id="password" name="password" required minlength="8"
                               autocomplete="new-password" placeholder="Минимум 8 символов"
                               <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>>
                        <?php if (isset($errors['password'])): ?>
                            <span class="error-text"><?= icon('alert') ?> <?= e($errors['password']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="field<?= isset($errors['password_confirm']) ? ' has-error' : '' ?>">
                        <label class="label" for="password_confirm">Повторите пароль <span class="req" aria-hidden="true">*</span></label>
                        <input class="input" type="password" id="password_confirm" name="password_confirm" required
                               autocomplete="new-password" placeholder="Ещё раз"
                               <?= isset($errors['password_confirm']) ? 'aria-invalid="true"' : '' ?>>
                        <?php if (isset($errors['password_confirm'])): ?>
                            <span class="error-text"><?= icon('alert') ?> <?= e($errors['password_confirm']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <button class="btn btn--primary btn--block mt-3" type="submit">Создать аккаунт</button>
                <p class="hint mt-2">Пароль хранится в виде хеша. Роль после регистрации изменить нельзя.</p>
            </form>

            <p class="auth-switch">Уже есть аккаунт? <a href="login.php">Войти</a></p>
        </div>
    </div>

    <aside class="auth-aside">
        <p class="eyebrow" style="color: rgba(251,249,245,.5);">Подряд</p>
        <blockquote>
            Хорошая работа начинается с понятного задания — и заканчивается <em>выбранным</em> исполнителем.
        </blockquote>
        <footer>
            Бюджет, срок и статус фиксируются в системе. Ничего не теряется в переписке.
        </footer>
    </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
