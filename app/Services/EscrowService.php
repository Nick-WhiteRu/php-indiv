<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Deal;
use App\Models\DealMessage;
use App\Models\Proposal;
use App\Models\Task;
use App\Models\Transaction;
use DomainException;

/**
 * Бизнес-логика «безопасной сделки» (эскроу).
 *
 * Принцип: при выборе исполнителя деньги заказчика списываются с его баланса
 * и «замораживаются» в сделке. Исполнитель получает их только после приёмки работы
 * заказчиком или решения администратора в арбитраже; в противном случае деньги
 * возвращаются заказчику. Все денежные операции выполняются в транзакции БД.
 *
 * Ошибки бизнес-правил выбрасываются как DomainException с понятным пользователю текстом.
 */
final class EscrowService
{
    /** Максимальная сумма одного пополнения/вывода, коп. */
    public const MAX_OPERATION = 100_000_000;

    /**
     * Пополнение баланса (учебная имитация платёжного шлюза).
     *
     * @param int $userId Пользователь.
     * @param int $amount Сумма в копейках.
     * @return void
     * @throws DomainException Неверная сумма.
     */
    public function deposit(int $userId, int $amount): void
    {
        $this->assertAmount($amount);
        Database::transaction(fn () => $this->changeBalance($userId, $amount, 'deposit', 'Пополнение баланса'));
    }

    /**
     * Вывод средств с баланса.
     *
     * @param int $userId Пользователь.
     * @param int $amount Сумма в копейках.
     * @return void
     * @throws DomainException Неверная сумма или недостаточно средств.
     */
    public function withdraw(int $userId, int $amount): void
    {
        $this->assertAmount($amount);
        Database::transaction(fn () => $this->changeBalance($userId, -$amount, 'withdrawal', 'Вывод средств на банковскую карту'));
    }

    /**
     * Заказчик выбирает исполнителя: создаётся сделка, сумма резервируется.
     *
     * @param int $proposalId Отклик.
     * @param int $customerId Заказчик (должен быть автором задачи).
     * @return int Идентификатор созданной сделки.
     * @throws DomainException Нарушены условия (чужая задача, задача закрыта, недостаточно средств).
     */
    public function acceptProposal(int $proposalId, int $customerId): int
    {
        return Database::transaction(function () use ($proposalId, $customerId): int {
            $proposal = Proposal::find($proposalId);
            if ($proposal === null || $proposal['status'] !== 'pending') {
                throw new DomainException('Отклик не найден или уже обработан.');
            }
            $task = Task::find((int) $proposal['task_id']);
            if ($task === null || (int) $task['customer_id'] !== $customerId) {
                throw new DomainException('Можно выбирать исполнителя только для своих задач.');
            }

            // Условие status = 'open' в UPDATE гарантирует, что задачу нельзя «захватить» дважды.
            $locked = Database::execute(
                "UPDATE tasks SET status = 'in_progress', updated_at = ? WHERE id = ? AND status = 'open'",
                [now(), (int) $task['id']]
            );
            if ($locked !== 1) {
                throw new DomainException('Задача уже не принимает отклики.');
            }

            $amount = (int) $proposal['price'];
            $fee = intdiv($amount * (int) config('app.fee_percent', 5) + 50, 100);
            $dealId = Database::insert('deals', [
                'task_id'       => (int) $task['id'],
                'proposal_id'   => $proposalId,
                'customer_id'   => $customerId,
                'freelancer_id' => (int) $proposal['freelancer_id'],
                'amount'        => $amount,
                'fee'           => $fee,
                'status'        => 'in_progress',
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);

            $this->changeBalance($customerId, -$amount, 'escrow_hold', "Резерв средств по сделке №$dealId", $dealId);

            Proposal::setStatus($proposalId, 'accepted');
            Database::execute(
                "UPDATE proposals SET status = 'rejected' WHERE task_id = ? AND id <> ? AND status = 'pending'",
                [(int) $task['id'], $proposalId]
            );
            DealMessage::add($dealId, null, sprintf('Сделка открыта. Сумма %s зарезервирована на счёте площадки.', money($amount)));
            return $dealId;
        });
    }

    /**
     * Исполнитель сдаёт работу на проверку.
     *
     * @param int    $dealId       Сделка.
     * @param int    $freelancerId Исполнитель.
     * @param string $result       Описание результата / ссылка на файлы.
     * @return void
     * @throws DomainException
     */
    public function submitWork(int $dealId, int $freelancerId, string $result): void
    {
        $deal = $this->dealFor($dealId, $freelancerId, 'freelancer');
        if (!Deal::transition($dealId, ['in_progress'], 'submitted', ['result_text' => $result])) {
            throw new DomainException('Сдать работу можно только по сделке в статусе «В работе».');
        }
        DealMessage::add((int) $deal['id'], null, 'Исполнитель сдал работу на проверку.');
    }

    /**
     * Заказчик принимает работу: деньги (за вычетом комиссии) переводятся исполнителю.
     *
     * @param int $dealId     Сделка.
     * @param int $customerId Заказчик.
     * @return void
     * @throws DomainException
     */
    public function approve(int $dealId, int $customerId): void
    {
        $deal = $this->dealFor($dealId, $customerId, 'customer');
        Database::transaction(function () use ($deal): void {
            if (!Deal::transition((int) $deal['id'], ['submitted'], 'completed', ['closed_at' => now()])) {
                throw new DomainException('Принять можно только работу, сданную на проверку.');
            }
            $this->payout($deal, 'Работа принята заказчиком.');
        });
    }

    /**
     * Заказчик возвращает работу на доработку.
     *
     * @param int    $dealId     Сделка.
     * @param int    $customerId Заказчик.
     * @param string $comment    Что нужно исправить.
     * @return void
     * @throws DomainException
     */
    public function requestRevision(int $dealId, int $customerId, string $comment): void
    {
        $deal = $this->dealFor($dealId, $customerId, 'customer');
        if (!Deal::transition($dealId, ['submitted'], 'in_progress')) {
            throw new DomainException('Отправить на доработку можно только сданную работу.');
        }
        DealMessage::add((int) $deal['id'], $customerId, 'Работа возвращена на доработку: ' . $comment);
    }

    /**
     * Любая сторона открывает спор — средства остаются замороженными до решения администратора.
     *
     * @param int    $dealId Сделка.
     * @param int    $userId Участник сделки.
     * @param string $reason Причина спора.
     * @return void
     * @throws DomainException
     */
    public function openDispute(int $dealId, int $userId, string $reason): void
    {
        $deal = $this->dealFor($dealId, $userId, 'any');
        if (!Deal::transition($dealId, ['in_progress', 'submitted'], 'disputed', ['dispute_reason' => $reason])) {
            throw new DomainException('Открыть спор можно только по активной сделке.');
        }
        DealMessage::add((int) $deal['id'], null, 'Открыт арбитраж. Причина: ' . $reason);
    }

    /**
     * Исполнитель отказывается от сделки до сдачи работы — деньги возвращаются заказчику,
     * задача снова становится открытой для откликов.
     *
     * @param int $dealId       Сделка.
     * @param int $freelancerId Исполнитель.
     * @return void
     * @throws DomainException
     */
    public function cancelByFreelancer(int $dealId, int $freelancerId): void
    {
        $deal = $this->dealFor($dealId, $freelancerId, 'freelancer');
        Database::transaction(function () use ($deal): void {
            if (!Deal::transition((int) $deal['id'], ['in_progress'], 'refunded', ['closed_at' => now()])) {
                throw new DomainException('Отказаться можно только от сделки в статусе «В работе».');
            }
            $this->refund($deal, 'Исполнитель отказался от выполнения.');
            Task::update((int) $deal['task_id'], ['status' => 'open']);
            Proposal::setStatus((int) $deal['proposal_id'], 'withdrawn');
        });
    }

    /**
     * Администратор разрешает спор: выплата исполнителю или возврат заказчику.
     *
     * @param int    $dealId   Сделка в статусе «Арбитраж».
     * @param string $decision release | refund.
     * @param string $comment  Обоснование решения.
     * @return void
     * @throws DomainException
     */
    public function resolveDispute(int $dealId, string $decision, string $comment): void
    {
        $deal = Deal::find($dealId) ?? throw new DomainException('Сделка не найдена.');
        if (!in_array($decision, ['release', 'refund'], true)) {
            throw new DomainException('Неизвестное решение.');
        }
        Database::transaction(function () use ($deal, $decision, $comment): void {
            $to = $decision === 'release' ? 'completed' : 'refunded';
            if (!Deal::transition((int) $deal['id'], ['disputed'], $to, ['admin_comment' => $comment, 'closed_at' => now()])) {
                throw new DomainException('Сделка не находится в арбитраже.');
            }
            if ($decision === 'release') {
                $this->payout($deal, 'Арбитраж: решение в пользу исполнителя. ' . $comment);
            } else {
                $this->refund($deal, 'Арбитраж: решение в пользу заказчика. ' . $comment);
                Task::update((int) $deal['task_id'], ['status' => 'cancelled']);
            }
        });
    }

    /**
     * Выплата исполнителю за вычетом комиссии площадки и закрытие задачи.
     *
     * @param array<string, mixed> $deal Сделка.
     * @param string               $note Текст для хронологии.
     * @return void
     */
    private function payout(array $deal, string $note): void
    {
        $net = (int) $deal['amount'] - (int) $deal['fee'];
        $this->changeBalance(
            (int) $deal['freelancer_id'],
            $net,
            'escrow_release',
            sprintf('Оплата по сделке №%d (комиссия площадки %s)', $deal['id'], money((int) $deal['fee'])),
            (int) $deal['id']
        );
        Task::update((int) $deal['task_id'], ['status' => 'completed']);
        DealMessage::add((int) $deal['id'], null, $note . ' Исполнителю перечислено ' . money($net) . '.');
    }

    /**
     * Возврат зарезервированной суммы заказчику.
     *
     * @param array<string, mixed> $deal Сделка.
     * @param string               $note Текст для хронологии.
     * @return void
     */
    private function refund(array $deal, string $note): void
    {
        $this->changeBalance((int) $deal['customer_id'], (int) $deal['amount'], 'refund', "Возврат средств по сделке №{$deal['id']}", (int) $deal['id']);
        DealMessage::add((int) $deal['id'], null, $note . ' Заказчику возвращено ' . money((int) $deal['amount']) . '.');
    }

    /**
     * Изменяет баланс и пишет запись в журнал операций.
     * Проверка «balance + delta >= 0» выполняется самим UPDATE, поэтому баланс
     * не уйдёт в минус даже при одновременных запросах.
     *
     * @param int      $userId      Пользователь.
     * @param int      $delta       Изменение в копейках (+/−).
     * @param string   $type        Тип операции.
     * @param string   $description Описание.
     * @param int|null $dealId      Связанная сделка.
     * @return void
     * @throws DomainException Недостаточно средств.
     */
    private function changeBalance(int $userId, int $delta, string $type, string $description, ?int $dealId = null): void
    {
        $updated = Database::execute(
            'UPDATE users SET balance = balance + ? WHERE id = ? AND balance + ? >= 0',
            [$delta, $userId, $delta]
        );
        if ($updated !== 1) {
            throw new DomainException('Недостаточно средств на балансе. Пополните кошелёк и повторите попытку.');
        }
        $balance = (int) Database::value('SELECT balance FROM users WHERE id = ?', [$userId]);
        Transaction::create($userId, $type, $delta, $balance, $description, $dealId);
    }

    /**
     * Загружает сделку и проверяет, что пользователь — нужная сторона сделки.
     *
     * @param int    $dealId Сделка.
     * @param int    $userId Пользователь.
     * @param string $side   customer | freelancer | any.
     * @return array<string, mixed>
     * @throws DomainException
     */
    private function dealFor(int $dealId, int $userId, string $side): array
    {
        $deal = Deal::find($dealId) ?? throw new DomainException('Сделка не найдена.');
        $isCustomer = (int) $deal['customer_id'] === $userId;
        $isFreelancer = (int) $deal['freelancer_id'] === $userId;
        $allowed = match ($side) {
            'customer' => $isCustomer,
            'freelancer' => $isFreelancer,
            default => $isCustomer || $isFreelancer,
        };
        if (!$allowed) {
            throw new DomainException('Действие недоступно: вы не являетесь нужной стороной сделки.');
        }
        return $deal;
    }

    /**
     * @param int $amount Сумма в копейках.
     * @return void
     * @throws DomainException Сумма вне допустимого диапазона.
     */
    private function assertAmount(int $amount): void
    {
        if ($amount < 100 || $amount > self::MAX_OPERATION) {
            throw new DomainException('Сумма операции должна быть от 1 до 1 000 000 ₽.');
        }
    }
}
