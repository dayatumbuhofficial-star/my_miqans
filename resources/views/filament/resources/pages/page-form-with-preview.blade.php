<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Toolbar Switcher Bar 2 Mode di Atas Halaman --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-gray-900 p-3 shadow-sm flex flex-wrap items-center justify-between gap-4">
            {{-- Tombol Switcher: Editor CMS (Kiri) vs Live Preview (Kanan) --}}
            <div class="inline-flex rounded-xl bg-slate-100 dark:bg-white/10 p-1 border border-slate-200 dark:border-white/10">
                <button type="button"
                        wire:click="setMode('editor')"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg font-bold text-xs transition {{ $viewMode === 'editor' ? 'bg-[#D4AF37] text-[#061E3A] shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    <span>Editor CMS</span>
                </button>

                <button type="button"
                        wire:click="setMode('preview')"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg font-bold text-xs transition {{ $viewMode === 'preview' ? 'bg-[#D4AF37] text-[#061E3A] shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    <span>Live Preview</span>
                </button>
            </div>

            {{-- Controls Tambahan saat Mode Preview Aktif --}}
            @if ($viewMode === 'preview')
                <div class="flex flex-wrap items-center gap-3">
                    {{-- Switcher Layar Desktop / Mobile --}}
                    <div class="inline-flex rounded-xl bg-slate-100 dark:bg-white/10 p-1 border border-slate-200 dark:border-white/10 text-xs">
                        <button type="button"
                                wire:click="setViewport('desktop')"
                                class="px-3 py-1.5 rounded-lg font-semibold transition {{ $previewViewport === 'desktop' ? 'bg-[#061E3A] text-[#F4D57B]' : 'text-slate-600 dark:text-slate-300 hover:text-black dark:hover:text-white' }}">
                            🖥️ Desktop (100%)
                        </button>
                        <button type="button"
                                wire:click="setViewport('mobile')"
                                class="px-3 py-1.5 rounded-lg font-semibold transition {{ $previewViewport === 'mobile' ? 'bg-[#061E3A] text-[#F4D57B]' : 'text-slate-600 dark:text-slate-300 hover:text-black dark:hover:text-white' }}">
                            📱 Mobile (390px)
                        </button>
                    </div>

                    {{-- Tombol Refresh Preview --}}
                    <button type="button"
                            wire:click="refreshPreview"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 dark:bg-white/10 hover:bg-slate-200 dark:hover:bg-white/20 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-white/10 text-xs font-semibold transition"
                            title="Segarkan Pratinjau">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span>Refresh</span>
                    </button>

                    {{-- Tombol Simpan Halaman Langsung dari Preview --}}
                    <x-filament::button wire:click="save" color="primary" size="sm">
                        Simpan Halaman
                    </x-filament::button>
                </div>
            @endif
        </div>

        {{-- Mode 1: Editor CMS (Full Width) --}}
        <div class="{{ $viewMode === 'editor' ? 'block' : 'hidden' }}">
            <form wire:submit="save" class="space-y-6">
                {{ $this->form }}

                <div class="mt-6 flex items-center justify-end gap-3 sticky bottom-4 z-20 bg-white/90 dark:bg-gray-900/90 backdrop-blur p-4 rounded-2xl border border-slate-200 dark:border-white/10 shadow-lg">
                    <button type="button"
                            wire:click="setMode('preview')"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-white/5 hover:bg-slate-50 dark:hover:bg-white/10 font-bold text-sm text-slate-700 dark:text-slate-200 transition">
                        <svg class="w-4 h-4 text-[#D4AF37]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        <span>Lihat Live Preview</span>
                    </button>

                    <x-filament::button type="submit" color="primary" size="lg">
                        Simpan Halaman
                    </x-filament::button>
                </div>
            </form>
        </div>

        {{-- Mode 2: Live Preview (Full Width) --}}
        <div class="{{ $viewMode === 'preview' ? 'block' : 'hidden' }}">
            <div class="rounded-3xl border-2 border-[#D4AF37]/30 bg-slate-900 p-4 shadow-2xl text-white">
                <div class="flex items-center justify-between pb-3 border-b border-white/10 text-xs text-slate-300">
                    <div class="flex items-center gap-2">
                        <span class="inline-block w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span class="font-bold tracking-wider uppercase">Live Preview Real-Time (Draft Form)</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-slate-400">Mode Layar: {{ ucfirst($previewViewport) }}</span>
                    </div>
                </div>

                {{-- Iframe Live Preview Container --}}
                <div class="mt-4 flex justify-center bg-slate-950/80 rounded-2xl p-2 sm:p-4 overflow-hidden border border-white/5 min-h-[750px]">
                    <div class="transition-all duration-300 w-full flex justify-center"
                         style="{{ $previewViewport === 'mobile' ? 'max-width: 390px;' : 'max-width: 100%;' }}">
                        <iframe id="cms-live-preview-frame"
                                key="preview-{{ $previewKey }}"
                                src="{{ $previewUrl }}"
                                class="w-full h-[750px] rounded-xl border border-slate-700 bg-white shadow-2xl"
                                style="border: none;"></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
