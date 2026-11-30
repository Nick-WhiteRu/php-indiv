<?php
/** @var int $feePercent */
?>
<h1>Как работает безопасная сделка</h1>
<p class="lead">Безопасная сделка (эскроу) защищает обе стороны: заказчик не рискует предоплатой,
    а исполнитель уверен, что работа будет оплачена.</p>

<div class="steps">
    <div class="card step"><span class="step-num">1</span><h3>Публикация задачи</h3>
        <p>Заказчик описывает задачу, бюджет и срок. Задача сразу появляется в каталоге.</p></div>
    <div class="card step"><span class="step-num">2</span><h3>Отклики</h3>
        <p>Исполнители предлагают цену и срок. Заказчик видит рейтинг и отзывы каждого.</p></div>
    <div class="card step"><span class="step-num">3</span><h3>Резервирование</h3>
        <p>При выборе исполнителя сумма списывается с баланса заказчика и замораживается на площадке.</p></div>
    <div class="card step"><span class="step-num">4</span><h3>Сдача и приёмка</h3>
        <p>Исполнитель сдаёт работу. Заказчик принимает её или отправляет на доработку.</p></div>
    <div class="card step"><span class="step-num">5</span><h3>Выплата</h3>
        <p>После приёмки исполнитель получает оплату за вычетом комиссии площадки <?= $feePercent ?>%.</p></div>
    <div class="card step"><span class="step-num">6</span><h3>Арбитраж</h3>
        <p>Если стороны не договорились, любая открывает спор. Администратор изучает переписку и решает,
            кому достанутся деньги.</p></div>
</div>

<div class="card">
    <h2>Статусы сделки</h2>
    <table class="table">
        <tr><th>Статус</th><th>Что происходит с деньгами</th></tr>
        <tr><td><span class="tag status-in_progress">В работе</span></td><td>Сумма заморожена, исполнитель выполняет задачу</td></tr>
        <tr><td><span class="tag status-submitted">На проверке</span></td><td>Работа сдана, заказчик проверяет результат</td></tr>
        <tr><td><span class="tag status-disputed">Арбитраж</span></td><td>Деньги заморожены до решения администратора</td></tr>
        <tr><td><span class="tag status-completed">Завершена</span></td><td>Оплата перечислена исполнителю</td></tr>
        <tr><td><span class="tag status-refunded">Возврат заказчику</span></td><td>Сумма вернулась на баланс заказчика</td></tr>
    </table>
</div>
