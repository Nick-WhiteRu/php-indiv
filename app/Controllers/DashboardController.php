<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Deal;
use App\Models\Proposal;
use App\Models\Task;

/**
 * Личный кабинет: содержимое зависит от роли пользователя.
 */
final class DashboardController extends Controller
{
    /**
     * Сводка по задачам, откликам и сделкам пользователя.
     *
     * @return void
     */
    public function index(): void
    {
        $user = Auth::user();
        $id = (int) $user['id'];
        $deals = Deal::forUser($id);

        $active = array_filter($deals, static fn ($d) => in_array($d['status'], ['in_progress', 'submitted', 'disputed'], true));
        $this->view('dashboard/index', [
            'title'     => 'Личный кабинет',
            'user'      => $user,
            'tasks'     => $user['role'] === 'customer' ? Task::byCustomer($id) : [],
            'proposals' => $user['role'] === 'freelancer' ? Proposal::byFreelancer($id) : [],
            'deals'     => $deals,
            'activeCount' => count($active),
            'inEscrow'  => array_sum(array_map(static fn ($d) => (int) $d['amount'], $active)),
        ]);
    }
}
