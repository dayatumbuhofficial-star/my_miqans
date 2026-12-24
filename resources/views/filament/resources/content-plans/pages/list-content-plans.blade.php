<x-filament-panels::page>
    <div class="space-y-6">
        {{-- KPI Summary Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Rencana Konten</div>
                <div class="mt-2 text-3xl font-black text-[#061E3A] dark:text-white">{{ $kpi['total'] }}</div>
                <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">Seluruh ide &amp; jadwal kampanye</div>
            </div>
            <div class="rounded-2xl border border-indigo-200/80 dark:border-indigo-500/30 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-300">Draft &amp; Produksi</div>
                <div class="mt-2 text-3xl font-black text-indigo-700 dark:text-indigo-200">{{ $kpi['draft_or_production'] }}</div>
                <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">Sedang disiapkan tim kreatif</div>
            </div>
            <div class="rounded-2xl border border-amber-200/80 dark:border-amber-500/30 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-amber-600 dark:text-amber-300">Menunggu Review</div>
                <div class="mt-2 text-3xl font-black text-amber-600 dark:text-amber-200">{{ $kpi['review'] }}</div>
                <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">Perlu persetujuan sebelum tayang</div>
            </div>
            <div class="rounded-2xl border border-emerald-200/80 dark:border-emerald-500/30 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-300">Approved &amp; Tayang</div>
                <div class="mt-2 text-3xl font-black text-emerald-600 dark:text-emerald-200">{{ $kpi['approved_or_published'] }}</div>
                <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">Siap publikasi &amp; sudah live</div>
            </div>
        </div>

        {{-- Toolbar: View Switcher + Filters --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-4 shadow-sm flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex items-center rounded-xl bg-slate-100 dark:bg-[#041428] p-1 gap-1">
                @foreach(['kanban' => '🗂️ Kanban Board', 'calendar' => '📅 Kalender Jadwal', 'table' => '📋 Tabel'] as $modeKey => $modeLabel)
                    <button type="button"
                            wire:click="setViewMode('{{ $modeKey }}')"
                            class="px-3.5 py-2 rounded-lg text-xs font-extrabold transition {{ $viewMode === $modeKey ? 'bg-[#061E3A] text-[#F4D57B] shadow dark:bg-[#D4AF37] dark:text-[#041428]' : 'text-slate-600 dark:text-slate-300 hover:text-[#061E3A] dark:hover:text-white' }}">
                        {{ $modeLabel }}
                    </button>
                @endforeach
            </div>

            @if($viewMode !== 'table')
                <div class="flex flex-wrap items-center gap-2">
                    <select wire:model.live="platformFilter"
                            class="rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs font-bold text-slate-700 dark:text-slate-200">
                        <option value="all">Semua Platform</option>
                        @foreach(\App\Models\ContentPlan::allPlatformOptions() as $pVal => $pLabel)
                            <option value="{{ $pVal }}">{{ $pLabel }}</option>
                        @endforeach
                    </select>

                    <input type="search"
                           wire:model.live.debounce.300ms="searchQuery"
                           placeholder="Cari judul, brief, copywriter, PIC..."
                           class="w-56 rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs text-slate-800 dark:text-white">
                </div>
            @endif
        </div>

        @php
            $platformBadge = static fn (string $platform): array => match (strtolower(trim($platform))) {
                'instagram' => ['label' => 'Instagram', 'class' => 'bg-pink-100 text-pink-800 dark:bg-pink-500/20 dark:text-pink-200'],
                'tiktok' => ['label' => 'TikTok', 'class' => 'bg-slate-900 text-white dark:bg-white/20 dark:text-white'],
                'youtube' => ['label' => 'YouTube', 'class' => 'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-200'],
                'facebook' => ['label' => 'Facebook', 'class' => 'bg-blue-100 text-blue-800 dark:bg-blue-500/20 dark:text-blue-200'],
                'threads' => ['label' => 'Threads', 'class' => 'bg-zinc-200 text-zinc-800 dark:bg-zinc-600/40 dark:text-zinc-100'],
                'linkedin' => ['label' => 'LinkedIn', 'class' => 'bg-sky-100 text-sky-800 dark:bg-sky-500/20 dark:text-sky-200'],
                'x / twitter', 'x', 'twitter' => ['label' => 'X / Twitter', 'class' => 'bg-slate-200 text-slate-800 dark:bg-slate-700 dark:text-slate-100'],
                'whatsapp channel', 'whatsapp' => ['label' => 'WhatsApp Channel', 'class' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-200'],
                default => ['label' => $platform !== '' ? $platform : 'Sosial Media', 'class' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-500/20 dark:text-indigo-200'],
            };
        @endphp

        {{-- MODE 1: KANBAN BOARD --}}
        @if($viewMode === 'kanban')
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-4 items-start">
                @foreach($kanbanColumns as $statusKey => $colMeta)
                    @php
                        $colItems = $filteredPlans->where('status', $statusKey)->values();
                    @endphp
                    <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-slate-50/90 dark:bg-[#041428]/80 p-3 space-y-3 border-t-4 {{ $colMeta['accent'] }}">
                        <div class="flex items-center justify-between px-1">
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#061E3A] dark:text-white">
                                {{ $colMeta['label'] }}
                            </h3>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-black {{ $colMeta['badge'] }}">
                                {{ $colItems->count() }}
                            </span>
                        </div>

                        <div class="space-y-3 min-h-[160px]">
                            @forelse($colItems as $plan)
                                @php
                                    $planPlatforms = $plan->resolvedPlatforms();
                                    $formatLbl = $plan->formatLabel();
                                    $dl = $plan->deadlineMeta();
                                @endphp
                                <div class="rounded-xl border border-slate-200/90 dark:border-white/10 bg-white dark:bg-[#061E3A] p-3.5 shadow-sm hover:shadow-md transition space-y-2.5"
                                     style="border-left: 4px solid {{ $dl['card_border_left'] }};">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-1">
                                            @foreach($planPlatforms as $plName)
                                                @php $pb = $platformBadge($plName); @endphp
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $pb['class'] }}">
                                                    {{ $pb['label'] }}
                                                </span>
                                            @endforeach
                                            @if($formatLbl)
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                                    {{ $formatLbl }}
                                                </span>
                                            @endif
                                        </div>
                                        <span class="text-[10px] font-bold text-slate-400 shrink-0">
                                            📅 {{ $plan->scheduled_date?->format('d M') ?? '-' }}
                                        </span>
                                    </div>

                                    <div>
                                        <span style="display:inline-block;padding:2px 8px;border-radius:9999px;font-size:10px;font-weight:800;background:{{ $dl['bg'] }};color:{{ $dl['color'] }};border:1px solid {{ $dl['border'] }};">
                                            {{ $dl['label'] }}
                                        </span>
                                    </div>

                                    <a href="{{ \App\Filament\Resources\ContentPlans\ContentPlanResource::getUrl('edit', ['record' => $plan]) }}"
                                       class="block font-extrabold text-sm text-[#061E3A] dark:text-white hover:text-[#D4AF37] transition leading-snug">
                                        {{ $plan->title }}
                                    </a>

                                    @if(filled($plan->copywriting_text) || filled($plan->brief))
                                        <p class="text-[11px] text-slate-500 dark:text-slate-300 line-clamp-2 leading-relaxed">
                                            {{ $plan->copywriting_text ?: $plan->brief }}
                                        </p>
                                    @endif

                                    <div class="pt-2 border-t border-slate-100 dark:border-white/10 flex items-center justify-between gap-2 text-[11px]">
                                        <div class="min-w-0 space-y-0.5">
                                            <div class="font-semibold text-slate-600 dark:text-slate-300 truncate">
                                                👤 {{ $plan->pic?->name ?? 'Tanpa PIC' }}
                                            </div>
                                            @if($plan->copywriter)
                                                <div class="font-semibold text-indigo-700 dark:text-indigo-300 truncate text-[10.5px]">
                                                    ✍️ {{ $plan->copywriter->name }}
                                                </div>
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <button type="button"
                                                    wire:click="openPreview({{ $plan->id }})"
                                                    data-testid="kanban-preview-btn-{{ $plan->id }}"
                                                    style="display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:9999px;font-size:10.5px;font-weight:700;background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;cursor:pointer;">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                                <span>Preview</span>
                                            </button>
                                            <a href="{{ \App\Filament\Resources\ContentPlans\ContentPlanResource::getUrl('edit', ['record' => $plan]) }}"
                                               class="font-extrabold text-[#9A7412] dark:text-[#F4D57B] hover:underline">
                                                Edit
                                            </a>
                                        </div>
                                    </div>

                                    {{-- Quick Status Move --}}
                                    <div>
                                        <select wire:change="moveStatus({{ $plan->id }}, $event.target.value)"
                                                class="w-full rounded-lg border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-2 py-1 text-[11px] font-bold text-slate-700 dark:text-slate-200">
                                            @foreach($kanbanColumns as $optKey => $optMeta)
                                                <option value="{{ $optKey }}" @selected($plan->status === $optKey)>
                                                    Pindah: {{ $optMeta['label'] }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            @empty
                                <div class="rounded-xl border border-dashed border-slate-200 dark:border-white/10 p-6 text-center text-[11px] text-slate-400">
                                    Kosong
                                </div>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>

        {{-- MODE 2: INTERACTIVE MONTHLY CALENDAR --}}
        @elseif($viewMode === 'calendar')
            <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-white/10 flex flex-wrap items-center justify-between gap-3">
                    <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">
                        📅 Jadwal Tayang — {{ $calendarTitle }}
                    </h3>
                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="previousMonth"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-100 dark:bg-white/10 hover:bg-slate-200 dark:hover:bg-white/20">
                            ← Bulan Lalu
                        </button>
                        <button type="button" wire:click="goToToday"
                                class="px-3 py-1.5 rounded-lg text-xs font-extrabold bg-[#D4AF37] text-[#041428]">
                            Hari Ini
                        </button>
                        <button type="button" wire:click="nextMonth"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-100 dark:bg-white/10 hover:bg-slate-200 dark:hover:bg-white/20">
                            Bulan Depan →
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-7 border-b border-slate-100 dark:border-white/10 bg-slate-50 dark:bg-[#041428] text-center text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-300">
                    @foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dayName)
                        <div class="py-2.5">{{ $dayName }}</div>
                    @endforeach
                </div>

                <div class="grid grid-cols-7 divide-x divide-y divide-slate-100 dark:divide-white/10">
                    @foreach($calendarDays as $cell)
                        <div class="min-h-[112px] p-2 {{ $cell['isCurrentMonth'] ? 'bg-white dark:bg-[#061E3A]' : 'bg-slate-50/70 dark:bg-[#041428]/50 opacity-60' }}">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="w-6 h-6 rounded-full inline-flex items-center justify-center text-xs font-extrabold {{ $cell['isToday'] ? 'bg-[#D4AF37] text-[#041428]' : 'text-slate-600 dark:text-slate-300' }}">
                                    {{ $cell['day'] }}
                                </span>
                                @if($cell['plans']->isNotEmpty())
                                    <span class="text-[10px] font-bold text-slate-400">{{ $cell['plans']->count() }} konten</span>
                                @endif
                            </div>

                            <div class="space-y-1">
                                @foreach($cell['plans'] as $plan)
                                    @php
                                        $planPlatforms = $plan->resolvedPlatforms();
                                        $firstPlatform = $planPlatforms[0] ?? 'Instagram';
                                        $extraCount = max(0, count($planPlatforms) - 1);
                                        $pb = $platformBadge($firstPlatform);
                                        $fmt = $plan->formatLabel();
                                        $dl = $plan->deadlineMeta();
                                    @endphp
                                    <div class="flex items-center gap-1">
                                        <button type="button"
                                                wire:click="openPreview({{ $plan->id }})"
                                                class="flex-1 text-left rounded-lg px-2 py-1 text-[10px] font-bold truncate transition hover:brightness-95 {{ $pb['class'] }}"
                                                style="border-left: 3px solid {{ $dl['card_border_left'] }};"
                                                title="Preview: {{ $plan->title }} | {{ $dl['label'] }} | Platform: {{ implode(', ', $planPlatforms) }}{{ $fmt ? ' | Format: ' . $fmt : '' }}{{ $plan->copywriter ? ' | Copywriter: ' . $plan->copywriter->name : '' }}">
                                            {{ $pb['label'] }}{{ $extraCount > 0 ? ' +' . $extraCount : '' }}: {{ $plan->title }}
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

        {{-- MODE 3: TABLE VIEW --}}
        @else
            <div>
                {{ $this->table }}
            </div>
        @endif
    </div>

    {{-- MODAL PREVIEW KONTEN UNTUK EDITOR & DESAINER --}}
    @if($previewPlan)
        @php
            $pPlatforms = $previewPlan->resolvedPlatforms();
            $pFormat = $previewPlan->formatLabel();
            $pStatusLabel = \App\Models\ContentPlan::STATUS_OPTIONS[$previewPlan->status] ?? strtoupper((string) $previewPlan->status);
            $pDeadline = $previewPlan->deadlineMeta();
            $pAttachments = is_array($previewPlan->reference_attachments) ? $previewPlan->reference_attachments : [];
            $pRefLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $previewPlan->reference_links))));
        @endphp
        <div
            style="position: fixed; inset: 0; z-index: 99999; background: rgba(4, 20, 40, 0.65); display: flex; align-items: center; justify-content: center; padding: 16px;"
            wire:click.self="closePreview"
            @keydown.escape.window="$wire.closePreview()"
        >
            <div style="width: 92vw; max-width: 960px; max-height: 90vh; background: #ffffff; border-radius: 18px; border: 1px solid #cbd5e1; box-shadow: 0 25px 50px -12px rgba(6, 30, 58, 0.35); overflow: hidden; display: flex; flex-direction: column;">
                {{-- Header Navy --}}
                <div style="flex-shrink: 0; background: linear-gradient(135deg, #041428 0%, #061E3A 65%, #0b2d56 100%); color: #ffffff; padding: 20px 26px; border-bottom: 3px solid #D4AF37; display: flex; align-items: flex-start; justify-content: space-between; gap: 14px;">
                    <div style="min-width: 0; flex: 1;">
                        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-bottom: 8px;">
                            <span style="padding: 3px 10px; border-radius: 9999px; font-size: 10.5px; font-weight: 800; background: #D4AF37; color: #041428;">
                                {{ $pStatusLabel }}
                            </span>
                            <span style="padding: 3px 10px; border-radius: 9999px; font-size: 10.5px; font-weight: 800; background: {{ $pDeadline['bg'] }}; color: {{ $pDeadline['color'] }}; border: 1px solid {{ $pDeadline['border'] }};">
                                {{ $pDeadline['label'] }}
                            </span>
                            @if($pFormat)
                                <span style="padding: 3px 10px; border-radius: 9999px; font-size: 10.5px; font-weight: 700; background: rgba(255,255,255,0.14); color: #F4D57B; border: 1px solid rgba(212,175,55,0.4);">
                                    {{ $pFormat }}
                                </span>
                            @endif
                            @foreach($pPlatforms as $pl)
                                <span style="padding: 3px 9px; border-radius: 9999px; font-size: 10.5px; font-weight: 700; background: rgba(255,255,255,0.1); color: #e2e8f0;">
                                    {{ $pl }}
                                </span>
                            @endforeach
                        </div>

                        <h3 style="margin: 0; font-size: 18px; font-weight: 800; color: #ffffff; line-height: 1.3;">
                            {{ $previewPlan->title }}
                        </h3>

                        <div style="margin-top: 8px; display: flex; flex-wrap: wrap; gap: 14px; font-size: 11.5px; color: #cbd5e1;">
                            <span>📅 Jadwal: <strong style="color: #ffffff;">{{ $previewPlan->scheduled_date?->format('d M Y') ?? 'Belum dijadwalkan' }}</strong></span>
                            <span>👤 PIC: <strong style="color: #ffffff;">{{ $previewPlan->pic?->name ?? '-' }}</strong></span>
                            <span>✍️ Copywriter: <strong style="color: #F4D57B;">{{ $previewPlan->copywriter?->name ?? '-' }}</strong></span>
                        </div>
                    </div>

                    <button
                        type="button"
                        wire:click="closePreview"
                        style="background: rgba(255,255,255,0.12); border: none; color: #ffffff; width: 30px; height: 30px; border-radius: 8px; cursor: pointer; font-weight: 700; flex-shrink: 0;"
                    >✕</button>
                </div>

                {{-- Body Scrollable --}}
                <div style="flex: 1 1 auto; min-height: 0; overflow-y: auto; padding: 24px 28px; display: flex; flex-direction: column; gap: 18px; background: #ffffff;">
                    {{-- Blok Naskah Copywriting --}}
                    <div style="flex-shrink: 0; border: 1px solid #e2e8f0; border-radius: 12px; background: #ffffff; padding: 14px 16px;">
                        <div style="margin-bottom: 10px; display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                            <span style="font-size: 12.5px; font-weight: 800; color: #061E3A;">✍️ Naskah Copywriting (Hook, Script &amp; Caption)</span>
                            @if(filled($previewPlan->copywriting_text))
                                <button
                                    type="button"
                                    x-data="{ copied: false, text: @js((string) $previewPlan->copywriting_text) }"
                                    @click="navigator.clipboard.writeText(text); copied = true; setTimeout(() => copied = false, 2000)"
                                    style="padding: 5px 11px; border-radius: 8px; border: 1px solid #bfdbfe; background: #eff6ff; color: #1d4ed8; font-size: 11px; font-weight: 700; cursor: pointer;"
                                    x-text="copied ? '✓ Tersalin' : '📋 Salin Teks'"
                                ></button>
                            @endif
                        </div>
                        @if(filled($previewPlan->copywriting_text))
                            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 16px; min-height: 80px; white-space: pre-wrap; word-break: break-word; line-height: 1.65; color: #0f172a; font-size: 14px;">{{ $previewPlan->copywriting_text }}</div>
                        @else
                            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 16px; min-height: 80px; color: #94a3b8; font-style: italic; font-size: 13.5px;">Belum ada naskah / brief yang diisi.</div>
                        @endif
                    </div>

                    {{-- Blok Catatan Brief Visual / Arahan Produksi --}}
                    <div style="flex-shrink: 0; border: 1px solid #e2e8f0; border-radius: 12px; background: #ffffff; padding: 14px 16px;">
                        <div style="margin-bottom: 10px; display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                            <span style="font-size: 12.5px; font-weight: 800; color: #061E3A;">🎬 Catatan Brief Visual / Arahan Produksi</span>
                            @if(filled($previewPlan->brief))
                                <button
                                    type="button"
                                    x-data="{ copied: false, text: @js((string) $previewPlan->brief) }"
                                    @click="navigator.clipboard.writeText(text); copied = true; setTimeout(() => copied = false, 2000)"
                                    style="padding: 5px 11px; border-radius: 8px; border: 1px solid #fde68a; background: #fffbeb; color: #92400e; font-size: 11px; font-weight: 700; cursor: pointer;"
                                    x-text="copied ? '✓ Tersalin' : '📋 Salin Brief'"
                                ></button>
                            @endif
                        </div>
                        @if(filled($previewPlan->brief))
                            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 16px; min-height: 80px; white-space: pre-wrap; word-break: break-word; line-height: 1.65; color: #0f172a; font-size: 14px;">{{ $previewPlan->brief }}</div>
                        @else
                            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 16px; min-height: 80px; color: #94a3b8; font-style: italic; font-size: 13.5px;">Belum ada naskah / brief yang diisi.</div>
                        @endif
                    </div>

                    {{-- Blok Aset & Referensi --}}
                    <div style="flex-shrink: 0; border: 1px solid #e2e8f0; border-radius: 12px; background: #ffffff; padding: 14px 16px; display: flex; flex-direction: column; gap: 12px;">
                        <div style="font-size: 12px; font-weight: 800; color: #061E3A;">📎 Aset &amp; Referensi Inspirasi</div>

                        {{-- Link Asset --}}
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; padding: 8px 12px; background: #f8fafc; border-radius: 10px; border: 1px solid #e2e8f0;">
                            <div style="min-width: 0; flex: 1;">
                                <div style="font-size: 10.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Link Asset Produksi</div>
                                @if(filled($previewPlan->asset_url))
                                    <div style="font-size: 12px; color: #1d4ed8; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ $previewPlan->asset_url }}</div>
                                @else
                                    <div style="font-size: 12px; color: #94a3b8;">Belum ada link asset</div>
                                @endif
                            </div>
                            @if(filled($previewPlan->asset_url))
                                <div style="display: flex; align-items: center; gap: 6px;">
                                    <button
                                        type="button"
                                        x-data="{ copied: false, url: @js((string) $previewPlan->asset_url) }"
                                        @click="navigator.clipboard.writeText(url); copied = true; setTimeout(() => copied = false, 2000)"
                                        style="padding: 5px 9px; border-radius: 7px; border: 1px solid #cbd5e1; background: #ffffff; color: #334155; font-size: 11px; font-weight: 700; cursor: pointer;"
                                        x-text="copied ? '✓ Tersalin' : 'Salin URL'"
                                    ></button>
                                    <a href="{{ $previewPlan->asset_url }}" target="_blank" rel="noopener noreferrer"
                                       style="padding: 5px 10px; border-radius: 7px; background: #061E3A; color: #F4D57B; font-size: 11px; font-weight: 700; text-decoration: none;">
                                        ↗ Buka
                                    </a>
                                </div>
                            @endif
                        </div>

                        {{-- Link Referensi --}}
                        @if($pRefLines !== [])
                            <div style="padding: 10px 12px; background: #f8fafc; border-radius: 10px; border: 1px solid #e2e8f0; display: flex; flex-direction: column; gap: 6px;">
                                <div style="font-size: 10.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Link Referensi</div>
                                @foreach($pRefLines as $refLine)
                                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                                        <span style="font-size: 12px; color: #0f172a; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ $refLine }}</span>
                                        @if(str_starts_with($refLine, 'http://') || str_starts_with($refLine, 'https://'))
                                            <div style="display: flex; align-items: center; gap: 5px; flex-shrink: 0;">
                                                <button
                                                    type="button"
                                                    x-data="{ copied: false, url: @js($refLine) }"
                                                    @click="navigator.clipboard.writeText(url); copied = true; setTimeout(() => copied = false, 2000)"
                                                    style="padding: 3px 8px; border-radius: 6px; border: 1px solid #cbd5e1; background: #ffffff; color: #334155; font-size: 10.5px; font-weight: 700; cursor: pointer;"
                                                    x-text="copied ? '✓ Tersalin' : 'Salin'"
                                                ></button>
                                                <a href="{{ $refLine }}" target="_blank" rel="noopener noreferrer"
                                                   style="padding: 3px 8px; border-radius: 6px; background: #eff6ff; border: 1px solid #bfdbfe; color: #1d4ed8; font-size: 10.5px; font-weight: 700; text-decoration: none;">
                                                    ↗ Buka
                                                </a>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        {{-- Lampiran File Referensi --}}
                        @if($pAttachments !== [])
                            <div>
                                <div style="font-size: 10.5px; font-weight: 700; color: #64748b; text-transform: uppercase; margin-bottom: 6px;">Lampiran File Referensi</div>
                                <div style="display: flex; flex-wrap: wrap; gap: 12px;">
                                    @foreach($pAttachments as $att)
                                        @php
                                            $attUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($att);
                                            $ext = strtolower(pathinfo((string) $att, PATHINFO_EXTENSION));
                                            $isImg = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
                                        @endphp
                                        <a href="{{ $attUrl }}" target="_blank" rel="noopener noreferrer"
                                           style="display: inline-flex; flex-direction: column; gap: 6px; padding: 8px; border-radius: 10px; border: 1px solid #cbd5e1; background: #f8fafc; text-decoration: none; color: #061E3A; font-size: 11.5px; font-weight: 700; max-width: 180px;">
                                            @if($isImg)
                                                <img src="{{ $attUrl }}" alt="Referensi" style="width: 160px; height: 120px; border-radius: 8px; object-fit: cover; border: 1px solid #cbd5e1; display: block;" />
                                            @else
                                                <div style="width: 160px; height: 60px; border-radius: 8px; background: #eff6ff; border: 1px solid #bfdbfe; display: flex; align-items: center; justify-content: center; font-size: 22px;">📄</div>
                                            @endif
                                            <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ basename((string) $att) }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Footer --}}
                <div style="flex-shrink: 0; padding: 14px 26px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: flex-end; gap: 8px;">
                    <button
                        type="button"
                        wire:click="closePreview"
                        style="padding: 8px 16px; border-radius: 10px; border: 1px solid #cbd5e1; background: #ffffff; color: #334155; font-size: 12.5px; font-weight: 700; cursor: pointer;"
                    >
                        Tutup
                    </button>
                    <a
                        href="{{ \App\Filament\Resources\ContentPlans\ContentPlanResource::getUrl('edit', ['record' => $previewPlan]) }}"
                        style="padding: 8px 16px; border-radius: 10px; background: #061E3A; color: #F4D57B; font-size: 12.5px; font-weight: 800; text-decoration: none;"
                    >
                        ✏️ Edit Konten
                    </a>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
