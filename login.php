<?php
/**
 * Вход в аккаунт.
 */

require __DIR__ . '/bootstrap.php';

if ($user) {
    redirect('dashboard.php');
}

$error = null;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Заполните e-mail и пароль.';
    } else {
        $stmt = db($config)->prepare('SELECT id, password_hash FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $account = $stmt->fetch();

        // Одинаковый ответ для «нет пользователя» и «неверный пароль».
        if (!$account || !password_verify($password, $account['password_hash'])) {
            $error = 'Неверный e-mail или пароль.';
        } else {
            if (password_needs_rehash($account['password_hash'], PASSWORD_DEFAULT)) {
                $update = db($config)->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $update->execute([password_hash($password, PASSWORD_DEFAULT), $account['id']]);
            }

            login_user((int) $account['id']);
            $intended = $_SESSION['intended'] ?? null;
            unset($_SESSION['intended']);

            flash('success', 'Вы вошли в аккаунт.');
            redirect($intended && str_starts_with($intended, '/') ? $intended : 'dashboard.php');
        }
    }
}

$pageTitle = 'Вход';
require __DIR__ . '/includes/header.php';
?>

<div class="auth-shell">
    <div class="auth-form-col">
        <div class="auth-form">
            <p class="eyebrow">Вход</p>
            <h1>С возвращением</h1>
            <p class="lead">Войдите, чтобы публиковать задания или отправлять отклики.</p>

            <?php if ($error): ?>
                <div class="alert alert--error" role="alert">
                    <?= icon('alert') ?>
                    <p><?= e($error) ?></p>
                </div>
            <?php endif; ?>

            <form action="login.php" method="post" novalidate>
                <?= csrf_field() ?>

                <div class="field">
                    <label class="label" for="email">E-mail</label>
                    <input class="input" type="email" id="email" name="email" value="<?= e($email) ?>"
                           autocomplete="email" required placeholder="name@mail.ru">
                </div>

                <div class="field mt-2">
                    <label class="label" for="password">Пароль</label>
                    <input class="input" type="password" id="password" name="password" required
                           autocomplete="current-password" placeholder="Ваш пароль">
                </div>

                <button class="btn btn--primary btn--block mt-3" type="submit">Войти</button>
            </form>

            <div class="alert alert--info mt-3" style="font-size: .84rem;">
                <?= icon('info') ?>
                <p>
                    Демо-доступы: <b>customer@demo.ru</b> и <b>freelancer@demo.ru</b>, пароль <b>demo1234</b>.
                </p>
            </div>

            <p class="auth-switch">Нет аккаунта? <a href="register.php">Зарегистрироваться</a></p>
        </div>
    </div>

    <aside class="auth-aside">
        <p class="eyebrow" style="color: rgba(251,249,245,.5);">Подряд</p>
        <blockquote>
            Задание, отклик, выбор исполнителя — <em>три</em> шага, и работа уже в процессе.
        </blockquote>
        <footer>Статусы «Открыто», «В работе» и «Завершено» видны обеим сторонам.</footer>
    </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
