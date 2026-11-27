<x-filament-panels::page>
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-8 items-start">
        {{-- Kolom Kiri: Form Editor Hierarki (6 Kolom Desktop) --}}
        <div class="xl:col-span-6 space-y-6">
            <form wire:submit="save">
                {{ $this->form }}

                <div class="mt-6 flex items-center justify-end gap-3 sticky bottom-4 z-20 bg-white/90 dark:bg-gray-900/90 backdrop-blur p-4 rounded-2xl border border-slate-200 dark:border-white/10 shadow-lg">
                    <x-filament::button type="submit" color="primary" size="lg">
                        Simpan Perubahan & Perbarui Preview
                    </x-filament::button>
                </div>
            </form>
        </div>

        {{-- Kolom Kanan: Panel Live Preview Sticky (6 Kolom Desktop) --}}
        <div class="xl:col-span-6 sticky top-24 space-y-4">
            <div class="rounded-3xl border-2 border-[#D4AF37]/30 bg-slate-900 p-4 shadow-2xl text-white">
                {{-- Toolbar Preview --}}
                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-white/10 text-xs">
                    <div class="flex items-center gap-2">
                        <span class="inline-block w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span class="font-bold tracking-wider uppercase text-slate-300">Live Preview Backend</span>
                    </div>

                    <div class="flex items-center gap-2">
                        {{-- Switch Desktop / Mobile --}}
                        <div class="inline-flex rounded-xl bg-white/10 p-1 border border-white/10">
                            <button type="button"
                                    wire:click="setViewport('desktop')"
                                    class="px-2.5 py-1 rounded-lg font-semibold transition {{ $previewViewport === 'desktop' ? 'bg-[#D4AF37] text-[#061E3A]' : 'text-slate-300 hover:text-white' }}">
                                🖥️ Desktop
                            </button>
                            <button type="button"
                                    wire:click="setViewport('mobile')"
                                    class="px-2.5 py-1 rounded-lg font-semibold transition {{ $previewViewport === 'mobile' ? 'bg-[#D4AF37] text-[#061E3A]' : 'text-slate-300 hover:text-white' }}">
                                📱 Mobile
                            </button>
                        </div>

                        {{-- Tombol Refresh Preview --}}
                        <button type="button"
                                wire:click="refreshPreview"
                                class="p-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-slate-200 hover:text-white border border-white/10 transition"
                                title="Segarkan Preview">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                        </button>

                        {{-- Buka Tab Baru --}}
                        <a href="{{ route('admin.pages.preview', $record) }}"
                           target="_blank"
                           class="p-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-slate-200 hover:text-white border border-white/10 transition"
                           title="Buka Preview Penuh">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                            </svg>
                        </a>
                    </div>
                </div>

                {{-- Iframe Live Preview Container --}}
                <div class="mt-3 flex justify-center bg-slate-950/60 rounded-2xl p-2 overflow-hidden border border-white/5">
                    <div class="transition-all duration-300 w-full flex justify-center"
                         style="{{ $previewViewport === 'mobile' ? 'max-width: 390px;' : 'max-width: 100%;' }}">
                        <iframe id="cms-live-preview-frame"
                                key="preview-{{ $previewKey }}-{{ $record->updated_at->timestamp ?? time() }}"
                                src="{{ route('admin.pages.preview', $record) }}"
                                class="w-full h-[680px] rounded-xl border border-slate-700 bg-white shadow-inner"
                                style="border: none;"></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
