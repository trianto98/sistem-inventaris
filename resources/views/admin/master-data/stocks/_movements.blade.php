<x-ui.table caption="Riwayat perubahan stok" min-width="xl"><x-slot:head><tr class="bg-slate-50 text-left"><th class="p-3">Waktu / barang</th><th class="p-3">Jenis</th><th class="p-3">Total sebelum → sesudah</th><th class="p-3">Tersedia sebelum → sesudah</th><th class="p-3">Actor / alasan</th></tr></x-slot:head>
@forelse($movements as $movement)
<tr class="border-b"><td class="p-3">{{ $movement->occurred_at->translatedFormat('d F Y H:i') }}<p>{{ $movement->stock->item->name }} · {{ $movement->stock->warehouse->name }}</p></td><td class="p-3">{{ $movement->type->label() }}</td><td class="p-3">{{ $movement->total_before }} → {{ $movement->total_after }}</td><td class="p-3">{{ $movement->available_before }} → {{ $movement->available_after }}</td><td class="p-3">{{ $movement->actor?->name ?? 'Sistem' }}<p class="wrap-break-word">{{ $movement->notes }}</p></td></tr>
@empty<tr><td colspan="5" class="p-4">Belum ada mutasi.</td></tr>@endforelse
</x-ui.table>
