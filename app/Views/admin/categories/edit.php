<?php
/** @var array<string, mixed> $category */
use App\Core\View;
?>
<h1>Редактирование категории</h1>
<?= View::partial('partials/admin_nav') ?>
<form class="card form" method="post" action="<?= url('/admin/categories/' . (int) $category['id'] . '/edit') ?>" data-validate novalidate>
    <?= csrf_field() ?>
    <label>Название
        <input type="text" name="name" value="<?= e(old('name', $category['name'])) ?>" required minlength="2" maxlength="80">
        <?= error_html('name') ?>
    </label>
    <label>Описание
        <input type="text" name="description" value="<?= e(old('description', $category['description'])) ?>" maxlength="255">
        <?= error_html('description') ?>
    </label>
    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Сохранить</button>
        <a class="btn" href="<?= url('/admin/categories') ?>">Отмена</a>
    </div>
</form>
