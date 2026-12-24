<div wire:poll.4s class="grid grid-cols-1 lg:grid-cols-12 gap-5 min-h-[640px]">
    {{-- Left Sidebar: Channel / Group List (Discord-style Executive Navy) --}}
    <div class="lg:col-span-4 xl:col-span-3 rounded-2xl overflow-hidden border border-[#D4AF37]/30 shadow-md flex flex-col"
         style="background: linear-gradient(180deg, #041428 0%, #061E3A 60%, #08264A 100%); color: #FFFFFF;">
        <div class="p-4 border-b border-white/10">
            <h3 class="inline-flex items-center gap-1.5 text-sm font-extrabold tracking-wide uppercase text-[#F4D57B]">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                <span>Channel Komunitas MIQANS</span>
            </h3>
            <p class="text-[11px] text-slate-300 mt-0.5">
                @if (! empty($isAdminChatView))
                    Kelola grup diskusi &amp; balas pesan pribadi peserta MIQANS.
                @else
                    Pesan resmi Admin MIQA &amp; ruang diskusi kelas.
                @endif
            </p>

            @if (! empty($isAdminChatView))
                <div class="mt-3 grid grid-cols-2 gap-1.5 rounded-xl bg-white/5 p-1 border border-white/10">
                    <button type="button"
                            wire:click="switchChatTab('groups')"
                            class="px-2.5 py-1.5 rounded-lg text-[11px] font-extrabold transition text-center {{ ($chatTab ?? 'groups') === 'groups' ? 'bg-[#D4AF37] text-[#041428] shadow' : 'text-slate-200 hover:bg-white/10' }}">
                        # Grup ({{ isset($regularGroups) ? $regularGroups->count() : 0 }})
                    </button>
                    <button type="button"
                            wire:click="switchChatTab('direct_admin')"
                            class="inline-flex items-center justify-center gap-1 px-2.5 py-1.5 rounded-lg text-[11px] font-extrabold transition text-center {{ ($chatTab ?? 'groups') === 'direct_admin' ? 'bg-[#D4AF37] text-[#041428] shadow' : 'text-slate-200 hover:bg-white/10' }}">
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        <span>DM MIQANS ({{ isset($directAdminGroups) ? $directAdminGroups->count() : 0 }})</span>
                    </button>
                </div>
            @endif
        </div>

        <div class="p-3 space-y-3 flex-1 overflow-y-auto">
            @if (empty($isAdminChatView))
                {{-- MIQANS Portal: Dedicated Personal Chat Section above Groups --}}
                @if (isset($directAdminGroups) && $directAdminGroups->isNotEmpty())
                    <div class="space-y-1.5">
                        <div class="px-2 text-[10px] font-extrabold uppercase tracking-widest text-[#F4D57B]/90 flex items-center gap-1.5">
                            <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                            <span>PESAN PRIBADI</span>
                        </div>
                        @foreach ($directAdminGroups as $dmGroup)
                            @php
                                $isSelected = $activeGroup && $activeGroup->id === $dmGroup->id;
                                $dmUnread = (int) (($groupUnreadCounts ?? [])[$dmGroup->id] ?? 0);
                            @endphp
                            <button type="button"
                                    wire:click="selectGroup({{ $dmGroup->id }})"
                                    class="w-full text-left px-3.5 py-2.5 rounded-xl transition flex items-center justify-between gap-2 {{ $isSelected ? 'bg-[#D4AF37]/25 border border-[#D4AF37]/70 text-[#F4D57B]' : 'bg-white/5 text-white hover:bg-white/15 border border-white/10' }}">
                                <div class="min-w-0 flex items-center gap-2.5">
                                    <span class="w-8 h-8 rounded-full shrink-0 flex items-center justify-center text-xs font-black shadow-sm"
                                          style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 65%, #C89B2B 100%); color: #041428;">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1 font-extrabold text-sm truncate">
                                            <span class="truncate">Admin MIQA (Resmi)</span>
                                        </div>
                                        <div class="text-[10px] text-slate-300 truncate">
                                            Notifikasi Transaksi &amp; Biaya Pendidikan
                                        </div>
                                    </div>
                                </div>

                                @if ($dmUnread > 0)
                                    <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-600 text-white shadow">
                                        {{ $dmUnread > 9 ? '9+' : $dmUnread }}
                                    </span>
                                @else
                                    <span class="shrink-0 px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-emerald-500/20 text-emerald-200 border border-emerald-400/30">
                                        Resmi
                                    </span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                @endif

                {{-- MIQANS Portal: Regular Community Groups --}}
                <div class="space-y-1.5">
                    <div class="px-2 text-[10px] font-extrabold uppercase tracking-widest text-slate-400">
                        # GRUP KOMUNITAS
                    </div>
                    @forelse (($regularGroups ?? $groups) as $group)
                        @php
                            $isSelected = $activeGroup && $activeGroup->id === $group->id;
                            $unreadCount = (int) (($groupUnreadCounts ?? [])[$group->id] ?? 0);
                        @endphp
                        <button type="button"
                                wire:click="selectGroup({{ $group->id }})"
                                class="w-full text-left px-3.5 py-2.5 rounded-xl transition flex items-start justify-between gap-2 {{ $isSelected ? 'bg-[#D4AF37]/25 border border-[#D4AF37]/60 text-[#F4D57B]' : 'text-slate-200 hover:bg-white/10 border border-transparent' }}">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 font-bold text-sm truncate">
                                    <span class="text-[#D4AF37] font-extrabold">#</span>
                                    <span class="truncate">{{ $group->name }}</span>
                                    @if ($group->is_locked)
                                        <span title="Mode Pengumuman" class="inline-flex items-center text-[10px] px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-200"><svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span>
                                    @endif
                                </div>
                                <div class="text-[10px] uppercase tracking-wider text-slate-400 mt-0.5">
                                    {{ \App\Models\CommunityGroup::TYPES[$group->type] ?? $group->type }}
                                </div>
                            </div>

                            @if ($unreadCount > 0)
                                <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-600 text-white shadow">
                                    {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                                </span>
                            @else
                                <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/10 text-slate-200">
                                    {{ $group->members_count ?? $group->members()->count() }}
                                </span>
                            @endif
                        </button>
                    @empty
                        <div class="p-4 text-center text-xs text-slate-300">
                            Belum ada grup komunitas yang diikuti.
                        </div>
                    @endforelse
                </div>
            @else
                {{-- Admin Chat View: Tabbed Regular Groups vs Pesan Pribadi (DM MIQANS) --}}
                @if (($chatTab ?? 'groups') === 'direct_admin')
                    <div class="space-y-1.5">
                        <div class="px-2 text-[10px] font-extrabold uppercase tracking-widest text-[#F4D57B]/90 flex items-center gap-1.5">
                            <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                            <span>PESAN PRIBADI (DM MIQANS)</span>
                        </div>
                        @forelse (($directAdminGroups ?? collect()) as $dmGroup)
                            @php
                                $isSelected = $activeGroup && $activeGroup->id === $dmGroup->id;
                                $targetUser = $dmGroup->directUser;
                                $targetAvatar = $targetUser?->avatar_url;
                            @endphp
                            <button type="button"
                                    wire:click="selectGroup({{ $dmGroup->id }})"
                                    class="w-full text-left px-3 py-2.5 rounded-xl transition flex items-center justify-between gap-2 {{ $isSelected ? 'bg-[#D4AF37]/25 border border-[#D4AF37]/60 text-[#F4D57B]' : 'text-slate-200 hover:bg-white/10 border border-transparent' }}">
                                <div class="min-w-0 flex items-center gap-2.5">
                                    @if (filled($targetAvatar))
                                        <img src="{{ $targetAvatar }}" alt="{{ $targetUser?->name }}"
                                             class="w-8 h-8 rounded-full object-cover ring-2 ring-[#D4AF37]/40 shrink-0">
                                    @else
                                        <span class="w-8 h-8 rounded-full shrink-0 inline-flex items-center justify-center text-[11px] font-extrabold bg-white/15 text-[#F4D57B]">
                                            {{ $targetUser ? $targetUser->initials() : 'M' }}
                                        </span>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-bold text-sm truncate">
                                            {{ $targetUser?->name ?? $dmGroup->name }}
                                        </div>
                                        <div class="text-[10px] text-slate-400 truncate">
                                            {{ $targetUser?->nim ? $targetUser->nim . ' • ' : '' }}{{ $targetUser?->email ?? 'Peserta MIQANS' }}
                                        </div>
                                    </div>
                                </div>

                                <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/10 text-slate-200">
                                    {{ $dmGroup->messages_count ?? $dmGroup->messages()->count() }}
                                </span>
                            </button>
                        @empty
                            <div class="p-4 text-center text-xs text-slate-300">
                                Belum ada percakapan pribadi (DM) dengan peserta MIQANS.
                            </div>
                        @endforelse
                    </div>
                @else
                    <div class="space-y-1.5">
                        @forelse (($regularGroups ?? $groups) as $group)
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
                                            <span title="Mode Pengumuman" class="inline-flex items-center text-[10px] px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-200"><svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span>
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
                                Belum ada grup komunitas aktif.
                            </div>
                        @endforelse
                    </div>
                @endif
            @endif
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
                        @if ($activeGroup->isDirectAdmin())
                            <svg class="w-4 h-4 shrink-0 text-[#D4AF37]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                            <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">
                                @if (! empty($isAdminChatView) && $activeGroup->directUser)
                                    DM Pribadi — {{ $activeGroup->directUser->name }}
                                @else
                                    Admin MIQA (Resmi)
                                @endif
                            </h3>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-100 text-emerald-800 border border-emerald-200">
                                <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                <span>Privat &amp; Terenkripsi</span>
                            </span>
                        @else
                            <span class="text-lg font-extrabold text-[#D4AF37]">#</span>
                            <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">{{ $activeGroup->name }}</h3>
                            @if ($activeGroup->is_locked)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-amber-100 text-amber-900">
                                    <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                    <span>Mode Pengumuman</span>
                                </span>
                            @endif
                        @endif
                    </div>
                    @if ($activeGroup->description)
                        <p class="text-xs text-slate-500 dark:text-slate-300 mt-0.5">{{ $activeGroup->description }}</p>
                    @endif
                </div>

                <div class="flex items-center gap-3">
                    @if(isset($groupMembers) && $groupMembers->isNotEmpty())
                        <div class="hidden sm:flex items-center -space-x-2">
                            @foreach($groupMembers->take(6) as $member)
                                @php $mAvatar = $member->avatar_url; @endphp
                                @if(filled($mAvatar))
                                    <img src="{{ $mAvatar }}"
                                         alt="{{ $member->name }}"
                                         title="{{ $member->name }}"
                                         class="w-7 h-7 rounded-full object-cover ring-2 ring-white dark:ring-[#061E3A]">
                                @else
                                    <span title="{{ $member->name }}"
                                          class="w-7 h-7 rounded-full inline-flex items-center justify-center text-[10px] font-extrabold bg-[#061E3A] text-[#F4D57B] ring-2 ring-white dark:ring-[#061E3A]">
                                        {{ $member->initials() }}
                                    </span>
                                @endif
                            @endforeach
                        </div>
                    @endif
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-[#061E3A] text-[#F4D57B]">
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span>{{ $activeGroup->members_count ?? $activeGroup->members()->count() }} Anggota</span>
                    </span>
                </div>
            </div>

            {{-- Pinned Messages Banner --}}
            @if ($pinnedMessages->isNotEmpty())
                <div class="px-6 py-3 bg-amber-50/90 dark:bg-amber-500/15 border-b border-amber-200 dark:border-amber-500/30 space-y-1.5">
                    @foreach ($pinnedMessages as $pinned)
                        <div class="flex items-start justify-between gap-3 text-xs text-amber-950 dark:text-amber-100">
                            <div class="flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 shrink-0 text-[#D4AF37]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="17" x2="12" y2="22"/><path d="M5 17h14v-1.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V6h1a2 2 0 0 0 0-4H8a2 2 0 0 0 0 4h1v4.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24Z"/></svg>
                                <span class="font-extrabold">Pinned ({{ $pinned->user?->name ?? 'Admin' }}):</span>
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

            {{-- Messages Feed (Soft Slate Background for High Bubble Contrast) --}}
            <div class="flex-1 px-4 sm:px-6 py-5 space-y-3 overflow-y-auto max-h-[480px] bg-slate-50 dark:bg-[#041428]/70">
                @forelse ($messages as $msg)
                    @php
                        $isOwn = (int) $msg->user_id === (int) auth()->id();
                        $badge = $msg->senderBadge();
                        $senderName = $msg->user?->name ?? 'Anggota MIQANS';
                        $avatarUrl = $msg->user?->avatar_url;
                        $initials = $msg->user ? $msg->user->initials() : 'M';
                        $timeLabel = $msg->created_at?->isToday()
                            ? $msg->created_at->format('H:i')
                            : $msg->created_at?->format('d M • H:i');
                    @endphp
                    <div class="flex {{ $isOwn ? 'justify-end' : 'justify-start' }} items-end gap-2.5 group">
                        {{-- Avatar Left (Other Senders) --}}
                        @if (! $isOwn)
                            @if (filled($avatarUrl))
                                <img src="{{ $avatarUrl }}"
                                     alt="{{ $senderName }}"
                                     class="w-8 h-8 rounded-full object-cover ring-2 ring-amber-400/40 shrink-0">
                            @else
                                <div class="w-8 h-8 rounded-full shrink-0 flex items-center justify-center text-[11px] font-extrabold shadow-sm ring-2 ring-amber-400/30"
                                     style="background: linear-gradient(135deg, #061E3A 0%, #0C3564 100%); color: #F4D57B;">
                                    {{ $initials ?: 'M' }}
                                </div>
                            @endif
                        @endif

                        {{-- Chat Bubble --}}
                        <div class="{{ $isOwn
                                ? 'bg-[#061E3A] text-white border border-[#D4AF37]/25 rounded-2xl rounded-br-sm'
                                : 'bg-white dark:bg-[#0B2A52] border border-slate-200 dark:border-white/10 text-slate-800 dark:text-slate-100 rounded-2xl rounded-bl-sm' }} px-4 py-2.5 shadow-sm max-w-[82%] sm:max-w-[75%] min-w-[160px]">
                            {{-- Compact Sender Header (Tightly Paired with Message Body) --}}
                            <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                <span class="text-xs font-extrabold leading-tight {{ $isOwn ? 'text-[#F4D57B]' : 'text-[#061E3A] dark:text-white' }}">
                                    {{ $senderName }}
                                </span>
                                <span class="px-1.5 py-0.5 rounded-full text-[9px] font-extrabold leading-none {{ $badge['classes'] }}">
                                    {{ $badge['label'] }}
                                </span>
                                @if ($msg->is_pinned)
                                    <span class="inline-flex items-center text-[10px] font-bold leading-none {{ $isOwn ? 'text-amber-300' : 'text-amber-700 dark:text-amber-300' }}"><svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="17" x2="12" y2="22"/><path d="M5 17h14v-1.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V6h1a2 2 0 0 0 0-4H8a2 2 0 0 0 0 4h1v4.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24Z"/></svg></span>
                                @endif
                            </div>

                            {{-- Rich Notification Card (Biaya Pendidikan / Info Resmi) OR Plain Message Text --}}
                            @php
                                $card = is_array($msg->card_payload ?? null) ? $msg->card_payload : null;
                            @endphp
                            @if ($card)
                                <div class="mt-1 rounded-2xl border border-[#D4AF37]/45 bg-gradient-to-br from-[#FFFDF7] via-white to-[#FFF8E6] dark:from-[#041428] dark:via-[#061E3A] dark:to-[#08264A] p-4 shadow-sm space-y-3 text-slate-800 dark:text-slate-100">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black tracking-wide uppercase bg-[#061E3A] text-[#F4D57B] dark:bg-[#D4AF37]/25 dark:text-[#F4D57B]">
                                            {{ $card['badge'] ?? 'INFO RESMI MIQA' }}
                                        </span>
                                        @if (! empty($card['invoice_number']))
                                            <span class="text-[10px] font-mono font-bold text-slate-400">
                                                #{{ $card['invoice_number'] }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="space-y-1">
                                        <h4 class="text-sm font-extrabold text-[#061E3A] dark:text-white leading-snug">
                                            {{ $card['title'] ?? 'Informasi My MIQANS' }}
                                        </h4>
                                        @if (! empty($card['body']))
                                            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed whitespace-pre-line">
                                                {{ $card['body'] }}
                                            </p>
                                        @endif
                                    </div>

                                    @if (! empty($card['amount']) && (float) $card['amount'] > 0)
                                        <div class="rounded-xl border border-[#D4AF37]/40 bg-amber-50/80 dark:bg-white/5 px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2">
                                            <div>
                                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">
                                                    {{ $card['amount_label'] ?? 'Nominal Biaya Pendidikan' }}
                                                </div>
                                                <div class="text-base font-black text-[#061E3A] dark:text-[#F4D57B]">
                                                    Rp {{ number_format((float) $card['amount'], 0, ',', '.') }}
                                                </div>
                                            </div>
                                            @if (! empty($card['due_date']))
                                                <div class="text-right">
                                                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">
                                                        Jatuh Tempo
                                                    </div>
                                                    <div class="text-xs font-extrabold text-rose-600 dark:text-rose-300">
                                                        {{ $card['due_date'] }}
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    @endif

                                    @if (! empty($card['cta_url']))
                                        <div class="pt-0.5">
                                            <a href="{{ $card['cta_url'] }}"
                                               class="inline-flex items-center justify-center gap-1.5 w-full sm:w-auto px-4 py-2 rounded-xl text-xs font-extrabold shadow transition hover:brightness-105"
                                               style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                                <span>{{ $card['cta_label'] ?? 'Bayar Biaya Pendidikan' }}</span>
                                                <span>→</span>
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            @elseif (filled($msg->body))
                                <div class="text-sm leading-snug whitespace-pre-line break-words {{ $isOwn ? 'text-white/95' : 'text-slate-800 dark:text-slate-100' }}">
                                    {{ $msg->body }}
                                </div>
                            @endif

                            {{-- Attachment Preview --}}
                            @if (filled($msg->attachment_path))
                                <div class="mt-2">
                                    @if ($msg->isImageAttachment())
                                        <a href="{{ asset('storage/' . $msg->attachment_path) }}" target="_blank" rel="noopener noreferrer" class="block">
                                            <img src="{{ asset('storage/' . $msg->attachment_path) }}" alt="Lampiran"
                                                 class="max-h-52 w-auto rounded-xl border {{ $isOwn ? 'border-white/20' : 'border-slate-200 dark:border-white/15' }} shadow-sm">
                                        </a>
                                    @else
                                        <a href="{{ asset('storage/' . $msg->attachment_path) }}" target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold hover:underline {{ $isOwn ? 'bg-white/10 text-[#F4D57B]' : 'bg-slate-100 dark:bg-white/10 text-[#061E3A] dark:text-[#F4D57B]' }}">
                                            <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                                            <span>Unduh Lampiran ({{ basename($msg->attachment_path) }})</span>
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
                                <div class="mt-2 w-full max-w-sm rounded-xl border {{ $isOwn ? 'border-[#D4AF37]/50 bg-[#041428]/90' : 'border-[#D4AF37]/50 bg-gradient-to-br from-[#041428] via-[#061E3A] to-[#08264A]' }} p-3 text-white shadow-sm flex items-center gap-3">
                                    <div class="h-14 w-14 rounded-lg overflow-hidden bg-white/10 shrink-0 flex items-center justify-center">
                                        @if ($sp->thumbnail)
                                            <img src="{{ asset('storage/' . $sp->thumbnail) }}" alt="{{ $sp->name }}" class="h-full w-full object-cover">
                                        @else
                                            <svg class="w-6 h-6 text-[#F4D57B]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                                        @endif
                                    </div>

                                    <div class="flex-1 min-w-0 space-y-0.5">
                                        <div class="flex flex-wrap items-center gap-1">
                                            <span class="px-1.5 py-0.5 rounded-full text-[9px] font-extrabold bg-[#D4AF37]/25 text-[#F4D57B]">
                                                {{ $sp->parent_type_label }}
                                            </span>
                                            @if ($sp->category)
                                                <span class="px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-white/10 text-slate-200">
                                                    {{ $sp->category->name }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-xs font-extrabold text-white truncate">{{ $sp->name }}</div>
                                        <div class="text-[11px] font-bold text-[#F4D57B]">
                                            Rp {{ number_format((float) $sp->price, 0, ',', '.') }}
                                        </div>
                                        <div class="pt-1">
                                            <a href="{{ $shareUrl }}" target="_blank" rel="noopener noreferrer"
                                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-extrabold shadow transition hover:brightness-110"
                                               style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                                Lihat &amp; Gabung Kelas →
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            {{-- Footer Row: Moderation Actions & Timestamp (Bottom Right) --}}
                            <div class="mt-1.5 flex items-center justify-end gap-2.5 text-[10px] leading-none">
                                @if ($canModerate || $isOwn)
                                    <div class="flex items-center gap-2 opacity-80 group-hover:opacity-100 transition">
                                        @if ($canModerate)
                                            <button type="button" wire:click="togglePin({{ $msg->id }})"
                                                    class="font-bold hover:underline {{ $isOwn ? 'text-[#F4D57B]' : 'text-amber-700 dark:text-amber-300' }}">
                                                {{ $msg->is_pinned ? 'Unpin' : 'Pin' }}
                                            </button>
                                        @endif
                                        <button type="button" wire:click="deleteMessage({{ $msg->id }})"
                                                class="font-bold hover:underline {{ $isOwn ? 'text-rose-300' : 'text-rose-600 dark:text-rose-400' }}">
                                            Hapus
                                        </button>
                                    </div>
                                @endif

                                <span class="{{ $isOwn ? 'text-slate-300/80' : 'text-slate-400 dark:text-slate-300/70' }} font-medium">
                                    {{ $timeLabel }}
                                </span>
                            </div>
                        </div>

                        {{-- Avatar Right (Current User) --}}
                        @if ($isOwn)
                            @if (filled($avatarUrl))
                                <img src="{{ $avatarUrl }}"
                                     alt="{{ $senderName }}"
                                     class="w-8 h-8 rounded-full object-cover ring-2 ring-amber-400/40 shrink-0">
                            @else
                                <div class="w-8 h-8 rounded-full shrink-0 flex items-center justify-center text-[11px] font-extrabold shadow-sm ring-2 ring-amber-400/40"
                                     style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 60%, #C89B2B 100%); color: #041428;">
                                    {{ $initials ?: 'M' }}
                                </div>
                            @endif
                        @endif
                    </div>
                @empty
                    <div class="py-16 text-center text-xs text-slate-400">
                        Belum ada percakapan di channel ini. Mulai sapa sahabat MIQANS lainnya!
                    </div>
                @endforelse
            </div>

            {{-- Message Composer --}}
            <div class="p-4 border-t border-slate-200 dark:border-white/10 bg-slate-50/80 dark:bg-white/5">
                @if (empty($isAdminChatView) && $activeGroup->isDirectAdmin())
                    <div class="rounded-xl border border-[#D4AF37]/40 bg-[#061E3A]/5 dark:bg-white/5 px-4 py-3 text-xs font-bold text-[#061E3A] dark:text-[#F4D57B] text-center flex items-center justify-center gap-1.5">
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <span>Saluran notifikasi resmi satu arah dari Admin MIQA.</span>
                    </div>
                @elseif (! $canPost)
                    <div class="rounded-xl border border-amber-300 bg-amber-50 dark:bg-amber-500/15 px-4 py-3 text-xs font-bold text-amber-900 dark:text-amber-200 text-center flex items-center justify-center gap-1.5">
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <span>Grup ini dalam mode pengumuman. Hanya Admin, Mentor, atau Moderator yang dapat mengirim pesan.</span>
                    </div>
                @else
                    <form wire:submit="sendMessage" class="space-y-3">
                        <div class="flex flex-col sm:flex-row gap-2.5">
                            <input type="text"
                                   wire:model="messageBody"
                                   placeholder="Tulis pesan di #{{ $activeGroup->name }}..."
                                   class="flex-1 rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:border-[#D4AF37] focus:ring-[#D4AF37]">

                            <button type="submit"
                                    class="inline-flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl font-extrabold text-sm shadow transition hover:brightness-110 shrink-0"
                                    style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                <span>Kirim</span>
                                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                            </button>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 text-xs">
                            <div class="flex items-center gap-1.5">
                                <label class="inline-flex items-center gap-1 font-bold text-slate-600 dark:text-slate-300">
                                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                                    <span>Share Kelas:</span>
                                </label>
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
                                <label class="inline-flex items-center gap-1 font-bold text-slate-600 dark:text-slate-300">
                                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                                    <span>Lampiran:</span>
                                </label>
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
