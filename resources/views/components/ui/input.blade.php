@props([
    'name',
    'label' => null,
    'id' => null,
    'type' => 'text',
    'value' => null,
    'required' => false,
    'disabled' => false,
    'readonly' => false,
    'help' => null,
    'errorBag' => 'default',
])

@php
    $fieldId = $id ?? str_replace(
        ['.', '[', ']'],
        ['-', '-', ''],
        $name
    );

    $fieldError = session('errors')
        ?->getBag($errorBag)
        ->first($name);

    $hasError = filled($fieldError);

    $isSensitive = in_array($type, [
        'password',
        'file',
        'hidden',
    ], true);

    $currentValue = in_array($type, ['password', 'file'], true)
        ? null
        : ($isSensitive ? $value : old($name, $value));

    $describedBy = trim(
        ($help ? $fieldId.'-help ' : '')
        .($hasError ? $fieldId.'-error' : '')
    );
@endphp

<div class="min-w-0 space-y-2">

    @if ($label)

        <label
            for="{{ $fieldId }}"
            class="block text-sm font-medium text-app-text"
        >
            {{ $label }}

            @if ($required)
                <span class="text-red-600" aria-hidden="true">*</span>
            @endif
        </label>

    @endif

    <input
        id="{{ $fieldId }}"
        name="{{ $name }}"
        type="{{ $type }}"

        @unless (in_array($type, ['password', 'file'], true))
            value="{{ is_scalar($currentValue) ? $currentValue : '' }}"
        @endunless

        @required($required)
        @disabled($disabled)
        @readonly($readonly)

        @if ($hasError)
            aria-invalid="true"
        @endif

        @if ($describedBy !== '')
            aria-describedby="{{ $describedBy }}"
        @endif

        {{ $attributes->class([
            'block w-full rounded-lg border px-3 py-2.5',
            'bg-white text-sm text-app-text',
            'placeholder:text-slate-400',
            'focus:outline-2 focus:outline-brand-blue',
            'disabled:cursor-not-allowed disabled:bg-slate-100',
            'read-only:bg-slate-50',
            'border-red-400' => $hasError,
            'border-app-border' => ! $hasError,
        ]) }}
    >

    @if ($help)
        <p
            id="{{ $fieldId }}-help"
            class="text-xs leading-relaxed text-app-muted"
        >
            {{ $help }}
        </p>
    @endif

    @if ($hasError)
        <p
            id="{{ $fieldId }}-error"
            class="text-xs text-red-700"
        >
            {{ $fieldError }}
        </p>
    @endif

</div>
