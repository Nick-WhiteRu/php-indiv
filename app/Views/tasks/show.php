<?php
/**
 * Карточка задачи.
 *
 * @var array<string, mixed>             $task
 * @var bool                             $isOwner
 * @var array<int, array<string, mixed>> $proposals
 * @var array<string, mixed>|null        $myProposal
 * @var array<string, mixed>|null        $deal
 * @var int                              $balance
 */
use App\Core\Auth;

$user = Auth::user();
?>
<p><a href="<?= url('/tasks') ?>">← К списку задач</a></p>
<div class="two-col">
    <article class="card">
        <div class="tags">
            <?php if ((int) $task['is_urgent'] === 1): ?><span class="tag tag-urgent">Срочно</span><?php endif; ?>
            <span class="tag"><?= e($task['category_name']) ?></span>
            <span class="tag tag-type"><?= e(label('type', $task['task_type'])) ?></span>
            <span class="tag status-<?= e($task['status']) ?>"><?= e(label('task', $task['status'])) ?></span>
        </div>
        <h1><?= e($task['title']) ?></h1>
        <div class="description"><?= nl2br(e($task['description'])) ?></div>
        <?php if ($task['skills']): ?>
            <p><b>Навыки:</b> <?= e($task['skills']) ?></p>
        <?php endif; ?>

        <?php if ($isOwner && $task['status'] === 'open'): ?>
            <div class="form-actions">
                <a class="btn" href="<?= url('/tasks/' . (int) $task['id'] . '/edit') ?>">Редактировать</a>
                <form method="post" action="<?= url('/tasks/' . (int) $task['id'] . '/cancel') ?>" class="inline-form"
                      data-confirm="Отменить задачу? Все отклики будут отклонены.">
                    <?= csrf_field() ?>
                    <button class="btn btn-danger" type="submit">Отменить задачу</button>
                </form>
            </div>
        <?php endif; ?>
    </article>

    <aside>
        <div class="card task-facts">
            <div><span class="muted">Бюджет</span><b class="price"><?= money((int) $task['budget']) ?></b></div>
            <div><span class="muted">Срок</span><b>до <?= format_date($task['deadline']) ?></b></div>
            <div><span class="muted">Откликов</span><b><?= (int) $task['proposals_count'] ?></b></div>
            <div><span class="muted">Заказчик</span><b><a href="<?= url('/users/' . (int) $task['customer_id']) ?>"><?= e($task['customer_name']) ?></a></b></div>
            <div><span class="muted">Опубликована</span><b><?= format_date($task['created_at']) ?></b></div>
        </div>
        <?php if ($deal): ?>
            <div class="card">
                <b>Безопасная сделка №<?= (int) $deal['id'] ?></b>
                <p><span class="tag status-<?= e($deal['status']) ?>"><?= e(label('deal', $deal['status'])) ?></span></p>
                <a class="btn btn-primary btn-block" href="<?= url('/deals/' . (int) $deal['id']) ?>">Открыть сделку</a>
            </div>
        <?php endif; ?>
    </aside>
</div>

<?php if (!$user && $task['status'] === 'open'): ?>
    <div class="card center">
        <p><a href="<?= url('/login') ?>">Войдите</a> или <a href="<?= url('/register') ?>">зарегистрируйтесь</a> как исполнитель, чтобы откликнуться на задачу.</p>
    </div>
<?php endif; ?>

<?php if ($user && $user['role'] === 'freelancer'): ?>
    <?php if ($myProposal && $myProposal['status'] !== 'withdrawn'): ?>
        <section class="card">
            <h2>Ваш отклик</h2>
            <p><span class="tag status-<?= e($myProposal['status']) ?>"><?= e(label('proposal', $myProposal['status'])) ?></span>
                <b><?= money((int) $myProposal['price']) ?></b> · <?= plural((int) $myProposal['days'], 'день', 'дня', 'дней') ?></p>
            <p><?= nl2br(e($myProposal['message'])) ?></p>
            <?php if ($myProposal['status'] === 'pending'): ?>
                <form method="post" action="<?= url('/proposals/' . (int) $myProposal['id'] . '/withdraw') ?>" data-confirm="Отозвать отклик?">
                    <?= csrf_field() ?>
                    <button class="btn btn-danger btn-sm" type="submit">Отозвать отклик</button>
                </form>
            <?php endif; ?>
        </section>
    <?php elseif ($task['status'] === 'open'): ?>
        <section class="card">
            <h2>Откликнуться на задачу</h2>
            <form class="form" method="post" action="<?= url('/tasks/' . (int) $task['id'] . '/proposals') ?>" data-validate novalidate>
                <?= csrf_field() ?>
                <div class="row-2">
                    <label>Ваша цена, ₽
                        <input type="number" name="price" required min="100" max="1000000" step="0.01" value="<?= e(old('price', (string) ((int) $task['budget'] / 100))) ?>">
                        <?= error_html('price') ?>
                    </label>
                    <label>Срок выполнения, дней
                        <input type="number" name="days" required min="1" max="365" step="1" value="<?= e(old('days', '3')) ?>">
                        <?= error_html('days') ?>
                    </label>
                </div>
                <label>Сопроводительное письмо
                    <textarea name="message" rows="4" required minlength="20" maxlength="2000" data-counter
                              placeholder="Почему именно вы? Опыт, похожие работы, план выполнения"><?= e(old('message')) ?></textarea>
                    <?= error_html('message') ?>
                </label>
                <button class="btn btn-primary" type="submit">Отправить отклик</button>
            </form>
        </section>
    <?php endif; ?>
<?php endif; ?>

<?php if ($isOwner || ($user && $user['role'] === 'admin')): ?>
    <section>
        <h2>Отклики исполнителей (<?= count($proposals) ?>)</h2>
        <?php if (!$proposals): ?><p class="muted">Откликов пока нет.</p><?php endif; ?>
        <?php if ($isOwner && $task['status'] === 'open' && $proposals): ?>
            <div class="alert alert-info">При выборе исполнителя сумма его предложения будет зарезервирована с вашего баланса
                (сейчас <?= money($balance) ?>). <a href="<?= url('/wallet') ?>">Пополнить кошелёк</a></div>
        <?php endif; ?>
        <?php foreach ($proposals as $p): ?>
            <div class="card proposal">
                <div class="proposal-head">
                    <a href="<?= url('/users/' . (int) $p['freelancer_id']) ?>"><b><?= e($p['freelancer_name']) ?></b></a>
                    <span class="rating">★ <?= e($p['rating'] ?? '—') ?></span>
                    <span class="muted small"><?= plural((int) $p['completed_deals'], 'сделка', 'сделки', 'сделок') ?></span>
                    <span class="tag status-<?= e($p['status']) ?>"><?= e(label('proposal', $p['status'])) ?></span>
                    <span class="price"><?= money((int) $p['price']) ?></span>
                    <span class="muted"><?= plural((int) $p['days'], 'день', 'дня', 'дней') ?></span>
                </div>
                <p><?= nl2br(e($p['message'])) ?></p>
                <?php if ($isOwner && $task['status'] === 'open' && $p['status'] === 'pending'): ?>
                    <form method="post" action="<?= url('/proposals/' . (int) $p['id'] . '/accept') ?>"
                          data-confirm="Выбрать исполнителя? С вашего баланса будет зарезервировано <?= e(money((int) $p['price'])) ?>.">
                        <?= csrf_field() ?>
                        <button class="btn btn-primary btn-sm" type="submit">Выбрать исполнителем и зарезервировать <?= money((int) $p['price']) ?></button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
