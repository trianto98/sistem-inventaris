<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApprovalDecision;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AccountApprovalRequest;
use App\Models\User;
use App\Services\AccountApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => [
                'nullable',
                'string',
                'in:pending,active,rejected',
            ],
            'search' => [
                'nullable',
                'string',
                'max:100',
            ],
        ]);

        $status = $filters['status'] ?? 'pending';
        $search = trim($filters['search'] ?? '');

        $baseQuery = User::query()
            ->whereHas('role', function ($query) {
                $query->where('name', 'user');
            });

        $counts = [
            'pending' => (clone $baseQuery)
                ->where('status', 'pending')
                ->count(),

            'active' => (clone $baseQuery)
                ->where('status', 'active')
                ->count(),

            'rejected' => (clone $baseQuery)
                ->where('status', 'rejected')
                ->count(),
        ];

        $users = $baseQuery
            ->with('approver')
            ->where('status', $status)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'ilike', '%'.$search.'%')
                        ->orWhere('email', 'ilike', '%'.$search.'%')
                        ->orWhere('department', 'ilike', '%'.$search.'%');
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.account-approvals.index', [
            'users' => $users,
            'counts' => $counts,
            'status' => $status,
            'search' => $search,
        ]);
    }

    public function update(
        AccountApprovalRequest $request,
        User $user,
        AccountApprovalService $service,
    ): RedirectResponse {
        $data = $request->validated();

        $decision = ApprovalDecision::from(
            $data['decision']
        );

        $service->decide(
            actor: $request->user(),
            target: $user,
            decision: $decision,
            notes: $data['notes'] ?? null,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        $message = $decision === ApprovalDecision::Approved
            ? 'Registrasi pengguna berhasil disetujui.'
            : 'Registrasi pengguna berhasil ditolak.';

        return redirect()
            ->route('admin.account-approvals.index')
            ->with('success', $message);
    }
}
