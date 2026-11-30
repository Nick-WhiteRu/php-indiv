<?php /** @var bool $needCaptcha */ ?>
<section class="auth-box card">
    <h1>Вход</h1>
    <form method="post" action="<?= url('/login') ?>" class="form" data-validate novalidate>
        <?= csrf_field() ?>
        <label>E-mail
            <input type="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="email" autofocus>
            <?= error_html('email') ?>
        </label>
        <label>Пароль
            <input type="password" name="password" required autocomplete="current-password">
            <?= error_html('password') ?>
        </label>
        <?php if ($needCaptcha): ?>
            <label>Код с картинки
                <span class="captcha-row">
                    <img src="<?= url('/captcha') ?>" alt="CAPTCHA" class="captcha" data-captcha width="180" height="54">
                    <button type="button" class="btn btn-sm" data-captcha-refresh>Обновить</button>
                </span>
                <input type="text" name="captcha" required maxlength="5" autocomplete="off">
                <?= error_html('captcha') ?>
            </label>
        <?php endif; ?>
        <button class="btn btn-primary btn-block" type="submit">Войти</button>
    </form>
    <p class="center"><a href="<?= url('/forgot-password') ?>">Забыли пароль?</a></p>
    <p class="muted center">Нет аккаунта? <a href="<?= url('/register') ?>">Зарегистрироваться</a></p>
    <?php if (config('app.debug')): ?>
        <div class="demo-accounts">
            <b>Демо-доступ</b> (режим разработки):<br>
            admin@safetask.local / Admin123!<br>
            customer@safetask.local / Customer123!<br>
            freelancer@safetask.local / Freelancer123!
        </div>
    <?php endif; ?>
</section>
