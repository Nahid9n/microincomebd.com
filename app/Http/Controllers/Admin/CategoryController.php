<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Services\Admin\AdminAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private AdminAudit $audit) {}

    public function index(): View
    {
        return view('admin.categories', ['categories' => Category::withCount('jobs')->orderBy('sort')->paginate(20)]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $category = Category::create($data + ['slug' => Str::slug($data['name']) ?: Str::lower(Str::random(8))]);
        $this->audit->log('category.created', $category);

        return back()->with('status', 'Category added.');
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());
        $this->audit->log('category.updated', $category);

        return back()->with('status', 'Category saved.');
    }
}
