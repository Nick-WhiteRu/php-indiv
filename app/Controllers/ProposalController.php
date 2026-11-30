<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Proposal;
use App\Models\Task;
use App\Services\EscrowService;
use DomainException;

/**
 * Отклики исполнителей: подача, отзыв и выбор исполнителя заказчиком.
 */
final class ProposalController extends Controller
{
    /**
     * Исполнитель откликается на открытую задачу.
     *
     * @param int $taskId Задача.
     * @return void
     */
    public function store(int $taskId): void
    {
        $task = $this->findOr404(Task::find($taskId), 'Задача не найдена.');
        if ($task['status'] !== 'open') {
            Session::flash('error', 'Задача уже не принимает отклики.');
            redirect('/tasks/' . $taskId);
        }

        $v = (new Validator($_POST))
            ->field('price', 'Цена', ['required', 'numeric', 'between:100,1000000'])
            ->field('days', 'Срок', ['required', 'int', 'between:1,365'])
            ->field('message', 'Сопроводительное письмо', ['required', 'min:20', 'max:2000']);
        if ($v->fails()) {
            $this->backWithErrors('/tasks/' . $taskId, $v->errors());
        }
        $data = $v->validated();
        $freelancerId = (int) Auth::id();

        $existing = Proposal::findByTaskAndFreelancer($taskId, $freelancerId);
        if ($existing !== null && $existing['status'] !== 'withdrawn') {
            Session::flash('error', 'Вы уже откликнулись на эту задачу.');
            redirect('/tasks/' . $taskId);
        }
        if ($existing !== null) {
            Proposal::resubmit((int) $existing['id'], to_cents($data['price']), (int) $data['days'], $data['message']);
        } else {
            Proposal::create($taskId, $freelancerId, to_cents($data['price']), (int) $data['days'], $data['message']);
        }
        Session::flash('success', 'Отклик отправлен заказчику.');
        redirect('/tasks/' . $taskId);
    }

    /**
     * Исполнитель отзывает свой отклик, пока он не принят.
     *
     * @param int $id Отклик.
     * @return void
     */
    public function withdraw(int $id): void
    {
        $proposal = $this->findOr404(Proposal::find($id), 'Отклик не найден.');
        if ((int) $proposal['freelancer_id'] !== Auth::id()) {
            throw new HttpException(403, 'Это не ваш отклик.');
        }
        if ($proposal['status'] !== 'pending') {
            Session::flash('error', 'Отозвать можно только отклик на рассмотрении.');
        } else {
            Proposal::setStatus($id, 'withdrawn');
            Session::flash('info', 'Отклик отозван.');
        }
        redirect('/tasks/' . $proposal['task_id']);
    }

    /**
     * Заказчик выбирает исполнителя — открывается безопасная сделка с резервированием средств.
     *
     * @param int $id Отклик.
     * @return void
     */
    public function accept(int $id): void
    {
        $proposal = $this->findOr404(Proposal::find($id), 'Отклик не найден.');
        try {
            $dealId = (new EscrowService())->acceptProposal($id, (int) Auth::id());
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
            redirect('/tasks/' . $proposal['task_id']);
        }
        Session::flash('success', 'Исполнитель выбран, средства зарезервированы. Сделка открыта.');
        redirect('/deals/' . $dealId);
    }
}
