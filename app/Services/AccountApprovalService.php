<?php

namespace App\Services;

use App\Enums\ApprovalDecision;
use App\Models\ActivityLog;
use App\Models\Approval;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountApprovalService
{
    public function decide(
        User $actor,
        User $target,
        ApprovalDecision $decision,
        ?string $notes = null,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): User {
        return DB::transaction(function () use (
            $actor,
            $target,
            $decision,
            $notes,
            $ipAddress,
            $userAgent,
        ) {
            // Kunci kedua akun dalam urutan ID yang konsisten.
            $users = User::query()
                ->whereIn('id', [
                    $actor->id,
                    $target->id,
                ])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $administrator = $users->get($actor->id);
            $user = $users->get($target->id);

            abort_unless(
                $administrator
                    && $administrator->isActive()
                    && (
                        $administrator->isAdmin()
                        || $administrator->isSuperadmin()
                    ),
                403,
                'Kamu tidak memiliki izin untuk memproses registrasi.'
            );

            abort_if(
                $administrator->id === $target->id,
                403,
                'Kamu tidak dapat memproses akun sendiri.'
            );

            abort_unless(
                $user && $user->isUser(),
                403,
                'Hanya registrasi pengguna biasa yang dapat diproses.'
            );

            abort_if(
                $user->status !== 'pending',
                409,
                'Registrasi ini sudah diproses atau tidak berstatus pending.'
            );

            $notes = $notes === null
                ? null
                : trim($notes);

            if (
                $decision === ApprovalDecision::Rejected
                && blank($notes)
            ) {
                throw ValidationException::withMessages([
                    'notes' => 'Alasan penolakan wajib diisi.',
                ]);
            }

            $oldValues = [
                'status' => $user->status,
                'approved_by' => $user->approved_by,
                'approved_at' => $user->approved_at?->toDateTimeString(),
                'rejection_reason' => $user->rejection_reason,
            ];

            $decidedAt = now();

            if ($decision === ApprovalDecision::Approved) {
                $user->status = 'active';
                $user->approved_by = $administrator->id;
                $user->approved_at = $decidedAt;
                $user->rejection_reason = null;

                $event = 'account.approved';
                $title = 'Registrasi Disetujui';

                $message = 'Akun kamu telah disetujui. '
                    .'Sekarang kamu dapat mengakses sistem inventaris.';

                $action = 'account_approved';

                $description = 'Administrator menyetujui registrasi pengguna.';
            } else {
                $user->status = 'rejected';
                $user->approved_by = null;
                $user->approved_at = null;
                $user->rejection_reason = $notes;

                $event = 'account.rejected';
                $title = 'Registrasi Ditolak';

                $message = 'Registrasi akun kamu belum dapat disetujui. '
                    .'Silakan periksa halaman status akun.';

                $action = 'account_rejected';

                $description = 'Administrator menolak registrasi pengguna.';
            }

            $user->save();

            Approval::create([
                'account_user_id' => $user->id,
                'actor_id' => $administrator->id,
                'decision' => $decision,
                'notes' => $notes,
                'decided_at' => $decidedAt,
            ]);

            $user->notify(new SystemNotification(
                event: $event,
                title: $title,
                message: $message,
                subjectType: 'user',
                subjectId: $user->id,
            ));

            ActivityLog::create([
                'actor_id' => $administrator->id,
                'module' => 'account_management',
                'action' => $action,
                'description' => $description,

                'subject_type' => $user->getMorphClass(),
                'subject_id' => $user->id,

                'old_values' => $oldValues,

                'new_values' => [
                    'status' => $user->status,
                    'approved_by' => $user->approved_by,
                    'approved_at' => $user->approved_at?->toDateTimeString(),
                    'rejection_reason' => $user->rejection_reason,
                ],

                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'occurred_at' => $decidedAt,
            ]);

            return $user;
        }, 3);
    }
}
