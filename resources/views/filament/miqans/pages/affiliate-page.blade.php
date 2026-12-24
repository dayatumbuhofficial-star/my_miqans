<x-filament-panels::page>
    <div class="space-y-6" x-data="{ copiedKey: null }">
        @if (! $profile || ($profile->status === 'rejected' && $reapplyMode))
            {{-- State 1: Formulir Pendaftaran Program Affiliate MIQANS --}}
            <div class="rounded-3xl border-2 p-6 sm:p-8 shadow-xl text-white flex flex-col lg:flex-row lg:items-center justify-between gap-5"
                 style="background: linear-gradient(135deg, #041428 0%, #061E3A 55%, #0A2E5C 100%); border-color: rgba(212, 175, 55, 0.65);">
                <div class="space-y-2 max-w-3xl">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider bg-[#D4AF37] text-[#041428] shadow">
                        🤝 Daftar Program Affiliate MIQANS
                    </span>
                    <h2 class="text-xl sm:text-2xl font-extrabold text-white">
                        Gabung Menjadi Mitra Affiliate Resmi My MIQANS
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                        Untuk menjaga integritas program dan kenyamanan peserta, setiap calon affiliate wajib melakukan verifikasi identitas (KTP), mencantumkan media sosial aktif, serta menyetujui peraturan & skema komisi sebelum tautan referral Anda diaktifkan oleh Admin.
                    </p>
                </div>

                <div class="rounded-2xl bg-white/10 border border-[#D4AF37]/40 px-5 py-4 shrink-0">
                    <span class="block text-[10px] uppercase tracking-wider text-slate-300">Standar Komisi Program</span>
                    <p class="text-2xl font-extrabold text-[#F4D57B] mt-0.5">
                        {{ rtrim(rtrim(number_format($defaultCommissionRate, 2, '.', ''), '0'), '.') }}%
                    </p>
                    <span class="block text-[11px] text-slate-300">atau sesuai rate khusus produk</span>
                </div>
            </div>

            <form wire:submit="submitAffiliateRegistration" class="space-y-6">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    {{-- Kiri: Identitas KTP + Media Sosial --}}
                    <div class="lg:col-span-7 space-y-6">
                        {{-- Verifikasi KTP --}}
                        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                            <div>
                                <h3 class="text-base sm:text-lg font-extrabold text-[#061E3A] dark:text-white">
                                    1. Verifikasi Identitas (KTP)
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-300 mt-0.5">
                                    Unggah foto KTP yang jelas & terbaca. Data Anda hanya digunakan tim verifikasi MIQA dan tidak dipublikasikan.
                                </p>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1.5">
                                    Upload Foto KTP <span class="text-rose-500">*</span>
                                </label>
                                <div class="rounded-xl border-2 border-dashed border-slate-300 dark:border-white/20 bg-slate-50/70 dark:bg-[#041428] p-4">
                                    <input type="file" wire:model="ktp_file" accept="image/jpeg,image/png,image/webp"
                                           class="block w-full text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-extrabold file:bg-[#061E3A] file:text-[#F4D57B] hover:file:brightness-110 cursor-pointer">
                                    <p class="text-[11px] text-slate-400 mt-2">Format JPG, PNG, atau WebP • Maksimal 4 MB</p>

                                    <div wire:loading wire:target="ktp_file" class="mt-2 text-xs font-semibold text-amber-600">
                                        Mengunggah pratinjau KTP...
                                    </div>

                                    @if ($ktp_file && method_exists($ktp_file, 'temporaryUrl'))
                                        <div class="mt-3">
                                            <img src="{{ $ktp_file->temporaryUrl() }}" alt="Preview KTP" class="max-h-44 rounded-xl border border-slate-200 shadow-sm object-contain">
                                        </div>
                                    @elseif ($profile?->ktpUrl())
                                        <div class="mt-3">
                                            <p class="text-[11px] text-slate-400 mb-1">Foto KTP sebelumnya:</p>
                                            <img src="{{ $profile->ktpUrl() }}" alt="KTP Tersimpan" class="max-h-40 rounded-xl border border-slate-200 shadow-sm object-contain">
                                        </div>
                                    @endif
                                </div>
                                @error('ktp_file') <p class="text-xs text-rose-500 mt-1.5 font-semibold">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">
                                    NIK (Opsional)
                                </label>
                                <input type="text" wire:model="nik" maxlength="32" placeholder="16 digit NIK sesuai KTP"
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none">
                                @error('nik') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        {{-- Media Sosial Aktif --}}
                        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                            <div>
                                <h3 class="text-base sm:text-lg font-extrabold text-[#061E3A] dark:text-white">
                                    2. Akun Media Sosial Aktif
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-300 mt-0.5">
                                    Cantumkan <strong class="text-[#061E3A] dark:text-[#F4D57B]">minimal 1 akun media sosial aktif</strong> yang akan digunakan untuk mempromosikan program MIQANS.
                                </p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Instagram</label>
                                    <input type="text" wire:model="social_instagram" placeholder="@username atau URL profil IG"
                                           class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3.5 py-2.5 text-sm text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">TikTok</label>
                                    <input type="text" wire:model="social_tiktok" placeholder="@username atau URL profil TikTok"
                                           class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3.5 py-2.5 text-sm text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">YouTube</label>
                                    <input type="text" wire:model="social_youtube" placeholder="URL channel YouTube"
                                           class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3.5 py-2.5 text-sm text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Lainnya (Threads / FB / Blog)</label>
                                    <input type="text" wire:model="social_other" placeholder="URL media sosial / website lainnya"
                                           class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3.5 py-2.5 text-sm text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none">
                                </div>
                            </div>
                            @error('social_instagram') <p class="text-xs text-rose-500 font-semibold">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Kanan: Peraturan, Skema Komisi & Persetujuan --}}
                    <div class="lg:col-span-5 space-y-6">
                        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                            <div>
                                <h3 class="text-base sm:text-lg font-extrabold text-[#061E3A] dark:text-white">
                                    3. Peraturan & Skema Komisi
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-300 mt-0.5">
                                    Mohon baca dan centang persetujuan sebelum mengirim pendaftaran.
                                </p>
                            </div>

                            <div class="rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] p-4 max-h-56 overflow-y-auto text-xs text-slate-700 dark:text-slate-200 leading-relaxed space-y-1.5">
                                {!! nl2br(e($rulesText)) !!}
                            </div>

                            <div class="rounded-xl border border-amber-200 dark:border-[#D4AF37]/40 bg-amber-50/80 dark:bg-[#041428] p-4 space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-extrabold text-amber-900 dark:text-[#F4D57B]">Ringkasan Skema Komisi</span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-[#061E3A] text-[#F4D57B]">
                                        Default {{ rtrim(rtrim(number_format($defaultCommissionRate, 2, '.', ''), '0'), '.') }}%
                                    </span>
                                </div>
                                <p class="text-xs text-amber-800 dark:text-slate-300 leading-relaxed">
                                    Komisi dihitung dari transaksi lunas (Paid) menggunakan link referral Anda (cookie aktif 30 hari). Minimal pencairan saldo adalah <strong>Rp {{ number_format($minPayout, 0, ',', '.') }}</strong>.
                                </p>
                            </div>

                            <div class="space-y-3 pt-1">
                                <label class="flex items-start gap-2.5 cursor-pointer">
                                    <input type="checkbox" wire:model="agree_rules"
                                           class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[#061E3A] focus:ring-[#D4AF37]">
                                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">
                                        Saya telah membaca, memahami, dan menyetujui seluruh <strong class="text-[#061E3A] dark:text-[#F4D57B]">Peraturan Program Affiliate MIQANS</strong>.
                                    </span>
                                </label>
                                @error('agree_rules') <p class="text-xs text-rose-500 font-semibold">{{ $message }}</p> @enderror

                                <label class="flex items-start gap-2.5 cursor-pointer">
                                    <input type="checkbox" wire:model="agree_commission"
                                           class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[#061E3A] focus:ring-[#D4AF37]">
                                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">
                                        Saya menyetujui <strong class="text-[#061E3A] dark:text-[#F4D57B]">skema perhitungan dan ketentuan pencairan komisi</strong> yang berlaku.
                                    </span>
                                </label>
                                @error('agree_commission') <p class="text-xs text-rose-500 font-semibold">{{ $message }}</p> @enderror
                            </div>

                            <div class="pt-2 flex flex-col gap-2">
                                <button type="submit"
                                        wire:loading.attr="disabled"
                                        class="w-full py-3 px-5 rounded-xl text-sm font-extrabold shadow-lg transition hover:brightness-110 cursor-pointer"
                                        style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                    <span wire:loading.remove wire:target="submitAffiliateRegistration">🚀 Kirim Pendaftaran Affiliate</span>
                                    <span wire:loading wire:target="submitAffiliateRegistration">Mengirim Pendaftaran...</span>
                                </button>

                                @if ($profile && $profile->status === 'rejected')
                                    <button type="button" wire:click="$set('reapplyMode', false)"
                                            class="w-full py-2 px-4 rounded-xl text-xs font-bold border border-slate-300 text-slate-600 hover:bg-slate-50 transition">
                                        Batal
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        @elseif ($profile->status !== 'active')
            {{-- State 2: Menunggu Verifikasi / Ditolak / Nonaktif (Link Referral Belum Aktif) --}}
            @php
                [$badgeBg, $badgeText, $badgeBorder, $statusTitle, $statusDesc] = match ($profile->status) {
                    'pending' => [
                        'bg-amber-50 dark:bg-amber-950/30',
                        'text-amber-800 dark:text-amber-200',
                        'border-amber-300 dark:border-amber-500/40',
                        '⏳ Pendaftaran Affiliate Sedang Ditinjau Admin',
                        'Terima kasih telah mendaftar Program Affiliate MIQANS. Tim Admin MIQA sedang memverifikasi foto KTP dan akun media sosial Anda. Link referral akan langsung aktif begitu pendaftaran disetujui.',
                    ],
                    'rejected' => [
                        'bg-rose-50 dark:bg-rose-950/30',
                        'text-rose-800 dark:text-rose-200',
                        'border-rose-300 dark:border-rose-500/40',
                        '✕ Pendaftaran Affiliate Belum Dapat Disetujui',
                        'Mohon maaf, pengajuan affiliate Anda belum dapat disetujui oleh Admin MIQA. Silakan periksa catatan di bawah ini lalu ajukan ulang dengan data yang lengkap dan jelas.',
                    ],
                    default => [
                        'bg-slate-100 dark:bg-white/5',
                        'text-slate-700 dark:text-slate-200',
                        'border-slate-300 dark:border-white/15',
                        '⏸ Akun Affiliate Saat Ini Nonaktif',
                        'Status akun affiliate Anda sedang dinonaktifkan sementara oleh Admin MIQA. Hubungi tim admin apabila Anda memerlukan aktivasi kembali.',
                    ],
                };
            @endphp

            <div class="rounded-3xl border-2 {{ $badgeBorder }} {{ $badgeBg }} p-6 sm:p-8 shadow-sm space-y-5">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-2 max-w-2xl">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider bg-white/80 dark:bg-[#061E3A] {{ $badgeText }} border {{ $badgeBorder }}">
                            Status: {{ \App\Models\AffiliateProfile::STATUS_LABELS[$profile->status] ?? ucfirst($profile->status) }}
                        </span>
                        <h2 class="text-xl sm:text-2xl font-extrabold text-[#061E3A] dark:text-white">{{ $statusTitle }}</h2>
                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">{{ $statusDesc }}</p>
                    </div>

                    @if ($profile->status === 'rejected')
                        <button type="button" wire:click="$set('reapplyMode', true)"
                                class="px-5 py-3 rounded-xl text-xs sm:text-sm font-extrabold shadow transition hover:brightness-110 shrink-0"
                                style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                            ✏️ Perbaiki & Ajukan Ulang
                        </button>
                    @endif
                </div>

                @if (filled($profile->notes))
                    <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200 dark:border-white/10 p-4">
                        <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Catatan dari Tim Admin MIQA</span>
                        <p class="text-sm font-semibold text-[#061E3A] dark:text-white mt-1">{{ $profile->notes }}</p>
                    </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2">
                    <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200 dark:border-white/10 p-4">
                        <span class="text-[11px] font-bold uppercase text-slate-400">Tanggal Pengajuan</span>
                        <p class="text-sm font-extrabold text-[#061E3A] dark:text-white mt-1">
                            {{ $profile->created_at?->format('d M Y, H:i') ?? '-' }} WIB
                        </p>
                    </div>

                    <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200 dark:border-white/10 p-4">
                        <span class="text-[11px] font-bold uppercase text-slate-400">Berkas KTP</span>
                        <p class="text-sm font-extrabold text-emerald-600 mt-1">
                            {{ $profile->ktp_path ? '✓ Terunggah' : 'Belum diunggah' }}
                        </p>
                    </div>

                    <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200 dark:border-white/10 p-4">
                        <span class="text-[11px] font-bold uppercase text-slate-400">Media Sosial Terdaftar</span>
                        <div class="mt-1 flex flex-wrap gap-1.5">
                            @foreach ((array) ($profile->social_media_accounts ?? []) as $platform => $handle)
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 dark:bg-white/10 text-[#061E3A] dark:text-slate-200">
                                    {{ ucfirst($platform) }}: {{ $handle }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @else
            {{-- State 3: Executive Dashboard Affiliate Aktif --}}
            <div class="rounded-3xl border-2 p-6 sm:p-8 shadow-xl text-white flex flex-col lg:flex-row lg:items-center justify-between gap-5"
                 style="background: linear-gradient(135deg, #041428 0%, #061E3A 55%, #0A2E5C 100%); border-color: rgba(212, 175, 55, 0.65);">
                <div class="space-y-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider bg-[#D4AF37] text-[#041428] shadow">
                        🤝 Partner Affiliate Resmi MIQANS
                    </span>
                    <h2 class="text-xl sm:text-2xl font-extrabold text-white">
                        Bagikan Kebaikan & Dapatkan Komisi Setiap Pendaftaran
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-300 max-w-2xl">
                        Bagikan tautan referral Anda ke teman, keluarga, atau media sosial. Sistem otomatis melacak pengunjung selama <strong class="text-[#F4D57B]">30 hari</strong> dan mencatat komisi saat transaksi lunas.
                    </p>
                </div>

                <div class="rounded-2xl bg-white/10 border border-[#D4AF37]/40 p-4 min-w-[270px] space-y-2">
                    <span class="block text-[10px] uppercase tracking-wider text-slate-300">Kode Referral Aktif Anda</span>
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-lg font-extrabold text-[#F4D57B]">{{ $affiliateCode }}</span>
                        <button type="button"
                                @click="navigator.clipboard.writeText('{{ $mainReferralLink }}'); copiedKey = 'main'"
                                class="px-3 py-1.5 rounded-lg text-xs font-extrabold shadow transition hover:brightness-110"
                                style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                            <span x-text="copiedKey === 'main' ? '✓ Disalin!' : 'Salin Link Utama'">Salin Link Utama</span>
                        </button>
                    </div>
                    <p class="text-[11px] font-mono text-slate-300 truncate">{{ $mainReferralLink }}</p>
                </div>
            </div>

            {{-- 5 KPI Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">Total Klik Link</span>
                    <p class="mt-2 text-2xl font-extrabold text-[#061E3A] dark:text-white">
                        {{ number_format($totalClicks, 0, ',', '.') }}
                    </p>
                    <span class="text-[11px] text-slate-400">Kunjungan unik via referral</span>
                </div>

                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">Pembeli Referral</span>
                    <p class="mt-2 text-2xl font-extrabold text-[#061E3A] dark:text-white">
                        {{ number_format($totalBuyers, 0, ',', '.') }} Orang
                    </p>
                    <span class="text-[11px] text-slate-400">Pembeli lunas lewat tautan Anda</span>
                </div>

                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">Total Komisi</span>
                    <p class="mt-2 text-2xl font-extrabold text-[#061E3A] dark:text-white">
                        Rp {{ number_format($totalEarned, 0, ',', '.') }}
                    </p>
                    <span class="text-[11px] text-slate-400">Akumulasi seluruh komisi valid</span>
                </div>

                <div class="rounded-2xl border-2 p-5 shadow-sm text-white"
                     style="background: linear-gradient(135deg, #061E3A 0%, #0A2E5C 100%); border-color: rgba(212, 175, 55, 0.65);">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#F4D57B]">Saldo Siap Cair</span>
                    <p class="mt-2 text-2xl font-extrabold text-white">
                        Rp {{ number_format($availableBalance, 0, ',', '.') }}
                    </p>
                    <span class="text-[11px] text-slate-300">Min. Rp {{ number_format($minPayout, 0, ',', '.') }}</span>
                </div>

                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">Sudah Dicairkan</span>
                    <p class="mt-2 text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">
                        Rp {{ number_format($totalPaidOut, 0, ',', '.') }}
                    </p>
                    <span class="text-[11px] text-slate-400">Ditransfer ke rekening Anda</span>
                </div>
            </div>

            {{-- Link Referral per Produk/Kelas --}}
            <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-lg font-extrabold text-[#061E3A] dark:text-white">🔗 Link Referral per Produk & Kelas</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-300">Pilih produk tertentu untuk dibagikan langsung ke calon peserta.</p>
                    </div>
                    @php
                        $mainWaText = urlencode("Assalamu'alaikum! Yuk belajar bareng di My MIQANS — Akademi Retorika & Dakwah. Daftar lewat link ini ya: {$mainReferralLink}");
                    @endphp
                    <a href="https://wa.me/?text={{ $mainWaText }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-extrabold bg-emerald-600 hover:bg-emerald-700 text-white transition shadow-sm">
                        <span>💬 Bagikan Link Utama ke WA</span>
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="border-b border-slate-200 dark:border-white/10 text-[11px] uppercase text-slate-500 dark:text-slate-300">
                            <tr>
                                <th class="py-3 pr-4">Produk / Program</th>
                                <th class="py-3 pr-4">Harga</th>
                                <th class="py-3 pr-4">Komisi Affiliate</th>
                                <th class="py-3 text-right">Aksi Cepat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                            @forelse ($products as $product)
                                @php
                                    $productRefLink = route('storefront.show', $product->slug) . '?ref=' . $affiliateCode;
                                    $waShare = 'https://wa.me/?text=' . urlencode("Assalamu'alaikum! Rekomendasi program {$product->name} di My MIQANS. Cek detail & daftar lewat link ini ya: {$productRefLink}");
                                    $customPivotRate = $product->pivot->custom_commission_rate ?? null;
                                    if ($customPivotRate !== null) {
                                        $rateDisplay = rtrim(rtrim(number_format((float) $customPivotRate, 2, '.', ''), '0'), '.') . '%';
                                    } elseif ($profile->commission_rate !== null) {
                                        $rateDisplay = rtrim(rtrim(number_format((float) $profile->commission_rate, 2, '.', ''), '0'), '.') . '%';
                                    } elseif ((float) ($product->affiliate_commission_value ?? 0) > 0) {
                                        $rateDisplay = $product->affiliate_commission_type === 'fixed'
                                            ? 'Rp ' . number_format((float) $product->affiliate_commission_value, 0, ',', '.') . ' / transaksi'
                                            : rtrim(rtrim(number_format((float) $product->affiliate_commission_value, 2, '.', ''), '0'), '.') . '%';
                                    } else {
                                        $rateDisplay = rtrim(rtrim(number_format($defaultCommissionRate, 2, '.', ''), '0'), '.') . '%';
                                    }
                                @endphp
                                <tr>
                                    <td class="py-3 pr-4">
                                        <p class="font-bold text-[#061E3A] dark:text-white">{{ $product->name }}</p>
                                        <span class="text-[11px] text-slate-400">{{ $product->parent_type_label }}</span>
                                    </td>
                                    <td class="py-3 pr-4 font-semibold text-slate-700 dark:text-slate-200">
                                        Rp {{ number_format((float) $product->price, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 pr-4">
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-amber-100 text-amber-900">
                                            {{ $rateDisplay }}
                                        </span>
                                    </td>
                                    <td class="py-3 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <button type="button"
                                                    @click="navigator.clipboard.writeText('{{ $productRefLink }}'); copiedKey = 'prod-{{ $product->id }}'"
                                                    class="px-3 py-1.5 rounded-lg text-xs font-extrabold bg-[#061E3A] text-[#F4D57B] border border-[#D4AF37]/50 hover:brightness-110 transition">
                                                <span x-text="copiedKey === 'prod-{{ $product->id }}' ? '✓ Disalin!' : 'Salin Link'">Salin Link</span>
                                            </button>
                                            <a href="{{ $waShare }}" target="_blank" rel="noopener noreferrer"
                                               class="px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition">
                                                Bagikan ke WA
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-xs text-slate-400">Belum ada produk affiliate aktif saat ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Pengajuan Pencairan (Withdraw) & Riwayat Payout --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-5 rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                    <div>
                        <h3 class="text-lg font-extrabold text-[#061E3A] dark:text-white">🏦 Rekening & Pencairan Saldo</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-300 mt-1">
                            Atur rekening bank penerima dan ajukan pencairan saldo komisi Anda (minimal Rp {{ number_format($minPayout, 0, ',', '.') }}).
                        </p>
                    </div>

                    <form wire:submit="requestWithdraw" class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Nama Bank / E-Wallet</label>
                            <input type="text" wire:model="bank_name" placeholder="Contoh: Bank BSI / BCA / Mandiri"
                                   class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none">
                            @error('bank_name') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Nomor Rekening</label>
                            <input type="text" wire:model="bank_account_number" placeholder="Contoh: 7123456789"
                                   class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none">
                            @error('bank_account_number') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Nama Pemilik Rekening</label>
                            <input type="text" wire:model="bank_account_name" placeholder="Sesuai buku tabungan"
                                   class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none">
                            @error('bank_account_name') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <button type="button" wire:click="saveBankAccount"
                                    class="px-4 py-2.5 rounded-xl text-xs font-bold bg-slate-100 dark:bg-white/10 text-[#061E3A] dark:text-white hover:bg-slate-200 dark:hover:bg-white/20 transition">
                                Simpan Rekening
                            </button>

                            <button type="submit"
                                    class="flex-1 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold shadow transition hover:brightness-110"
                                    style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                💸 Ajukan Pencairan Saldo
                            </button>
                        </div>
                    </form>
                </div>

                <div class="lg:col-span-7 rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                    <div>
                        <h3 class="text-lg font-extrabold text-[#061E3A] dark:text-white">📄 Riwayat Pengajuan Pencairan</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-300 mt-1">Pantau status verifikasi dan transfer komisi Anda.</p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs sm:text-sm">
                            <thead class="border-b border-slate-200 dark:border-white/10 text-[11px] uppercase text-slate-500 dark:text-slate-300">
                                <tr>
                                    <th class="py-2.5 pr-3">No. Pengajuan</th>
                                    <th class="py-2.5 pr-3">Nominal</th>
                                    <th class="py-2.5 pr-3">Rekening</th>
                                    <th class="py-2.5 pr-3">Status</th>
                                    <th class="py-2.5">Tanggal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                                @forelse ($payouts as $payout)
                                    <tr>
                                        <td class="py-2.5 pr-3 font-mono font-bold text-[#061E3A] dark:text-white">{{ $payout->payout_number }}</td>
                                        <td class="py-2.5 pr-3 font-extrabold text-[#061E3A] dark:text-[#F4D57B]">
                                            Rp {{ number_format((float) $payout->amount, 0, ',', '.') }}
                                        </td>
                                        <td class="py-2.5 pr-3 text-xs text-slate-600 dark:text-slate-300">
                                            {{ $payout->bank_name }} — {{ $payout->bank_account_number }}
                                            @if ($payout->notes)
                                                <span class="block text-[11px] text-slate-400 italic">{{ $payout->notes }}</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 pr-3">
                                            @if ($payout->status === 'paid')
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-100 text-emerald-800">Sudah Ditransfer</span>
                                            @elseif ($payout->status === 'rejected')
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-rose-100 text-rose-800">Ditolak</span>
                                            @else
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-amber-100 text-amber-800">Menunggu Proses</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 text-xs text-slate-500 dark:text-slate-300">
                                            {{ $payout->created_at?->format('d M Y') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-6 text-center text-xs text-slate-400">Belum ada riwayat pengajuan pencairan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Riwayat Komisi Masuk --}}
            <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                <div>
                    <h3 class="text-lg font-extrabold text-[#061E3A] dark:text-white">💰 Riwayat Komisi Masuk</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-300 mt-1">Setiap transaksi lunas dari tautan referral Anda tercatat otomatis di sini.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="border-b border-slate-200 dark:border-white/10 text-[11px] uppercase text-slate-500 dark:text-slate-300">
                            <tr>
                                <th class="py-2.5 pr-3">Tanggal</th>
                                <th class="py-2.5 pr-3">Pembeli</th>
                                <th class="py-2.5 pr-3">Produk / Kelas</th>
                                <th class="py-2.5 pr-3">Nilai Transaksi</th>
                                <th class="py-2.5 pr-3">Komisi Anda</th>
                                <th class="py-2.5">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                            @forelse ($commissions as $commission)
                                @php
                                    $productNames = $commission->order?->items?->map(fn ($item) => $item->product?->name)->filter()->implode(', ') ?: 'Program MIQANS';
                                    $maskedBuyer = \App\Services\AffiliateCommissionService::maskName($commission->buyerUser?->name);
                                @endphp
                                <tr>
                                    <td class="py-3 pr-3 text-xs text-slate-500 dark:text-slate-300">
                                        {{ $commission->created_at?->format('d M Y') }}
                                    </td>
                                    <td class="py-3 pr-3 font-semibold text-[#061E3A] dark:text-white">
                                        {{ $maskedBuyer }}
                                    </td>
                                    <td class="py-3 pr-3 text-slate-600 dark:text-slate-200">
                                        {{ $productNames }}
                                    </td>
                                    <td class="py-3 pr-3 text-slate-600 dark:text-slate-300">
                                        Rp {{ number_format((float) $commission->order_amount, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 pr-3 font-extrabold text-emerald-600 dark:text-emerald-400">
                                        +Rp {{ number_format((float) $commission->commission_amount, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3">
                                        @if ($commission->status === 'paid')
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-100 text-emerald-800">Dicairkan</span>
                                        @elseif ($commission->status === 'cancelled')
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-rose-100 text-rose-800">Dibatalkan</span>
                                        @elseif ($commission->payout_id)
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-sky-100 text-sky-800">Proses Withdraw</span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-amber-100 text-amber-800">Siap Dicairkan</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-8 text-center text-xs text-slate-400">
                                        Belum ada komisi masuk. Bagikan link referral Anda untuk mulai mendapatkan komisi!
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
