<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Deal;
use App\Models\Transaction;
use App\Services\EscrowService;
use DomainException;

/**
 * Сделки, арбитраж споров и журнал финансовых операций.
 */
final class DealController extends Controller
{
    /**
     * Список сделок с фильтром по статусу.
     *
     * @return void
     */
    public function index(): void
    {
        $status = $this->query('status');
        $this->view('admin/deals/index', [
            'title'  => 'Сделки и арбитраж',
            'deals'  => Deal::adminList(in_array($status, ['in_progress', 'submitted', 'disputed', 'completed', 'refunded'], true) ? $status : ''),
            'status' => $status,
        ]);
    }

    /**
     * Решение спора: выплата исполнителю или возврат заказчику.
     *
     * @param int $id Сделка.
     * @return void
     */
    public function resolve(int $id): void
    {
        $v = (new Validator($_POST))
            ->field('decision', 'Решение', ['required', 'in:release,refund'])
            ->field('admin_comment', 'Обоснование', ['required', 'min:10', 'max:1000']);
        if ($v->fails()) {
            $this->backWithErrors('/deals/' . $id, $v->errors());
        }
        try {
            (new EscrowService())->resolveDispute($id, $v->validated()['decision'], $v->validated()['admin_comment']);
            Session::flash('success', 'Спор разрешён, средства распределены.');
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
        }
        redirect('/deals/' . $id);
    }

    /**
     * Журнал всех финансовых операций площадки.
     *
     * @return void
     */
    public function transactions(): void
    {
        $type = $this->query('type');
        $types = ['deposit', 'withdrawal', 'escrow_hold', 'escrow_release', 'refund'];
        $this->view('admin/deals/transactions', [
            'title'        => 'Финансовые операции',
            'transactions' => Transaction::adminList(in_array($type, $types, true) ? $type : ''),
            'type'         => $type,
            'types'        => $types,
        ]);
    }
}
