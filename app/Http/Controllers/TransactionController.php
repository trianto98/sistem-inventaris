<?php

namespace App\Http\Controllers;

use App\Models\ItemReturn;
use App\Models\Loan;
use App\Models\Stock;
use App\Services\Transactions\TransactionService;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $admin = $request->routeIs('admin.*');
        $loans = Loan::with('user')->when(! $admin, fn ($q) => $q->where('user_id', $request->user()->id))->latest('id')->paginate(15);
        $returns = ItemReturn::with('loan', 'user')->when(! $admin, fn ($q) => $q->where('user_id', $request->user()->id))->latest('id')->paginate(15, ['*'], 'returns_page');

        return view('transactions.index', compact('admin', 'loans', 'returns'));
    }

    public function create()
    {
        $stocks = Stock::with('item', 'warehouse')->where('quantity_available', '>', 0)->whereHas('item', fn ($q) => $q->active()->whereHas('category', fn ($q) => $q->active()))->whereHas('warehouse', fn ($q) => $q->active())->orderBy('id')->get();

        return view('transactions.create', compact('stocks'));
    }

    public function store(Request $request, TransactionService $service)
    {
        $data = $request->validate(['due_date' => 'required|date_format:Y-m-d|after_or_equal:today', 'purpose' => 'required|string|max:2000', 'notes' => 'nullable|string|max:2000', 'details' => 'required|array|min:1|max:50', 'details.*' => 'required|array:stock_id,quantity', 'details.*.stock_id' => 'required|integer|distinct|exists:stocks,id', 'details.*.quantity' => 'required|integer|min:1|max:2147483647']);
        $loan = $service->requestLoan($request->user(), $data);

        return redirect()->route('loans.show', $loan)->with('success', 'Pengajuan dikirim.');
    }

    public function show(Request $request, Loan $loan)
    {
        $admin = $request->routeIs('admin.*');
        abort_unless($admin || (int) $loan->user_id === (int) $request->user()->id, 403);
        $loan->load('user', 'details.stock.item', 'details.stock.warehouse', 'returns.details.loanDetail.stock.item');

        return view('transactions.show', compact('admin', 'loan'));
    }

    private function decision(Request $request): array
    {
        return $request->validate(['decision' => 'required|in:approved,rejected', 'notes' => 'nullable|required_if:decision,rejected|string|max:1000']);
    }

    public function decideLoan(Request $request, Loan $loan, TransactionService $service)
    {
        $data = $this->decision($request);
        $service->decideLoan($request->user(), $loan, $data['decision'], $data['notes'] ?? null);

        return back()->with('success', 'Keputusan disimpan.');
    }

    public function returnStore(Request $request, Loan $loan, TransactionService $service)
    {
        $data = $request->validate(['notes' => 'nullable|string|max:2000', 'details' => 'required|array|min:1|max:50', 'details.*' => 'required|array:loan_detail_id,quantity', 'details.*.loan_detail_id' => 'required|integer|distinct', 'details.*.quantity' => 'required|integer|min:0|max:2147483647']);
        $service->requestReturn($request->user(), $loan, $data);

        return back()->with('success', 'Pengembalian diajukan.');
    }

    public function decideReturn(Request $request, ItemReturn $itemReturn, TransactionService $service)
    {
        $data = $this->decision($request);
        $service->decideReturn($request->user(), $itemReturn, $data['decision'], $data['notes'] ?? null);

        return back()->with('success', 'Keputusan pengembalian disimpan.');
    }

    public function cancelLoan(Request $request, Loan $loan, TransactionService $service)
    {
        $service->cancel($request->user(), $loan);

        return back()->with('success', 'Peminjaman dibatalkan.');
    }

    public function cancelReturn(Request $request, ItemReturn $itemReturn, TransactionService $service)
    {
        $service->cancel($request->user(),$itemReturn);

        return back()->with('success','Pengembalian dibatalkan.');
    }
}
