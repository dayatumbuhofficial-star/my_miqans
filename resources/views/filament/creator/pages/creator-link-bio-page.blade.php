<x-filament-panels::page>
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        {{-- LEFT COLUMN: BUILDER & SETTINGS --}}
        <div class="xl:col-span-7 space-y-6">
            {{-- Public URL Bar + Views Counter --}}
            <div class="rounded-2xl border border-[#D4AF37]/40 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4"
                 style="background: linear-gradient(135deg, #041428 0%, #061E3A 60%, #0a2d57 100%); color: #FFFFFF;"
                 x-data="{ copied: false }">
                <div class="min-w-0">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#F4D57B]">🔗 Link Bio Publik Anda</div>
                    <div class="mt-1 font-mono text-sm sm:text-base font-extrabold text-white truncate">
                        {{ $publicUrl }}
                    </div>
                    <div class="mt-1 text-[11px] text-slate-300">
                        👁️ Total Kunjungan: <strong class="text-[#F4D57B]">{{ number_format($views_count) }}</strong> views
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button"
                            @click="navigator.clipboard?.writeText('{{ $publicUrl }}'); copied = true; setTimeout(() => copied = false, 2000)"
                            class="px-3.5 py-2 rounded-xl text-xs font-extrabold bg-white/15 hover:bg-white/25 text-white border border-white/20 transition">
                        <span x-text="copied ? '✓ Tersalin!' : '📋 Salin Link'">📋 Salin Link</span>
                    </button>
                    <a href="{{ $publicUrl }}" target="_blank" rel="noopener noreferrer"
                       class="px-4 py-2 rounded-xl text-xs font-extrabold shadow transition hover:brightness-110"
                       style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                        Buka Halaman ↗
                    </a>
                </div>
            </div>

            <form wire:submit="saveLinkBio" class="space-y-6">
                {{-- 1. Identity & Appearance --}}
                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-extrabold text-[#061E3A] dark:text-white">🎨 Identitas &amp; Tampilan Halaman</h3>
                        <label class="inline-flex items-center gap-2 text-xs font-bold cursor-pointer">
                            <input type="checkbox" wire:model.live="is_published" class="rounded text-[#D4AF37]">
                            <span>Terbitkan Publik</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold mb-1">Slug URL Kustom *</label>
                            <div class="flex items-center rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] overflow-hidden">
                                <span class="px-3 py-2 text-xs font-bold text-slate-400 border-r border-slate-200 dark:border-white/10">/@</span>
                                <input type="text" wire:model.live="slugInput" required
                                       placeholder="nama-anda"
                                       class="flex-1 bg-transparent border-0 px-3 py-2 text-xs font-bold text-slate-800 dark:text-white focus:ring-0">
                            </div>
                            @error('slugInput') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold mb-1">Nama Tampilan *</label>
                            <input type="text" wire:model.live="display_name" required
                                   class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold mb-1">Tagline / Profesi</label>
                            <input type="text" wire:model.live="tagline" placeholder="Pengajar Al-Qur'an • Penulis E-Book • Mentor Digital"
                                   class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold mb-1">Tentang Saya / Bio Singkat</label>
                            <textarea wire:model.live="about_me" rows="3"
                                      placeholder="Ceritakan keahlian, pengalaman, dan karya terbaik Anda..."
                                      class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs"></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-bold mb-1">Upload Banner Header</label>
                            <input type="file" wire:model="bannerUpload" accept="image/*" class="text-xs w-full">
                        </div>

                        <div>
                            <label class="block text-xs font-bold mb-1">Upload Foto Profil</label>
                            <input type="file" wire:model="avatarUpload" accept="image/*" class="text-xs w-full">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold mb-1.5">Pilih Tema Warna</label>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                @foreach(\App\Models\CreatorPage::THEMES as $tKey => $tLabel)
                                    <button type="button"
                                            wire:click="$set('theme', '{{ $tKey }}')"
                                            class="px-3 py-2 rounded-xl text-xs font-bold border text-left transition {{ $theme === $tKey ? 'border-[#D4AF37] bg-[#D4AF37]/15 text-[#061E3A] dark:text-[#F4D57B]' : 'border-slate-200 dark:border-white/15 text-slate-600 dark:text-slate-300' }}">
                                        {{ $tLabel }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. Social Media Icons --}}
                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                    <h3 class="text-sm font-extrabold text-[#061E3A] dark:text-white">🌐 Ikon Media Sosial</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach([
                            'instagram' => 'Instagram (https://instagram.com/...)',
                            'tiktok' => 'TikTok (https://tiktok.com/@...)',
                            'youtube' => 'YouTube (https://youtube.com/@...)',
                            'whatsapp' => 'WhatsApp (https://wa.me/62...)',
                            'linkedin' => 'LinkedIn (https://linkedin.com/in/...)',
                            'website' => 'Website / Blog (https://...)',
                        ] as $sk => $sPlaceholder)
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1">{{ ucfirst($sk) }}</label>
                                <input type="url" wire:model.live="socialLinks.{{ $sk }}" placeholder="{{ $sPlaceholder }}"
                                       class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs">
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- 3. Modular Block Builder --}}
                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-extrabold text-[#061E3A] dark:text-white">🧱 Susun Blok Konten (ala Lynk.id)</h3>
                            <p class="text-[11px] text-slate-500 dark:text-slate-300">Tambahkan Produk Digital, Tombol Link, Portofolio Google Drive, Profil, atau Video YouTube.</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="button" wire:click="addBlock('product')" class="px-3 py-1.5 rounded-xl text-xs font-extrabold bg-[#061E3A] text-[#F4D57B] hover:brightness-110">+ 🛍️ Produk Digital</button>
                        <button type="button" wire:click="addBlock('custom_link')" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-100 dark:bg-white/10 hover:bg-slate-200">+ 🔗 Link Kustom</button>
                        <button type="button" wire:click="addBlock('portfolio')" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-100 dark:bg-white/10 hover:bg-slate-200">+ 📁 Portofolio / Drive</button>
                        <button type="button" wire:click="addBlock('about_card')" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-100 dark:bg-white/10 hover:bg-slate-200">+ ✨ Blok Tentang</button>
                        <button type="button" wire:click="addBlock('video_embed')" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-100 dark:bg-white/10 hover:bg-slate-200">+ 🎬 Video YouTube</button>
                    </div>

                    <div class="space-y-3">
                        @forelse($blocks as $idx => $block)
                            <div class="rounded-2xl border border-slate-200 dark:border-white/15 bg-slate-50/70 dark:bg-[#041428]/70 p-4 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-[#D4AF37]/20 text-[#9A7412] dark:text-[#F4D57B]">
                                        {{ \App\Models\CreatorPageBlock::BLOCK_TYPES[$block['block_type'] ?? 'custom_link'] ?? $block['block_type'] }}
                                    </span>
                                    <div class="flex items-center gap-1.5 text-[11px]">
                                        <label class="inline-flex items-center gap-1 mr-2 font-bold cursor-pointer">
                                            <input type="checkbox" wire:model.live="blocks.{{ $idx }}.is_active" class="rounded">
                                            <span>Aktif</span>
                                        </label>
                                        <button type="button" wire:click="moveBlock({{ $idx }}, 'up')" class="px-2 py-0.5 rounded bg-white dark:bg-white/10 border border-slate-200 dark:border-white/10">↑</button>
                                        <button type="button" wire:click="moveBlock({{ $idx }}, 'down')" class="px-2 py-0.5 rounded bg-white dark:bg-white/10 border border-slate-200 dark:border-white/10">↓</button>
                                        <button type="button" wire:click="removeBlock({{ $idx }})" class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 font-bold">Hapus</button>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    @if(($block['block_type'] ?? '') === 'product')
                                        <div class="sm:col-span-2">
                                            <label class="block text-[11px] font-bold mb-1">Pilih Produk Digital Saya</label>
                                            <select wire:model.live="blocks.{{ $idx }}.product_id"
                                                    class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#061E3A] px-3 py-2 text-xs font-bold">
                                                <option value="">-- Pilih Produk E-Learning / E-Book --</option>
                                                @foreach($myProducts as $prod)
                                                    <option value="{{ $prod->id }}">{{ $prod->name }} — Rp {{ number_format((float) $prod->price, 0, ',', '.') }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endif

                                    <div>
                                        <label class="block text-[11px] font-bold mb-1">Judul Blok *</label>
                                        <input type="text" wire:model.live="blocks.{{ $idx }}.title" required
                                               class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#061E3A] px-3 py-2 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold mb-1">Badge Promo / Label (Opsional)</label>
                                        <input type="text" wire:model.live="blocks.{{ $idx }}.badge_text" placeholder="Best Seller / Google Drive / Baru"
                                               class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#061E3A] px-3 py-2 text-xs">
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="block text-[11px] font-bold mb-1">Subjudul / Deskripsi Singkat</label>
                                        <input type="text" wire:model.live="blocks.{{ $idx }}.subtitle"
                                               class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#061E3A] px-3 py-2 text-xs">
                                    </div>

                                    @if(in_array($block['block_type'] ?? '', ['custom_link', 'portfolio', 'video_embed'], true))
                                        <div class="sm:col-span-2">
                                            <label class="block text-[11px] font-bold mb-1">
                                                {{ ($block['block_type'] ?? '') === 'video_embed' ? 'URL Video YouTube' : (($block['block_type'] ?? '') === 'portfolio' ? 'URL Portofolio (Google Drive / PDF / Behance / GitHub)' : 'URL Tujuan Link') }}
                                            </label>
                                            <input type="url" wire:model.live="blocks.{{ $idx }}.url"
                                                   placeholder="{{ ($block['block_type'] ?? '') === 'video_embed' ? 'https://www.youtube.com/watch?v=...' : 'https://drive.google.com/...' }}"
                                                   class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#061E3A] px-3 py-2 text-xs">
                                        </div>
                                    @endif

                                    @if(($block['block_type'] ?? '') === 'portfolio')
                                        <div class="sm:col-span-2">
                                            <label class="block text-[11px] font-bold mb-1">Gambar Preview Portofolio (Opsional)</label>
                                            <input type="file" wire:model="blockThumbUploads.{{ $idx }}" accept="image/*" class="text-xs w-full">
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="rounded-xl border border-dashed border-slate-300 dark:border-white/15 p-8 text-center text-xs text-slate-400">
                                Belum ada blok konten. Klik tombol di atas untuk menambah Produk Digital, Link, atau Portofolio Anda!
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" wire:loading.attr="disabled"
                            class="px-7 py-3 rounded-xl text-sm font-extrabold shadow-xl transition hover:brightness-110"
                            style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                        💾 Simpan &amp; Perbarui Link Bio
                    </button>
                </div>
            </form>
        </div>

        {{-- RIGHT COLUMN: LIVE MOBILE SMARTPHONE PREVIEW --}}
        <div class="xl:col-span-5 xl:sticky xl:top-20 flex justify-center">
            @php
                $previewTheme = match ($theme) {
                    'clean_light' => ['bg' => 'bg-slate-50 text-slate-900', 'card' => 'bg-white border-slate-200 text-slate-900', 'accent' => 'bg-slate-900 text-white'],
                    'emerald_islamic' => ['bg' => 'bg-emerald-950 text-white', 'card' => 'bg-emerald-900/70 border-emerald-500/30 text-white', 'accent' => 'bg-emerald-400 text-emerald-950'],
                    'dark_minimal' => ['bg' => 'bg-zinc-950 text-zinc-100', 'card' => 'bg-zinc-900 border-zinc-800 text-zinc-100', 'accent' => 'bg-white text-zinc-950'],
                    'warm_sand' => ['bg' => 'bg-[#F8F3EA] text-[#2C241B]', 'card' => 'bg-white border-[#E4D7C5] text-[#2C241B]', 'accent' => 'bg-[#8B5E34] text-white'],
                    default => ['bg' => 'bg-[#061E3A] text-white', 'card' => 'bg-white/10 border-[#D4AF37]/30 text-white', 'accent' => 'bg-[#D4AF37] text-[#041428]'],
                };
            @endphp

            <div class="w-full max-w-[360px] rounded-[2.75rem] border-[10px] border-slate-900 bg-slate-900 shadow-2xl overflow-hidden">
                {{-- Smartphone Notch --}}
                <div class="h-6 bg-slate-900 flex items-center justify-center">
                    <div class="w-24 h-3.5 rounded-full bg-slate-800"></div>
                </div>

                {{-- Screen Content --}}
                <div class="h-[640px] overflow-y-auto {{ $previewTheme['bg'] }} pb-8">
                    {{-- Banner --}}
                    <div class="h-28 w-full relative overflow-hidden"
                         style="background: linear-gradient(135deg, #041428 0%, #0a2f5c 60%, #D4AF37 160%);">
                        @if($bannerPreviewUrl)
                            <img src="{{ $bannerPreviewUrl }}" alt="Banner" class="w-full h-full object-cover">
                        @endif
                    </div>

                    {{-- Avatar & Identity --}}
                    <div class="px-5 -mt-10 text-center space-y-2">
                        @if($avatarPreviewUrl)
                            <img src="{{ $avatarPreviewUrl }}" alt="{{ $display_name }}"
                                 class="w-20 h-20 rounded-full object-cover mx-auto ring-4 ring-[#D4AF37] shadow-lg">
                        @else
                            <div class="w-20 h-20 rounded-full mx-auto flex items-center justify-center text-xl font-black bg-[#041428] text-[#F4D57B] ring-4 ring-[#D4AF37] shadow-lg">
                                {{ mb_strtoupper(mb_substr($display_name ?: 'K', 0, 1)) }}
                            </div>
                        @endif

                        <div>
                            <div class="inline-flex items-center gap-1 font-extrabold text-base">
                                <span>{{ $display_name ?: 'Nama Kreator' }}</span>
                                <span class="text-[#D4AF37] text-xs">✓</span>
                            </div>
                            @if(filled($tagline))
                                <p class="text-[11px] opacity-80">{{ $tagline }}</p>
                            @endif
                        </div>

                        @if(filled($about_me))
                            <p class="text-[11px] opacity-75 leading-relaxed line-clamp-3">{{ $about_me }}</p>
                        @endif

                        {{-- Social Icons --}}
                        @php
                            $activeSocials = collect($socialLinks)->filter(fn ($v) => filled($v));
                        @endphp
                        @if($activeSocials->isNotEmpty())
                            <div class="flex flex-wrap justify-center gap-1.5 pt-1">
                                @foreach($activeSocials as $sk => $sv)
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold border {{ $previewTheme['card'] }}">
                                        {{ ucfirst($sk) }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Active Blocks Preview --}}
                    <div class="px-4 mt-5 space-y-2.5">
                        @foreach($blocks as $b)
                            @if(! ($b['is_active'] ?? true)) @continue @endif
                            @php
                                $bProd = !empty($b['product_id']) ? $productsById->get((int) $b['product_id']) : null;
                            @endphp
                            <div class="rounded-2xl border p-3.5 {{ $previewTheme['card'] }} space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-extrabold text-xs leading-snug">{{ $b['title'] ?? 'Blok' }}</span>
                                    @if(filled($b['badge_text'] ?? null))
                                        <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold {{ $previewTheme['accent'] }}">
                                            {{ $b['badge_text'] }}
                                        </span>
                                    @endif
                                </div>
                                @if(filled($b['subtitle'] ?? null))
                                    <p class="text-[10px] opacity-75">{{ $b['subtitle'] }}</p>
                                @endif
                                @if($bProd)
                                    <div class="text-xs font-black text-[#D4AF37]">
                                        Rp {{ number_format((float) $bProd->price, 0, ',', '.') }}
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
