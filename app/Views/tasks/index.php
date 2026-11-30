<?php
/**
 * Каталог задач с формой поиска.
 *
 * @var array<string, string>                                                   $filters
 * @var array{items: array<int, array<string, mixed>>, total: int, pages: int, page: int} $result
 * @var array<int, array<string, mixed>>                                        $categories
 */
use App\Core\View;

$sorts = ['new' => 'Сначала новые', 'budget_desc' => 'Бюджет: по убыванию', 'budget_asc' => 'Бюджет: по возрастанию', 'deadline' => 'Ближайший срок'];
?>
<h1>Поиск задач</h1>
<div class="catalog">
    <form class="card search-form" method="get" action="<?= url('/tasks') ?>" data-validate novalidate>
        <label>Ключевые слова
            <input type="search" name="q" value="<?= e($filters['q']) ?>" maxlength="100" placeholder="название, описание, навыки">
        </label>
        <label>Категория
            <select name="category">
                <option value="">Все категории</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (string) $c['id'] === $filters['category'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <fieldset>
            <legend>Тип</legend>
            <label class="radio"><input type="radio" name="type" value="" <?= $filters['type'] === '' ? 'checked' : '' ?>> Любой</label>
            <label class="radio"><input type="radio" name="type" value="micro" <?= $filters['type'] === 'micro' ? 'checked' : '' ?>> Микрозадача</label>
            <label class="radio"><input type="radio" name="type" value="project" <?= $filters['type'] === 'project' ? 'checked' : '' ?>> Проект</label>
        </fieldset>
        <div class="row-2">
            <label>Бюджет от, ₽
                <input type="number" name="budget_min" value="<?= e($filters['budget_min']) ?>" min="0" step="1">
            </label>
            <label>до, ₽
                <input type="number" name="budget_max" value="<?= e($filters['budget_max']) ?>" min="0" step="1" data-gte="budget_min">
                <div class="field-error" data-error-for="budget_max"></div>
            </label>
        </div>
        <label>Статус
            <select name="status">
                <option value="open" <?= $filters['status'] === 'open' ? 'selected' : '' ?>>Открытые</option>
                <option value="in_progress" <?= $filters['status'] === 'in_progress' ? 'selected' : '' ?>>В работе</option>
                <option value="completed" <?= $filters['status'] === 'completed' ? 'selected' : '' ?>>Завершённые</option>
                <option value="all" <?= $filters['status'] === 'all' ? 'selected' : '' ?>>Все</option>
            </select>
        </label>
        <label>Сортировка
            <select name="sort">
                <?php foreach ($sorts as $value => $text): ?>
                    <option value="<?= $value ?>" <?= $filters['sort'] === $value ? 'selected' : '' ?>><?= $text ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="checkbox"><input type="checkbox" name="urgent" value="1" <?= $filters['urgent'] ? 'checked' : '' ?>> Только срочные</label>
        <button class="btn btn-primary btn-block" type="submit">Найти</button>
        <a class="btn btn-block" href="<?= url('/tasks') ?>">Сбросить</a>
    </form>

    <section>
        <p class="muted">Найдено: <?= plural($result['total'], 'задача', 'задачи', 'задач') ?></p>
        <?php if (!$result['items']): ?>
            <div class="card empty">По вашему запросу ничего не найдено. Попробуйте изменить условия поиска.</div>
        <?php endif; ?>
        <?php foreach ($result['items'] as $task): ?>
            <?= View::partial('partials/task_card', ['task' => $task]) ?>
        <?php endforeach; ?>

        <?php if ($result['pages'] > 1): ?>
            <nav class="pagination">
                <?php for ($p = 1; $p <= $result['pages']; $p++): ?>
                    <a class="<?= $p === $result['page'] ? 'active' : '' ?>" href="<?= url('/tasks', ['page' => $p] + $filters) ?>"><?= $p ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </section>
</div>
