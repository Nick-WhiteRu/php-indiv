<?php
/**
 * @var int                              $balance
 * @var array<int, array<string, mixed>> $transactions
 */
?>
<h1>Кошелёк</h1>
<div class="two-col">
    <section class="card">
        <h2>История операций</h2>
        <?php if (!$transactions): ?>
            <p class="muted">Операций пока нет.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Дата</th><th>Операция</th><th>Описание</th><th class="num">Сумма</th><th class="num">Баланс</th></tr></thead>
                    <tbody>
                    <?php foreach ($transactions as $t): ?>
                        <tr>
                            <td><?= format_date($t['created_at'], true) ?></td>
                            <td><?= e(label('tx', $t['type'])) ?></td>
                            <td><?= e($t['description']) ?>
                                <?php if ($t['deal_id']): ?> <a href="<?= url('/deals/' . (int) $t['deal_id']) ?>">→</a><?php endif; ?></td>
                            <td class="num <?= (int) $t['amount'] >= 0 ? 'plus' : 'minus' ?>"><?= ((int) $t['amount'] >= 0 ? '+' : '−') . money(abs((int) $t['amount'])) ?></td>
                            <td class="num"><?= money((int) $t['balance_after']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
    <aside>
        <div class="card balance-card">
            <span class="muted">Доступно</span>
            <b><?= money($balance) ?></b>
        </div>
        <div class="card">
            <h3>Пополнить</h3>
            <form class="form" method="post" action="<?= url('/wallet/deposit') ?>" data-validate novalidate>
                <?= csrf_field() ?>
                <label>Сумма, ₽
                    <input type="number" name="amount" required min="1" max="1000000" step="0.01" value="1000">
                    <?= error_html('amount') ?>
                </label>
                <button class="btn btn-primary btn-block" type="submit">Пополнить (демо-оплата)</button>
            </form>
            <p class="muted small">Учебный проект: платёжный шлюз имитируется, реальные деньги не списываются.</p>
        </div>
        <div class="card">
            <h3>Вывести</h3>
            <form class="form" method="post" action="<?= url('/wallet/withdraw') ?>" data-validate novalidate>
                <?= csrf_field() ?>
                <label>Сумма, ₽
                    <input type="number" name="amount" required min="1" max="<?= max(1, $balance / 100) ?>" step="0.01">
                </label>
                <button class="btn btn-block" type="submit">Вывести на карту</button>
            </form>
        </div>
    </aside>
</div>
