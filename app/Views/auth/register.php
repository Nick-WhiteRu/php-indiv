<?php /** Форма регистрации. */ ?>
<section class="auth-box card">
    <h1>Регистрация</h1>
    <form method="post" action="<?= url('/register') ?>" class="form" data-validate novalidate>
        <?= csrf_field() ?>
        <label>Имя
            <input type="text" name="name" value="<?= e(old('name')) ?>" required minlength="2" maxlength="100"
                   pattern="[A-Za-zА-Яа-яЁё][A-Za-zА-Яа-яЁё\s\-\.]*" data-msg-pattern="Имя может содержать только буквы, пробел, дефис и точку.">
            <?= error_html('name') ?>
        </label>
        <label>E-mail
            <input type="email" name="email" value="<?= e(old('email')) ?>" required maxlength="120" autocomplete="email">
            <?= error_html('email') ?>
        </label>
        <label>Пароль
            <input type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password"
                   pattern="(?=.*[A-Za-zА-Яа-яЁё])(?=.*\d).{8,72}" data-msg-pattern="Минимум 8 символов, хотя бы одна буква и одна цифра.">
            <?= error_html('password') ?>
        </label>
        <label>Повторите пароль
            <input type="password" name="password_confirmation" required data-match="password" autocomplete="new-password">
            <?= error_html('password_confirmation') ?>
        </label>
        <fieldset>
            <legend>Я хочу</legend>
            <label class="radio"><input type="radio" name="role" value="customer" required <?= old('role', 'customer') === 'customer' ? 'checked' : '' ?>> размещать задачи (заказчик)</label>
            <label class="radio"><input type="radio" name="role" value="freelancer" <?= old('role') === 'freelancer' ? 'checked' : '' ?>> выполнять задачи (исполнитель)</label>
            <?= error_html('role') ?>
        </fieldset>
        <label>Код с картинки
            <span class="captcha-row">
                <img src="<?= url('/captcha') ?>" alt="CAPTCHA" class="captcha" data-captcha width="180" height="54">
                <button type="button" class="btn btn-sm" data-captcha-refresh>Обновить</button>
            </span>
            <input type="text" name="captcha" required maxlength="5" autocomplete="off">
            <?= error_html('captcha') ?>
        </label>
        <label class="checkbox"><input type="checkbox" name="agree" value="1" required> Я принимаю правила безопасной сделки</label>
        <?= error_html('agree') ?>
        <button class="btn btn-primary btn-block" type="submit">Зарегистрироваться</button>
    </form>
    <p class="muted center">Уже есть аккаунт? <a href="<?= url('/login') ?>">Войти</a></p>
</section>
