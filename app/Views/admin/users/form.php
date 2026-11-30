<?php
/** @var array<string, mixed>|null $user */
use App\Core\View;

$isEdit = $user !== null;
?>
<h1><?= $isEdit ? 'Редактирование пользователя' : 'Новый пользователь' ?></h1>
<?= View::partial('partials/admin_nav') ?>
<form class="card form" method="post" data-validate novalidate
      action="<?= $isEdit ? url('/admin/users/' . (int) $user['id'] . '/edit') : url('/admin/users/create') ?>">
    <?= csrf_field() ?>
    <label>Имя
        <input type="text" name="name" value="<?= e(old('name', $user['name'] ?? '')) ?>" required minlength="2" maxlength="100">
        <?= error_html('name') ?>
    </label>
    <label>E-mail
        <input type="email" name="email" value="<?= e(old('email', $user['email'] ?? '')) ?>" required maxlength="120">
        <?= error_html('email') ?>
    </label>
    <label>Роль
        <select name="role" required>
            <?php foreach (['customer', 'freelancer', 'admin'] as $r): ?>
                <option value="<?= $r ?>" <?= old('role', $user['role'] ?? 'customer') === $r ? 'selected' : '' ?>><?= e(label('role', $r)) ?></option>
            <?php endforeach; ?>
        </select>
        <?= error_html('role') ?>
    </label>
    <label><?= $isEdit ? 'Новый пароль (оставьте пустым, чтобы не менять)' : 'Пароль' ?>
        <input type="password" name="password" <?= $isEdit ? '' : 'required' ?> minlength="8" maxlength="72" autocomplete="new-password"
               pattern="(?=.*[A-Za-zА-Яа-яЁё])(?=.*\d).{8,72}" data-msg-pattern="Минимум 8 символов, хотя бы одна буква и одна цифра.">
        <?= error_html('password') ?>
    </label>
    <label>Повторите пароль
        <input type="password" name="password_confirmation" <?= $isEdit ? '' : 'required' ?> data-match="password" autocomplete="new-password">
    </label>
    <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Сохранить' : 'Создать' ?></button>
        <a class="btn" href="<?= url('/admin/users') ?>">Отмена</a>
    </div>
</form>
