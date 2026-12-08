@props(['widget', 'page' => null])

@php
    $settings = $widget->settings ?? [];
    $formName = $settings['form_name'] ?? 'Form Informasi Program';
    $title = $settings['title'] ?? 'Dapatkan Informasi Lengkap & Penawaran Spesial';
    $subtitle = $settings['subtitle'] ?? 'Isi data singkat di bawah ini, tim MIQA akan segera menghubungi Anda.';
    $submitText = $settings['submit_text'] ?? 'Kirim Data Sekarang';
    $successMessage = $settings['success_message'] ?? 'Terima kasih! Data Anda telah kami terima dan tim MIQA akan segera menghubungi Anda.';
    $customFields = is_array($settings['custom_fields'] ?? null)
        ? array_values(array_filter($settings['custom_fields'], 'is_array'))
        : [];
    $sourceSlug = $page?->slug ?? request()->route('slug') ?? 'homepage';
    $sourceTitle = $page?->title ?? 'Halaman CMS';
@endphp

<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="rounded-3xl border border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/90 text-slate-900 dark:text-white shadow-xl p-6 sm:p-10">
        <div class="text-center mb-8">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-[#D4AF37]/15 text-[#9A7412] dark:text-[#F4D57B] border border-[#D4AF37]/30">
                {{ $formName }}
            </span>
            <h2 class="mt-3 text-2xl sm:text-3xl font-extrabold tracking-tight">
                {{ $title }}
            </h2>
            @if(filled($subtitle))
                <p class="mt-2 text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ $subtitle }}
                </p>
            @endif
        </div>

        @if(session('cms_lead_success'))
            <div class="mb-6 rounded-2xl border border-emerald-300 bg-emerald-50 dark:bg-emerald-950/50 text-emerald-800 dark:text-emerald-200 px-4 py-3 text-sm font-medium">
                {{ session('cms_lead_success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 rounded-2xl border border-rose-300 bg-rose-50 dark:bg-rose-950/50 text-rose-800 dark:text-rose-200 px-4 py-3 text-sm">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('leads.submit') }}" class="space-y-5">
            @csrf
            <input type="hidden" name="form_name" value="{{ $formName }}">
            <input type="hidden" name="source_page_slug" value="{{ $sourceSlug }}">
            <input type="hidden" name="source_page_title" value="{{ $sourceTitle }}">
            <input type="hidden" name="success_message" value="{{ $successMessage }}">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold uppercase tracking-wide text-slate-600 dark:text-slate-300 mb-1.5">
                        Nama Lengkap <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           name="name"
                           value="{{ old('name', auth()->user()?->name) }}"
                           required
                           placeholder="Masukkan nama lengkap Anda"
                           class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-800 px-4 py-3 text-sm focus:border-[#D4AF37] focus:ring-[#D4AF37]">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wide text-slate-600 dark:text-slate-300 mb-1.5">
                        Email
                    </label>
                    <input type="email"
                           name="email"
                           value="{{ old('email', auth()->user()?->email) }}"
                           placeholder="nama@email.com"
                           class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-800 px-4 py-3 text-sm focus:border-[#D4AF37] focus:ring-[#D4AF37]">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wide text-slate-600 dark:text-slate-300 mb-1.5">
                        No. WhatsApp
                    </label>
                    <input type="tel"
                           name="phone"
                           value="{{ old('phone', auth()->user()?->phone) }}"
                           placeholder="0812xxxxxxxx"
                           class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-800 px-4 py-3 text-sm focus:border-[#D4AF37] focus:ring-[#D4AF37]">
                </div>
            </div>

            @foreach($customFields as $index => $field)
                @php
                    $label = $field['label'] ?? ('Field ' . ($index + 1));
                    $type = $field['type'] ?? 'text';
                    $placeholder = $field['placeholder'] ?? '';
                    $isRequired = (bool) ($field['required'] ?? false);
                    $key = \Illuminate\Support\Str::slug($label, '_') ?: ('field_' . ($index + 1));
                    $optionsRaw = (string) ($field['options'] ?? '');
                    $options = array_values(array_filter(array_map('trim', explode(',', $optionsRaw))));
                @endphp

                <div>
                    @if($type === 'checkbox')
                        <label class="inline-flex items-start gap-2.5 text-sm text-slate-700 dark:text-slate-200 cursor-pointer">
                            <input type="checkbox"
                                   name="payload[{{ $key }}]"
                                   value="Ya"
                                   @if($isRequired) required @endif
                                   class="mt-0.5 rounded border-slate-300 text-[#D4AF37] focus:ring-[#D4AF37]">
                            <span>{{ $label }} @if($isRequired)<span class="text-rose-500">*</span>@endif</span>
                        </label>
                    @else
                        <label class="block text-xs font-bold uppercase tracking-wide text-slate-600 dark:text-slate-300 mb-1.5">
                            {{ $label }} @if($isRequired)<span class="text-rose-500">*</span>@endif
                        </label>

                        @if($type === 'textarea')
                            <textarea name="payload[{{ $key }}]"
                                      rows="3"
                                      @if($isRequired) required @endif
                                      placeholder="{{ $placeholder }}"
                                      class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-800 px-4 py-3 text-sm focus:border-[#D4AF37] focus:ring-[#D4AF37]">{{ old("payload.{$key}") }}</textarea>
                        @elseif($type === 'select')
                            <select name="payload[{{ $key }}]"
                                    @if($isRequired) required @endif
                                    class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-800 px-4 py-3 text-sm focus:border-[#D4AF37] focus:ring-[#D4AF37]">
                                <option value="">-- Pilih {{ $label }} --</option>
                                @foreach($options as $opt)
                                    <option value="{{ $opt }}" @selected(old("payload.{$key}") === $opt)>{{ $opt }}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="{{ $type === 'phone' ? 'tel' : ($type === 'email' ? 'email' : 'text') }}"
                                   name="payload[{{ $key }}]"
                                   value="{{ old("payload.{$key}") }}"
                                   @if($isRequired) required @endif
                                   placeholder="{{ $placeholder }}"
                                   class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-800 px-4 py-3 text-sm focus:border-[#D4AF37] focus:ring-[#D4AF37]">
                        @endif
                    @endif
                </div>
            @endforeach

            <div class="pt-2">
                <button type="submit"
                        class="w-full inline-flex items-center justify-center px-6 py-3.5 rounded-xl font-bold text-sm bg-gradient-to-r from-[#F4D57B] via-[#D4AF37] to-[#C89B2B] text-[#041428] shadow-lg hover:brightness-110 transition">
                    {{ $submitText }}
                </button>
            </div>
        </form>
    </div>
</div>
