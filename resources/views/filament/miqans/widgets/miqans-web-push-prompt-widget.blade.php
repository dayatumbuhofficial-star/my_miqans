<x-filament-widgets::widget>
    <div x-data="{
            subscribed: {{ $hasSubscription ? 'true' : 'false' }},
            loading: false,
            statusMessage: '',
            async enablePush() {
                if (!('Notification' in window) || !('serviceWorker' in navigator)) {
                    this.statusMessage = 'Browser Anda belum mendukung Web Push Notification.';
                    return;
                }
                this.loading = true;
                this.statusMessage = '';
                try {
                    const permission = await Notification.requestPermission();
                    if (permission !== 'granted') {
                        this.statusMessage = 'Izin notifikasi ditolak. Aktifkan izin notifikasi di pengaturan browser Anda.';
                        this.loading = false;
                        return;
                    }
                    const reg = await navigator.serviceWorker.register('/sw.js');
                    let endpoint = 'pwa://' + window.location.host + '/user/{{ auth()->id() }}/' + Date.now();
                    let p256dh = null;
                    let auth = null;

                    if (reg.pushManager && '{{ $vapidPublicKey }}') {
                        try {
                            const sub = await reg.pushManager.subscribe({
                                userVisibleOnly: true,
                                applicationServerKey: '{{ $vapidPublicKey }}'
                            });
                            const json = sub.toJSON();
                            endpoint = json.endpoint || endpoint;
                            p256dh = json.keys ? json.keys.p256dh : null;
                            auth = json.keys ? json.keys.auth : null;
                        } catch (e) {}
                    }

                    const res = await fetch('{{ $subscribeUrl }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            endpoint: endpoint,
                            public_key: p256dh,
                            auth_token: auth,
                        }),
                    });

                    if (res.ok) {
                        this.subscribed = true;
                        this.statusMessage = 'Notifikasi HP/Browser berhasil diaktifkan!';
                    } else {
                        this.statusMessage = 'Gagal menyimpan langganan notifikasi.';
                    }
                } catch (err) {
                    this.statusMessage = 'Terjadi kendala saat mengaktifkan notifikasi.';
                } finally {
                    this.loading = false;
                }
            }
         }"
         class="rounded-2xl border border-[#D4AF37]/35 bg-white dark:bg-[#061E3A] px-5 py-3.5 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="w-9 h-9 rounded-xl bg-[#D4AF37]/15 text-[#061E3A] dark:text-[#F4D57B] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
            </span>
            <div>
                <div class="text-xs sm:text-sm font-extrabold text-[#061E3A] dark:text-white">
                    <span x-show="!subscribed">Aktifkan Notifikasi HP / Browser (PWA)</span>
                    <span x-show="subscribed" x-cloak class="inline-flex items-center gap-1.5">
                        <span>Notifikasi HP / Browser Aktif</span>
                        <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    </span>
                </div>
                <p class="text-[11px] text-slate-500 dark:text-slate-300">
                    Terima info jadwal kelas, pengingat Biaya Pendidikan, dan pengumuman penting langsung di layar perangkat Anda.
                </p>
                <p x-show="statusMessage" x-text="statusMessage" class="mt-1 text-[11px] font-bold text-emerald-600 dark:text-emerald-300"></p>
            </div>
        </div>

        <button type="button"
                x-show="!subscribed"
                @click="enablePush()"
                :disabled="loading"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-extrabold shadow transition hover:brightness-110"
                style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
            <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            <span x-text="loading ? 'Mengaktifkan...' : 'Aktifkan Notifikasi HP/Browser'"></span>
        </button>
    </div>
</x-filament-widgets::widget>
