<x-filament-panels::page>
    <div class="space-y-6" x-data="{ copiedCode: null }">
        @if (! $isAlumni)
            {{-- Non-Alumni Locked Information Card --}}
            <div class="rounded-3xl border-2 p-8 sm:p-10 shadow-xl text-white relative overflow-hidden"
                 style="background: linear-gradient(135deg, #041428 0%, #061E3A 55%, #0A2E5C 100%); border-color: rgba(212, 175, 55, 0.65);">
                <div class="max-w-2xl space-y-5 relative z-10">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-extrabold uppercase tracking-wider bg-[#D4AF37]/20 text-[#F4D57B] border border-[#D4AF37]/50">
                        🎓 Eksklusif Alumni MIQANS
                    </span>

                    <h2 class="text-2xl sm:text-3xl font-extrabold text-white leading-tight">
                        Alumni Hub Terbuka Otomatis Setelah Anda Lulus Kelas Batch
                    </h2>

                    <p class="text-sm sm:text-base text-slate-200 leading-relaxed">
                        Halaman <strong class="text-[#F4D57B]">Alumni Hub MIQANS</strong> dirancang khusus bagi para lulusan akademi yang telah menyelesaikan program kelas batch (<span class="font-semibold text-emerald-300">Graduated</span>) dan memperoleh <strong class="text-white">E-Sertifikat resmi MIQA</strong>.
                    </p>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
                        <div class="rounded-2xl bg-white/5 border border-white/10 p-4">
                            <p class="text-xs font-extrabold text-[#F4D57B]">🤝 Direktori Jejaring</p>
                            <p class="text-xs text-slate-300 mt-1">Terhubung dengan alumni lintas batch dari seluruh Indonesia.</p>
                        </div>
                        <div class="rounded-2xl bg-white/5 border border-white/10 p-4">
                            <p class="text-xs font-extrabold text-[#F4D57B]">🎟️ Kupon Khusus Alumni</p>
                            <p class="text-xs text-slate-300 mt-1">Nikmati potongan harga eksklusif untuk program & merchandise.</p>
                        </div>
                        <div class="rounded-2xl bg-white/5 border border-white/10 p-4">
                            <p class="text-xs font-extrabold text-[#F4D57B]">⭐ Kelas & Merch Eksklusif</p>
                            <p class="text-xs text-slate-300 mt-1">Akses Short Class lanjutan dan merchandise khusus alumni.</p>
                        </div>
                    </div>

                    <div class="pt-3 flex flex-wrap items-center gap-3">
                        <a href="{{ url('/miqans/certificates-and-transcripts') }}"
                           class="inline-flex items-center gap-2 px-5 py-3 rounded-xl font-extrabold text-xs sm:text-sm shadow transition hover:brightness-110"
                           style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                            <span>🏆 Cek E-Sertifikat & Rapor Saya</span>
                        </a>

                        <a href="{{ route('storefront.index') }}"
                           class="inline-flex items-center gap-2 px-5 py-3 rounded-xl font-bold text-xs sm:text-sm bg-white/10 hover:bg-white/20 text-white border border-white/20 transition">
                            <span>📚 Jelajahi Program Kelas MIQA</span>
                        </a>
                    </div>
                </div>
            </div>
        @else
            {{-- Alumni Executive Header Banner --}}
            <div class="rounded-3xl border-2 p-6 sm:p-8 shadow-xl text-white flex flex-col md:flex-row md:items-center justify-between gap-5"
                 style="background: linear-gradient(135deg, #041428 0%, #061E3A 55%, #0A2E5C 100%); border-color: rgba(212, 175, 55, 0.65);">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider bg-[#D4AF37] text-[#041428] shadow">
                            ★ Alumni MIQANS
                        </span>
                        @if ($myProfile?->graduation_batch)
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-white/10 text-[#F4D57B] border border-[#D4AF37]/40">
                                {{ $myProfile->graduation_batch }}
                            </span>
                        @endif
                        @if (auth()->user()?->nim)
                            <span class="font-mono px-3 py-1 rounded-full text-xs font-bold bg-white/10 text-slate-200 border border-white/15">
                                {{ auth()->user()->nim }}
                            </span>
                        @endif
                    </div>

                    <h2 class="text-xl sm:text-2xl font-extrabold text-white">
                        Selamat Datang di Alumni Hub, {{ auth()->user()?->name }}!
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-300 max-w-2xl">
                        Jalin silaturahmi lintas batch, perbarui profil jejaring Anda, dan nikmati privilege kupon serta produk eksklusif Alumni MIQANS.
                    </p>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <div class="rounded-2xl bg-white/5 border border-white/10 px-4 py-3 text-center">
                        <span class="block text-[10px] uppercase tracking-wider text-slate-300">Alumni Terdaftar</span>
                        <span class="text-xl font-extrabold text-[#F4D57B]">{{ $alumniDirectory->count() }}</span>
                    </div>
                    <div class="rounded-2xl bg-white/5 border border-white/10 px-4 py-3 text-center">
                        <span class="block text-[10px] uppercase tracking-wider text-slate-300">Kupon Aktif</span>
                        <span class="text-xl font-extrabold text-emerald-300">{{ $alumniCoupons->count() }}</span>
                    </div>
                </div>
            </div>

            {{-- 3 Navigation Tabs --}}
            <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 dark:border-white/10 pb-3">
                <button type="button"
                        wire:click="$set('activeTab', 'directory')"
                        class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition {{ $activeTab === 'directory' ? 'bg-[#061E3A] text-[#F4D57B] border border-[#D4AF37] shadow-sm' : 'bg-white dark:bg-[#061E3A]/60 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-white/10 hover:border-[#D4AF37]' }}">
                    🤝 Direktori Jejaring Alumni
                </button>

                <button type="button"
                        wire:click="$set('activeTab', 'profile')"
                        class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition {{ $activeTab === 'profile' ? 'bg-[#061E3A] text-[#F4D57B] border border-[#D4AF37] shadow-sm' : 'bg-white dark:bg-[#061E3A]/60 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-white/10 hover:border-[#D4AF37]' }}">
                    👤 Profil Alumni Saya
                </button>

                <button type="button"
                        wire:click="$set('activeTab', 'privileges')"
                        class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition {{ $activeTab === 'privileges' ? 'bg-[#061E3A] text-[#F4D57B] border border-[#D4AF37] shadow-sm' : 'bg-white dark:bg-[#061E3A]/60 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-white/10 hover:border-[#D4AF37]' }}">
                    🎁 Privilege Alumni
                </button>
            </div>

            {{-- TAB 1: Direktori Jejaring Alumni --}}
            @if ($activeTab === 'directory')
                <div class="space-y-5">
                    <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-4 shadow-sm flex flex-col sm:flex-row gap-3">
                        <div class="flex-1">
                            <input type="text"
                                   wire:model.live.debounce.300ms="search"
                                   placeholder="Cari alumni berdasarkan Nama, Angkatan/Batch, Profesi, atau Kota..."
                                   class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none">
                        </div>

                        <div class="sm:w-56">
                            <select wire:model.live="batchFilter"
                                    class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm font-semibold text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none">
                                <option value="">Semua Angkatan / Batch</option>
                                @foreach ($availableBatches as $batchName)
                                    <option value="{{ $batchName }}">{{ $batchName }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    @if ($alumniDirectory->isEmpty())
                        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-10 text-center">
                            <p class="text-sm font-bold text-slate-600 dark:text-slate-300">Belum ada profil alumni yang cocok dengan pencarian Anda.</p>
                        </div>
                    @else
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                            @foreach ($alumniDirectory as $alumni)
                                @php
                                    $alumniUser = $alumni->user;
                                    $initials = collect(explode(' ', (string) ($alumniUser?->name ?? 'A')))
                                        ->filter()
                                        ->take(2)
                                        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                        ->implode('');

                                    $igUrl = $alumni->instagram_url;
                                    if ($igUrl && ! str_starts_with($igUrl, 'http://') && ! str_starts_with($igUrl, 'https://')) {
                                        $igUrl = 'https://instagram.com/' . ltrim($igUrl, '@/');
                                    }

                                    $liUrl = $alumni->linkedin_url;
                                    if ($liUrl && ! str_starts_with($liUrl, 'http://') && ! str_starts_with($liUrl, 'https://')) {
                                        $liUrl = 'https://linkedin.com/in/' . ltrim($liUrl, '/');
                                    }
                                @endphp
                                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-5 shadow-sm hover:shadow-md transition flex flex-col justify-between gap-4">
                                    <div class="space-y-3">
                                        <div class="flex items-start gap-3.5">
                                            @if ($alumniUser?->avatarUrl())
                                                <img src="{{ $alumniUser->avatarUrl() }}" alt="{{ $alumniUser->name }}" class="w-12 h-12 rounded-2xl object-cover border-2 border-[#D4AF37]/60 shrink-0">
                                            @else
                                                <div class="w-12 h-12 rounded-2xl flex items-center justify-center font-extrabold text-sm text-[#041428] shrink-0 shadow"
                                                     style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 60%, #C89B2B 100%);">
                                                    {{ $initials ?: 'AM' }}
                                                </div>
                                            @endif

                                            <div class="min-w-0 flex-1">
                                                <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white truncate">
                                                    {{ $alumniUser?->name ?? 'Alumni MIQANS' }}
                                                </h3>
                                                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                                    @if ($alumni->graduation_batch)
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#061E3A] text-[#F4D57B] border border-[#D4AF37]/40">
                                                            {{ $alumni->graduation_batch }}
                                                        </span>
                                                    @endif
                                                    @if ($alumni->city)
                                                        <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-300">
                                                            📍 {{ $alumni->city }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        @if ($alumni->profession)
                                            <p class="text-xs font-bold text-[#C89B2B] dark:text-[#F4D57B]">
                                                💼 {{ $alumni->profession }}
                                            </p>
                                        @endif

                                        @if ($alumni->bio)
                                            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed line-clamp-3">
                                                {{ $alumni->bio }}
                                            </p>
                                        @endif
                                    </div>

                                    <div class="pt-3 border-t border-slate-100 dark:border-white/10 flex flex-wrap items-center gap-2">
                                        @if ($igUrl)
                                            <a href="{{ $igUrl }}" target="_blank" rel="noopener noreferrer"
                                               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-[11px] font-bold bg-pink-50 dark:bg-pink-500/15 text-pink-700 dark:text-pink-300 border border-pink-200 dark:border-pink-400/30 hover:brightness-95 transition">
                                                <span>Instagram ↗</span>
                                            </a>
                                        @endif

                                        @if ($liUrl)
                                            <a href="{{ $liUrl }}" target="_blank" rel="noopener noreferrer"
                                               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-[11px] font-bold bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-400/30 hover:brightness-95 transition">
                                                <span>LinkedIn ↗</span>
                                            </a>
                                        @endif

                                        @if (! $igUrl && ! $liUrl)
                                            <span class="text-[11px] text-slate-400 italic">Belum mencantumkan tautan sosial media</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            {{-- TAB 2: Profil Alumni Saya --}}
            @if ($activeTab === 'profile')
                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 sm:p-8 shadow-sm">
                    <div class="mb-6">
                        <h3 class="text-lg font-extrabold text-[#061E3A] dark:text-white">Perbarui Profil Jejaring Alumni</h3>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-300 mt-1">
                            Lengkapi profil Anda agar sesama Alumni MIQANS lintas angkatan dapat mengenal bidang aktivitas dan berkolaborasi dengan Anda.
                        </p>
                    </div>

                    <form wire:submit="saveProfile" class="space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1.5">Angkatan / Batch Kelulusan</label>
                                <input type="text" wire:model="graduation_batch" placeholder="Contoh: Batch 8"
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none">
                                @error('graduation_batch') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1.5">Domisili / Kota</label>
                                <input type="text" wire:model="city" placeholder="Contoh: Jakarta Selatan"
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none">
                                @error('city') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1.5">Profesi / Aktivitas Saat Ini</label>
                                <input type="text" wire:model="profession" placeholder="Contoh: Pengajar, Trainer Public Speaking, Content Creator"
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none">
                                @error('profession') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1.5">Link Instagram</label>
                                <input type="text" wire:model="instagram_url" placeholder="https://instagram.com/username"
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none">
                                @error('instagram_url') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1.5">Link LinkedIn</label>
                                <input type="text" wire:model="linkedin_url" placeholder="https://linkedin.com/in/username"
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none">
                                @error('linkedin_url') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1.5">Bio Singkat</label>
                                <textarea wire:model="bio" rows="3" placeholder="Ceritakan singkat tentang fokus dakwah, karya, atau bidang kolaborasi Anda..."
                                          class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none"></textarea>
                                @error('bio') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-[#041428]/70 p-4 flex items-center justify-between gap-4">
                            <div>
                                <p class="text-sm font-extrabold text-[#061E3A] dark:text-white">Tampilkan di Direktori Alumni</p>
                                <p class="text-xs text-slate-500 dark:text-slate-300">Nonaktifkan jika Anda ingin menyembunyikan profil dari daftar Direktori Jejaring Alumni.</p>
                            </div>
                            <label class="inline-flex items-center cursor-pointer">
                                <input type="checkbox" wire:model="is_directory_visible" class="h-5 w-5 rounded border-slate-300 text-[#D4AF37] focus:ring-[#D4AF37]">
                            </label>
                        </div>

                        <div class="pt-2">
                            <button type="submit"
                                    class="inline-flex items-center gap-2 px-6 py-3 rounded-xl font-extrabold text-sm shadow transition hover:brightness-110"
                                    style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                <span>💾 Simpan Profil Alumni</span>
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            {{-- TAB 3: Privilege Alumni --}}
            @if ($activeTab === 'privileges')
                <div class="space-y-8">
                    {{-- Kupon Khusus Alumni --}}
                    <div class="space-y-4">
                        <div>
                            <h3 class="text-lg font-extrabold text-[#061E3A] dark:text-white">🎟️ Kupon Promo Khusus Alumni MIQANS</h3>
                            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-300">
                                Salin kode kupon di bawah ini dan gunakan saat checkout untuk menikmati potongan harga eksklusif alumni.
                            </p>
                        </div>

                        @if ($alumniCoupons->isEmpty())
                            <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 text-center text-xs text-slate-500 dark:text-slate-300">
                                Belum ada kupon khusus alumni yang aktif saat ini.
                            </div>
                        @else
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                @foreach ($alumniCoupons as $coupon)
                                    <div class="rounded-2xl border-2 p-5 text-white shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                                         style="background: linear-gradient(135deg, #041428 0%, #061E3A 60%, #0A2E5C 100%); border-color: rgba(212, 175, 55, 0.55);">
                                        <div class="space-y-1.5">
                                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-[#D4AF37]/20 text-[#F4D57B] border border-[#D4AF37]/40">
                                                Khusus Alumni
                                            </span>
                                            <p class="font-mono text-xl font-extrabold tracking-wider text-[#F4D57B]">
                                                {{ $coupon->code }}
                                            </p>
                                            <p class="text-xs text-slate-200 font-semibold">
                                                Diskon
                                                @if ($coupon->discount_type === 'percent')
                                                    {{ number_format((float) $coupon->discount_value, 0) }}%
                                                @else
                                                    Rp {{ number_format((float) $coupon->discount_value, 0, ',', '.') }}
                                                @endif
                                                @if ($coupon->valid_until)
                                                    • Berlaku s/d {{ $coupon->valid_until->format('d M Y') }}
                                                @endif
                                            </p>
                                        </div>

                                        <button type="button"
                                                @click="navigator.clipboard.writeText('{{ $coupon->code }}'); copiedCode = '{{ $coupon->code }}'"
                                                class="px-4 py-2.5 rounded-xl font-extrabold text-xs shadow transition hover:brightness-110 shrink-0"
                                                style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                            <span x-text="copiedCode === '{{ $coupon->code }}' ? '✓ Kode Disalin!' : '📋 Salin Kode'">📋 Salin Kode</span>
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Produk Eksklusif Alumni --}}
                    <div class="space-y-4">
                        <div>
                            <h3 class="text-lg font-extrabold text-[#061E3A] dark:text-white">⭐ Short Class & Merchandise Eksklusif Alumni</h3>
                            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-300">
                                Katalog program lanjutan dan merchandise resmi yang dibuka khusus bagi Alumni MIQANS.
                            </p>
                        </div>

                        @if ($alumniProducts->isEmpty())
                            <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 text-center text-xs text-slate-500 dark:text-slate-300">
                                Belum ada produk eksklusif alumni yang dirilis saat ini. Nantikan informasi terbaru di papan pengumuman!
                            </div>
                        @else
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                                @foreach ($alumniProducts as $product)
                                    <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] overflow-hidden shadow-sm flex flex-col justify-between">
                                        <div class="p-5 space-y-2.5">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-[#041428] text-[#F4D57B] border border-[#D4AF37]/50">
                                                    ★ Eksklusif Alumni
                                                </span>
                                                <span class="text-[11px] font-bold text-slate-500 dark:text-slate-300">
                                                    {{ $product->type === 'merchandise' ? 'Merchandise' : ($product->type === 'short_class' ? 'Short Class' : 'Kelas Batch') }}
                                                </span>
                                            </div>
                                            <h4 class="text-base font-extrabold text-[#061E3A] dark:text-white">{{ $product->name }}</h4>
                                            <p class="text-sm font-extrabold text-[#C89B2B] dark:text-[#F4D57B]">
                                                Rp {{ number_format((float) $product->price, 0, ',', '.') }}
                                            </p>
                                        </div>

                                        <div class="px-5 pb-5">
                                            <a href="{{ route('storefront.show', $product->slug) }}"
                                               class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl font-extrabold text-xs shadow transition hover:brightness-110"
                                               style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                                <span>Lihat Detail & Pesan →</span>
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        @endif
    </div>
</x-filament-panels::page>
