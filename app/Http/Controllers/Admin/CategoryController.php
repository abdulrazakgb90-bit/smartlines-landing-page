<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends AdminController
{
    public function index(): Response
    {
        return Inertia::render('admin/categories/Index', [
            'items' => Category::withCount('posts')->orderBy('name')->get()
                ->map(fn (Category $c) => ['id' => $c->id, 'name' => $c->name, 'slug' => $c->slug, 'posts_count' => $c->posts_count]),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        Category::create($request->validated());
        $this->flash(__('admin.saved'));

        return back();
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());
        $this->flash(__('admin.saved'));

        return back();
    }

    /** Its articles stay (the foreign key sets their category to none). */
    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();
        $this->flash(__('admin.deleted'));

        return back();
    }
}
