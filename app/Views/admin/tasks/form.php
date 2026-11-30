<?php
/**
 * @var array<string, mixed>             $task
 * @var array<int, array<string, mixed>> $categories
 */
use App\Core\View;

$statuses = in_array($task['status'], ['open', 'cancelled'], true) ? ['open', 'cancelled'] : [$task['status']];
?>
<h1>Редактирование задачи №<?= (int) $task['id'] ?></h1>
<?= View::partial('partials/admin_nav') ?>
<form class="card form form-wide" method="post" action="<?= url('/admin/tasks/' . (int) $task['id'] . '/edit') ?>" data-validate novalidate>
    <?= csrf_field() ?>
    <label>Название
        <input type="text" name="title" value="<?= e(old('title', $task['title'])) ?>" required minlength="10" maxlength="120">
        <?= error_html('title') ?>
    </label>
    <label>Описание
        <textarea name="description" rows="6" required minlength="30" maxlength="5000"><?= e(old('description', $task['description'])) ?></textarea>
        <?= error_html('description') ?>
    </label>
    <div class="row-2">
        <label>Категория
            <select name="category_id" required>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (string) $c['id'] === old('category_id', (string) $task['category_id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Бюджет, ₽
            <input type="number" name="budget" value="<?= e(old('budget', (string) ((int) $task['budget'] / 100))) ?>" required min="100" max="1000000" step="0.01">
            <?= error_html('budget') ?>
        </label>
    </div>
    <label>Статус
        <select name="status" required>
            <?php foreach ($statuses as $s): ?>
                <option value="<?= $s ?>" <?= old('status', $task['status']) === $s ? 'selected' : '' ?>><?= e(label('task', $s)) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (count($statuses) === 1): ?><span class="muted small">Статус задачи со сделкой управляется механизмом сделки.</span><?php endif; ?>
        <?= error_html('status') ?>
    </label>
    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Сохранить</button>
        <a class="btn" href="<?= url('/admin/tasks') ?>">Отмена</a>
    </div>
</form>
