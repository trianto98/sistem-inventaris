@props(['status'])

@php
    $loanStatus = $status instanceof \App\Enums\LoanStatus
        ? $status
        : (
            is_string($status)
                ? \App\Enums\LoanStatus::tryFrom($status)
                : null
        );

    $tone = match ($loanStatus?->value) {
        'pending' => 'warning',
        'approved' => 'success',
        'partially_returned' => 'info',
        'returned' => 'teal',
        'rejected' => 'danger',
        default => 'neutral',
    };
@endphp

<x-ui.badge
    :label="$loanStatus?->label() ?? 'Tidak diketahui'"
    :tone="$tone"
    {{ $attributes }}
/>
