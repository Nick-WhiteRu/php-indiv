<?php /** Форма запроса ссылки на восстановление пароля. */ ?>
<section class="auth-box card">
    <h1>Восстановление пароля</h1>
    <p class="muted">Укажите e-mail, использованный при регистрации. Мы отправим ссылку для установки нового пароля.</p>
    <form method="post" action="<?= url('/forgot-password') ?>" class="form" data-validate novalidate>
        <?= csrf_field() ?>
        <label>E-mail
            <input type="email" name="email" value="<?= e(old('email')) ?>" required maxlength="120">
            <?= error_html('email') ?>
        </label>
        <label>Код с картинки
            <span class="captcha-row">
                <img src="<?= url('/captcha') ?>" alt="CAPTCHA" class="captcha" data-captcha width="180" height="54">
                <button type="button" class="btn btn-sm" data-captcha-refresh>Обновить</button>
            </span>
            <input type="text" name="captcha" required maxlength="5" autocomplete="off">
            <?= error_html('captcha') ?>
        </label>
        <button class="btn btn-primary btn-block" type="submit">Отправить ссылку</button>
    </form>
    <p class="center"><a href="<?= url('/login') ?>">← Вернуться ко входу</a></p>
</section>
