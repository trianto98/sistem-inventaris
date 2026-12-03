@props(['status'])

@php
    $returnStatus = $status instanceof \App\Enums\ReturnStatus
        ? $status
        : (
            is_string($status)
                ? \App\Enums\ReturnStatus::tryFrom($status)
                : null
        );

    $tone = match ($returnStatus?->value) {
        'pending' => 'warning',
        'approved' => 'success',
        'rejected' => 'danger',
        default => 'neutral',
    };
@endphp

<x-ui.badge
    :label="$returnStatus?->label() ?? 'Tidak diketahui'"
    :tone="$tone"
    {{ $attributes }}
/>
