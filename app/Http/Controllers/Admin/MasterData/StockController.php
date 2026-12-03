<?php

namespace App\Http\Controllers\Admin\MasterData;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\MasterData\StockService;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['search' => 'nullable|string|max:100', 'status' => 'nullable|in:all,low,empty,available', 'warehouse_id' => 'nullable|integer|exists:warehouses,id']);
        $search = $data['search'] ?? '';
        $status = $data['status'] ?? 'all';
        $warehouseId = $data['warehouse_id'] ?? '';
        $stocks = Stock::with(['item.category', 'warehouse'])->when($search !== '', fn ($q) => $q->whereHas('item', fn ($q) => $q->where(fn ($q) => $q->where('name', 'ilike', '%'.$search.'%')->orWhere('code', 'ilike', '%'.$search.'%'))))->when($warehouseId !== '', fn ($q) => $q->where('warehouse_id', $warehouseId))->when($status === 'low', fn ($q) => $q->where('quantity_available', '>', 0)->whereColumn('quantity_available', '<=', 'minimum_stock'))->when($status === 'empty', fn ($q) => $q->where('quantity_available', 0))->when($status === 'available', fn ($q) => $q->where('quantity_available', '>', 0))->orderBy('id')->paginate(15)->withQueryString();
        $warehouses = Warehouse::orderBy('name')->pluck('name', 'id')->all();

        return view('admin.master-data.stocks.index', compact('stocks', 'search', 'status', 'warehouseId', 'warehouses'));
    }

    public function create()
    {
        $items = Item::active()->whereHas('category', fn ($q) => $q->active())->orderBy('name')->get()->mapWithKeys(fn ($i) => [$i->id => $i->code.' - '.$i->name.' ('.$i->unit.')'])->all();
        $warehouses = Warehouse::active()->orderBy('name')->pluck('name', 'id')->all();

        return view('admin.master-data.stocks.create', compact('items', 'warehouses'));
    }

    public function store(Request $request, StockService $service)
    {
        $data = $request->validate(['item_id' => 'required|integer|exists:items,id', 'warehouse_id' => 'required|integer|exists:warehouses,id', 'quantity' => 'required|integer|min:0|max:2147483647', 'minimum_stock' => 'required|integer|min:0|max:2147483647', 'notes' => 'required|string|max:1000']);
        $stock = $service->create($request->user(), $data, $request->ip(), $request->userAgent());

        return redirect()->route('admin.master-data.stocks.show', $stock)->with('success', 'Stok berhasil dibuat.');
    }

    public function show(Stock $stock)
    {
        $stock->load(['item.category', 'warehouse']);
        $movements = $stock->movements()->with(['actor', 'stock.item', 'stock.warehouse'])->orderByDesc('occurred_at')->orderByDesc('id')->paginate(10);

        return view('admin.master-data.stocks.show', compact('stock', 'movements'));
    }

    public function update(Request $request, Stock $stock, StockService $service)
    {
        $data = $request->validate(['minimum_stock' => 'required|integer|min:0|max:2147483647']);
        $service->minimum($request->user(), $stock, (int) $data['minimum_stock'], $request->ip(), $request->userAgent());

        return redirect()->route('admin.master-data.stocks.show', $stock)->with('success', 'Minimum stok diperbarui.');
    }

    public function mutate(Request $request, Stock $stock, StockService $service)
    {
        $data = $request->validate(['type' => 'required|in:stock_in,stock_out,adjustment', 'quantity' => 'required|integer|min:0|max:2147483647', 'notes' => 'required|string|max:1000']);
        $service->mutate($request->user(), $stock, $data['type'], (int) $data['quantity'], $data['notes'], $request->ip(), $request->userAgent());

        return redirect()->route('admin.master-data.stocks.show', $stock)->with('success', 'Mutasi stok berhasil.');
    }

    public function history(Request $request)
    {
        $data = $request->validate(['type' => 'nullable|in:opening,stock_in,stock_out,adjustment,loan,return', 'stock_id' => 'nullable|integer|exists:stocks,id']);
        $type = $data['type'] ?? '';
        $stockId = $data['stock_id'] ?? '';
        $movements = StockMovement::with(['stock.item', 'stock.warehouse', 'actor'])->when($type !== '', fn ($q) => $q->where('type', $type))->when($stockId !== '', fn ($q) => $q->where('stock_id', $stockId))->orderByDesc('occurred_at')->orderByDesc('id')->paginate(20)->withQueryString();

        return view('admin.master-data.stocks.history', compact('movements', 'type', 'stockId'));
    }
}
