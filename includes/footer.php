<?php
/** Подвал сайта. */
?>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <a class="brand" href="index.php">
                    <span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span><span></span></span>
                    <span>
                        <span class="brand-name">Подряд</span>
                        <span class="brand-tag">фриланс-биржа</span>
                    </span>
                </a>
                <p class="muted" style="font-size: 0.86rem; max-width: 34ch; margin-top: 14px;">
                    Задания, отклики и статусы работы в одном месте. Без посредников и переписки в мессенджерах.
                </p>
            </div>

            <div>
                <h4>Биржа</h4>
                <div class="footer-links">
                    <a href="tasks.php">Открытые задания</a>
                    <a href="index.php#how">Как это работает</a>
                    <?php if (!current_user()): ?>
                        <a href="register.php">Стать исполнителем</a>
                    <?php endif; ?>
                </div>
            </div>

            <div>
                <h4>Кабинет</h4>
                <div class="footer-links">
                    <?php if (current_user()): ?>
                        <a href="dashboard.php">Мой кабинет</a>
                        <a href="profile.php">Мой профиль</a>
                        <a href="favorites.php">Избранное</a>
                        <?php if (current_user()['role'] === 'customer'): ?>
                            <a href="task-new.php">Новое задание</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="login.php">Вход</a>
                        <a href="register.php">Регистрация</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <span>© <?= date('Y') ?> «Подряд». Учебный проект: веб-приложение на PHP и MySQL.</span>
            <span class="mono">HTML · CSS · JavaScript · PHP · MySQL</span>
        </div>
    </div>
</footer>

<script src="assets/js/app.js" defer></script>
</body>
</html>
