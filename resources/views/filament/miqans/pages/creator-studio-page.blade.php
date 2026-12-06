<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Executive Header Banner --}}
        <div class="rounded-3xl border-2 p-6 sm:p-8 shadow-xl text-white flex flex-col md:flex-row md:items-center justify-between gap-5"
             style="background: linear-gradient(135deg, #041428 0%, #061E3A 55%, #0A2E5C 100%); border-color: rgba(212, 175, 55, 0.65);">
            <div class="space-y-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider bg-[#D4AF37] text-[#041428] shadow">
                    🎬 Creator Studio MIQANS
                </span>
                <h2 class="text-xl sm:text-2xl font-extrabold text-white">
                    Bangun & Jual Kelas Online Anda di Marketplace MIQANS
                </h2>
                <p class="text-xs sm:text-sm text-slate-300 max-w-2xl">
                    Susun kurikulum modul & materi (Video, PDF, Link, Teks), ajukan review ke Admin MIQA, dan nikmati bagi hasil otomatis <strong class="text-[#F4D57B]">hingga 80%</strong> dari setiap penjualan kelas Anda.
                </p>
            </div>

            <div class="shrink-0">
                <button type="button"
                        wire:click="startNewCourse"
                        class="inline-flex items-center gap-2 px-5 py-3 rounded-xl font-extrabold text-xs sm:text-sm shadow-lg transition hover:brightness-110"
                        style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                    <span>+ Buat Kelas Baru</span>
                </button>
            </div>
        </div>

        {{-- 2 Main Tabs --}}
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 dark:border-white/10 pb-3">
            <button type="button"
                    wire:click="$set('activeTab', 'courses')"
                    class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition {{ $activeTab === 'courses' ? 'bg-[#061E3A] text-[#F4D57B] border border-[#D4AF37] shadow-sm' : 'bg-white dark:bg-[#061E3A]/60 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-white/10 hover:border-[#D4AF37]' }}">
                📚 Kelola & Jual Kelas Saya ({{ $myCourses->count() }})
            </button>

            <button type="button"
                    wire:click="$set('activeTab', 'earnings')"
                    class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition {{ $activeTab === 'earnings' ? 'bg-[#061E3A] text-[#F4D57B] border border-[#D4AF37] shadow-sm' : 'bg-white dark:bg-[#061E3A]/60 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-white/10 hover:border-[#D4AF37]' }}">
                💰 Pendapatan & Pencairan Kreator
            </button>
        </div>

        {{-- TAB A: Kelola & Jual Kelas Saya --}}
        @if ($activeTab === 'courses')
            @if ($showBuilder)
                {{-- Udemy-style Course & Curriculum Builder --}}
                <div class="rounded-2xl border-2 border-[#D4AF37]/50 bg-white dark:bg-[#061E3A] p-6 sm:p-8 shadow-lg space-y-6">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 dark:border-white/10 pb-4">
                        <div>
                            <h3 class="text-lg font-extrabold text-[#061E3A] dark:text-white">
                                {{ $editingProductId ? '✏️ Edit Kelas & Kurikulum' : '✨ Buat Kelas Baru' }}
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-300">Lengkapi informasi kelas dan susun modul serta materi pembelajaran di bawah ini.</p>
                        </div>

                        <button type="button" wire:click="cancelBuilder"
                                class="px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-200 hover:bg-slate-200 transition">
                            ← Kembali ke Daftar Kelas
                        </button>
                    </div>

                    {{-- Info Kelas --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1.5">Judul Kelas <span class="text-rose-500">*</span></label>
                            <input type="text" wire:model="course_name" placeholder="Contoh: Masterclass Public Speaking Dakwah untuk Gen-Z"
                                   class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none">
                            @error('course_name') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1.5">Format Kelas <span class="text-rose-500">*</span></label>
                            <select wire:model="course_type"
                                    class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none">
                                <option value="digital_product">E-Learning / Kursus Video Mandiri (Udemy)</option>
                                <option value="short_class">Short Class Tematik</option>
                            </select>
                            @error('course_type') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1.5">Sub-Kategori (Opsional)</label>
                            <select wire:model="course_category_id"
                                    class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none">
                                <option value="">-- Pilih Sub-Kategori --</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                            @error('course_category_id') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1.5">Harga Jual Kelas (Rp) <span class="text-rose-500">*</span></label>
                            <input type="number" wire:model="course_price" min="0" step="1000"
                                   class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm font-bold text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none">
                            @error('course_price') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1.5">Thumbnail Kelas (Opsional)</label>
                            <input type="file" wire:model="course_thumbnail" accept="image/*"
                                   class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs text-slate-600 dark:text-slate-200">
                            @error('course_thumbnail') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1.5">Deskripsi Lengkap & Manfaat Kelas <span class="text-rose-500">*</span></label>
                            <textarea wire:model="course_description" rows="4" placeholder="Jelaskan apa yang akan dipelajari peserta, target audiens, dan hasil yang didapat..."
                                      class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none"></textarea>
                            @error('course_description') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Builder Kurikulum (Repeater Modul -> Repeater Materi) --}}
                    <div class="space-y-4 pt-4 border-t border-slate-200 dark:border-white/10">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h4 class="text-base font-extrabold text-[#061E3A] dark:text-white">📑 Builder Kurikulum (Modul & Materi)</h4>
                                <p class="text-xs text-slate-500 dark:text-slate-300">Susun bab/modul kelas beserta daftar materi Video, PDF, Link, atau Teks.</p>
                            </div>
                            <button type="button" wire:click="addModule"
                                    class="px-3.5 py-2 rounded-xl text-xs font-extrabold bg-[#061E3A] text-[#F4D57B] border border-[#D4AF37]/50 hover:brightness-110 transition">
                                + Tambah Modul / Bab
                            </button>
                        </div>
                        @error('modules') <p class="text-xs text-rose-500">{{ $message }}</p> @enderror

                        <div class="space-y-4">
                            @foreach ($modules as $sIdx => $mod)
                                <div wire:key="mod-{{ $sIdx }}" class="rounded-2xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-[#041428]/70 p-5 space-y-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-[#061E3A] text-[#F4D57B]">
                                            Modul {{ $sIdx + 1 }}
                                        </span>
                                        <button type="button" wire:click="removeModule({{ $sIdx }})"
                                                class="text-xs font-bold text-rose-600 hover:underline">
                                            Hapus Modul
                                        </button>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Judul Modul</label>
                                            <input type="text" wire:model="modules.{{ $sIdx }}.title"
                                                   class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#061E3A] px-3.5 py-2 text-sm text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Ringkasan Modul (Opsional)</label>
                                            <input type="text" wire:model="modules.{{ $sIdx }}.description"
                                                   class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#061E3A] px-3.5 py-2 text-sm text-[#061E3A] dark:text-white focus:border-[#D4AF37] focus:outline-none">
                                        </div>
                                    </div>

                                    {{-- Materials inside this Module --}}
                                    <div class="pl-3 border-l-2 border-[#D4AF37]/60 space-y-3">
                                        <div class="flex items-center justify-between">
                                            <span class="text-xs font-extrabold text-[#061E3A] dark:text-[#F4D57B]">Daftar Materi</span>
                                            <button type="button" wire:click="addMaterial({{ $sIdx }})"
                                                    class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-100 text-amber-900 hover:bg-amber-200 transition">
                                                + Tambah Materi
                                            </button>
                                        </div>

                                        @foreach ($mod['materials'] as $mIdx => $mat)
                                            <div wire:key="mat-{{ $sIdx }}-{{ $mIdx }}" class="rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-4 space-y-3">
                                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                                                    <div class="sm:col-span-5">
                                                        <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-300 mb-1">Judul Materi</label>
                                                        <input type="text" wire:model="modules.{{ $sIdx }}.materials.{{ $mIdx }}.title"
                                                               class="w-full rounded-lg border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs text-[#061E3A] dark:text-white">
                                                    </div>
                                                    <div class="sm:col-span-3">
                                                        <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-300 mb-1">Tipe</label>
                                                        <select wire:model.live="modules.{{ $sIdx }}.materials.{{ $mIdx }}.type"
                                                                class="w-full rounded-lg border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs text-[#061E3A] dark:text-white">
                                                            <option value="video">Video (Link / Embed)</option>
                                                            <option value="pdf">Modul PDF (URL)</option>
                                                            <option value="link">Tautan / Referensi</option>
                                                            <option value="text">Artikel / Teks</option>
                                                        </select>
                                                    </div>
                                                    <div class="sm:col-span-3">
                                                        <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-300 mb-1">URL Video / File / Link</label>
                                                        <input type="text" wire:model="modules.{{ $sIdx }}.materials.{{ $mIdx }}.content_url" placeholder="https://..."
                                                               class="w-full rounded-lg border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs text-[#061E3A] dark:text-white">
                                                    </div>
                                                    <div class="sm:col-span-1 text-right">
                                                        <button type="button" wire:click="removeMaterial({{ $sIdx }}, {{ $mIdx }})"
                                                                class="text-xs font-bold text-rose-500 hover:underline">
                                                            ✕
                                                        </button>
                                                    </div>
                                                </div>

                                                @if (($mat['type'] ?? 'video') === 'video')
                                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                                        <div class="sm:col-span-4">
                                                            <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-300 mb-1">Sumber Video</label>
                                                            <select wire:model.live="modules.{{ $sIdx }}.materials.{{ $mIdx }}.video_source"
                                                                    class="w-full rounded-lg border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs text-[#061E3A] dark:text-white">
                                                                <option value="url">Link (YouTube / Vimeo / Drive)</option>
                                                                <option value="embed">Embed Code (&lt;iframe&gt;)</option>
                                                            </select>
                                                        </div>
                                                        @if (($mat['video_source'] ?? 'url') === 'embed')
                                                            <div class="sm:col-span-8">
                                                                <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-300 mb-1">Kode Embed (&lt;iframe&gt;)</label>
                                                                <textarea wire:model="modules.{{ $sIdx }}.materials.{{ $mIdx }}.video_embed_code" rows="2" placeholder="<iframe src=&quot;...&quot;></iframe>"
                                                                          class="w-full rounded-lg border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs font-mono text-[#061E3A] dark:text-white"></textarea>
                                                            </div>
                                                        @endif
                                                    </div>
                                                @endif

                                                <div>
                                                    <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-300 mb-1">Catatan / Isi Teks Materi (Opsional)</label>
                                                    <textarea wire:model="modules.{{ $sIdx }}.materials.{{ $mIdx }}.body" rows="2" placeholder="Ringkasan atau isi materi teks..."
                                                              class="w-full rounded-lg border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-3 py-2 text-xs text-[#061E3A] dark:text-white"></textarea>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="pt-4 border-t border-slate-200 dark:border-white/10 flex flex-wrap items-center justify-end gap-3">
                        <button type="button" wire:click="saveDraft"
                                class="px-5 py-3 rounded-xl text-xs sm:text-sm font-bold bg-slate-100 dark:bg-white/10 text-[#061E3A] dark:text-white hover:bg-slate-200 transition">
                            💾 Simpan Draft
                        </button>

                        <button type="button" wire:click="submitForReview"
                                class="px-6 py-3 rounded-xl text-xs sm:text-sm font-extrabold shadow-md transition hover:brightness-110"
                                style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                            🚀 Ajukan Review ke Admin MIQA
                        </button>
                    </div>
                </div>
            @else
                {{-- Course Cards List --}}
                @if ($myCourses->isEmpty())
                    <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-10 text-center space-y-3">
                        <p class="text-base font-extrabold text-[#061E3A] dark:text-white">Anda belum memiliki kelas di Creator Studio.</p>
                        <p class="text-xs text-slate-500 dark:text-slate-300 max-w-md mx-auto">
                            Mulai bagikan ilmu dan karya Anda sekarang. Klik tombol <strong>+ Buat Kelas Baru</strong> untuk menyusun kurikulum pertama Anda!
                        </p>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                        @foreach ($myCourses as $course)
                            <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] overflow-hidden shadow-sm flex flex-col justify-between">
                                <div class="p-5 space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        @if ($course->approval_status === 'approved')
                                            <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-emerald-100 text-emerald-800">✓ Tayang (Approved)</span>
                                        @elseif ($course->approval_status === 'pending_review')
                                            <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-amber-100 text-amber-800">⏳ Menunggu Review</span>
                                        @elseif ($course->approval_status === 'rejected')
                                            <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-rose-100 text-rose-800">✕ Perlu Revisi</span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-slate-100 text-slate-700">📝 Draft</span>
                                        @endif

                                        <span class="text-[11px] font-bold text-slate-500 dark:text-slate-300">
                                            Fee Platform: {{ rtrim(rtrim(number_format((float) $course->platform_fee_percent, 2, '.', ''), '0'), '.') }}%
                                        </span>
                                    </div>

                                    <h4 class="text-base font-extrabold text-[#061E3A] dark:text-white line-clamp-2">{{ $course->name }}</h4>

                                    <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-300">
                                        <span>📑 {{ $course->learning_sessions_count }} Modul</span>
                                        <span>👥 {{ $course->enrollments_count }} Siswa</span>
                                        <span class="font-extrabold text-[#C89B2B] dark:text-[#F4D57B]">Rp {{ number_format((float) $course->price, 0, ',', '.') }}</span>
                                    </div>

                                    @if ($course->approval_status === 'rejected' && filled($course->rejection_reason))
                                        <div class="rounded-xl bg-rose-50 dark:bg-rose-500/15 border border-rose-200 dark:border-rose-400/30 p-3">
                                            <p class="text-[11px] font-extrabold text-rose-700 dark:text-rose-300">Catatan Reviewer Admin:</p>
                                            <p class="text-xs text-rose-600 dark:text-rose-200 mt-0.5">{{ $course->rejection_reason }}</p>
                                        </div>
                                    @endif
                                </div>

                                <div class="px-5 pb-5 flex items-center gap-2">
                                    <button type="button" wire:click="editCourse({{ $course->id }})"
                                            class="flex-1 px-4 py-2 rounded-xl text-xs font-extrabold bg-[#061E3A] text-[#F4D57B] border border-[#D4AF37]/40 hover:brightness-110 transition">
                                        ✏️ Edit & Kurikulum
                                    </button>

                                    @if ($course->approval_status === 'approved' && $course->is_active)
                                        <a href="{{ route('storefront.show', $course->slug) }}" target="_blank"
                                           class="px-3.5 py-2 rounded-xl text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 transition">
                                            Lihat ↗
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif
        @endif

        {{-- TAB B: Pendapatan & Pencairan Kreator --}}
        @if ($activeTab === 'earnings')
            <div class="space-y-6">
                {{-- 4 KPI Cards --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">Total Kelas Tayang</span>
                        <p class="mt-2 text-2xl font-extrabold text-[#061E3A] dark:text-white">{{ $publishedCoursesCount }} Kelas</p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">Total Siswa Pembeli</span>
                        <p class="mt-2 text-2xl font-extrabold text-[#061E3A] dark:text-white">{{ $totalStudents }} Siswa</p>
                    </div>

                    <div class="rounded-2xl border-2 p-5 shadow-sm text-white"
                         style="background: linear-gradient(135deg, #061E3A 0%, #0A2E5C 100%); border-color: rgba(212, 175, 55, 0.65);">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#F4D57B]">Saldo Bagi Hasil Bisa Dicairkan</span>
                        <p class="mt-2 text-2xl font-extrabold text-white">Rp {{ number_format($availableBalance, 0, ',', '.') }}</p>
                        <span class="text-[11px] text-slate-300">Min. pencairan Rp {{ number_format($minPayout, 0, ',', '.') }}</span>
                    </div>

                    <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">Total Sudah Dicairkan</span>
                        <p class="mt-2 text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">Rp {{ number_format($totalPaidOut, 0, ',', '.') }}</p>
                    </div>
                </div>

                {{-- Form Pencairan & Riwayat Payout --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <div class="lg:col-span-5 rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                        <h3 class="text-lg font-extrabold text-[#061E3A] dark:text-white">🏦 Ajukan Pencairan Bagi Hasil</h3>
                        <form wire:submit="requestWithdraw" class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Nama Bank / E-Wallet</label>
                                <input type="text" wire:model="bank_name" placeholder="Contoh: Bank BSI / BCA"
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white">
                                @error('bank_name') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Nomor Rekening</label>
                                <input type="text" wire:model="bank_account_number" placeholder="Contoh: 7123456789"
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white">
                                @error('bank_account_number') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-[#061E3A] dark:text-slate-200 mb-1">Nama Pemilik Rekening</label>
                                <input type="text" wire:model="bank_account_name" placeholder="Sesuai buku tabungan"
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-[#041428] px-4 py-2.5 text-sm text-[#061E3A] dark:text-white">
                                @error('bank_account_name') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div class="flex items-center gap-2 pt-1">
                                <button type="button" wire:click="saveBankAccount"
                                        class="px-4 py-2.5 rounded-xl text-xs font-bold bg-slate-100 dark:bg-white/10 text-[#061E3A] dark:text-white hover:bg-slate-200 transition">
                                    Simpan Rekening
                                </button>
                                <button type="submit"
                                        class="flex-1 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold shadow transition hover:brightness-110"
                                        style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                    💸 Ajukan Pencairan
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="lg:col-span-7 rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                        <h3 class="text-lg font-extrabold text-[#061E3A] dark:text-white">📄 Riwayat Pencairan Kreator</h3>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs sm:text-sm">
                                <thead class="border-b border-slate-200 dark:border-white/10 text-[11px] uppercase text-slate-500 dark:text-slate-300">
                                    <tr>
                                        <th class="py-2 pr-3">No. Pencairan</th>
                                        <th class="py-2 pr-3">Nominal</th>
                                        <th class="py-2 pr-3">Rekening</th>
                                        <th class="py-2">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                                    @forelse ($payouts as $payout)
                                        <tr>
                                            <td class="py-2.5 pr-3 font-mono font-bold text-[#061E3A] dark:text-white">{{ $payout->payout_number }}</td>
                                            <td class="py-2.5 pr-3 font-extrabold text-[#061E3A] dark:text-[#F4D57B]">Rp {{ number_format((float) $payout->amount, 0, ',', '.') }}</td>
                                            <td class="py-2.5 pr-3 text-xs text-slate-500 dark:text-slate-300">{{ $payout->bank_name }} — {{ $payout->bank_account_number }}</td>
                                            <td class="py-2.5">
                                                @if ($payout->status === 'paid')
                                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-100 text-emerald-800">Ditransfer</span>
                                                @elseif ($payout->status === 'rejected')
                                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-rose-100 text-rose-800">Ditolak</span>
                                                @else
                                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-amber-100 text-amber-800">Pending</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="py-6 text-center text-xs text-slate-400">Belum ada riwayat pencairan bagi hasil.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Riwayat Penjualan Kelas Kreator --}}
                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
                    <h3 class="text-lg font-extrabold text-[#061E3A] dark:text-white">📊 Riwayat Penjualan & Bagi Hasil Kelas</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs sm:text-sm">
                            <thead class="border-b border-slate-200 dark:border-white/10 text-[11px] uppercase text-slate-500 dark:text-slate-300">
                                <tr>
                                    <th class="py-2.5 pr-3">Tanggal</th>
                                    <th class="py-2.5 pr-3">Nama Kelas</th>
                                    <th class="py-2.5 pr-3">Gross</th>
                                    <th class="py-2.5 pr-3">Fee Platform</th>
                                    <th class="py-2.5 pr-3">Net Kreator</th>
                                    <th class="py-2.5">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                                @forelse ($earnings as $earning)
                                    <tr>
                                        <td class="py-2.5 pr-3 text-xs text-slate-500 dark:text-slate-300">{{ $earning->created_at?->format('d M Y') }}</td>
                                        <td class="py-2.5 pr-3 font-bold text-[#061E3A] dark:text-white">{{ $earning->product?->name ?? 'Kelas' }}</td>
                                        <td class="py-2.5 pr-3 text-slate-600 dark:text-slate-300">Rp {{ number_format((float) $earning->gross_amount, 0, ',', '.') }}</td>
                                        <td class="py-2.5 pr-3 text-xs text-rose-500">
                                            -{{ rtrim(rtrim(number_format((float) $earning->platform_fee_percent, 2, '.', ''), '0'), '.') }}%
                                            (Rp {{ number_format((float) $earning->platform_fee_amount, 0, ',', '.') }})
                                        </td>
                                        <td class="py-2.5 pr-3 font-extrabold text-emerald-600 dark:text-emerald-400">
                                            +Rp {{ number_format((float) $earning->net_creator_amount, 0, ',', '.') }}
                                        </td>
                                        <td class="py-2.5">
                                            @if ($earning->status === 'paid')
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-100 text-emerald-800">Dicairkan</span>
                                            @elseif ($earning->payout_id)
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-sky-100 text-sky-800">Proses Withdraw</span>
                                            @else
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-amber-100 text-amber-800">Siap Dicairkan</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-8 text-center text-xs text-slate-400">Belum ada penjualan kelas kreator.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
