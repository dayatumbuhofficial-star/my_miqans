<x-filament-panels::page>
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        {{-- LEFT COLUMN: EDITOR LANDING PAGE KREATOR --}}
        <div class="xl:col-span-7 space-y-6">
            {{-- Public URL Bar + Views Counter --}}
            <div class="rounded-2xl border border-[#D4AF37]/40 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4"
                 style="background: linear-gradient(135deg, #041428 0%, #061E3A 60%, #0a2d57 100%); color: #FFFFFF;"
                 x-data="{ copied: false }">
                <div class="min-w-0">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#F4D57B]">🔗 URL Landing Page Publik Anda</div>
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
                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-extrabold text-[#061E3A] dark:text-white">🎨 Identitas &amp; Tampilan Halaman</h3>
                        <div class="flex flex-wrap items-center gap-3">
                            <label class="inline-flex items-center gap-1.5 text-xs font-bold cursor-pointer">
                                <input type="checkbox" wire:model.live="show_full_catalog" class="rounded text-[#D4AF37]">
                                <span>Tampilkan Katalog Lengkap Toko</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 text-xs font-bold cursor-pointer">
                                <input type="checkbox" wire:model.live="is_published" class="rounded text-[#D4AF37]">
                                <span>Terbitkan Publik</span>
                            </label>
                        </div>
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
                    </div>

                    {{-- Modern Profile Photo Upload Card --}}
                    <div class="rounded-2xl border border-dashed border-slate-300 dark:border-white/20 bg-slate-50/80 dark:bg-[#041428]/60 p-4 flex flex-wrap items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5">
                            @if($avatarPreviewUrl)
                                <img src="{{ $avatarPreviewUrl }}" alt="{{ $display_name }}"
                                     class="w-14 h-14 rounded-full object-cover ring-2 ring-[#D4AF37] shrink-0">
                            @else
                                <div class="w-14 h-14 rounded-full flex items-center justify-center text-base font-black bg-[#061E3A] text-[#F4D57B] ring-2 ring-[#D4AF37] shrink-0">
                                    {{ mb_strtoupper(mb_substr($display_name ?: 'K', 0, 1)) }}
                                </div>
                            @endif
                            <div>
                                <div class="text-xs font-extrabold text-[#061E3A] dark:text-white">Foto Profil / Logo Kreator</div>
                                <p class="text-[11px] text-slate-500 dark:text-slate-300">Format JPG/PNG/WEBP, maks 4MB (rasio 1:1 disarankan).</p>
                                @if($avatarUpload)
                                    <span class="text-[11px] font-bold text-emerald-600">✓ Foto baru siap disimpan</span>
                                @endif
                            </div>
                        </div>

                        <label class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-extrabold cursor-pointer shadow-sm transition hover:brightness-110"
                               style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <span>Pilih / Ganti Foto Profil</span>
                            <input type="file" wire:model="avatarUpload" accept="image/*" class="hidden">
                        </label>
                    </div>

                    {{-- Banner Mode Switcher & Modern Upload Dropzone --}}
                    <div class="rounded-2xl border border-slate-200 dark:border-white/15 bg-slate-50/70 dark:bg-[#041428]/60 p-4 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="text-xs font-extrabold text-[#061E3A] dark:text-white">🖼️ Pengaturan Banner Header</div>
                                <p class="text-[11px] text-slate-500 dark:text-slate-300">Pilih banner tunggal atau banner slide multi-gambar (carousel).</p>
                            </div>
                            <div class="inline-flex rounded-xl bg-white dark:bg-[#061E3A] p-1 border border-slate-200 dark:border-white/15">
                                <button type="button"
                                        wire:click="$set('banner_mode', 'single')"
                                        class="px-3 py-1.5 rounded-lg text-[11px] font-extrabold transition {{ $banner_mode === 'single' ? 'bg-[#061E3A] text-[#F4D57B] dark:bg-[#D4AF37] dark:text-[#041428]' : 'text-slate-500 dark:text-slate-300' }}">
                                    Banner Tunggal (1 Gambar)
                                </button>
                                <button type="button"
                                        wire:click="$set('banner_mode', 'slider')"
                                        class="px-3 py-1.5 rounded-lg text-[11px] font-extrabold transition {{ $banner_mode === 'slider' ? 'bg-[#061E3A] text-[#F4D57B] dark:bg-[#D4AF37] dark:text-[#041428]' : 'text-slate-500 dark:text-slate-300' }}">
                                    Banner Slide (Carousel)
                                </button>
                            </div>
                        </div>

                        @if($banner_mode === 'single')
                            <div class="rounded-xl border border-dashed border-slate-300 dark:border-white/20 bg-white dark:bg-[#061E3A] p-4 flex flex-wrap items-center justify-between gap-4">
                                <div class="flex items-center gap-3 min-w-0">
                                    @if($bannerPreviewUrl)
                                        <img src="{{ $bannerPreviewUrl }}" alt="Banner" class="w-24 h-12 rounded-lg object-cover border border-slate-200 shrink-0">
                                    @else
                                        <div class="w-24 h-12 rounded-lg flex items-center justify-center text-[10px] font-bold text-[#F4D57B] shrink-0"
                                             style="background: linear-gradient(135deg, #041428 0%, #0a2f5c 60%, #D4AF37 160%);">
                                            Default
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-[#061E3A] dark:text-white">Banner Header Utama</div>
                                        <div class="text-[11px] text-slate-400">Rasio lebar 16:6 atau 1200×450px disarankan.</div>
                                        @if($bannerUpload)
                                            <span class="text-[11px] font-bold text-emerald-600">✓ Banner baru siap disimpan</span>
                                        @endif
                                    </div>
                                </div>

                                <label class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-extrabold bg-[#061E3A] text-[#F4D57B] hover:bg-[#D4AF37] hover:text-[#041428] cursor-pointer transition">
                                    <span>⬆️ Unggah Banner</span>
                                    <input type="file" wire:model="bannerUpload" accept="image/*" class="hidden">
                                </label>
                            </div>
                        @else
                            <div class="space-y-3">
                                <label class="flex flex-col items-center justify-center gap-1.5 rounded-xl border-2 border-dashed border-[#D4AF37]/50 bg-white dark:bg-[#061E3A] px-4 py-5 text-center cursor-pointer hover:bg-amber-50/40 dark:hover:bg-white/5 transition">
                                    <span class="text-lg">🎞️</span>
                                    <span class="text-xs font-extrabold text-[#061E3A] dark:text-[#F4D57B]">Unggah Beberapa Gambar Banner Slide</span>
                                    <span class="text-[11px] text-slate-400">Klik untuk memilih 2 atau lebih gambar sekaligus (auto-carousel di halaman publik)</span>
                                    <input type="file" wire:model="bannerSlideUploads" accept="image/*" multiple class="hidden">
                                </label>

                                @if(count($bannerSlidePreviewUrls) > 0)
                                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                        @foreach($bannerSlidePreviewUrls as $sIdx => $slideUrl)
                                            <div class="relative rounded-xl overflow-hidden border border-slate-200 dark:border-white/15 group">
                                                <img src="{{ $slideUrl }}" alt="Slide {{ $sIdx + 1 }}" class="w-full h-20 object-cover">
                                                <span class="absolute top-1.5 left-1.5 px-2 py-0.5 rounded-full text-[9px] font-extrabold bg-[#061E3A]/85 text-[#F4D57B]">
                                                    Slide {{ $sIdx + 1 }}
                                                </span>
                                                <button type="button"
                                                        wire:click="removeBannerSlide({{ $sIdx }})"
                                                        class="absolute top-1.5 right-1.5 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-600 text-white hover:bg-rose-700">
                                                    ✕
                                                </button>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="text-[11px] text-slate-400 text-center">Belum ada slide banner yang diunggah.</p>
                                @endif
                            </div>
                        @endif
                    </div>

                    {{-- Theme Picker --}}
                    <div>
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
                                <label class="flex items-center gap-1.5 text-[11px] font-bold uppercase text-slate-400 mb-1">
                                    <x-creator-social-icon :platform="$sk" class="w-3.5 h-3.5 text-[#D4AF37]" />
                                    <span>{{ ucfirst($sk) }}</span>
                                </label>
                                <input type="url" wire:model.live="socialLinks.{{ $sk }}" placeholder="{{ $sPlaceholder }}"
                                       class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs">
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- 3. Modular Block Builder (Tidy 5-Column Add Bar + Clean Cards) --}}
                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                    <div>
                        <h3 class="text-sm font-extrabold text-[#061E3A] dark:text-white">🧱 Susun Blok Konten</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-300">Tambahkan Produk Digital, Tombol Link, Portofolio Google Drive, Profil, atau Video YouTube.</p>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2">
                        <button type="button" wire:click="addBlock('product')" class="flex flex-col items-center justify-center gap-1 px-2 py-2.5 rounded-xl text-[11px] font-extrabold bg-[#061E3A] text-[#F4D57B] hover:brightness-110 transition text-center">
                            <span>🛍️</span>
                            <span>Produk Digital</span>
                        </button>
                        <button type="button" wire:click="addBlock('custom_link')" class="flex flex-col items-center justify-center gap-1 px-2 py-2.5 rounded-xl text-[11px] font-bold bg-slate-100 dark:bg-white/10 hover:bg-slate-200 dark:hover:bg-white/20 transition text-center">
                            <span>🔗</span>
                            <span>Link Kustom</span>
                        </button>
                        <button type="button" wire:click="addBlock('portfolio')" class="flex flex-col items-center justify-center gap-1 px-2 py-2.5 rounded-xl text-[11px] font-bold bg-slate-100 dark:bg-white/10 hover:bg-slate-200 dark:hover:bg-white/20 transition text-center">
                            <span>📁</span>
                            <span>Portofolio</span>
                        </button>
                        <button type="button" wire:click="addBlock('about_card')" class="flex flex-col items-center justify-center gap-1 px-2 py-2.5 rounded-xl text-[11px] font-bold bg-slate-100 dark:bg-white/10 hover:bg-slate-200 dark:hover:bg-white/20 transition text-center">
                            <span>✨</span>
                            <span>Blok Tentang</span>
                        </button>
                        <button type="button" wire:click="addBlock('video_embed')" class="flex flex-col items-center justify-center gap-1 px-2 py-2.5 rounded-xl text-[11px] font-bold bg-slate-100 dark:bg-white/10 hover:bg-slate-200 dark:hover:bg-white/20 transition text-center">
                            <span>🎬</span>
                            <span>Video YouTube</span>
                        </button>
                    </div>

                    <div class="space-y-3">
                        @forelse($blocks as $idx => $block)
                            @php
                                $bType = $block['block_type'] ?? 'custom_link';
                                $bIcon = match ($bType) {
                                    'product' => '🛍️',
                                    'portfolio' => '📁',
                                    'about_card' => '✨',
                                    'video_embed' => '🎬',
                                    default => '🔗',
                                };
                            @endphp
                            <div class="rounded-2xl border border-slate-200 dark:border-white/15 bg-slate-50/70 dark:bg-[#041428]/70 overflow-hidden">
                                {{-- Compact Card Header --}}
                                <div class="px-4 py-2.5 bg-white/80 dark:bg-white/5 border-b border-slate-200/80 dark:border-white/10 flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span>{{ $bIcon }}</span>
                                        <span class="text-xs font-extrabold text-[#061E3A] dark:text-[#F4D57B] truncate">
                                            {{ \App\Models\CreatorPageBlock::BLOCK_TYPES[$bType] ?? $bType }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-1.5 text-[11px] shrink-0">
                                        <label class="inline-flex items-center gap-1 mr-1.5 font-bold cursor-pointer">
                                            <input type="checkbox" wire:model.live="blocks.{{ $idx }}.is_active" class="rounded text-[#D4AF37]">
                                            <span>Aktif</span>
                                        </label>
                                        <button type="button" wire:click="moveBlock({{ $idx }}, 'up')" title="Naik" class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-white/10 hover:bg-slate-200 font-bold">↑</button>
                                        <button type="button" wire:click="moveBlock({{ $idx }}, 'down')" title="Turun" class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-white/10 hover:bg-slate-200 font-bold">↓</button>
                                        <button type="button" wire:click="removeBlock({{ $idx }})" class="px-2.5 py-0.5 rounded-lg bg-rose-100 text-rose-700 hover:bg-rose-200 font-bold">Hapus</button>
                                    </div>
                                </div>

                                {{-- Balanced 2-Column Body --}}
                                <div class="p-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    @if($bType === 'product')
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

                                    @if(in_array($bType, ['custom_link', 'portfolio', 'video_embed'], true))
                                        <div class="sm:col-span-2">
                                            <label class="block text-[11px] font-bold mb-1">
                                                {{ $bType === 'video_embed' ? 'URL Video YouTube' : ($bType === 'portfolio' ? 'URL Portofolio (Google Drive / PDF / Behance / GitHub)' : 'URL Tujuan Link') }}
                                            </label>
                                            <input type="url" wire:model.live="blocks.{{ $idx }}.url"
                                                   placeholder="{{ $bType === 'video_embed' ? 'https://www.youtube.com/watch?v=...' : 'https://drive.google.com/...' }}"
                                                   class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#061E3A] px-3 py-2 text-xs">
                                        </div>
                                    @endif

                                    @if($bType === 'portfolio')
                                        <div class="sm:col-span-2 flex items-center justify-between gap-3 rounded-xl border border-dashed border-slate-300 dark:border-white/15 bg-white dark:bg-[#061E3A] px-3 py-2">
                                            <span class="text-[11px] text-slate-500 dark:text-slate-300">Gambar Preview Portofolio (Opsional)</span>
                                            <label class="px-3 py-1 rounded-lg text-[11px] font-bold bg-[#061E3A] text-[#F4D57B] cursor-pointer hover:brightness-110">
                                                Pilih Gambar
                                                <input type="file" wire:model="blockThumbUploads.{{ $idx }}" accept="image/*" class="hidden">
                                            </label>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="rounded-xl border border-dashed border-slate-300 dark:border-white/15 p-8 text-center text-xs text-slate-400">
                                Belum ada blok konten. Pilih salah satu tombol di atas untuk menyusun halaman Anda.
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" wire:loading.attr="disabled"
                            class="px-7 py-3 rounded-xl text-sm font-extrabold shadow-xl transition hover:brightness-110"
                            style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                        💾 Simpan &amp; Perbarui Halaman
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
                $previewSlides = ($banner_mode === 'slider' && count($bannerSlidePreviewUrls) >= 2) ? $bannerSlidePreviewUrls : [];
            @endphp

            <div class="w-full max-w-[360px] rounded-[2.75rem] border-[10px] border-slate-900 bg-slate-900 shadow-2xl overflow-hidden">
                <div class="h-6 bg-slate-900 flex items-center justify-center">
                    <div class="w-24 h-3.5 rounded-full bg-slate-800"></div>
                </div>

                <div class="h-[640px] overflow-y-auto {{ $previewTheme['bg'] }} pb-8">
                    {{-- Banner Container (Isolated z-0 + overflow-hidden) --}}
                    @if(count($previewSlides) >= 2)
                        <div class="relative z-0 h-32 w-full overflow-hidden bg-[#041428]"
                             x-data="{ idx: 0, total: {{ count($previewSlides) }}, init() { setInterval(() => { this.idx = (this.idx + 1) % this.total }, 4000); } }">
                            @foreach($previewSlides as $sIdx => $sUrl)
                                <img src="{{ $sUrl }}" alt="Slide {{ $sIdx + 1 }}"
                                     x-show="idx === {{ $sIdx }}"
                                     x-transition.opacity.duration.400ms
                                     class="absolute inset-0 w-full h-full object-cover">
                            @endforeach
                            <button type="button" @click="idx = (idx - 1 + total) % total" class="absolute left-2 top-1/2 -translate-y-1/2 z-10 w-6 h-6 rounded-full bg-black/45 text-white text-xs font-bold">‹</button>
                            <button type="button" @click="idx = (idx + 1) % total" class="absolute right-2 top-1/2 -translate-y-1/2 z-10 w-6 h-6 rounded-full bg-black/45 text-white text-xs font-bold">›</button>
                            <div class="absolute bottom-7 inset-x-0 z-10 flex justify-center gap-1">
                                @foreach($previewSlides as $sIdx => $sUrl)
                                    <button type="button" @click="idx = {{ $sIdx }}" :class="idx === {{ $sIdx }} ? 'bg-[#D4AF37] w-4' : 'bg-white/60 w-1.5'" class="h-1.5 rounded-full transition-all"></button>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="relative z-0 h-32 w-full overflow-hidden"
                             style="background: linear-gradient(135deg, #041428 0%, #0a2f5c 60%, #D4AF37 160%);">
                            @php $singleBanner = $banner_mode === 'slider' ? ($bannerSlidePreviewUrls[0] ?? $bannerPreviewUrl) : $bannerPreviewUrl; @endphp
                            @if($singleBanner)
                                <img src="{{ $singleBanner }}" alt="Banner" class="w-full h-full object-cover">
                            @endif
                        </div>
                    @endif

                    {{-- Avatar Wrapper (OUTSIDE banner overflow-hidden, relative z-20 so NEVER clipped or covered!) --}}
                    <div class="relative z-20 px-5 -mt-11 text-center space-y-2">
                        @if($avatarPreviewUrl)
                            <img src="{{ $avatarPreviewUrl }}" alt="{{ $display_name }}"
                                 class="relative z-20 w-20 h-20 rounded-full object-cover mx-auto ring-4 ring-[#D4AF37] bg-[#041428] shadow-xl">
                        @else
                            <div class="relative z-20 w-20 h-20 rounded-full mx-auto flex items-center justify-center text-xl font-black bg-[#041428] text-[#F4D57B] ring-4 ring-[#D4AF37] shadow-xl">
                                {{ mb_strtoupper(mb_substr($display_name ?: 'K', 0, 1)) }}
                            </div>
                        @endif

                        <div>
                            <div class="inline-flex items-center gap-1 font-extrabold text-base">
                                <span>{{ $display_name ?: 'Nama Kreator' }}</span>
                                <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-[#D4AF37] text-[#041428] text-[9px] font-black">✓</span>
                            </div>
                            @if(filled($tagline))
                                <p class="text-[11px] opacity-80">{{ $tagline }}</p>
                            @endif
                        </div>

                        @if(filled($about_me))
                            <p class="text-[11px] opacity-75 leading-relaxed line-clamp-3">{{ $about_me }}</p>
                        @endif

                        {{-- Real SVG Social Media Icons --}}
                        @php $activeSocials = collect($socialLinks)->filter(fn ($v) => filled($v)); @endphp
                        @if($activeSocials->isNotEmpty())
                            <div class="flex flex-wrap justify-center gap-2 pt-1">
                                @foreach($activeSocials as $sk => $sv)
                                    <span title="{{ ucfirst($sk) }}"
                                          class="w-9 h-9 rounded-full inline-flex items-center justify-center border shadow-sm {{ $previewTheme['card'] }}">
                                        <x-creator-social-icon :platform="$sk" class="w-4 h-4" />
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Active Blocks Preview --}}
                    <div class="px-4 mt-5 space-y-2.5">
                        @foreach($blocks as $b)
                            @if(! ($b['is_active'] ?? true)) @continue @endif
                            @php $bProd = !empty($b['product_id']) ? $productsById->get((int) $b['product_id']) : null; @endphp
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
