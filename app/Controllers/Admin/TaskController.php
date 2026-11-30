<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Category;
use App\Models\Task;

/**
 * Модерация задач: просмотр, редактирование и удаление.
 */
final class TaskController extends Controller
{
    /**
     * Список всех задач с поиском и фильтром по статусу.
     *
     * @return void
     */
    public function index(): void
    {
        $search = mb_substr($this->query('q'), 0, 100);
        $status = $this->query('status');
        $this->view('admin/tasks/index', [
            'title'  => 'Модерация задач',
            'tasks'  => Task::adminList($search, $status),
            'search' => $search,
            'status' => $status,
        ]);
    }

    /**
     * Форма редактирования задачи администратором.
     *
     * @param int $id Задача.
     * @return void
     */
    public function edit(int $id): void
    {
        $task = $this->findOr404(Task::find($id), 'Задача не найдена.');
        $this->view('admin/tasks/form', ['title' => 'Редактирование задачи №' . $id, 'task' => $task, 'categories' => Category::all()]);
    }

    /**
     * Сохранение изменений (администратор может исправить текст, категорию, бюджет и статус).
     *
     * @param int $id Задача.
     * @return void
     */
    public function update(int $id): void
    {
        $task = $this->findOr404(Task::find($id), 'Задача не найдена.');
        // Статус задачи с активной или завершённой сделкой меняет только механизм сделки.
        $allowedStatuses = in_array($task['status'], ['open', 'cancelled'], true) ? 'open,cancelled' : $task['status'];
        $v = (new Validator($_POST))
            ->field('title', 'Название', ['required', 'min:10', 'max:120', 'no_html'])
            ->field('description', 'Описание', ['required', 'min:30', 'max:5000'])
            ->field('category_id', 'Категория', ['required', 'int', 'exists:categories,id'])
            ->field('budget', 'Бюджет', ['required', 'numeric', 'between:100,1000000'])
            ->field('status', 'Статус', ['required', 'in:' . $allowedStatuses]);
        if ($v->fails()) {
            $this->backWithErrors("/admin/tasks/$id/edit", $v->errors());
        }
        $data = $v->validated();
        Task::update($id, [
            'title'       => $data['title'],
            'description' => $data['description'],
            'category_id' => (int) $data['category_id'],
            'budget'      => to_cents($data['budget']),
            'status'      => $data['status'],
        ]);
        Session::flash('success', 'Задача обновлена.');
        redirect('/admin/tasks');
    }

    /**
     * Удаление задачи (только без сделок, отклики удаляются каскадно).
     *
     * @param int $id Задача.
     * @return void
     */
    public function delete(int $id): void
    {
        $this->findOr404(Task::find($id), 'Задача не найдена.');
        if (Task::delete($id)) {
            Session::flash('success', 'Задача удалена.');
        } else {
            Session::flash('error', 'По задаче есть сделка — удаление запрещено для сохранности финансовой истории. Измените статус на «Отменена».');
        }
        redirect('/admin/tasks');
    }
}
