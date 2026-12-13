<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/lib/avatar.php';

$user = require_login();
$name = $user['name'];
$headline = $user['headline'] ?? '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$_POST && !$_FILES) {
        $errors['photo'] = 'Файл слишком большой. Выберите фото до 2 МБ.';
    } else {
        csrf_verify();
        $name = trim((string) ($_POST['name'] ?? ''));
        $headline = trim((string) ($_POST['headline'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $errors['name'] = 'Укажите имя длиной от 2 до 120 символов.';
        }
        if (mb_strlen($headline) > 160) {
            $errors['headline'] = 'Описание профиля должно быть не длиннее 160 символов.';
        }
        $photo = $user['avatar'];
        if (!$errors && isset($_POST['remove_avatar'])) {
            $photo = null;
        } elseif (!$errors && ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $photo = save_avatar($_FILES['avatar']);
            } catch (RuntimeException $e) {
                $errors['photo'] = $e->getMessage();
            }
        }
        if (!$errors) {
            try {
                $stmt = db($config)->prepare('UPDATE users SET name = ?, headline = ?, avatar = ? WHERE id = ?');
                $stmt->execute([$name, $headline !== '' ? $headline : null, $photo, $user['id']]);
            } catch (PDOException $e) {
                if ($photo !== $user['avatar']) {
                    remove_avatar($photo);
                }
                throw $e;
            }
            if ($photo !== $user['avatar']) {
                remove_avatar($user['avatar']);
            }
            flash('success', 'Профиль обновлён.');
            redirect('dashboard.php');
        }
    }
}

$pageTitle = 'Мой профиль';
$active = 'profile';
require __DIR__ . '/includes/header.php';
?>
<section class="section section--tight">
    <div class="container profile-wrap">
        <nav class="breadcrumb" aria-label="Навигация">
            <a href="dashboard.php">Мой кабинет</a> <?= icon('chevron-right') ?> Профиль
        </nav>
        <h1>Мой профиль</h1>
        <form class="form-card" method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="field field--full">
                    <div class="profile-photo">
                        <div data-preview><?= avatar($user['name'], $user['avatar']) ?></div>
                        <div class="field">
                            <label class="btn btn--outline btn--sm photo-picker">
                                <?= icon('edit') ?> <?= $user['avatar'] ? 'Заменить фото' : 'Выбрать фото' ?>
                                <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp" aria-describedby="photo-hint">
                            </label>
                            <span class="hint" id="photo-hint">JPEG, PNG или WebP до 2 МБ. Обрежем по центру до квадрата.</span>
                            <span class="hint" data-photo-name role="status"></span>
                            <?php if ($user['avatar']): ?>
                                <label class="label"><input type="checkbox" name="remove_avatar" value="1"> Удалить фото</label>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if (isset($errors['photo'])): ?><span class="error-text" role="alert"><?= e($errors['photo']) ?></span><?php endif; ?>
                </div>
                <div class="field field--full">
                    <label class="label" for="name">Имя или название</label>
                    <input class="input" id="name" name="name" required minlength="2" maxlength="120" value="<?= e($name) ?>">
                    <?php if (isset($errors['name'])): ?><span class="error-text" role="alert"><?= e($errors['name']) ?></span><?php endif; ?>
                </div>
                <div class="field field--full">
                    <label class="label" for="headline"><?= $user['role'] === 'customer' ? 'О себе или компании' : 'Специализация' ?></label>
                    <input class="input" id="headline" name="headline" maxlength="160" value="<?= e($headline) ?>">
                    <?php if (isset($errors['headline'])): ?><span class="error-text" role="alert"><?= e($errors['headline']) ?></span><?php endif; ?>
                </div>
                <div class="field field--full">
                    <span class="label">Аккаунт</span>
                    <span class="muted"><?= e($user['email']) ?> · <?= e(role_label($user['role'])) ?></span>
                    <span class="hint">Электронная почта и роль здесь не меняются.</span>
                </div>
            </div>
            <div class="form-actions">
                <button class="btn btn--primary" type="submit"><?= icon('check') ?> Сохранить изменения</button>
                <a class="btn btn--ghost" href="dashboard.php">Отмена</a>
            </div>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
