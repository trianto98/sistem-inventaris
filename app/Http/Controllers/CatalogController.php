<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CatalogController extends Controller
{
    private function visible()
    {
        return Item::active()->whereHas('category', fn ($q) => $q->active());
    }

    public function index(Request $request)
    {
        $data = $request->validate(['search' => 'nullable|string|max:100', 'category_id' => 'nullable|integer|exists:categories,id']);
        $search = $data['search'] ?? '';
        $categoryId = $data['category_id'] ?? '';
        $items = $this->visible()->with('category')->withSum(['stocks as available_quantity' => fn ($q) => $q->whereHas('warehouse', fn ($q) => $q->active())], 'quantity_available')->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'ilike', '%'.$search.'%')->orWhere('code', 'ilike', '%'.$search.'%')->orWhere('brand', 'ilike', '%'.$search.'%')))->when($categoryId !== '', fn ($q) => $q->where('category_id', $categoryId))->orderBy('code')->paginate(12)->withQueryString();
        $categories = Category::active()->orderBy('name')->pluck('name', 'id')->all();

        return view('catalog.index', compact('items', 'search', 'categoryId', 'categories'));
    }

    public function show(Item $item)
    {
        $item = $this->visible()->with('category')->findOrFail($item->id);
        $stocks = $item->stocks()->whereHas('warehouse', fn ($q) => $q->active())->with('warehouse')->orderBy('id')->paginate(15);

        return view('catalog.show', compact('item', 'stocks'));
    }

    public function photo(Item $item)
    {
        $item = $this->visible()->findOrFail($item->id);
        abort_unless($item->image && preg_match('~^inventory-items/[A-Za-z0-9]+\.(jpg|jpeg|png|webp)$~iD', $item->image), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($item->image), 404);

        return $disk->response($item->image, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }
}
