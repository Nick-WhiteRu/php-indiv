<?php
/**
 * Главная страница.
 *
 * @var array<string, int>               $stats
 * @var array<int, array<string, mixed>> $categories
 * @var array<int, array<string, mixed>> $latestTasks
 * @var array<int, array<string, mixed>> $topFreelancers
 */
use App\Core\View;
?>
<section class="hero">
    <div>
        <h1>Микрозадачи и фриланс-заказы<br>с безопасной сделкой</h1>
        <p class="lead">Заказчик резервирует оплату на площадке, исполнитель получает деньги только после приёмки работы.
            Споры решает арбитраж.</p>
        <form class="hero-search" method="get" action="<?= url('/tasks') ?>">
            <input type="search" name="q" placeholder="Например: логотип, PHP, перевод" maxlength="100" aria-label="Поиск задач">
            <button class="btn btn-primary" type="submit">Найти задачу</button>
        </form>
    </div>
    <div class="stats-grid">
        <div class="stat"><b><?= $stats['open_tasks'] ?></b><span>открытых задач</span></div>
        <div class="stat"><b><?= $stats['freelancers'] ?></b><span>исполнителей</span></div>
        <div class="stat"><b><?= $stats['completed'] ?></b><span>завершённых сделок</span></div>
        <div class="stat"><b><?= money($stats['paid_out']) ?></b><span>выплачено исполнителям</span></div>
    </div>
</section>

<section>
    <h2>Категории</h2>
    <div class="category-grid">
        <?php foreach ($categories as $category): ?>
            <a class="card category-card" href="<?= url('/tasks', ['category' => $category['id']]) ?>">
                <b><?= e($category['name']) ?></b>
                <span class="muted"><?= e($category['description']) ?></span>
                <span class="badge"><?= plural((int) $category['open_tasks'], 'задача', 'задачи', 'задач') ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<div class="two-col">
    <section>
        <div class="section-head">
            <h2>Свежие задачи</h2>
            <a href="<?= url('/tasks') ?>">Все задачи →</a>
        </div>
        <?php if (!$latestTasks): ?>
            <p class="muted">Пока нет открытых задач.</p>
        <?php endif; ?>
        <?php foreach ($latestTasks as $task): ?>
            <?= View::partial('partials/task_card', ['task' => $task]) ?>
        <?php endforeach; ?>
    </section>

    <aside>
        <h2>Лучшие исполнители</h2>
        <?php foreach ($topFreelancers as $f): ?>
            <a class="card freelancer-card" href="<?= url('/users/' . (int) $f['id']) ?>">
                <span class="avatar"><?= e(mb_substr((string) $f['name'], 0, 1)) ?></span>
                <span>
                    <b><?= e($f['name']) ?></b><br>
                    <span class="muted small"><?= e($f['skills']) ?></span><br>
                    <span class="rating">★ <?= e($f['rating'] > 0 ? $f['rating'] : '—') ?></span>
                    <span class="muted small">· <?= plural((int) $f['completed_deals'], 'сделка', 'сделки', 'сделок') ?></span>
                </span>
            </a>
        <?php endforeach; ?>

        <div class="card how-mini">
            <h3>Как это работает</h3>
            <ol>
                <li>Заказчик публикует задачу</li>
                <li>Исполнители присылают отклики</li>
                <li>Оплата резервируется на площадке</li>
                <li>После приёмки деньги уходят исполнителю</li>
            </ol>
            <a href="<?= url('/how-it-works') ?>">Подробнее о безопасной сделке →</a>
        </div>
    </aside>
</div>
