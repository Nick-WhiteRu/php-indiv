<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Category;
use App\Models\Deal;
use App\Models\Proposal;
use App\Models\Task;

/**
 * Каталог и поиск задач, просмотр, создание, редактирование и отмена задачи.
 */
final class TaskController extends Controller
{
    /**
     * Каталог задач с формой поиска по нескольким критериям.
     *
     * @return void
     */
    public function index(): void
    {
        $filters = [
            'q'          => mb_substr($this->query('q'), 0, 100),
            'category'   => $this->query('category'),
            'type'       => $this->query('type'),
            'budget_min' => $this->query('budget_min'),
            'budget_max' => $this->query('budget_max'),
            'urgent'     => $this->query('urgent'),
            'status'     => $this->query('status') ?: 'open',
            'sort'       => $this->query('sort') ?: 'new',
        ];
        $result = Task::search($filters, max(1, (int) $this->query('page')), (int) config('app.per_page', 10));

        $this->view('tasks/index', [
            'title'      => 'Поиск задач',
            'filters'    => $filters,
            'result'     => $result,
            'categories' => Category::all(),
        ]);
    }

    /**
     * Карточка задачи. Отклики видят только автор задачи и администратор.
     *
     * @param int $id Идентификатор задачи.
     * @return void
     */
    public function show(int $id): void
    {
        $task = $this->findOr404(Task::find($id), 'Задача не найдена.');
        $user = Auth::user();
        $isOwner = $user !== null && (int) $task['customer_id'] === (int) $user['id'];

        $myProposal = null;
        if ($user !== null && $user['role'] === 'freelancer') {
            $myProposal = Proposal::findByTaskAndFreelancer($id, (int) $user['id']);
        }
        $deal = Deal::findByTask($id);
        $isParty = $deal !== null && $user !== null
            && in_array((int) $user['id'], [(int) $deal['customer_id'], (int) $deal['freelancer_id']], true);

        $this->view('tasks/show', [
            'title'      => $task['title'],
            'task'       => $task,
            'isOwner'    => $isOwner,
            'proposals'  => ($isOwner || Auth::isAdmin()) ? Proposal::forTask($id) : [],
            'myProposal' => $myProposal,
            'deal'       => ($isParty || Auth::isAdmin()) ? $deal : null,
            'balance'    => $user ? (int) $user['balance'] : 0,
        ]);
    }

    /**
     * Форма создания задачи.
     *
     * @return void
     */
    public function create(): void
    {
        $this->view('tasks/form', [
            'title'      => 'Новая задача',
            'task'       => null,
            'categories' => Category::all(),
        ]);
    }

    /**
     * Сохранение новой задачи после серверной проверки всех полей.
     *
     * @return void
     */
    public function store(): void
    {
        $v = $this->validateTask();
        if ($v->fails()) {
            $this->backWithErrors('/tasks/create', $v->errors());
        }
        $id = Task::create((int) Auth::id(), $v->validated() + ['is_urgent' => isset($_POST['is_urgent'])]);
        Session::flash('success', 'Задача опубликована. Исполнители уже могут откликаться.');
        redirect('/tasks/' . $id);
    }

    /**
     * Форма редактирования (только автор и только пока задача открыта).
     *
     * @param int $id Задача.
     * @return void
     */
    public function edit(int $id): void
    {
        $task = $this->ownOpenTask($id);
        $this->view('tasks/form', [
            'title'      => 'Редактирование задачи',
            'task'       => $task,
            'categories' => Category::all(),
        ]);
    }

    /**
     * Сохранение изменений задачи.
     *
     * @param int $id Задача.
     * @return void
     */
    public function update(int $id): void
    {
        $this->ownOpenTask($id);
        $v = $this->validateTask();
        if ($v->fails()) {
            $this->backWithErrors("/tasks/$id/edit", $v->errors());
        }
        $data = $v->validated();
        Task::update($id, [
            'title'       => $data['title'],
            'description' => $data['description'],
            'category_id' => (int) $data['category_id'],
            'task_type'   => $data['task_type'],
            'budget'      => to_cents($data['budget']),
            'deadline'    => $data['deadline'],
            'is_urgent'   => isset($_POST['is_urgent']) ? 1 : 0,
            'skills'      => $data['skills'] !== '' ? $data['skills'] : null,
        ]);
        Session::flash('success', 'Изменения сохранены.');
        redirect('/tasks/' . $id);
    }

    /**
     * Отмена открытой задачи автором; все ожидающие отклики отклоняются.
     *
     * @param int $id Задача.
     * @return void
     */
    public function cancel(int $id): void
    {
        $this->ownOpenTask($id);
        Task::update($id, ['status' => 'cancelled']);
        Database::execute("UPDATE proposals SET status = 'rejected' WHERE task_id = ? AND status = 'pending'", [$id]);
        Session::flash('info', 'Задача отменена.');
        redirect('/dashboard');
    }

    /**
     * Правила проверки формы задачи (дублируют клиентскую проверку на JavaScript —
     * клиентской проверке доверять нельзя, её легко обойти).
     *
     * @return Validator
     */
    private function validateTask(): Validator
    {
        return (new Validator($_POST))
            ->field('title', 'Название', ['required', 'min:10', 'max:120', 'no_html'])
            ->field('description', 'Описание', ['required', 'min:30', 'max:5000'])
            ->field('category_id', 'Категория', ['required', 'int', 'exists:categories,id'])
            ->field('task_type', 'Тип задачи', ['required', 'in:micro,project'])
            ->field('budget', 'Бюджет', ['required', 'numeric', 'between:100,1000000'])
            ->field('deadline', 'Срок', ['required', 'date', 'after_or_today'])
            ->field('skills', 'Навыки', ['max:255', 'regex:/^[\p{L}\d\s,.+#\-]*$/u']);
    }

    /**
     * Загружает задачу и проверяет, что её можно изменять текущему пользователю.
     *
     * @param int $id Задача.
     * @return array<string, mixed>
     * @throws HttpException 403/404.
     */
    private function ownOpenTask(int $id): array
    {
        $task = $this->findOr404(Task::find($id), 'Задача не найдена.');
        if ((int) $task['customer_id'] !== Auth::id()) {
            throw new HttpException(403, 'Изменять задачу может только её автор.');
        }
        if ($task['status'] !== 'open') {
            Session::flash('error', 'Изменить или отменить можно только открытую задачу.');
            redirect('/tasks/' . $id);
        }
        return $task;
    }
}
