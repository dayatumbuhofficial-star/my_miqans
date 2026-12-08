@php
    $settings = $widget->settings ?? [];
    $title = $settings['title'] ?? 'Mentor & Kreator Terbaik MIQA';
    $subtitle = $settings['subtitle'] ?? '';
    $sourceMode = $settings['source_mode'] ?? 'auto';
    $limit = max(1, (int) ($settings['limit'] ?? 6));

    $cards = [];

    if ($sourceMode === 'manual') {
        $manualItems = is_array($settings['mentors'] ?? null)
            ? array_values(array_filter($settings['mentors'], 'is_array'))
            : [];
        foreach ($manualItems as $item) {
            $rawPhoto = $item['photo'] ?? null;
            $photo = is_string($rawPhoto) && $rawPhoto !== ''
                ? (str_starts_with($rawPhoto, 'http') ? $rawPhoto : asset('storage/' . $rawPhoto))
                : null;
            $cards[] = [
                'name' => $item['name'] ?? 'Mentor MIQA',
                'role' => $item['role'] ?? 'Mentor & Pengajar',
                'bio' => $item['bio'] ?? '',
                'photo' => $photo,
            ];
        }
    } else {
        $users = \App\Models\User::query()
            ->where(function ($q): void {
                $q->whereHas('roles', fn ($rq) => $rq->whereIn('name', ['mentor', 'creator']))
                    ->orWhere('creator_status', 'active');
            })
            ->where(function ($q): void {
                $q->whereNull('creator_status')
                    ->orWhere('creator_status', '!=', 'suspended');
            })
            ->with('roles')
            ->orderByDesc('id')
            ->take($limit)
            ->get();

        foreach ($users as $u) {
            $isMentor = $u->hasRole('mentor');
            $isCreator = $u->hasRole('creator') || $u->creator_status === 'active';
            $roleLabel = match (true) {
                $isMentor && $isCreator => 'Mentor & Kreator MIQA',
                $isMentor => 'Mentor Akademi MIQA',
                default => 'Kreator / Tutor Produk Digital',
            };

            $cards[] = [
                'name' => $u->name,
                'role' => $roleLabel,
                'bio' => (string) ($u->creator_bio ?? ''),
                'photo' => method_exists($u, 'avatarUrl') ? $u->avatarUrl() : null,
            ];
        }
    }
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    @if(filled($title) || filled($subtitle))
        <div class="text-center max-w-3xl mx-auto mb-10">
            @if(filled($title))
                <h2 class="text-2xl sm:text-3xl md:text-4xl font-extrabold tracking-tight">{{ $title }}</h2>
            @endif
            @if(filled($subtitle))
                <p class="mt-3 text-base sm:text-lg opacity-80 leading-relaxed">{{ $subtitle }}</p>
            @endif
        </div>
    @endif

    @if($cards === [])
        <div class="p-8 text-center rounded-2xl border border-dashed border-slate-300 dark:border-slate-700">
            <p class="text-sm opacity-70">Belum ada profil Mentor atau Kreator aktif yang ditampilkan.</p>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($cards as $mentor)
                @php
                    $initials = collect(explode(' ', (string) $mentor['name']))
                        ->filter()
                        ->take(2)
                        ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
                        ->implode('');
                @endphp
                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-white/5 text-slate-900 dark:text-white p-6 shadow-sm hover:shadow-xl transition flex flex-col items-center text-center">
                    @if(!empty($mentor['photo']))
                        <img src="{{ $mentor['photo'] }}" alt="{{ $mentor['name'] }}" class="w-24 h-24 rounded-full object-cover border-4 border-[#D4AF37]/60 shadow-md">
                    @else
                        <div class="w-24 h-24 rounded-full flex items-center justify-center text-2xl font-black bg-[#061E3A] text-[#F4D57B] border-4 border-[#D4AF37]/60 shadow-md">
                            {{ $initials ?: 'M' }}
                        </div>
                    @endif

                    <h3 class="mt-4 text-lg font-extrabold">{{ $mentor['name'] }}</h3>
                    <span class="mt-1 inline-flex items-center px-3 py-0.5 rounded-full text-[11px] font-bold bg-[#D4AF37]/15 text-[#9A7412] dark:text-[#F4D57B]">
                        {{ $mentor['role'] }}
                    </span>

                    @if(filled($mentor['bio']))
                        <p class="mt-3 text-sm text-slate-600 dark:text-slate-300 leading-relaxed line-clamp-4">
                            {{ $mentor['bio'] }}
                        </p>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
