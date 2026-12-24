<x-filament-widgets::widget>
    <div wire:poll.15s class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-5 sm:p-6 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="inline-flex items-center gap-2 text-base font-extrabold text-[#061E3A] dark:text-white">
                        <svg class="w-4 h-4 shrink-0 text-[#D4AF37]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        <span>Notifikasi &amp; Informasi Transaksi Terbaru</span>
                    </h3>
                    @if ($unreadCount > 0)
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-rose-600 text-white shadow-sm">
                            {{ $unreadCount }} Baru
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-300 mt-0.5">
                    Update status pesanan, verifikasi pembayaran, pengiriman merchandise, dan pengingat Biaya Pendidikan Anda.
                </p>
            </div>

            <div class="flex items-center gap-3">
                @if ($unreadCount > 0)
                    <button type="button"
                            wire:click="markAllAsRead"
                            class="inline-flex items-center gap-1 text-xs font-bold text-slate-500 hover:text-[#061E3A] dark:text-slate-300 dark:hover:text-[#F4D57B] transition">
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        <span>Tandai Semua Dibaca</span>
                    </button>
                @endif
                <a href="{{ url('/miqans/orders') }}"
                   class="text-xs font-extrabold text-[#C89B2B] dark:text-[#F4D57B] hover:underline">
                    Riwayat Transaksi →
                </a>
            </div>
        </div>

        @if ($notifications->isEmpty())
            <div class="rounded-xl border border-dashed border-slate-200 dark:border-white/15 bg-slate-50/70 dark:bg-white/5 px-4 py-6 text-center text-xs text-slate-500 dark:text-slate-300">
                Belum ada notifikasi transaksi atau pengingat tagihan terbaru.
            </div>
        @else
            <div class="divide-y divide-slate-100 dark:divide-white/10">
                @foreach ($notifications as $item)
                    @php
                        $dotClass = match ($item['status']) {
                            'success' => 'bg-emerald-500',
                            'warning' => 'bg-amber-500',
                            'danger' => 'bg-rose-500',
                            default => 'bg-sky-500',
                        };
                    @endphp
                    <div class="py-3.5 first:pt-1 last:pb-1 flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $item['is_unread'] ? 'bg-amber-50/40 dark:bg-[#D4AF37]/5 -mx-3 px-3 rounded-xl' : '' }}">
                        <div class="flex items-start gap-3 min-w-0">
                            <span class="mt-1.5 w-2.5 h-2.5 rounded-full shrink-0 {{ $dotClass }}"></span>
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-extrabold text-[#061E3A] dark:text-white">
                                        {{ $item['title'] }}
                                    </p>
                                    @if ($item['is_unread'])
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-600 text-white">
                                            Baru
                                        </span>
                                    @endif
                                    <span class="text-[11px] text-slate-400">
                                        {{ $item['time_ago'] }}
                                    </span>
                                </div>
                                @if (filled($item['body']))
                                    <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                                        {{ $item['body'] }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        @if (! empty($item['actions']))
                            <div class="flex flex-wrap items-center gap-2 shrink-0 pl-5 sm:pl-0">
                                @foreach ($item['actions'] as $action)
                                    <a href="{{ $action['url'] }}"
                                       wire:click="markAsRead('{{ $item['id'] }}')"
                                       class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-extrabold border border-[#D4AF37]/60 bg-[#061E3A] text-[#F4D57B] hover:brightness-110 transition">
                                        {{ $action['label'] }} →
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
