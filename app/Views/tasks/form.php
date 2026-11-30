<?php
/**
 * Форма создания / редактирования задачи (8 полей разных типов).
 *
 * @var array<string, mixed>|null        $task
 * @var array<int, array<string, mixed>> $categories
 */
$isEdit = $task !== null;
$val = static fn (string $field, mixed $default = '') => old($field, $isEdit ? ($task[$field] ?? $default) : $default);
$budget = old('budget', $isEdit ? (string) ((int) $task['budget'] / 100) : '');
$oldInput = \App\Core\Session::get('_old_input', []);
$urgentChecked = $oldInput ? isset($oldInput['is_urgent']) : ($isEdit && (int) $task['is_urgent'] === 1);
?>
<h1><?= $isEdit ? 'Редактирование задачи' : 'Новая задача' ?></h1>
<form class="card form form-wide" method="post" data-validate novalidate
      action="<?= $isEdit ? url('/tasks/' . (int) $task['id'] . '/edit') : url('/tasks/create') ?>">
    <?= csrf_field() ?>

    <label>Название задачи *
        <input type="text" name="title" value="<?= e($val('title')) ?>" required minlength="10" maxlength="120"
               placeholder="Например: Нарисовать логотип для кофейни" data-counter>
        <?= error_html('title') ?>
    </label>

    <label>Подробное описание *
        <textarea name="description" rows="7" required minlength="30" maxlength="5000" data-counter
                  placeholder="Что нужно сделать, требования к результату, исходные материалы"><?= e($val('description')) ?></textarea>
        <?= error_html('description') ?>
    </label>

    <div class="row-2">
        <label>Категория *
            <select name="category_id" required>
                <option value="">— выберите категорию —</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (string) $c['id'] === (string) $val('category_id') ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?= error_html('category_id') ?>
        </label>

        <fieldset>
            <legend>Тип задачи *</legend>
            <label class="radio"><input type="radio" name="task_type" value="micro" required <?= $val('task_type', 'micro') === 'micro' ? 'checked' : '' ?>> Микрозадача (до нескольких часов)</label>
            <label class="radio"><input type="radio" name="task_type" value="project" <?= $val('task_type') === 'project' ? 'checked' : '' ?>> Проект</label>
            <?= error_html('task_type') ?>
        </fieldset>
    </div>

    <div class="row-2">
        <label>Бюджет, ₽ *
            <input type="number" name="budget" value="<?= e($budget) ?>" required min="100" max="1000000" step="0.01" placeholder="от 100 до 1 000 000">
            <?= error_html('budget') ?>
        </label>
        <label>Выполнить до *
            <input type="date" name="deadline" value="<?= e($val('deadline')) ?>" required min="<?= date('Y-m-d') ?>">
            <?= error_html('deadline') ?>
        </label>
    </div>

    <label>Требуемые навыки (через запятую)
        <input type="text" name="skills" value="<?= e($val('skills')) ?>" maxlength="255" placeholder="Figma, Photoshop"
               pattern="[A-Za-zА-Яа-яЁё0-9\s,\.\+#\-]*" data-msg-pattern="Допустимы буквы, цифры, пробелы, запятые и символы . + # -">
        <?= error_html('skills') ?>
    </label>

    <label class="checkbox"><input type="checkbox" name="is_urgent" value="1" <?= $urgentChecked ? 'checked' : '' ?>>
        Срочная задача (будет показана выше остальных)</label>

    <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Сохранить изменения' : 'Опубликовать задачу' ?></button>
        <a class="btn" href="<?= $isEdit ? url('/tasks/' . (int) $task['id']) : url('/dashboard') ?>">Отмена</a>
    </div>
</form>
