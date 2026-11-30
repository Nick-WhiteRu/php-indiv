<?php /** @var string $token */ ?>
<section class="auth-box card">
    <h1>Новый пароль</h1>
    <form method="post" action="<?= url('/reset-password') ?>" class="form" data-validate novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <label>Новый пароль
            <input type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password"
                   pattern="(?=.*[A-Za-zА-Яа-яЁё])(?=.*\d).{8,72}" data-msg-pattern="Минимум 8 символов, хотя бы одна буква и одна цифра.">
            <?= error_html('password') ?>
        </label>
        <label>Повторите пароль
            <input type="password" name="password_confirmation" required data-match="password" autocomplete="new-password">
        </label>
        <button class="btn btn-primary btn-block" type="submit">Сохранить пароль</button>
    </form>
</section>
