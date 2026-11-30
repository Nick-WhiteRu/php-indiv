<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Category;

/**
 * Справочник категорий: полный CRUD.
 */
final class CategoryController extends Controller
{
    /**
     * Список категорий и форма добавления.
     *
     * @return void
     */
    public function index(): void
    {
        $this->view('admin/categories/index', ['title' => 'Категории', 'categories' => Category::withCounts()]);
    }

    /**
     * Добавление категории.
     *
     * @return void
     */
    public function store(): void
    {
        $v = $this->validator(null);
        if ($v->fails()) {
            $this->backWithErrors('/admin/categories', $v->errors());
        }
        Category::create($v->validated()['name'], $v->validated()['description']);
        Session::flash('success', 'Категория добавлена.');
        redirect('/admin/categories');
    }

    /**
     * Форма редактирования категории.
     *
     * @param int $id Категория.
     * @return void
     */
    public function edit(int $id): void
    {
        $category = $this->findOr404(Category::find($id), 'Категория не найдена.');
        $this->view('admin/categories/edit', ['title' => 'Редактирование категории', 'category' => $category]);
    }

    /**
     * Сохранение категории.
     *
     * @param int $id Категория.
     * @return void
     */
    public function update(int $id): void
    {
        $this->findOr404(Category::find($id), 'Категория не найдена.');
        $v = $this->validator($id);
        if ($v->fails()) {
            $this->backWithErrors("/admin/categories/$id/edit", $v->errors());
        }
        Category::update($id, $v->validated()['name'], $v->validated()['description']);
        Session::flash('success', 'Категория сохранена.');
        redirect('/admin/categories');
    }

    /**
     * Удаление категории без задач.
     *
     * @param int $id Категория.
     * @return void
     */
    public function delete(int $id): void
    {
        $this->findOr404(Category::find($id), 'Категория не найдена.');
        Category::delete($id)
            ? Session::flash('success', 'Категория удалена.')
            : Session::flash('error', 'В категории есть задачи — сначала перенесите или удалите их.');
        redirect('/admin/categories');
    }

    /**
     * @param int|null $id Редактируемая категория.
     * @return Validator
     */
    private function validator(?int $id): Validator
    {
        return (new Validator($_POST))
            ->field('name', 'Название', ['required', 'min:2', 'max:80', 'no_html', 'unique:categories,name' . ($id ? ",$id" : '')])
            ->field('description', 'Описание', ['max:255', 'no_html']);
    }
}
