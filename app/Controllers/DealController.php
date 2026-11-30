<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Deal;
use App\Models\DealMessage;
use App\Models\Review;
use App\Services\EscrowService;
use DomainException;

/**
 * Работа со сделками: просмотр, сдача и приёмка работы, доработка, спор, отказ,
 * переписка и отзыв. Каждое действие проверяет, что пользователь — сторона сделки.
 */
final class DealController extends Controller
{
    private EscrowService $escrow;

    /**
     * Создаёт контроллер и сервис безопасной сделки, через который выполняются все денежные операции.
     */
    public function __construct()
    {
        $this->escrow = new EscrowService();
    }

    /**
     * Список сделок текущего пользователя.
     *
     * @return void
     */
    public function index(): void
    {
        $this->view('deals/index', ['title' => 'Мои сделки', 'deals' => Deal::forUser((int) Auth::id())]);
    }

    /**
     * Страница сделки с хронологией, перепиской и доступными действиями.
     *
     * @param int $id Сделка.
     * @return void
     */
    public function show(int $id): void
    {
        $deal = $this->accessibleDeal($id);
        $this->view('deals/show', [
            'title'      => 'Сделка №' . $id,
            'deal'       => $deal,
            'messages'   => DealMessage::forDeal($id),
            'review'     => Review::findByDeal($id),
            'isCustomer' => (int) $deal['customer_id'] === Auth::id(),
            'isFreelancer' => (int) $deal['freelancer_id'] === Auth::id(),
        ]);
    }

    /**
     * Исполнитель сдаёт работу.
     *
     * @param int $id Сделка.
     * @return void
     */
    public function submit(int $id): void
    {
        $result = $this->requireText('result_text', 'Результат работы', 10, $id);
        $this->run($id, fn () => $this->escrow->submitWork($id, (int) Auth::id(), $result), 'Работа отправлена заказчику на проверку.');
    }

    /**
     * Заказчик принимает работу — деньги перечисляются исполнителю.
     *
     * @param int $id Сделка.
     * @return void
     */
    public function approve(int $id): void
    {
        $this->run($id, fn () => $this->escrow->approve($id, (int) Auth::id()), 'Работа принята, оплата перечислена исполнителю. Оставьте отзыв!');
    }

    /**
     * Заказчик отправляет работу на доработку.
     *
     * @param int $id Сделка.
     * @return void
     */
    public function revision(int $id): void
    {
        $comment = $this->requireText('comment', 'Комментарий', 10, $id);
        $this->run($id, fn () => $this->escrow->requestRevision($id, (int) Auth::id(), $comment), 'Работа возвращена на доработку.');
    }

    /**
     * Открытие спора (арбитража).
     *
     * @param int $id Сделка.
     * @return void
     */
    public function dispute(int $id): void
    {
        $reason = $this->requireText('reason', 'Причина спора', 20, $id);
        $this->run($id, fn () => $this->escrow->openDispute($id, (int) Auth::id(), $reason), 'Спор открыт. Администратор рассмотрит его в ближайшее время.');
    }

    /**
     * Отказ исполнителя от сделки (деньги возвращаются заказчику).
     *
     * @param int $id Сделка.
     * @return void
     */
    public function cancel(int $id): void
    {
        $this->run($id, fn () => $this->escrow->cancelByFreelancer($id, (int) Auth::id()), 'Вы отказались от сделки. Средства возвращены заказчику.');
    }

    /**
     * Сообщение в переписке по сделке.
     *
     * @param int $id Сделка.
     * @return void
     */
    public function message(int $id): void
    {
        $deal = $this->accessibleDeal($id);
        if (in_array($deal['status'], ['completed', 'refunded'], true)) {
            Session::flash('error', 'Сделка закрыта, переписка недоступна.');
            redirect('/deals/' . $id);
        }
        $body = $this->requireText('body', 'Сообщение', 1, $id);
        DealMessage::add($id, (int) Auth::id(), $body);
        redirect('/deals/' . $id);
    }

    /**
     * Отзыв заказчика об исполнителе по завершённой сделке.
     *
     * @param int $id Сделка.
     * @return void
     */
    public function review(int $id): void
    {
        $deal = $this->accessibleDeal($id);
        if ((int) $deal['customer_id'] !== Auth::id() || $deal['status'] !== 'completed' || Review::findByDeal($id) !== null) {
            Session::flash('error', 'Отзыв можно оставить один раз и только по завершённой сделке.');
            redirect('/deals/' . $id);
        }
        $v = (new Validator($_POST))
            ->field('rating', 'Оценка', ['required', 'in:1,2,3,4,5'])
            ->field('comment', 'Отзыв', ['required', 'min:10', 'max:1000']);
        if ($v->fails()) {
            $this->backWithErrors('/deals/' . $id, $v->errors());
        }
        $data = $v->validated();
        Review::create($id, (int) Auth::id(), (int) $deal['freelancer_id'], (int) $data['rating'], $data['comment']);
        Session::flash('success', 'Спасибо за отзыв!');
        redirect('/deals/' . $id);
    }

    /**
     * Выполняет действие сервиса и показывает результат пользователю.
     *
     * @param int      $id      Сделка.
     * @param callable $action  Действие.
     * @param string   $success Сообщение об успехе.
     * @return never
     */
    private function run(int $id, callable $action, string $success): never
    {
        try {
            $action();
            Session::flash('success', $success);
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
        }
        redirect('/deals/' . $id);
    }

    /**
     * Проверяет обязательное текстовое поле.
     *
     * @param string $field Имя поля.
     * @param string $label Название.
     * @param int    $min   Минимальная длина.
     * @param int    $dealId Сделка (для возврата на страницу).
     * @return string Значение поля.
     */
    private function requireText(string $field, string $label, int $min, int $dealId): string
    {
        $v = (new Validator($_POST))->field($field, $label, ['required', "min:$min", 'max:3000']);
        if ($v->fails()) {
            $this->backWithErrors('/deals/' . $dealId, $v->errors());
        }
        return $v->validated()[$field];
    }

    /**
     * Загружает сделку, доступную текущему пользователю (участнику или администратору).
     *
     * @param int $id Сделка.
     * @return array<string, mixed>
     * @throws HttpException 403/404.
     */
    private function accessibleDeal(int $id): array
    {
        $deal = $this->findOr404(Deal::find($id), 'Сделка не найдена.');
        $uid = Auth::id();
        if ($uid !== (int) $deal['customer_id'] && $uid !== (int) $deal['freelancer_id'] && !Auth::isAdmin()) {
            throw new HttpException(403, 'Сделка доступна только её участникам.');
        }
        return $deal;
    }
}
