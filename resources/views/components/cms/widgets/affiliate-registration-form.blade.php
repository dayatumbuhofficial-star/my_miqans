@props(['widget', 'page' => null])

@php
    $settings = $widget->settings ?? [];
    $badge = $settings['badge'] ?? 'Program Kemitraan Affiliate MIQANS';
    $title = $settings['title'] ?? 'Gabung Jadi Affiliate Resmi MIQANS';
    $subtitle = $settings['subtitle'] ?? 'Dapatkan komisi menarik dari setiap peserta yang mendaftar melalui link referral Anda. Pengajuan Anda akan diverifikasi Admin.';
    $submitText = $settings['submit_text'] ?? 'Ajukan Pendaftaran Affiliate';
    $successMessage = $settings['success_message'] ?? 'Pendaftaran Affiliate Anda berhasil dikirim (status Pending) dan sedang menunggu persetujuan Admin.';
    $sourceSlug = $page?->slug ?? request()->route('slug') ?? 'homepage';
    $sourceTitle = $page?->title ?? 'Halaman Pendaftaran Affiliate';
@endphp

<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="rounded-3xl border-2 border-[#D4AF37]/40 bg-gradient-to-br from-[#041428] via-[#061E3A] to-[#0a2f5c] text-white shadow-2xl p-6 sm:p-10">
        <div class="text-center mb-8">
            @if(filled($badge))
                <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-[#D4AF37]/20 text-[#F4D57B] border border-[#D4AF37]/40">
                    🤝 {{ $badge }}
                </span>
            @endif
            <h2 class="mt-3 text-2xl sm:text-3xl font-extrabold tracking-tight text-white">
                {{ $title }}
            </h2>
            @if(filled($subtitle))
                <p class="mt-2 text-sm sm:text-base text-slate-300 leading-relaxed">
                    {{ $subtitle }}
                </p>
            @endif
        </div>

        @if(session('cms_affiliate_success'))
            <div class="mb-6 rounded-2xl border border-emerald-400/50 bg-emerald-500/15 text-emerald-100 px-4 py-3 text-sm font-medium">
                {{ session('cms_affiliate_success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 rounded-2xl border border-rose-400/50 bg-rose-500/15 text-rose-100 px-4 py-3 text-sm">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('affiliate.register.cms') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="source_page_slug" value="{{ $sourceSlug }}">
            <input type="hidden" name="source_page_title" value="{{ $sourceTitle }}">
            <input type="hidden" name="success_message" value="{{ $successMessage }}">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold uppercase tracking-wide text-[#F4D57B] mb-1.5">
                        Nama Lengkap <span class="text-rose-400">*</span>
                    </label>
                    <input type="text"
                           name="name"
                           value="{{ old('name', auth()->user()?->name) }}"
                           required
                           placeholder="Nama lengkap sesuai identitas"
                           class="w-full rounded-xl border border-white/15 bg-white/10 text-white placeholder-slate-400 px-4 py-3 text-sm focus:border-[#D4AF37] focus:ring-[#D4AF37]">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wide text-[#F4D57B] mb-1.5">
                        Email Aktif <span class="text-rose-400">*</span>
                    </label>
                    <input type="email"
                           name="email"
                           value="{{ old('email', auth()->user()?->email) }}"
                           required
                           placeholder="email@domain.com"
                           class="w-full rounded-xl border border-white/15 bg-white/10 text-white placeholder-slate-400 px-4 py-3 text-sm focus:border-[#D4AF37] focus:ring-[#D4AF37]">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wide text-[#F4D57B] mb-1.5">
                        No. WhatsApp Aktif <span class="text-rose-400">*</span>
                    </label>
                    <input type="tel"
                           name="phone"
                           value="{{ old('phone', auth()->user()?->phone) }}"
                           required
                           placeholder="0812xxxxxxxx"
                           class="w-full rounded-xl border border-white/15 bg-white/10 text-white placeholder-slate-400 px-4 py-3 text-sm focus:border-[#D4AF37] focus:ring-[#D4AF37]">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wide text-[#F4D57B] mb-1.5">
                        Akun Media Sosial / Website
                    </label>
                    <input type="text"
                           name="social_media"
                           value="{{ old('social_media') }}"
                           placeholder="@instagram / TikTok / YouTube"
                           class="w-full rounded-xl border border-white/15 bg-white/10 text-white placeholder-slate-400 px-4 py-3 text-sm focus:border-[#D4AF37] focus:ring-[#D4AF37]">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wide text-[#F4D57B] mb-1.5">
                        Kanal Promosi Utama
                    </label>
                    <select name="promotion_channel"
                            class="w-full rounded-xl border border-white/15 bg-[#061E3A] text-white px-4 py-3 text-sm focus:border-[#D4AF37] focus:ring-[#D4AF37]">
                        <option value="Instagram / TikTok" @selected(old('promotion_channel') === 'Instagram / TikTok')>Instagram / TikTok</option>
                        <option value="WhatsApp / Komunitas" @selected(old('promotion_channel') === 'WhatsApp / Komunitas')>WhatsApp / Grup Komunitas</option>
                        <option value="YouTube / Blog / Website" @selected(old('promotion_channel') === 'YouTube / Blog / Website')>YouTube / Blog / Website</option>
                        <option value="Jaringan Majelis / Sekolah" @selected(old('promotion_channel') === 'Jaringan Majelis / Sekolah')>Jaringan Majelis / Sekolah</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold uppercase tracking-wide text-[#F4D57B] mb-1.5">
                        Rencana Promosi / Catatan Singkat (Opsional)
                    </label>
                    <textarea name="motivation"
                              rows="2"
                              placeholder="Ceritakan singkat bagaimana Anda berencana mempromosikan program MIQA..."
                              class="w-full rounded-xl border border-white/15 bg-white/10 text-white placeholder-slate-400 px-4 py-3 text-sm focus:border-[#D4AF37] focus:ring-[#D4AF37]">{{ old('motivation') }}</textarea>
                </div>
            </div>

            <div class="pt-2">
                <button type="submit"
                        class="w-full inline-flex items-center justify-center px-6 py-3.5 rounded-xl font-bold text-sm bg-gradient-to-r from-[#F4D57B] via-[#D4AF37] to-[#C89B2B] text-[#041428] shadow-xl hover:brightness-110 transition">
                    {{ $submitText }}
                </button>
            </div>
        </form>
    </div>
</div>
