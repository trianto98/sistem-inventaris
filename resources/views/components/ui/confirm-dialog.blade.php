@props([
    'id',
    'title' => 'Konfirmasi tindakan',
    'message' => 'Apakah kamu yakin ingin melanjutkan?',
    'confirmLabel' => 'Lanjutkan',
    'cancelLabel' => 'Batal',
    'variant' => 'danger',
])

<dialog
    id="{{ $id }}"
    data-confirm-dialog
    aria-labelledby="{{ $id }}-title"
    aria-describedby="{{ $id }}-description"
    {{ $attributes->class([
        'fixed inset-0 m-auto',
        'w-[calc(100%-2rem)] max-w-md',
        'rounded-xl border border-app-border',
        'bg-app-surface p-6 text-app-text shadow-xl',
        'backdrop:bg-slate-900/60',
    ]) }}
>

    <form method="dialog" class="space-y-5">

        <div class="space-y-2">

            <h2
                id="{{ $id }}-title"
                class="text-lg font-semibold"
            >
                {{ $title }}
            </h2>

            <p
                id="{{ $id }}-description"
                class="text-sm leading-relaxed text-app-muted"
            >
                {{ $message }}
            </p>

        </div>

        <div class="flex flex-wrap justify-end gap-3">

            <x-ui.button
                type="submit"
                variant="secondary"
                value="cancel"
                autofocus
            >
                {{ $cancelLabel }}
            </x-ui.button>

            <x-ui.button
                type="submit"
                :variant="$variant"
                value="confirm"
            >
                {{ $confirmLabel }}
            </x-ui.button>

        </div>

    </form>

</dialog>
