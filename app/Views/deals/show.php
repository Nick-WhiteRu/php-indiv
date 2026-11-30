<?php
/**
 * Страница безопасной сделки.
 *
 * @var array<string, mixed>             $deal
 * @var array<int, array<string, mixed>> $messages
 * @var array<string, mixed>|null        $review
 * @var bool                             $isCustomer
 * @var bool                             $isFreelancer
 */
use App\Core\Auth;

$status = $deal['status'];
$isAdmin = Auth::isAdmin();
$steps = ['in_progress' => 'Деньги зарезервированы', 'submitted' => 'Работа сдана', 'completed' => 'Оплата исполнителю'];
$order = array_keys($steps);
$reached = array_search($status === 'disputed' ? 'submitted' : $status, $order, true);
?>
<p><a href="<?= url('/deals') ?>">← Мои сделки</a></p>
<h1>Сделка №<?= (int) $deal['id'] ?>: <?= e($deal['task_title']) ?></h1>

<?php if (!in_array($status, ['refunded'], true)): ?>
    <ol class="progress">
        <?php foreach ($order as $i => $code): ?>
            <li class="<?= $reached !== false && $i <= $reached ? 'done' : '' ?>"><?= e($steps[$code]) ?></li>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>

<div class="two-col">
    <section>
        <?php if ($deal['result_text']): ?>
            <div class="card">
                <h2>Результат работы</h2>
                <p><?= nl2br(e($deal['result_text'])) ?></p>
            </div>
        <?php endif; ?>

        <?php if ($deal['dispute_reason']): ?>
            <div class="card card-warning">
                <h2>Арбитраж</h2>
                <p><b>Причина спора:</b> <?= nl2br(e($deal['dispute_reason'])) ?></p>
                <?php if ($deal['admin_comment']): ?>
                    <p><b>Решение администратора:</b> <?= nl2br(e($deal['admin_comment'])) ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Действия сторон -->
        <?php if ($isFreelancer && $status === 'in_progress'): ?>
            <div class="card">
                <h2>Сдать работу</h2>
                <form class="form" method="post" action="<?= url('/deals/' . (int) $deal['id'] . '/submit') ?>" data-validate novalidate>
                    <?= csrf_field() ?>
                    <label>Описание результата и ссылка на файлы
                        <textarea name="result_text" rows="4" required minlength="10" maxlength="3000"><?= e(old('result_text')) ?></textarea>
                        <?= error_html('result_text') ?>
                    </label>
                    <button class="btn btn-primary" type="submit">Отправить на проверку</button>
                </form>
                <form method="post" action="<?= url('/deals/' . (int) $deal['id'] . '/cancel') ?>"
                      data-confirm="Отказаться от сделки? Деньги вернутся заказчику, задача снова станет открытой.">
                    <?= csrf_field() ?>
                    <button class="btn btn-danger btn-sm" type="submit">Отказаться от выполнения</button>
                </form>
            </div>
        <?php endif; ?>

        <?php if ($isCustomer && $status === 'submitted'): ?>
            <div class="card">
                <h2>Проверка работы</h2>
                <form method="post" action="<?= url('/deals/' . (int) $deal['id'] . '/approve') ?>"
                      data-confirm="Принять работу? Исполнителю будет перечислено <?= e(money((int) $deal['amount'] - (int) $deal['fee'])) ?>. Действие необратимо.">
                    <?= csrf_field() ?>
                    <button class="btn btn-success" type="submit">Принять работу и перечислить оплату</button>
                </form>
                <form class="form" method="post" action="<?= url('/deals/' . (int) $deal['id'] . '/revision') ?>" data-validate novalidate>
                    <?= csrf_field() ?>
                    <label>Что нужно доработать
                        <textarea name="comment" rows="3" required minlength="10" maxlength="3000"><?= e(old('comment')) ?></textarea>
                        <?= error_html('comment') ?>
                    </label>
                    <button class="btn" type="submit">Отправить на доработку</button>
                </form>
            </div>
        <?php endif; ?>

        <?php if (($isCustomer || $isFreelancer) && in_array($status, ['in_progress', 'submitted'], true)): ?>
            <details class="card">
                <summary>Возникли разногласия? Открыть спор</summary>
                <form class="form" method="post" action="<?= url('/deals/' . (int) $deal['id'] . '/dispute') ?>" data-validate novalidate
                      data-confirm="Открыть спор? Средства будут заморожены до решения администратора.">
                    <?= csrf_field() ?>
                    <label>Опишите проблему
                        <textarea name="reason" rows="3" required minlength="20" maxlength="3000"><?= e(old('reason')) ?></textarea>
                        <?= error_html('reason') ?>
                    </label>
                    <button class="btn btn-danger" type="submit">Открыть спор</button>
                </form>
            </details>
        <?php endif; ?>

        <?php if ($isAdmin && $status === 'disputed'): ?>
            <div class="card card-admin">
                <h2>Решение по спору (администратор)</h2>
                <form class="form" method="post" action="<?= url('/admin/deals/' . (int) $deal['id'] . '/resolve') ?>" data-validate novalidate
                      data-confirm="Подтвердите решение по спору. Действие необратимо.">
                    <?= csrf_field() ?>
                    <label class="radio"><input type="radio" name="decision" value="release" required> Выплатить исполнителю
                        (<?= money((int) $deal['amount'] - (int) $deal['fee']) ?>)</label>
                    <label class="radio"><input type="radio" name="decision" value="refund"> Вернуть заказчику (<?= money((int) $deal['amount']) ?>)</label>
                    <?= error_html('decision') ?>
                    <label>Обоснование
                        <textarea name="admin_comment" rows="3" required minlength="10" maxlength="1000"><?= e(old('admin_comment')) ?></textarea>
                        <?= error_html('admin_comment') ?>
                    </label>
                    <button class="btn btn-primary" type="submit">Вынести решение</button>
                </form>
            </div>
        <?php endif; ?>

        <?php if ($isCustomer && $status === 'completed' && !$review): ?>
            <div class="card">
                <h2>Оцените исполнителя</h2>
                <form class="form" method="post" action="<?= url('/deals/' . (int) $deal['id'] . '/review') ?>" data-validate novalidate>
                    <?= csrf_field() ?>
                    <label>Оценка
                        <select name="rating" required>
                            <option value="">—</option>
                            <?php for ($r = 5; $r >= 1; $r--): ?>
                                <option value="<?= $r ?>" <?= old('rating') === (string) $r ? 'selected' : '' ?>><?= str_repeat('★', $r) ?></option>
                            <?php endfor; ?>
                        </select>
                        <?= error_html('rating') ?>
                    </label>
                    <label>Отзыв
                        <textarea name="comment" rows="3" required minlength="10" maxlength="1000"><?= e(old('comment')) ?></textarea>
                        <?= error_html('comment') ?>
                    </label>
                    <button class="btn btn-primary" type="submit">Оставить отзыв</button>
                </form>
            </div>
        <?php elseif ($review): ?>
            <div class="card">
                <h2>Отзыв заказчика</h2>
                <p class="rating"><?= str_repeat('★', (int) $review['rating']) ?></p>
                <p><?= nl2br(e($review['comment'])) ?></p>
            </div>
        <?php endif; ?>

        <!-- Переписка и хронология -->
        <div class="card">
            <h2>Хронология и переписка</h2>
            <div class="chat">
                <?php foreach ($messages as $m): ?>
                    <div class="msg <?= (int) $m['is_system'] === 1 ? 'msg-system' : ((int) $m['user_id'] === Auth::id() ? 'msg-own' : '') ?>">
                        <div class="msg-head">
                            <b><?= (int) $m['is_system'] === 1 ? 'SafeTask' : e($m['author_name'] ?? 'Удалённый пользователь') ?></b>
                            <span class="muted small"><?= format_date($m['created_at'], true) ?></span>
                        </div>
                        <div><?= nl2br(e($m['body'])) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (!in_array($status, ['completed', 'refunded'], true)): ?>
                <form class="form" method="post" action="<?= url('/deals/' . (int) $deal['id'] . '/message') ?>" data-validate novalidate>
                    <?= csrf_field() ?>
                    <label>Сообщение
                        <textarea name="body" rows="2" required maxlength="3000"></textarea>
                        <?= error_html('body') ?>
                    </label>
                    <button class="btn btn-sm" type="submit">Отправить</button>
                </form>
            <?php endif; ?>
        </div>
    </section>

    <aside>
        <div class="card task-facts">
            <div><span class="muted">Статус</span><b><span class="tag status-<?= e($status) ?>"><?= e(label('deal', $status)) ?></span></b></div>
            <div><span class="muted">Сумма сделки</span><b class="price"><?= money((int) $deal['amount']) ?></b></div>
            <div><span class="muted">Комиссия площадки</span><b><?= money((int) $deal['fee']) ?></b></div>
            <div><span class="muted">Исполнитель получит</span><b><?= money((int) $deal['amount'] - (int) $deal['fee']) ?></b></div>
            <div><span class="muted">Заказчик</span><b><a href="<?= url('/users/' . (int) $deal['customer_id']) ?>"><?= e($deal['customer_name']) ?></a></b></div>
            <div><span class="muted">Исполнитель</span><b><a href="<?= url('/users/' . (int) $deal['freelancer_id']) ?>"><?= e($deal['freelancer_name']) ?></a></b></div>
            <div><span class="muted">Открыта</span><b><?= format_date($deal['created_at'], true) ?></b></div>
            <?php if ($deal['closed_at']): ?>
                <div><span class="muted">Закрыта</span><b><?= format_date($deal['closed_at'], true) ?></b></div>
            <?php endif; ?>
        </div>
        <a class="btn btn-block" href="<?= url('/tasks/' . (int) $deal['task_id']) ?>">Открыть задачу</a>
    </aside>
</div>
