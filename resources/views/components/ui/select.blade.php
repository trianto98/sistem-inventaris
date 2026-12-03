@props([
    'name',
    'label' => null,
    'id' => null,
    'options' => [],
    'value' => null,
    'placeholder' => 'Pilih salah satu',
    'required' => false,
    'disabled' => false,
    'help' => null,
    'errorBag' => 'default',
])

@php
    $fieldId = $id ?? $name;

    $selectedValue = old($name, $value);

    $fieldError = session('errors')
        ?->getBag($errorBag)
        ->first($name);

    $hasError = filled($fieldError);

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

    <select
        id="{{ $fieldId }}"
        name="{{ $name }}"

        @required($required)
        @disabled($disabled)

        @if ($hasError)
            aria-invalid="true"
        @endif

        @if ($describedBy !== '')
            aria-describedby="{{ $describedBy }}"
        @endif

        {{ $attributes->class([
            'block w-full rounded-lg border bg-white',
            'px-3 py-2.5 text-sm text-app-text',
            'focus:outline-2 focus:outline-brand-blue',
            'disabled:cursor-not-allowed disabled:bg-slate-100',
            'border-red-400' => $hasError,
            'border-app-border' => ! $hasError,
        ]) }}
    >

        @if ($placeholder !== null)

            <option
                value=""
                @selected($selectedValue === null || $selectedValue === '')
            >
                {{ $placeholder }}
            </option>

        @endif

        @foreach ($options as $optionValue => $optionLabel)

            <option
                value="{{ $optionValue }}"
                @selected(
                    is_scalar($selectedValue)
                    && (string) $selectedValue === (string) $optionValue
                )
            >
                {{ $optionLabel }}
            </option>

        @endforeach

    </select>

    @if ($help)
        <p
            id="{{ $fieldId }}-help"
            class="text-xs text-app-muted"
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
