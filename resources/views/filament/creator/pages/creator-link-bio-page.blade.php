<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Top 2-Tab Switcher: Landing Page (/@slug) vs Desain Toko Kreator (/toko/slug) --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-2 shadow-sm flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        wire:click="$set('activeTab', 'landing')"
                        class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition {{ $activeTab === 'landing' ? 'bg-[#061E3A] text-[#F4D57B] shadow dark:bg-[#D4AF37] dark:text-[#041428]' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/10' }}">
                    📱 Tab 1 — Landing Page (/@{{ $slugInput ?: 'kreator' }})
                </button>
                <button type="button"
                        wire:click="$set('activeTab', 'shop')"
                        class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition {{ $activeTab === 'shop' ? 'bg-[#061E3A] text-[#F4D57B] shadow dark:bg-[#D4AF37] dark:text-[#041428]' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/10' }}">
                    🛍️ Tab 2 — Desain Toko Kreator (/toko/{{ $slugInput ?: 'kreator' }})
                </button>
            </div>

            <div class="text-[11px] font-bold text-slate-400 px-2">
                👁️ {{ number_format($views_count) }} kunjungan publik
            </div>
        </div>

        {{-- TAB 1: LANDING PAGE SOSMED (/@slug) + LIVE MOBILE PREVIEW --}}
        @if($activeTab === 'landing')
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
                <div class="xl:col-span-7 space-y-6">
                    {{-- Public Landing Page URL Bar --}}
                    <div class="rounded-2xl border border-[#D4AF37]/40 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4"
                         style="background: linear-gradient(135deg, #041428 0%, #061E3A 60%, #0a2d57 100%); color: #FFFFFF;"
                         x-data="{ copied: false }">
                        <div class="min-w-0">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-[#F4D57B]">🔗 URL Landing Page Sosmed Anda</div>
                            <div class="mt-1 font-mono text-sm sm:text-base font-extrabold text-white truncate">{{ $publicUrl }}</div>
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
                        {{-- 1. Identity & Static Header Banner --}}
                        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-sm font-extrabold text-[#061E3A] dark:text-white">🎨 Identitas &amp; Banner Header Statis</h3>
                                <label class="inline-flex items-center gap-1.5 text-xs font-bold cursor-pointer">
                                    <input type="checkbox" wire:model.live="is_published" class="rounded text-[#D4AF37]">
                                    <span>Terbitkan Publik</span>
                                </label>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold mb-1">Slug URL Kustom *</label>
                                    <div class="flex items-center rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] overflow-hidden">
                                        <span class="px-3 py-2 text-xs font-bold text-slate-400 border-r border-slate-200 dark:border-white/10">/@</span>
                                        <input type="text" wire:model.live="slugInput" required placeholder="nama-anda"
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
                                              class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs"></textarea>
                                </div>
                            </div>

                            {{-- Profile Photo Upload --}}
                            <div class="rounded-2xl border border-dashed border-slate-300 dark:border-white/20 bg-slate-50/80 dark:bg-[#041428]/60 p-4 flex flex-wrap items-center justify-between gap-4">
                                <div class="flex items-center gap-3.5">
                                    @if($avatarPreviewUrl)
                                        <img src="{{ $avatarPreviewUrl }}" alt="{{ $display_name }}" class="w-14 h-14 rounded-full object-cover ring-2 ring-[#D4AF37] shrink-0">
                                    @else
                                        <div class="w-14 h-14 rounded-full flex items-center justify-center text-base font-black bg-[#061E3A] text-[#F4D57B] ring-2 ring-[#D4AF37] shrink-0">
                                            {{ mb_strtoupper(mb_substr($display_name ?: 'K', 0, 1)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <div class="text-xs font-extrabold text-[#061E3A] dark:text-white">Foto Profil / Logo Kreator</div>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-300">Rasio 1:1 disarankan, maks 4MB.</p>
                                    </div>
                                </div>
                                <label class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-extrabold cursor-pointer shadow-sm transition hover:brightness-110"
                                       style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                    <span>📷 Pilih / Ganti Foto Profil</span>
                                    <input type="file" wire:model="avatarUpload" accept="image/*" class="hidden">
                                </label>
                            </div>

                            {{-- Static Single Header Banner Upload --}}
                            <div class="rounded-2xl border border-dashed border-slate-300 dark:border-white/20 bg-slate-50/80 dark:bg-[#041428]/60 p-4 flex flex-wrap items-center justify-between gap-4">
                                <div class="flex items-center gap-3 min-w-0">
                                    @if($bannerPreviewUrl)
                                        <img src="{{ $bannerPreviewUrl }}" alt="Banner" class="w-24 h-12 rounded-lg object-cover border border-slate-200 shrink-0">
                                    @else
                                        <div class="w-24 h-12 rounded-lg flex items-center justify-center text-[10px] font-bold text-[#F4D57B] shrink-0"
                                             style="background: linear-gradient(135deg, #041428 0%, #0a2f5c 60%, #D4AF37 160%);">Default</div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="text-xs font-extrabold text-[#061E3A] dark:text-white">Banner Header Statis (1 Gambar)</div>
                                        <p class="text-[11px] text-slate-400">Untuk carousel multi-gambar, tambahkan blok <strong>+ Banner Slide</strong> di Susun Blok Konten.</p>
                                    </div>
                                </div>
                                <label class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-extrabold bg-[#061E3A] text-[#F4D57B] hover:bg-[#D4AF37] hover:text-[#041428] cursor-pointer transition">
                                    <span>⬆️ Unggah Banner</span>
                                    <input type="file" wire:model="bannerUpload" accept="image/*" class="hidden">
                                </label>
                            </div>
                        </div>

                        {{-- 2. Full Visual Customization (Background, Colors, & Button Styles) --}}
                        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h3 class="text-sm font-extrabold text-[#061E3A] dark:text-white">🎛️ Kustomisasi Background, Warna &amp; Gaya Tombol</h3>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-300">Pilih tema cepat atau aktifkan kustomisasi warna penuh.</p>
                                </div>
                                <label class="inline-flex items-center gap-2 text-xs font-extrabold cursor-pointer">
                                    <input type="checkbox" wire:model.live="customStyles.use_custom" class="rounded text-[#D4AF37]">
                                    <span>Aktifkan Warna Kustom</span>
                                </label>
                            </div>

                            {{-- Preset Themes --}}
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                @foreach(\App\Models\CreatorPage::THEMES as $tKey => $tLabel)
                                    <button type="button" wire:click="$set('theme', '{{ $tKey }}')"
                                            class="px-3 py-2 rounded-xl text-xs font-bold border text-left transition {{ $theme === $tKey && !($customStyles['use_custom'] ?? false) ? 'border-[#D4AF37] bg-[#D4AF37]/15 text-[#061E3A] dark:text-[#F4D57B]' : 'border-slate-200 dark:border-white/15 text-slate-600 dark:text-slate-300' }}">
                                        {{ $tLabel }}
                                    </button>
                                @endforeach
                            </div>

                            {{-- Full Custom Color & Button Pickers --}}
                            <div class="rounded-2xl border border-slate-200 dark:border-white/15 bg-slate-50/70 dark:bg-[#041428]/60 p-4 space-y-4">
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-bold mb-1">Tipe Background Halaman</label>
                                        <select wire:model.live="customStyles.bg_type"
                                                class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#061E3A] px-3 py-2 text-xs font-bold">
                                            <option value="solid">Warna Solid</option>
                                            <option value="gradient">Gradien (2 Warna)</option>
                                            <option value="image">Gambar Background</option>
                                        </select>
                                    </div>

                                    @if(($customStyles['bg_type'] ?? 'solid') === 'solid')
                                        <div>
                                            <label class="block text-[11px] font-bold mb-1">Warna Background</label>
                                            <input type="color" wire:model.live="customStyles.bg_color" class="h-9 w-full rounded-xl border border-slate-200">
                                        </div>
                                    @elseif(($customStyles['bg_type'] ?? 'solid') === 'gradient')
                                        <div>
                                            <label class="block text-[11px] font-bold mb-1">Gradien Dari</label>
                                            <input type="color" wire:model.live="customStyles.bg_gradient_from" class="h-9 w-full rounded-xl border border-slate-200">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold mb-1">Gradien Ke</label>
                                            <input type="color" wire:model.live="customStyles.bg_gradient_to" class="h-9 w-full rounded-xl border border-slate-200">
                                        </div>
                                    @else
                                        <div class="sm:col-span-2 flex items-center justify-between gap-2 rounded-xl border border-dashed border-slate-300 bg-white dark:bg-[#061E3A] px-3 py-2">
                                            <span class="text-[11px] text-slate-500">Upload Gambar Background Halaman</span>
                                            <label class="px-3 py-1 rounded-lg text-[11px] font-extrabold bg-[#061E3A] text-[#F4D57B] cursor-pointer">
                                                Pilih Gambar
                                                <input type="file" wire:model="bgImageUpload" accept="image/*" class="hidden">
                                            </label>
                                        </div>
                                    @endif
                                </div>

                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-bold mb-1">Warna Kartu</label>
                                        <input type="color" wire:model.live="customStyles.card_bg_color" class="h-9 w-full rounded-xl border border-slate-200">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold mb-1">Warna Teks</label>
                                        <input type="color" wire:model.live="customStyles.text_color" class="h-9 w-full rounded-xl border border-slate-200">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold mb-1">Warna Tombol</label>
                                        <input type="color" wire:model.live="customStyles.button_bg_color" class="h-9 w-full rounded-xl border border-slate-200">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold mb-1">Teks Tombol</label>
                                        <input type="color" wire:model.live="customStyles.button_text_color" class="h-9 w-full rounded-xl border border-slate-200">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-bold mb-1">Bentuk Tombol</label>
                                        <select wire:model.live="customStyles.button_radius"
                                                class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#061E3A] px-3 py-2 text-xs font-bold">
                                            <option value="rounded-none">Kotak Tegas (rounded-none)</option>
                                            <option value="rounded-xl">Rounded Sedang (rounded-xl)</option>
                                            <option value="rounded-full">Pill / Bulat Penuh (rounded-full)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold mb-1">Gaya Isi Tombol</label>
                                        <select wire:model.live="customStyles.button_style"
                                                class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#061E3A] px-3 py-2 text-xs font-bold">
                                            <option value="solid">Solid (Berisi Penuh)</option>
                                            <option value="outline">Outline (Garis Tepi)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- 3. Social Media Icons --}}
                        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                            <h3 class="text-sm font-extrabold text-[#061E3A] dark:text-white">🌐 Ikon Media Sosial</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach(['instagram', 'tiktok', 'youtube', 'whatsapp', 'linkedin', 'website'] as $sk)
                                    <div>
                                        <label class="flex items-center gap-1.5 text-[11px] font-bold uppercase text-slate-400 mb-1">
                                            <x-creator-social-icon :platform="$sk" class="w-3.5 h-3.5 text-[#D4AF37]" />
                                            <span>{{ ucfirst($sk) }}</span>
                                        </label>
                                        <input type="url" wire:model.live="socialLinks.{{ $sk }}" placeholder="https://..."
                                               class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3 py-2 text-xs">
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- 4. Susun Blok Konten (6 Modular Block Types including + Banner Slide) --}}
                        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                            <div>
                                <h3 class="text-sm font-extrabold text-[#061E3A] dark:text-white">🧱 Susun Blok Konten</h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-300">Tambahkan Produk Digital (Kartu E-Commerce), Link Kustom, Portofolio, Tentang, Video YouTube, atau Banner Slide.</p>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                <button type="button" wire:click="addBlock('product')" class="flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl text-xs font-extrabold bg-[#061E3A] text-[#F4D57B] hover:brightness-110 transition">🛍️ + Produk Digital</button>
                                <button type="button" wire:click="addBlock('custom_link')" class="flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl text-xs font-bold bg-slate-100 dark:bg-white/10 hover:bg-slate-200 transition">🔗 + Link Kustom</button>
                                <button type="button" wire:click="addBlock('portfolio')" class="flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl text-xs font-bold bg-slate-100 dark:bg-white/10 hover:bg-slate-200 transition">📁 + Portofolio</button>
                                <button type="button" wire:click="addBlock('about_card')" class="flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl text-xs font-bold bg-slate-100 dark:bg-white/10 hover:bg-slate-200 transition">✨ + Blok Tentang</button>
                                <button type="button" wire:click="addBlock('video_embed')" class="flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl text-xs font-bold bg-slate-100 dark:bg-white/10 hover:bg-slate-200 transition">🎬 + Video YouTube</button>
                                <button type="button" wire:click="addBlock('banner_slide')" class="flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl text-xs font-extrabold bg-amber-100 text-amber-900 hover:bg-amber-200 transition">🎞️ + Banner Slide</button>
                            </div>

                            <div class="space-y-3">
                                @forelse($blocks as $idx => $block)
                                    @php $bType = $block['block_type'] ?? 'custom_link'; @endphp
                                    <div class="rounded-2xl border border-slate-200 dark:border-white/15 bg-slate-50/70 dark:bg-[#041428]/70 overflow-hidden">
                                        <div class="px-4 py-2.5 bg-white/80 dark:bg-white/5 border-b border-slate-200/80 dark:border-white/10 flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-xs font-extrabold text-[#061E3A] dark:text-[#F4D57B]">
                                                {{ \App\Models\CreatorPageBlock::BLOCK_TYPES[$bType] ?? $bType }}
                                            </span>
                                            <div class="flex items-center gap-1.5 text-[11px]">
                                                <label class="inline-flex items-center gap-1 mr-1.5 font-bold cursor-pointer">
                                                    <input type="checkbox" wire:model.live="blocks.{{ $idx }}.is_active" class="rounded text-[#D4AF37]">
                                                    <span>Aktif</span>
                                                </label>
                                                <button type="button" wire:click="moveBlock({{ $idx }}, 'up')" class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-white/10 font-bold">↑</button>
                                                <button type="button" wire:click="moveBlock({{ $idx }}, 'down')" class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-white/10 font-bold">↓</button>
                                                <button type="button" wire:click="removeBlock({{ $idx }})" class="px-2.5 py-0.5 rounded-lg bg-rose-100 text-rose-700 font-bold">Hapus</button>
                                            </div>
                                        </div>

                                        <div class="p-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            @if($bType === 'product')
                                                <div>
                                                    <label class="block text-[11px] font-bold mb-1">Pilih Produk Digital Saya</label>
                                                    <select wire:model.live="blocks.{{ $idx }}.product_id"
                                                            class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#061E3A] px-3 py-2 text-xs font-bold">
                                                        <option value="">-- Pilih Produk --</option>
                                                        @foreach($myProducts as $prod)
                                                            <option value="{{ $prod->id }}">{{ $prod->name }} — Rp {{ number_format((float) $prod->price, 0, ',', '.') }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-bold mb-1">Tata Letak Kartu Produk</label>
                                                    <select wire:model.live="blocks.{{ $idx }}.meta.layout"
                                                            class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#061E3A] px-3 py-2 text-xs font-bold">
                                                        <option value="large_card">Kartu Besar (Full Width)</option>
                                                        <option value="grid_2">Grid 2 Kolom Mobile</option>
                                                    </select>
                                                </div>
                                            @endif

                                            <div>
                                                <label class="block text-[11px] font-bold mb-1">Judul Blok *</label>
                                                <input type="text" wire:model.live="blocks.{{ $idx }}.title" required
                                                       class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#061E3A] px-3 py-2 text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-bold mb-1">Badge Label (Opsional)</label>
                                                <input type="text" wire:model.live="blocks.{{ $idx }}.badge_text" placeholder="Best Seller / Promo"
                                                       class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#061E3A] px-3 py-2 text-xs">
                                            </div>

                                            @if($bType !== 'banner_slide')
                                                <div class="sm:col-span-2">
                                                    <label class="block text-[11px] font-bold mb-1">Subjudul / Deskripsi Singkat</label>
                                                    <input type="text" wire:model.live="blocks.{{ $idx }}.subtitle"
                                                           class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#061E3A] px-3 py-2 text-xs">
                                                </div>
                                            @endif

                                            @if(in_array($bType, ['custom_link', 'portfolio', 'video_embed'], true))
                                                <div class="sm:col-span-2">
                                                    <label class="block text-[11px] font-bold mb-1">URL Tujuan</label>
                                                    <input type="url" wire:model.live="blocks.{{ $idx }}.url" placeholder="https://..."
                                                           class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#061E3A] px-3 py-2 text-xs">
                                                </div>
                                            @endif

                                            @if($bType === 'banner_slide')
                                                <div class="sm:col-span-2 space-y-2.5">
                                                    <div class="flex items-center justify-between">
                                                        <span class="text-[11px] font-extrabold text-[#061E3A] dark:text-[#F4D57B]">Slide Carousel (2–5 Gambar)</span>
                                                        <button type="button" wire:click="addSlideToBlock({{ $idx }})"
                                                                class="px-2.5 py-1 rounded-lg text-[11px] font-extrabold bg-[#061E3A] text-[#F4D57B]">
                                                            + Tambah Slide
                                                        </button>
                                                    </div>
                                                    @foreach(($block['meta']['slides'] ?? []) as $sIdx => $slide)
                                                        <div class="rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-[#061E3A] p-3 grid grid-cols-1 sm:grid-cols-3 gap-2 items-center">
                                                            <div class="flex items-center gap-2">
                                                                <label class="px-2.5 py-1.5 rounded-lg text-[10px] font-bold bg-slate-100 dark:bg-white/10 cursor-pointer shrink-0">
                                                                    📷 Gambar {{ $sIdx + 1 }}
                                                                    <input type="file" wire:model="blockSlideUploads.{{ $idx }}.{{ $sIdx }}" accept="image/*" class="hidden">
                                                                </label>
                                                                @if(filled($slide['image'] ?? null))
                                                                    <span class="text-[10px] text-emerald-600 font-bold truncate">✓ Ada</span>
                                                                @endif
                                                            </div>
                                                            <input type="text" wire:model.live="blocks.{{ $idx }}.meta.slides.{{ $sIdx }}.caption" placeholder="Caption slide (opsional)"
                                                                   class="rounded-lg border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-2.5 py-1.5 text-[11px]">
                                                            <div class="flex items-center gap-1.5">
                                                                <input type="url" wire:model.live="blocks.{{ $idx }}.meta.slides.{{ $sIdx }}.url" placeholder="Link tujuan (opsional)"
                                                                       class="flex-1 rounded-lg border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-2.5 py-1.5 text-[11px]">
                                                                <button type="button" wire:click="removeSlideFromBlock({{ $idx }}, {{ $sIdx }})" class="px-2 py-1 rounded-lg bg-rose-100 text-rose-700 text-[10px] font-bold">✕</button>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="rounded-xl border border-dashed border-slate-300 dark:border-white/15 p-8 text-center text-xs text-slate-400">
                                        Belum ada blok konten. Klik salah satu tombol di atas untuk menyusun halaman Anda.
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
                        $useCustom = (bool) ($customStyles['use_custom'] ?? false);
                        $bgStyleAttr = '';
                        if ($useCustom) {
                            if (($customStyles['bg_type'] ?? 'solid') === 'gradient') {
                                $bgStyleAttr = 'background: linear-gradient(180deg, ' . e($customStyles['bg_gradient_from'] ?? '#041428') . ' 0%, ' . e($customStyles['bg_gradient_to'] ?? '#0a2f5c') . ' 100%); color: ' . e($customStyles['text_color'] ?? '#FFFFFF') . ';';
                            } elseif (($customStyles['bg_type'] ?? 'solid') === 'image' && $bgImagePreviewUrl) {
                                $bgStyleAttr = 'background-image: url(' . e($bgImagePreviewUrl) . '); background-size: cover; background-position: center; color: ' . e($customStyles['text_color'] ?? '#FFFFFF') . ';';
                            } else {
                                $bgStyleAttr = 'background-color: ' . e($customStyles['bg_color'] ?? '#041428') . '; color: ' . e($customStyles['text_color'] ?? '#FFFFFF') . ';';
                            }
                        }
                        $btnRadius = $customStyles['button_radius'] ?? 'rounded-xl';
                        $btnInlineStyle = ($customStyles['button_style'] ?? 'solid') === 'outline'
                            ? 'background: transparent; border: 2px solid ' . e($customStyles['button_bg_color'] ?? '#D4AF37') . '; color: ' . e($customStyles['button_bg_color'] ?? '#D4AF37') . ';'
                            : 'background-color: ' . e($customStyles['button_bg_color'] ?? '#D4AF37') . '; color: ' . e($customStyles['button_text_color'] ?? '#041428') . ';';
                        $cardInlineStyle = $useCustom
                            ? 'background-color: ' . e($customStyles['card_bg_color'] ?? '#08264A') . '; color: ' . e($customStyles['text_color'] ?? '#FFFFFF') . ';'
                            : '';
                    @endphp

                    <div class="w-full max-w-[360px] rounded-[2.75rem] border-[10px] border-slate-900 bg-slate-900 shadow-2xl overflow-hidden">
                        <div class="h-6 bg-slate-900 flex items-center justify-center"><div class="w-24 h-3.5 rounded-full bg-slate-800"></div></div>
                        <div class="h-[640px] overflow-y-auto pb-8 {{ $useCustom ? '' : 'bg-[#061E3A] text-white' }}" style="{{ $bgStyleAttr }}">
                            {{-- Static Header Banner --}}
                            <div class="relative z-0 h-32 w-full overflow-hidden" style="background: linear-gradient(135deg, #041428 0%, #0a2f5c 60%, #D4AF37 160%);">
                                @if($bannerPreviewUrl)
                                    <img src="{{ $bannerPreviewUrl }}" alt="Banner" class="w-full h-full object-cover">
                                @endif
                            </div>

                            {{-- Avatar Wrapper (z-20 OUTSIDE banner overflow-hidden) --}}
                            <div class="relative z-20 px-5 -mt-11 text-center space-y-2">
                                @if($avatarPreviewUrl)
                                    <img src="{{ $avatarPreviewUrl }}" alt="{{ $display_name }}" class="relative z-20 w-20 h-20 rounded-full object-cover mx-auto ring-4 ring-[#D4AF37] bg-[#041428] shadow-xl">
                                @else
                                    <div class="relative z-20 w-20 h-20 rounded-full mx-auto flex items-center justify-center text-xl font-black bg-[#041428] text-[#F4D57B] ring-4 ring-[#D4AF37] shadow-xl">
                                        {{ mb_strtoupper(mb_substr($display_name ?: 'K', 0, 1)) }}
                                    </div>
                                @endif
                                <div class="font-extrabold text-base">{{ $display_name ?: 'Nama Kreator' }} <span class="text-[#D4AF37] text-xs">✓</span></div>
                                @if(filled($tagline)) <p class="text-[11px] opacity-80">{{ $tagline }}</p> @endif

                                @php $activeSocials = collect($socialLinks)->filter(fn ($v) => filled($v)); @endphp
                                @if($activeSocials->isNotEmpty())
                                    <div class="flex flex-wrap justify-center gap-2 pt-1">
                                        @foreach($activeSocials as $sk => $sv)
                                            <span class="w-8 h-8 rounded-full inline-flex items-center justify-center border border-white/20" style="{{ $cardInlineStyle }}">
                                                <x-creator-social-icon :platform="$sk" class="w-3.5 h-3.5" />
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            {{-- Blocks Preview --}}
                            <div class="px-4 mt-5 space-y-3">
                                @foreach($blocks as $b)
                                    @if(!($b['is_active'] ?? true)) @continue @endif
                                    @php
                                        $bt = $b['block_type'] ?? 'custom_link';
                                        $bProd = !empty($b['product_id']) ? $productsById->get((int) $b['product_id']) : null;
                                    @endphp
                                    @if($bt === 'product' && $bProd)
                                        <div class="rounded-2xl border border-white/15 overflow-hidden shadow" style="{{ $cardInlineStyle ?: 'background: rgba(255,255,255,0.1);' }}">
                                            <div class="h-24 bg-slate-900/40 flex items-center justify-center overflow-hidden">
                                                @if($bProd->thumbnail)
                                                    <img src="{{ asset('storage/' . $bProd->thumbnail) }}" alt="{{ $bProd->name }}" class="w-full h-full object-cover">
                                                @else
                                                    <span class="text-2xl">🎓</span>
                                                @endif
                                            </div>
                                            <div class="p-3 space-y-1.5">
                                                <div class="font-extrabold text-xs">{{ $b['title'] ?: $bProd->name }}</div>
                                                <div class="text-xs font-black text-[#D4AF37]">Rp {{ number_format((float) $bProd->price, 0, ',', '.') }}</div>
                                                <div class="px-3 py-1.5 text-center text-[10px] font-extrabold {{ $btnRadius }}" style="{{ $btnInlineStyle }}">
                                                    Lihat &amp; Beli
                                                </div>
                                            </div>
                                        </div>
                                    @else
                                        <div class="p-3.5 border border-white/15 {{ $btnRadius }} text-center font-extrabold text-xs" style="{{ $bt === 'custom_link' ? $btnInlineStyle : ($cardInlineStyle ?: 'background: rgba(255,255,255,0.1);') }}">
                                            {{ $b['title'] ?? 'Blok Konten' }}
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        {{-- TAB 2: DESAIN TOKO KREATOR (/toko/{slug}) --}}
        @else
            <form wire:submit="saveLinkBio" class="max-w-4xl space-y-6">
                <div class="rounded-2xl border border-[#D4AF37]/40 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4"
                     style="background: linear-gradient(135deg, #041428 0%, #061E3A 60%, #0a2d57 100%); color: #FFFFFF;"
                     x-data="{ copied: false }">
                    <div class="min-w-0">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#F4D57B]">🛍️ URL Etalase Toko Kreator Anda</div>
                        <div class="mt-1 font-mono text-sm sm:text-base font-extrabold text-white truncate">{{ $shopUrl }}</div>
                        <p class="mt-1 text-[11px] text-slate-300">Pengunjung dari halaman Detail Produk di My MIQANS otomatis diarahkan ke Toko ini.</p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button"
                                @click="navigator.clipboard?.writeText('{{ $shopUrl }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                class="px-3.5 py-2 rounded-xl text-xs font-extrabold bg-white/15 hover:bg-white/25 text-white border border-white/20">
                            <span x-text="copied ? '✓ Tersalin!' : '📋 Salin Link Toko'">📋 Salin Link Toko</span>
                        </button>
                        <a href="{{ $shopUrl }}" target="_blank" rel="noopener noreferrer"
                           class="px-4 py-2 rounded-xl text-xs font-extrabold shadow"
                           style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                            Buka Toko ↗
                        </a>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-5">
                    <h3 class="text-sm font-extrabold text-[#061E3A] dark:text-white">🏪 Pengaturan Etalase Toko Kreator</h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold mb-1">Nama Toko</label>
                            <input type="text" wire:model="shop_name" placeholder="Toko Resmi Ustadz Syarief"
                                   class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Warna Aksen Toko</label>
                            <input type="color" wire:model="shop_accent_color" class="h-10 w-full rounded-xl border border-slate-200">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold mb-1">Deskripsi Toko</label>
                            <textarea wire:model="shop_description" rows="3" placeholder="Ceritakan keunggulan kelas & e-book di toko Anda..."
                                      class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428] px-3.5 py-2 text-xs"></textarea>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-dashed border-slate-300 dark:border-white/20 bg-slate-50/80 dark:bg-[#041428]/60 p-4 flex flex-wrap items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            @if($shopBannerPreviewUrl)
                                <img src="{{ $shopBannerPreviewUrl }}" alt="Banner Toko" class="w-28 h-14 rounded-lg object-cover border border-slate-200">
                            @else
                                <div class="w-28 h-14 rounded-lg flex items-center justify-center text-[10px] font-bold text-[#F4D57B]"
                                     style="background: linear-gradient(135deg, #041428 0%, #0a2f5c 60%, #D4AF37 160%);">Banner Toko</div>
                            @endif
                            <div>
                                <div class="text-xs font-extrabold text-[#061E3A] dark:text-white">Banner Lebar Etalase Toko</div>
                                <p class="text-[11px] text-slate-400">Rasio lebar 16:4 atau 1400×360px disarankan.</p>
                            </div>
                        </div>
                        <label class="px-4 py-2 rounded-xl text-xs font-extrabold bg-[#061E3A] text-[#F4D57B] hover:bg-[#D4AF37] hover:text-[#041428] cursor-pointer">
                            ⬆️ Unggah Banner Toko
                            <input type="file" wire:model="shopBannerUpload" accept="image/*" class="hidden">
                        </label>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-extrabold text-[#061E3A] dark:text-white">⭐ Produk Unggulan di Bagian Atas Etalase</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @forelse($myProducts as $prod)
                                <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 dark:border-white/15 px-3.5 py-2.5 text-xs font-bold cursor-pointer">
                                    <input type="checkbox" wire:model="shop_featured_product_ids" value="{{ $prod->id }}" class="rounded text-[#D4AF37]">
                                    <span class="truncate">{{ $prod->name }}</span>
                                </label>
                            @empty
                                <p class="text-xs text-slate-400">Belum ada produk digital aktif.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" wire:loading.attr="disabled"
                                class="px-7 py-3 rounded-xl text-sm font-extrabold shadow-xl transition hover:brightness-110"
                                style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                            💾 Simpan Pengaturan Toko
                        </button>
                    </div>
                </div>
            </form>
        @endif
    </div>
</x-filament-panels::page>
