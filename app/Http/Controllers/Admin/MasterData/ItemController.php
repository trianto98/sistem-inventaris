<?php

namespace App\Http\Controllers\Admin\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\SaveItemRequest;
use App\Models\Category;
use App\Models\Item;
use App\Services\MasterData\ItemService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ItemController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', 'string', 'in:all,active,inactive']]);
        $search = $filters['search'] ?? '';
        $status = $filters['status'] ?? 'all';
        $records = Item::query()->withCount('stocks')->with('category')
            ->when($status !== 'all', fn ($q) => $q->where('is_active', $status === 'active'))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('code', 'ilike', '%'.$search.'%')->orWhere('name', 'ilike', '%'.$search.'%')->orWhere('brand', 'ilike', '%'.$search.'%')))
            ->orderBy('code')->paginate(10)->withQueryString();

        return view('admin.master-data.items.index', compact('records', 'search', 'status'));
    }

    public function create()
    {
        return $this->form(new Item(['is_active' => true, 'unit' => 'unit']));
    }

    public function edit(Item $item)
    {
        return $this->form($item);
    }

    private function form(Item $record)
    {
        $categories = Category::query()->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $record->category_id))->orderBy('name')->pluck('name', 'id')->all();

        return view('admin.master-data.items.form', compact('record', 'categories'));
    }

    public function store(SaveItemRequest $request, ItemService $service)
    {
        $record = $service->save($request->user(), $request->validated(), null, $request->ip(), $request->userAgent());

        return redirect()->route('admin.master-data.items.show', $record)->with('success', 'Barang berhasil ditambahkan.');
    }

    public function update(SaveItemRequest $request, Item $item, ItemService $service)
    {
        $record = $service->save($request->user(), $request->validated(), $item, $request->ip(), $request->userAgent());

        return redirect()->route('admin.master-data.items.show', $record)->with('success', 'Barang berhasil diperbarui.');
    }

    public function show(Item $item)
    {
        $record = $item->loadCount('stocks')->load('category');
        $stocks = $record->stocks()->with('warehouse')->orderBy('id')->paginate(10);

        return view('admin.master-data.items.show', compact('record', 'stocks'));
    }

    public function destroy(Request $request, Item $item, ItemService $service)
    {
        $service->delete($request->user(), $item, $request->ip(), $request->userAgent());

        return redirect()->route('admin.master-data.items.index')->with('success', 'Barang berhasil dihapus.');
    }

    public function photo(Item $item)
    {
        abort_unless($item->image && preg_match('~^inventory-items/[A-Za-z0-9]+\.(jpg|jpeg|png|webp)$~iD', $item->image), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($item->image), 404);

        return $disk->response($item->image, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }
}
