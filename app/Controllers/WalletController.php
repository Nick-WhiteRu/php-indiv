<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Transaction;
use App\Services\EscrowService;
use DomainException;

/**
 * Кошелёк пользователя: баланс, история операций, пополнение и вывод средств.
 * Платёжный шлюз имитируется — реальные деньги не используются.
 */
final class WalletController extends Controller
{
    /**
     * Баланс и история операций.
     *
     * @return void
     */
    public function index(): void
    {
        $this->view('wallet/index', [
            'title'        => 'Кошелёк',
            'balance'      => (int) Auth::user()['balance'],
            'transactions' => Transaction::forUser((int) Auth::id()),
        ]);
    }

    /**
     * Пополнение баланса.
     *
     * @return void
     */
    public function deposit(): void
    {
        $this->operate('deposit', 'Баланс пополнен.');
    }

    /**
     * Вывод средств.
     *
     * @return void
     */
    public function withdraw(): void
    {
        $this->operate('withdraw', 'Заявка на вывод исполнена.');
    }

    /**
     * Общая обработка денежной операции.
     *
     * @param string $method  deposit | withdraw.
     * @param string $success Сообщение об успехе.
     * @return never
     */
    private function operate(string $method, string $success): never
    {
        $v = (new Validator($_POST))->field('amount', 'Сумма', ['required', 'numeric', 'between:1,1000000']);
        if ($v->fails()) {
            $this->backWithErrors('/wallet', $v->errors());
        }
        try {
            (new EscrowService())->$method((int) Auth::id(), to_cents($v->validated()['amount']));
            Session::flash('success', $success);
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
        }
        redirect('/wallet');
    }
}
