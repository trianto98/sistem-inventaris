<footer
    class="border-t border-app-border
           bg-app-surface px-4 py-4
           sm:px-6 lg:px-8"
>
    <div class="flex flex-col items-center
                justify-between gap-2
                text-xs text-app-muted
                sm:flex-row">

        <p>
            &copy; {{ now()->year }} {{ config('app.name') }}.
            All rights reserved.
        </p>

        <p>
            Inventory Management System
        </p>

    </div>
</footer>
