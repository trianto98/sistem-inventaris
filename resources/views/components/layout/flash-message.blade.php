@if (session('success'))

    <div
        role="status"
        class="mb-6 flex items-start gap-3 rounded-lg
               border border-green-200 bg-green-50
               p-4 text-sm text-green-800"
    >
        <svg
            viewBox="0 0 24 24"
            class="size-5 shrink-0"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <circle cx="12" cy="12" r="9"/>
            <path d="m8 12 3 3 5-6"/>
        </svg>

        <div class="min-w-0 wrap-break-word">
            {{ session('success') }}
        </div>

    </div>

@endif

@if (session('error'))

    <div
        role="alert"
        class="mb-6 flex items-start gap-3 rounded-lg
               border border-red-200 bg-red-50
               p-4 text-sm text-red-800"
    >
        <svg
            viewBox="0 0 24 24"
            class="size-5 shrink-0"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <circle cx="12" cy="12" r="9"/>
            <path d="m9 9 6 6m0-6-6 6"/>
        </svg>

        <div class="min-w-0 wrap-break-word">
            {{ session('error') }}
        </div>

    </div>

@endif

@if (session('warning'))

    <div
        role="status"
        class="mb-6 rounded-lg border border-amber-200
               bg-amber-50 p-4 text-sm text-amber-800"
    >
        {{ session('warning') }}
    </div>

@endif

@if (session('info'))

    <div
        role="status"
        class="mb-6 rounded-lg border border-blue-200
               bg-blue-50 p-4 text-sm text-blue-800"
    >
        {{ session('info') }}
    </div>

@endif

@if ($errors->any())

    <div
        role="alert"
        class="mb-6 rounded-lg border border-red-200
               bg-red-50 p-4 text-sm text-red-800"
    >
        <p class="mb-2 font-semibold">
            Terdapat kesalahan pada data yang dikirim.
        </p>

        <ul class="list-disc space-y-1 pl-5">

            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach

        </ul>

    </div>

@endif
