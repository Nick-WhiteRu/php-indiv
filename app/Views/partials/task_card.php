<?php
/**
 * Карточка задачи в списках.
 *
 * @var array<string, mixed> $task
 */
?>
<article class="card task-card">
    <div class="task-card-head">
        <a class="task-title" href="<?= url('/tasks/' . (int) $task['id']) ?>"><?= e($task['title']) ?></a>
        <span class="price"><?= money((int) $task['budget']) ?></span>
    </div>
    <p class="muted task-excerpt"><?= e(mb_strimwidth((string) $task['description'], 0, 180, '…')) ?></p>
    <div class="tags">
        <?php if ((int) $task['is_urgent'] === 1): ?><span class="tag tag-urgent">Срочно</span><?php endif; ?>
        <span class="tag"><?= e($task['category_name']) ?></span>
        <span class="tag tag-type"><?= e(label('type', $task['task_type'])) ?></span>
        <span class="tag status-<?= e($task['status']) ?>"><?= e(label('task', $task['status'])) ?></span>
    </div>
    <div class="task-meta muted">
        <span>до <?= format_date($task['deadline']) ?></span>
        <span><?= plural((int) $task['proposals_count'], 'отклик', 'отклика', 'откликов') ?></span>
        <span><?= e($task['customer_name']) ?></span>
    </div>
</article>
