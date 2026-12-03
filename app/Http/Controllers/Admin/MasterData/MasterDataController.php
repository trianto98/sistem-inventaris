<?php

namespace App\Http\Controllers\Admin\MasterData;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Item;
use App\Models\Stock;
use App\Models\Warehouse;
use App\Services\MasterData\MasterDataAccess;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    public function index(
        Request $request,
        MasterDataAccess $access
    ): View {
        $access->authorize($request->user());

        $statistics = [
            'categories' => Category::count(),
            'warehouses' => Warehouse::count(),
            'items' => Item::count(),
            'stocks' => Stock::count(),
        ];

        return view('admin.master-data.index', [
            'statistics' => $statistics,
        ]);
    }
}
