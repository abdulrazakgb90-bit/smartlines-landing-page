<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ReordersRecords;
use App\Http\Requests\Admin\ProductRequest;
use App\Http\Requests\Admin\ReorderRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends AdminController
{
    use ReordersRecords;

    public function index(): Response
    {
        return Inertia::render('admin/products/Index', [
            'items' => Product::ordered()->get(['id', 'slug', 'name', 'name_latin', 'external_url', 'is_visible'])->values(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/products/Form', ['product' => null]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        Product::create([...$request->validated(), 'sort_order' => $this->nextOrder(Product::class)]);
        $this->flash(__('admin.saved'));

        return to_route('admin.products.index');
    }

    public function edit(Product $product): Response
    {
        return Inertia::render('admin/products/Form', [
            'product' => [
                ...$product->only(['id', 'slug', 'name', 'name_latin', 'icon', 'glow', 'card_summary', 'list_summary', 'external_url', 'image_id', 'is_visible']),
                'image' => MediaController::summary($product->image),
            ],
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->validated());
        $this->flash(__('admin.saved'));

        return to_route('admin.products.index');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();
        $this->flash(__('admin.deleted'));

        return to_route('admin.products.index');
    }

    public function reorder(ReorderRequest $request): RedirectResponse
    {
        $this->applyOrder(Product::class, $request);

        return back();
    }
}
