@props([
    'name',
    'label',
    'type' => 'text',
    'placeholder' => '',
    'value' => '',
    'required' => false,
])

@php
    $fieldError = session('errors')?->getBag('default')->first($name);
    $hasError = filled($fieldError);
@endphp

<div class="space-y-2">
    <label
        for="{{ $name }}"
        class="block text-sm font-semibold text-slate-700"
    >
        {{ $label }}

        @if ($required)
            <span class="text-red-500" aria-hidden="true">
                *
            </span>
        @endif
    </label>

    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name, $value) }}"
        placeholder="{{ $placeholder }}"
        @required($required)
        aria-invalid="{{ $hasError ? 'true' : 'false' }}"

        @if ($hasError)
            aria-describedby="{{ $name }}-error"
        @endif

        {{ $attributes->class([
            'block w-full rounded-lg border px-4 py-3 text-sm',
            'bg-white text-slate-900 placeholder:text-slate-400',
            'outline-none transition focus:ring-4',
            'border-slate-300 focus:border-brand-blue focus:ring-blue-100'
                => ! $hasError,
            'border-red-400 focus:border-red-500 focus:ring-red-100'
                => $hasError,
        ]) }}
    >

    @if ($hasError)
        <p
            id="{{ $name }}-error"
            class="text-sm text-red-600"
            role="alert"
        >
            {{ $fieldError }}
        </p>
    @endif
</div>
