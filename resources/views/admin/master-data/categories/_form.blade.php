<div class="space-y-5">

    <x-ui.input
        name="code"
        label="Kode kategori"
        :value="$category->code ?? ''"
        placeholder="Contoh: CAT-006"
        maxlength="30"
        :required="true"
        help="Gunakan kode yang unik. Huruf akan dikonversi menjadi kapital."
    />

    <x-ui.input
        name="name"
        label="Nama kategori"
        :value="$category->name ?? ''"
        placeholder="Contoh: Peralatan Laboratorium"
        maxlength="100"
        :required="true"
    />

    <x-ui.textarea
        name="description"
        label="Deskripsi"
        :value="$category->description ?? ''"
        placeholder="Masukkan deskripsi kategori..."
        rows="5"
        maxlength="2000"
        help="Opsional, maksimal 2.000 karakter."
    />

    <div class="rounded-lg border border-app-border bg-slate-50 p-4">

        <x-ui.checkbox
            name="is_active"
            label="Kategori aktif"
            :checked="(bool) $category->is_active"
            help="Kategori aktif dapat digunakan dalam operasional inventaris."
        />

    </div>

    <div class="flex flex-wrap justify-end gap-3 border-t border-app-border pt-5">

        <x-ui.button
            variant="secondary"
            :href="route('admin.master-data.categories.index')"
        >
            Batal
        </x-ui.button>

        <x-ui.button type="submit">
            {{ $submitLabel }}
        </x-ui.button>

    </div>

</div>
