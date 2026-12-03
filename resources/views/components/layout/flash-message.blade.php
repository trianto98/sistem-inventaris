@php
    $flashMessages = [
        'success' => 'success',
        'error' => 'danger',
        'warning' => 'warning',
        'info' => 'info',
    ];
@endphp

@foreach ($flashMessages as $key => $tone)

    @if (session()->has($key))

        <x-ui.alert
            :tone="$tone"
            class="mb-6"
        >
            {{ session($key) }}
        </x-ui.alert>

    @endif

@endforeach

@if ($errors->any())

    <x-ui.alert
        tone="danger"
        title="Terdapat kesalahan pada data yang dikirim."
        class="mb-6"
    >

        <ul class="list-disc space-y-1 pl-5">

            @foreach ($errors->all() as $error)

                <li>{{ $error }}</li>

            @endforeach

        </ul>

    </x-ui.alert>

@endif
