<x-layouts.admin>
    <h1 class="text-xl font-bold text-white">Log Aktivitas Admin</h1>

    <div class="mt-6 bg-white/5 border border-white/10 rounded-xl overflow-hidden">
        @if ($log->isEmpty())
            <p class="p-5 text-sm text-white/50">Belum ada aktivitas tercatat.</p>
        @else
            <table class="w-full text-sm">
                <thead class="bg-white/5 text-white/60 text-left">
                    <tr><th class="px-4 py-3">Aktivitas</th><th class="px-4 py-3">Admin</th><th class="px-4 py-3">Waktu</th></tr>
                </thead>
                <tbody class="divide-y divide-white/10">
                    @foreach ($log as $item)
                        <tr>
                            <td class="px-4 py-3 text-white">
                                {{ $item->aktivitas }}
                                @if ($item->keterangan)<div class="text-xs text-white/50">{{ $item->keterangan }}</div>@endif
                            </td>
                            <td class="px-4 py-3 text-white/60">{{ $item->admin->name }}</td>
                            <td class="px-4 py-3 text-white/50 text-xs">{{ $item->created_at->translatedFormat('d M Y H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
    <div class="mt-4">{{ $log->links() }}</div>
</x-layouts.admin>
