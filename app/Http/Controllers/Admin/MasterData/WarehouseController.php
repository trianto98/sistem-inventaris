<?php

namespace App\Http\Controllers\Admin\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\SaveWarehouseRequest;
use App\Models\Warehouse;
use App\Services\MasterData\WarehouseService;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', 'string', 'in:all,active,inactive']]);
        $search = $filters['search'] ?? '';
        $status = $filters['status'] ?? 'all';
        $records = Warehouse::query()->withCount('stocks')
            ->when($status !== 'all', fn ($q) => $q->where('is_active', $status === 'active'))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('code', 'ilike', '%'.$search.'%')->orWhere('name', 'ilike', '%'.$search.'%')->orWhere('location', 'ilike', '%'.$search.'%')))
            ->orderBy('code')->paginate(10)->withQueryString();

        return view('admin.master-data.warehouses.index', compact('records', 'search', 'status'));
    }

    public function create()
    {
        return $this->form(new Warehouse(['is_active' => true]));
    }

    public function edit(Warehouse $warehouse)
    {
        return $this->form($warehouse);
    }

    private function form(Warehouse $record)
    {

        return view('admin.master-data.warehouses.form', compact('record'));
    }

    public function store(SaveWarehouseRequest $request, WarehouseService $service)
    {
        $record = $service->save($request->user(), $request->validated(), null, $request->ip(), $request->userAgent());

        return redirect()->route('admin.master-data.warehouses.show', $record)->with('success', 'Gudang berhasil ditambahkan.');
    }

    public function update(SaveWarehouseRequest $request, Warehouse $warehouse, WarehouseService $service)
    {
        $record = $service->save($request->user(), $request->validated(), $warehouse, $request->ip(), $request->userAgent());

        return redirect()->route('admin.master-data.warehouses.show', $record)->with('success', 'Gudang berhasil diperbarui.');
    }

    public function show(Warehouse $warehouse)
    {
        $record = $warehouse->loadCount('stocks');
        $stocks = $record->stocks()->with('item')->orderBy('id')->paginate(10);

        return view('admin.master-data.warehouses.show', compact('record', 'stocks'));
    }

    public function destroy(Request $request, Warehouse $warehouse, WarehouseService $service)
    {
        $service->delete($request->user(), $warehouse, $request->ip(), $request->userAgent());

        return redirect()->route('admin.master-data.warehouses.index')->with('success', 'Gudang berhasil dihapus.');
    }
}
