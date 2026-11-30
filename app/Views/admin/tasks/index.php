<?php
/**
 * @var array<int, array<string, mixed>> $tasks
 * @var string                           $search
 * @var string                           $status
 */
use App\Core\View;
?>
<h1>Модерация задач</h1>
<?= View::partial('partials/admin_nav') ?>
<form class="inline-search toolbar" method="get" action="<?= url('/admin/tasks') ?>">
    <input type="search" name="q" value="<?= e($search) ?>" placeholder="Название задачи" maxlength="100">
    <select name="status">
        <option value="">Все статусы</option>
        <?php foreach (['open', 'in_progress', 'completed', 'cancelled'] as $s): ?>
            <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(label('task', $s)) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Найти</button>
</form>
<div class="table-wrap">
    <table class="table">
        <thead><tr><th>ID</th><th>Задача</th><th>Заказчик</th><th>Категория</th><th class="num">Бюджет</th><th>Статус</th><th>Создана</th><th>Действия</th></tr></thead>
        <tbody>
        <?php foreach ($tasks as $t): ?>
            <tr>
                <td><?= (int) $t['id'] ?></td>
                <td><a href="<?= url('/tasks/' . (int) $t['id']) ?>"><?= e($t['title']) ?></a></td>
                <td><?= e($t['customer_name']) ?></td>
                <td><?= e($t['category_name']) ?></td>
                <td class="num"><?= money((int) $t['budget']) ?></td>
                <td><span class="tag status-<?= e($t['status']) ?>"><?= e(label('task', $t['status'])) ?></span></td>
                <td><?= format_date($t['created_at']) ?></td>
                <td class="actions">
                    <a class="btn btn-sm" href="<?= url('/admin/tasks/' . (int) $t['id'] . '/edit') ?>">Изменить</a>
                    <form method="post" action="<?= url('/admin/tasks/' . (int) $t['id'] . '/delete') ?>" class="inline-form"
                          data-confirm="Удалить задачу «<?= e($t['title']) ?>» вместе с откликами?">
                        <?= csrf_field() ?>
                        <button class="btn btn-sm btn-danger" type="submit">Удалить</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
