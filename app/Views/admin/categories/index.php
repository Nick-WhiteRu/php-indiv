<?php
/** @var array<int, array<string, mixed>> $categories */
use App\Core\View;
?>
<h1>Категории</h1>
<?= View::partial('partials/admin_nav') ?>
<div class="two-col">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>ID</th><th>Название</th><th>Описание</th><th class="num">Задач</th><th>Действия</th></tr></thead>
            <tbody>
            <?php foreach ($categories as $c): ?>
                <tr>
                    <td><?= (int) $c['id'] ?></td>
                    <td><?= e($c['name']) ?></td>
                    <td class="muted"><?= e($c['description']) ?></td>
                    <td class="num"><?= (int) $c['total_tasks'] ?></td>
                    <td class="actions">
                        <a class="btn btn-sm" href="<?= url('/admin/categories/' . (int) $c['id'] . '/edit') ?>">Изменить</a>
                        <form method="post" action="<?= url('/admin/categories/' . (int) $c['id'] . '/delete') ?>" class="inline-form"
                              data-confirm="Удалить категорию «<?= e($c['name']) ?>»?">
                            <?= csrf_field() ?>
                            <button class="btn btn-sm btn-danger" type="submit">Удалить</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <form class="card form" method="post" action="<?= url('/admin/categories') ?>" data-validate novalidate>
        <h2>Новая категория</h2>
        <?= csrf_field() ?>
        <label>Название
            <input type="text" name="name" value="<?= e(old('name')) ?>" required minlength="2" maxlength="80">
            <?= error_html('name') ?>
        </label>
        <label>Описание
            <input type="text" name="description" value="<?= e(old('description')) ?>" maxlength="255">
            <?= error_html('description') ?>
        </label>
        <button class="btn btn-primary" type="submit">Добавить</button>
    </form>
</div>
