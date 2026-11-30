<?php
/** @var array<int, array<string, mixed>> $deals */
use App\Core\Auth;
?>
<h1>Мои сделки</h1>
<?php if (!$deals): ?>
    <div class="card empty">У вас пока нет сделок.
        <?= Auth::hasRole('freelancer') ? 'Найдите задачу и отправьте отклик.' : 'Опубликуйте задачу и выберите исполнителя.' ?></div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>№</th><th>Задача</th><th>Заказчик</th><th>Исполнитель</th><th>Сумма</th><th>Статус</th><th>Обновлена</th></tr></thead>
            <tbody>
            <?php foreach ($deals as $d): ?>
                <tr>
                    <td><a href="<?= url('/deals/' . (int) $d['id']) ?>">№<?= (int) $d['id'] ?></a></td>
                    <td><a href="<?= url('/deals/' . (int) $d['id']) ?>"><?= e($d['task_title']) ?></a></td>
                    <td><?= e($d['customer_name']) ?></td>
                    <td><?= e($d['freelancer_name']) ?></td>
                    <td><?= money((int) $d['amount']) ?></td>
                    <td><span class="tag status-<?= e($d['status']) ?>"><?= e(label('deal', $d['status'])) ?></span></td>
                    <td><?= format_date($d['updated_at'], true) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
