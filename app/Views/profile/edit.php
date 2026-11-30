<?php /** @var array<string, mixed> $user */ ?>
<h1>Мой профиль</h1>
<div class="two-col even">
    <form class="card form" method="post" action="<?= url('/profile') ?>" data-validate novalidate>
        <h2>Личные данные</h2>
        <?= csrf_field() ?>
        <label>Имя
            <input type="text" name="name" value="<?= e(old('name', $user['name'])) ?>" required minlength="2" maxlength="100">
            <?= error_html('name') ?>
        </label>
        <label>E-mail
            <input type="email" name="email" value="<?= e(old('email', $user['email'])) ?>" required maxlength="120">
            <?= error_html('email') ?>
        </label>
        <label>Навыки
            <input type="text" name="skills" value="<?= e(old('skills', $user['skills'])) ?>" maxlength="255" placeholder="PHP, MySQL, Figma">
            <?= error_html('skills') ?>
        </label>
        <label>О себе
            <textarea name="about" rows="4" maxlength="2000" data-counter><?= e(old('about', $user['about'])) ?></textarea>
            <?= error_html('about') ?>
        </label>
        <p class="muted small">Роль: <?= e(label('role', $user['role'])) ?> · с нами с <?= format_date($user['created_at']) ?></p>
        <button class="btn btn-primary" type="submit">Сохранить</button>
        <a href="<?= url('/users/' . (int) $user['id']) ?>">Посмотреть публичный профиль →</a>
    </form>

    <form class="card form" method="post" action="<?= url('/profile/password') ?>" data-validate novalidate>
        <h2>Смена пароля</h2>
        <?= csrf_field() ?>
        <label>Текущий пароль
            <input type="password" name="current_password" required autocomplete="current-password">
            <?= error_html('current_password') ?>
        </label>
        <label>Новый пароль
            <input type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password"
                   pattern="(?=.*[A-Za-zА-Яа-яЁё])(?=.*\d).{8,72}" data-msg-pattern="Минимум 8 символов, хотя бы одна буква и одна цифра.">
            <?= error_html('password') ?>
        </label>
        <label>Повторите новый пароль
            <input type="password" name="password_confirmation" required data-match="password" autocomplete="new-password">
        </label>
        <button class="btn" type="submit">Изменить пароль</button>
    </form>
</div>
