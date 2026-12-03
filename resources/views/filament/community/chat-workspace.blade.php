<div wire:poll.4s class="grid grid-cols-1 lg:grid-cols-12 gap-5 min-h-[640px]">
    {{-- Left Sidebar: Channel / Group List (Discord-style Executive Navy) --}}
    <div class="lg:col-span-4 xl:col-span-3 rounded-2xl overflow-hidden border border-[#D4AF37]/30 shadow-md flex flex-col"
         style="background: linear-gradient(180deg, #041428 0%, #061E3A 60%, #08264A 100%); color: #FFFFFF;">
        <div class="p-4 border-b border-white/10">
            <h3 class="text-sm font-extrabold tracking-wide uppercase text-[#F4D57B]">
                💬 Channel Komunitas MIQANS
            </h3>
            <p class="text-[11px] text-slate-300 mt-0.5">
                Pilih grup untuk berdiskusi &amp; berbagi informasi kelas.
            </p>
        </div>

        <div class="p-3 space-y-1.5 flex-1 overflow-y-auto">
            @forelse ($groups as $group)
                @php
                    $isSelected = $activeGroup && $activeGroup->id === $group->id;
                @endphp
                <button type="button"
                        wire:click="selectGroup({{ $group->id }})"
                        class="w-full text-left px-3.5 py-2.5 rounded-xl transition flex items-start justify-between gap-2 {{ $isSelected ? 'bg-[#D4AF37]/25 border border-[#D4AF37]/60 text-[#F4D57B]' : 'text-slate-200 hover:bg-white/10 border border-transparent' }}">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 font-bold text-sm truncate">
                            <span class="text-[#D4AF37] font-extrabold">#</span>
                            <span class="truncate">{{ $group->name }}</span>
                            @if ($group->is_locked)
                                <span title="Mode Pengumuman" class="text-[10px] px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-200">🔒</span>
                            @endif
                        </div>
                        <div class="text-[10px] uppercase tracking-wider text-slate-400 mt-0.5">
                            {{ \App\Models\CommunityGroup::TYPES[$group->type] ?? $group->type }}
                        </div>
                    </div>

                    <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/10 text-slate-200">
                        {{ $group->members_count ?? $group->members()->count() }}
                    </span>
                </button>
            @empty
                <div class="p-4 text-center text-xs text-slate-300">
                    Belum ada grup komunitas yang diikuti.
                </div>
            @endforelse
        </div>
    </div>

    {{-- Right Area: Live Chat Room --}}
    <div class="lg:col-span-8 xl:col-span-9 rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] shadow-sm flex flex-col overflow-hidden">
        @if (! $activeGroup)
            <div class="flex-1 flex items-center justify-center p-12 text-center text-sm text-slate-500">
                Pilih channel komunitas di sebelah kiri untuk mulai berdiskusi.
            </div>
        @else
            {{-- Channel Header --}}
            <div class="px-6 py-4 border-b border-slate-100 dark:border-white/10 flex flex-wrap items-center justify-between gap-3 bg-slate-50/70 dark:bg-white/5">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-lg font-extrabold text-[#D4AF37]">#</span>
                        <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">{{ $activeGroup->name }}</h3>
                        @if ($activeGroup->is_locked)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-amber-100 text-amber-900">
                                🔒 Mode Pengumuman
                            </span>
                        @endif
                    </div>
                    @if ($activeGroup->description)
                        <p class="text-xs text-slate-500 dark:text-slate-300 mt-0.5">{{ $activeGroup->description }}</p>
                    @endif
                </div>

                <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#061E3A] text-[#F4D57B]">
                    👥 {{ $activeGroup->members_count ?? $activeGroup->members()->count() }} Anggota
                </span>
            </div>

            {{-- Pinned Messages Banner --}}
            @if ($pinnedMessages->isNotEmpty())
                <div class="px-6 py-3 bg-amber-50/90 dark:bg-amber-500/15 border-b border-amber-200 dark:border-amber-500/30 space-y-1.5">
                    @foreach ($pinnedMessages as $pinned)
                        <div class="flex items-start justify-between gap-3 text-xs text-amber-950 dark:text-amber-100">
                            <div>
                                <span class="font-extrabold">📌 Pinned ({{ $pinned->user?->name ?? 'Admin' }}):</span>
                                <span>{{ \Illuminate\Support\Str::limit((string) $pinned->body, 180) }}</span>
                            </div>
                            @if ($canModerate)
                                <button type="button" wire:click="togglePin({{ $pinned->id }})" class="text-[11px] font-bold underline shrink-0">
                                    Unpin
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Messages Feed --}}
            <div class="flex-1 p-6 space-y-4 overflow-y-auto max-h-[460px]">
                @forelse ($messages as $msg)
                    @php
                        $badge = $msg->senderBadge();
                        $initials = collect(explode(' ', (string) ($msg->user?->name ?? 'M')))
                            ->filter()
                            ->take(2)
                            ->map(fn ($w) => strtoupper(substr($w, 0, 1)))
                            ->implode('');
                    @endphp
                    <div class="flex items-start gap-3.5 group">
                        {{-- Avatar / Initials --}}
                        <div class="h-10 w-10 rounded-full shrink-0 flex items-center justify-center text-xs font-extrabold shadow-sm"
                             style="background: linear-gradient(135deg, #061E3A 0%, #0C3564 100%); color: #F4D57B;">
                            {{ $initials ?: 'M' }}
                        </div>

                        <div class="flex-1 min-w-0 space-y-1.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-extrabold text-[#061E3A] dark:text-white">
                                        {{ $msg->user?->name ?? 'Anggota MIQANS' }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $badge['classes'] }}">
                                        {{ $badge['label'] }}
                                    </span>
                                    @if ($msg->is_pinned)
                                        <span class="text-[10px] font-bold text-amber-700 dark:text-amber-300">📌 Pinned</span>
                                    @endif
                                    <span class="text-[11px] text-slate-400">
                                        {{ $msg->created_at?->format('d M Y • H:i') }}
                                    </span>
                                </div>

                                @if ($canModerate || (int) $msg->user_id === (int) auth()->id())
                                    <div class="flex items-center gap-2 text-[11px]">
                                        @if ($canModerate)
                                            <button type="button" wire:click="togglePin({{ $msg->id }})"
                                                    class="font-bold text-amber-700 hover:underline">
                                                {{ $msg->is_pinned ? 'Unpin' : 'Pin' }}
                                            </button>
                                        @endif
                                        <button type="button" wire:click="deleteMessage({{ $msg->id }})"
                                                class="font-bold text-rose-600 hover:underline">
                                            Hapus
                                        </button>
                                    </div>
                                @endif
                            </div>

                            @if (filled($msg->body))
                                <div class="text-sm text-slate-700 dark:text-slate-200 leading-relaxed whitespace-pre-line">
                                    {{ $msg->body }}
                                </div>
                            @endif

                            {{-- Attachment Preview --}}
                            @if (filled($msg->attachment_path))
                                <div class="pt-1">
                                    @if ($msg->isImageAttachment())
                                        <a href="{{ asset('storage/' . $msg->attachment_path) }}" target="_blank" rel="noopener noreferrer">
                                            <img src="{{ asset('storage/' . $msg->attachment_path) }}" alt="Lampiran"
                                                 class="max-h-56 rounded-xl border border-slate-200 dark:border-white/15 shadow-sm">
                                        </a>
                                    @else
                                        <a href="{{ asset('storage/' . $msg->attachment_path) }}" target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-white/10 text-xs font-bold text-[#061E3A] dark:text-[#F4D57B] hover:underline">
                                            📎 Unduh Lampiran ({{ basename($msg->attachment_path) }})
                                        </a>
                                    @endif
                                </div>
                            @endif

                            {{-- Interactive Shared Class / Product Card --}}
                            @if ($msg->sharedProduct)
                                @php
                                    $sp = $msg->sharedProduct;
                                    $shareUrl = url('/products/' . $sp->slug) . '?utm_source=community_share&utm_campaign=member_share';
                                @endphp
                                <div class="mt-2 max-w-md rounded-2xl border-2 border-[#D4AF37]/50 bg-gradient-to-br from-[#041428] via-[#061E3A] to-[#08264A] p-4 text-white shadow-md flex items-center gap-4">
                                    <div class="h-16 w-16 rounded-xl overflow-hidden bg-white/10 shrink-0 flex items-center justify-center">
                                        @if ($sp->thumbnail)
                                            <img src="{{ asset('storage/' . $sp->thumbnail) }}" alt="{{ $sp->name }}" class="h-full w-full object-cover">
                                        @else
                                            <span class="text-2xl">🎓</span>
                                        @endif
                                    </div>

                                    <div class="flex-1 min-w-0 space-y-1">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#D4AF37]/25 text-[#F4D57B]">
                                                {{ $sp->parent_type_label }}
                                            </span>
                                            @if ($sp->category)
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/10 text-slate-200">
                                                    {{ $sp->category->name }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-sm font-extrabold text-white truncate">{{ $sp->name }}</div>
                                        <div class="text-xs font-bold text-[#F4D57B]">
                                            Rp {{ number_format((float) $sp->price, 0, ',', '.') }}
                                        </div>
                                        <div class="pt-1">
                                            <a href="{{ $shareUrl }}" target="_blank" rel="noopener noreferrer"
                                               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-extrabold shadow transition hover:brightness-110"
                                               style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                                Lihat &amp; Gabung Kelas →
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-16 text-center text-xs text-slate-400">
                        Belum ada percakapan di channel ini. Mulai sapa sahabat MIQANS lainnya!
                    </div>
                @endforelse
            </div>

            {{-- Message Composer --}}
            <div class="p-4 border-t border-slate-200 dark:border-white/10 bg-slate-50/80 dark:bg-white/5">
                @if (! $canPost)
                    <div class="rounded-xl border border-amber-300 bg-amber-50 dark:bg-amber-500/15 px-4 py-3 text-xs font-bold text-amber-900 dark:text-amber-200 text-center">
                        🔒 Grup ini dalam mode pengumuman. Hanya Admin, Mentor, atau Moderator yang dapat mengirim pesan.
                    </div>
                @else
                    <form wire:submit="sendMessage" class="space-y-3">
                        <div class="flex flex-col sm:flex-row gap-2.5">
                            <input type="text"
                                   wire:model="messageBody"
                                   placeholder="Tulis pesan di #{{ $activeGroup->name }}..."
                                   class="flex-1 rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:border-[#D4AF37] focus:ring-[#D4AF37]">

                            <button type="submit"
                                    class="px-5 py-2.5 rounded-xl font-extrabold text-sm shadow transition hover:brightness-110 shrink-0"
                                    style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                Kirim ➤
                            </button>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 text-xs">
                            <div class="flex items-center gap-1.5">
                                <label class="font-bold text-slate-600 dark:text-slate-300">🎓 Share Kelas:</label>
                                <select wire:model="sharedProductId"
                                        class="rounded-lg border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-2.5 py-1.5 text-xs font-semibold text-slate-800 dark:text-white">
                                    <option value="">-- Tidak menyertakan kelas --</option>
                                    @foreach ($shareableProducts as $prod)
                                        <option value="{{ $prod->id }}">
                                            {{ $prod->name }} ({{ $prod->parent_type_label }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="flex items-center gap-1.5">
                                <label class="font-bold text-slate-600 dark:text-slate-300">📎 Lampiran:</label>
                                <input type="file" wire:model="attachment" accept=".jpg,.jpeg,.png,.webp,.gif,.pdf"
                                       class="text-xs text-slate-600 dark:text-slate-300">
                            </div>
                        </div>
                    </form>
                @endif
            </div>
        @endif
    </div>
</div>
