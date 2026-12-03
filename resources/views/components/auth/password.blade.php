@props([
    'name' => 'password',
    'label' => 'Password',
    'placeholder' => 'Masukkan password',
    'autocomplete' => 'current-password',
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

        <span class="text-red-500" aria-hidden="true">
            *
        </span>
    </label>

    <div class="relative">
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="password"
            placeholder="{{ $placeholder }}"
            autocomplete="{{ $autocomplete }}"
            required
            aria-invalid="{{ $hasError ? 'true' : 'false' }}"

            @if ($hasError)
                aria-describedby="{{ $name }}-error"
            @endif

            @class([
                'block w-full rounded-lg border bg-white',
                'px-4 py-3 pr-24 text-sm text-slate-900',
                'placeholder:text-slate-400 outline-none',
                'transition focus:ring-4',
                'border-slate-300 focus:border-brand-blue focus:ring-blue-100'
                    => ! $hasError,
                'border-red-400 focus:border-red-500 focus:ring-red-100'
                    => $hasError,
            ])
        >

        <button
            type="button"
            data-password-toggle
            data-password-target="{{ $name }}"
            aria-controls="{{ $name }}"
            aria-pressed="false"
            aria-label="Tampilkan password"
            class="absolute inset-y-0 right-0 flex items-center
                   px-3 text-xs font-medium text-slate-500
                   hover:text-brand-blue focus-visible:outline
                   focus-visible:outline-brand-blue"
        >
            <span data-password-label>Lihat</span>
        </button>
    </div>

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
