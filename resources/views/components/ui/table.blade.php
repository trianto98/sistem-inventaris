@props([
    'caption' => null,
    'minWidth' => 'md',
])

@php
    $widthClass = match ($minWidth) {
        'sm' => 'min-w-[480px]',
        'lg' => 'min-w-[800px]',
        'xl' => 'min-w-[1000px]',
        default => 'min-w-[640px]',
    };
@endphp

<div
    class="min-w-0 overflow-x-auto
           rounded-lg border border-app-border
           focus-visible:outline-2
           focus-visible:outline-brand-blue"
    role="region"
    aria-label="{{ $caption ?? 'Tabel data' }}"
    tabindex="0"
>

    <table
        {{ $attributes->class([
            'w-full border-collapse text-left text-sm',
            $widthClass,
        ]) }}
    >

        @if ($caption)

            <caption class="sr-only">
                {{ $caption }}
            </caption>

        @endif

        @isset($head)

            <thead class="border-b border-app-border
                          bg-slate-50 text-xs font-medium
                          text-app-muted">

                {{ $head }}

            </thead>

        @endisset

        <tbody class="divide-y divide-app-border bg-white">

            {{ $slot }}

        </tbody>

        @isset($foot)

            <tfoot class="border-t border-app-border bg-slate-50">

                {{ $foot }}

            </tfoot>

        @endisset

    </table>

</div>
