<x-filament-panels::page>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#D4AF37]/30 px-5 py-3 shadow-sm"
             style="background: linear-gradient(135deg, #041428 0%, #061E3A 60%, #0a2d57 100%); color: #FFFFFF;">
            <div>
                <h2 class="text-sm sm:text-base font-extrabold text-[#F4D57B]">💬 Grup Chat & Komunitas MIQANS</h2>
                <p class="text-xs text-slate-300">Diskusi real-time per kelas, batch, dan alumni, atau jelajahi Sosial Hub.</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-extrabold bg-[#D4AF37] text-[#041428]">
                    💬 Grup Chat
                </span>
                <a href="{{ url('/miqans/social-hub') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-white/10 hover:bg-white/20 text-white border border-white/15 transition">
                    ✨ Buka Sosial Hub
                </a>
            </div>
        </div>

        @include('filament.community.chat-workspace')
    </div>
</x-filament-panels::page>
