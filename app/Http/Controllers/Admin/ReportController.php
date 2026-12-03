<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    private function dataset(Request $request): array
    {
        $filters = $request->validate(['type' => 'nullable|in:stocks,loans,returns,movements', 'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from']);
        $type = $filters['type'] ?? 'stocks';
        [$query,$headers,$date] = match ($type) {
            'loans' => [DB::table('loans')->join('users', 'users.id', '=', 'loans.user_id')->select('loan_number', 'users.name', 'loan_date', 'due_date', 'loans.status'), ['Nomor', 'Peminjam', 'Tanggal', 'Jatuh tempo', 'Status'], 'loan_date'],
            'returns' => [DB::table('returns')->join('loans', 'loans.id', '=', 'returns.loan_id')->join('users', 'users.id', '=', 'returns.user_id')->select('return_number', 'loan_number', 'users.name', 'return_date', 'returns.status'), ['Nomor', 'Peminjaman', 'Peminjam', 'Tanggal', 'Status'], 'return_date'],
            'movements' => [DB::table('stock_movements')->join('stocks', 'stocks.id', '=', 'stock_movements.stock_id')->join('items', 'items.id', '=', 'stocks.item_id')->join('warehouses', 'warehouses.id', '=', 'stocks.warehouse_id')->select('occurred_at', 'items.code', 'warehouses.name', 'type', 'total_before', 'total_after', 'available_before', 'available_after'), ['Tanggal', 'Kode', 'Gudang', 'Jenis', 'Total awal', 'Total akhir', 'Tersedia awal', 'Tersedia akhir'], 'occurred_at'],
            default => [DB::table('stocks')->join('items', 'items.id', '=', 'stocks.item_id')->join('warehouses', 'warehouses.id', '=', 'stocks.warehouse_id')->select('items.code', 'items.name as item_name', 'warehouses.name as warehouse_name', 'items.unit', 'quantity_total', 'quantity_available', 'minimum_stock'), ['Kode', 'Barang', 'Gudang', 'Satuan', 'Total', 'Tersedia', 'Minimum'], null],
        };
        if ($date) {
            if (! empty($filters['from'])) {
                $query->whereDate($date, '>=', $filters['from']);
            }
            if (! empty($filters['to'])) {
                $query->whereDate($date, '<=', $filters['to']);
            }
        }
        $table = match ($type) {
            'loans' => 'loans','returns' => 'returns','movements' => 'stock_movements',default => 'stocks'
        };

        return [$query->orderBy($table.'.id'), $headers, $type, $filters];
    }

    public function index(Request $request)
    {
        [$query,$headers,$type,$filters] = $this->dataset($request);

        return view('admin.reports.index', ['rows' => $query->paginate(20)->withQueryString(), 'headers' => $headers, 'type' => $type, 'filters' => $filters]);
    }

    public function export(Request $request)
    {
        [$query,$headers,$type] = $this->dataset($request);

        return response()->streamDownload(function () use ($query, $headers) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, ',', '"', '');
            foreach ($query->cursor() as $row) {
                $cells = array_map(function ($value) {
                    $value = (string) $value;

                    return preg_match('/^[\s\x00-\x1f]*[=+@-]|^[\t\r\n]/u', $value) ? "'".$value : $value;
                }, array_values((array) $row));
                fputcsv($out,$cells,',','"','');
            }
            fclose($out);
        }, 'laporan-'.$type.'-'.today()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
