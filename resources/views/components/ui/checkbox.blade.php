@props([
    'name',
    'label',
    'id' => null,
    'checked' => false,
    'disabled' => false,
    'help' => null,
    'errorBag' => 'default',
])

@php
    $fieldId = $id ?? $name;

    $isChecked = in_array(
        old($name, $checked),
        [true, 1, '1', 'on', 'true'],
        true
    );

    $fieldError = session('errors')
        ?->getBag($errorBag)
        ->first($name);

    $hasError = filled($fieldError);

    $describedBy = trim(
        ($help ? $fieldId.'-help ' : '')
        .($hasError ? $fieldId.'-error' : '')
    );
@endphp

<div class="space-y-2">

    @unless ($disabled)
        <input
            type="hidden"
            name="{{ $name }}"
            value="0"
        >
    @endunless

    <div class="flex items-start gap-3">

        <input
            id="{{ $fieldId }}"
            type="checkbox"
            name="{{ $name }}"
            value="1"

            @checked($isChecked)
            @disabled($disabled)

            @if ($hasError)
                aria-invalid="true"
            @endif

            @if ($describedBy !== '')
                aria-describedby="{{ $describedBy }}"
            @endif

            {{ $attributes->class([
                'mt-0.5 size-4 shrink-0',
                'accent-brand-blue',
                'focus-visible:outline-2',
                'focus-visible:outline-offset-2',
                'focus-visible:outline-brand-blue',
                'disabled:cursor-not-allowed disabled:opacity-50',
            ]) }}
        >

        <div class="min-w-0">

            <label
                for="{{ $fieldId }}"
                class="text-sm font-medium text-app-text"
            >
                {{ $label }}
            </label>

            @if ($help)
                <p
                    id="{{ $fieldId }}-help"
                    class="mt-1 text-xs text-app-muted"
                >
                    {{ $help }}
                </p>
            @endif

        </div>

    </div>

    @if ($hasError)
        <p
            id="{{ $fieldId }}-error"
            class="text-xs text-red-700"
        >
            {{ $fieldError }}
        </p>
    @endif

</div>
