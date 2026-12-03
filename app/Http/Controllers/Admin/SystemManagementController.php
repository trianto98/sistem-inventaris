<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SystemManagementController extends Controller
{
    public function index()
    {
        return view('admin.system.index', ['admins' => User::whereHas('role', fn ($q) => $q->where('name', 'admin'))->orderBy('id')->paginate(15)]);
    }

    public function store(Request $request)
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }
        $data = $request->validate(['name' => 'required|string|max:255', 'email' => 'required|string|email|max:255|unique:users,email', 'password' => ['required', 'string', 'min:'.config('password-policy.min_length', 8), 'confirmed', function ($attribute, $value, $fail) {
            if (strlen($value) > 72 || str_contains($value, "\0")) {
                $fail('Password tidak valid atau melebihi 72 byte.');
            }
        }]]);
        try {
            DB::transaction(function () use ($request, $data) {
                $actor = User::lockForUpdate()->findOrFail($request->user()->id);
                abort_unless($actor->isActive() && $actor->isSuperadmin(), 403);
                $user = new User($data);
                $user->role_id = Role::where('name', 'admin')->firstOrFail()->id;
                $user->status = 'active';
                $user->approved_by = $actor->id;
                $user->approved_at = now();
                $user->save();
                $this->log($request, $actor, $user, 'admin_created', null);
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            if (User::where('email', $data['email'])->exists()) {
                throw ValidationException::withMessages(['email' => 'Email sudah digunakan.']);
            }
            throw $e;
        }

        return back()->with('success', 'Administrator berhasil dibuat.');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate(['status' => 'required|in:active,inactive']);
        DB::transaction(function () use ($request, $user, $data) {
            $locked = User::whereIn('id', [$request->user()->id, $user->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $actor = $locked->get($request->user()->id);
            $target = $locked->get($user->id);
            abort_unless($actor && $actor->isActive() && $actor->isSuperadmin() && $target && $target->isAdmin(), 403);
            $old = $target->status;
            if ($old === $data['status']) {
                return;
            }
            $target->status = $data['status'];
            $target->remember_token = Str::random(60);
            $target->save();
            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))->where('user_id', $target->id)->delete();
            }
            $this->log($request, $actor, $target, 'admin_status_updated', ['status' => $old]);
        }, 3);

        return back()->with('success', 'Status administrator diperbarui.');
    }

    private function log(Request $request, User $actor, User $target, string $action, ?array $old): void
    {
        ActivityLog::create(['actor_id' => $actor->id, 'module' => 'account_management', 'action' => $action, 'description' => 'Pengelolaan administrator', 'subject_type' => $target->getMorphClass(), 'subject_id' => $target->id, 'old_values' => $old, 'new_values' => ['status' => $target->status, 'role' => 'admin'], 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'occurred_at' => now()]);
    }

    public function logs(Request $request)
    {
        $data = $request->validate(['module' => 'nullable|string|max:50']);
        $query = ActivityLog::select('id', 'actor_id', 'module', 'action', 'description', 'occurred_at')->with('actor:id,name');
        if (! empty($data['module'])) {
            $query->where('module', $data['module']);
        }

        return view('admin.system.logs', ['logs' => $query->orderByDesc('occurred_at')->orderByDesc('id')->paginate(25)->withQueryString(), 'module' => $data['module'] ?? '']);
    }
}
