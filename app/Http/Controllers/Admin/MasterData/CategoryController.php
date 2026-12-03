<?php

namespace App\Http\Controllers\Admin\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\SaveCategoryRequest;
use App\Models\Category;
use App\Services\MasterData\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:100',
            ],

            'status' => [
                'nullable',
                'in:all,active,inactive',
            ],
        ]);

        $search = trim($filters['search'] ?? '');

        $status = $filters['status'] ?? 'all';

        $statistics = [
            'total' => Category::count(),
            'active' => Category::active()->count(),
            'inactive' => Category::inactive()->count(),
        ];

        $query = Category::query()
            ->withCount('items');

        if ($status === 'active') {
            $query->active();
        } elseif ($status === 'inactive') {
            $query->inactive();
        }

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where(
                    'code',
                    'ilike',
                    '%'.$search.'%'
                )->orWhere(
                    'name',
                    'ilike',
                    '%'.$search.'%'
                )->orWhere(
                    'description',
                    'ilike',
                    '%'.$search.'%'
                );
            });
        }

        $categories = $query
            ->orderBy('code')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view(
            'admin.master-data.categories.index',
            compact(
                'categories',
                'statistics',
                'search',
                'status'
            )
        );
    }

    public function create(): View
    {
        return view(
            'admin.master-data.categories.create',
            [
                'category' => new Category([
                    'is_active' => true,
                ]),
            ]
        );
    }

    public function store(
        SaveCategoryRequest $request,
        CategoryService $service
    ): RedirectResponse {
        $category = $service->create(
            actor: $request->user(),
            data: $request->validated(),
            ipAddress: $request->ip(),
            userAgent: $request->userAgent()
        );

        return redirect()
            ->route(
                'admin.master-data.categories.show',
                $category
            )
            ->with(
                'success',
                'Kategori berhasil ditambahkan.'
            );
    }

    public function show(Category $category): View
    {
        $category->loadCount('items');

        $items = $category->items()
            ->orderBy('code')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view(
            'admin.master-data.categories.show',
            compact('category', 'items')
        );
    }

    public function edit(Category $category): View
    {
        return view(
            'admin.master-data.categories.edit',
            compact('category')
        );
    }

    public function update(
        SaveCategoryRequest $request,
        Category $category,
        CategoryService $service
    ): RedirectResponse {
        $category = $service->update(
            actor: $request->user(),
            category: $category,
            data: $request->validated(),
            ipAddress: $request->ip(),
            userAgent: $request->userAgent()
        );

        return redirect()
            ->route(
                'admin.master-data.categories.show',
                $category
            )
            ->with(
                'success',
                'Kategori berhasil diperbarui.'
            );
    }

    public function destroy(
        Request $request,
        Category $category,
        CategoryService $service
    ): RedirectResponse {
        $service->delete(
            actor: $request->user(),
            category: $category,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent()
        );

        return redirect()
            ->route('admin.master-data.categories.index')
            ->with(
                'success',
                'Kategori berhasil dihapus.'
            );
    }
}
