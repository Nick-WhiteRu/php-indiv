<?php
/**
 * Публичный профиль пользователя.
 *
 * @var array<string, mixed>             $profile
 * @var array<int, array<string, mixed>> $reviews
 */
?>
<div class="card profile-head">
    <span class="avatar avatar-lg"><?= e(mb_substr((string) $profile['name'], 0, 1)) ?></span>
    <div>
        <h1><?= e($profile['name']) ?></h1>
        <p class="muted"><?= e(label('role', $profile['role'])) ?> · на площадке с <?= format_date($profile['created_at']) ?></p>
        <?php if ($profile['role'] === 'freelancer'): ?>
            <p><span class="rating">★ <?= e($profile['rating'] ?? '—') ?></span>
                · <?= plural((int) $profile['reviews_count'], 'отзыв', 'отзыва', 'отзывов') ?>
                · <?= plural((int) $profile['completed_deals'], 'завершённая сделка', 'завершённые сделки', 'завершённых сделок') ?></p>
        <?php else: ?>
            <p><?= plural((int) $profile['tasks_count'], 'опубликованная задача', 'опубликованные задачи', 'опубликованных задач') ?></p>
        <?php endif; ?>
    </div>
</div>
<?php if ($profile['skills']): ?>
    <div class="card"><b>Навыки:</b> <?= e($profile['skills']) ?></div>
<?php endif; ?>
<?php if ($profile['about']): ?>
    <div class="card"><h2>О себе</h2><p><?= nl2br(e($profile['about'])) ?></p></div>
<?php endif; ?>
<?php if ($profile['role'] === 'freelancer'): ?>
    <h2>Отзывы</h2>
    <?php if (!$reviews): ?><p class="muted">Отзывов пока нет.</p><?php endif; ?>
    <?php foreach ($reviews as $r): ?>
        <div class="card">
            <span class="rating"><?= str_repeat('★', (int) $r['rating']) ?></span>
            <b><?= e($r['author_name']) ?></b> <span class="muted small">о задаче «<?= e($r['task_title']) ?>», <?= format_date($r['created_at']) ?></span>
            <p><?= nl2br(e($r['comment'])) ?></p>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
