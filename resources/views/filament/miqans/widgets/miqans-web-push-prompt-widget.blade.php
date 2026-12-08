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
            <span class="w-9 h-9 rounded-xl bg-[#D4AF37]/15 text-lg flex items-center justify-center shrink-0">📱</span>
            <div>
                <div class="text-xs sm:text-sm font-extrabold text-[#061E3A] dark:text-white">
                    <span x-show="!subscribed">Aktifkan Notifikasi HP / Browser (PWA)</span>
                    <span x-show="subscribed" x-cloak>Notifikasi HP / Browser Aktif ✓</span>
                </div>
                <p class="text-[11px] text-slate-500 dark:text-slate-300">
                    Terima info jadwal kelas, pengingat SPP, dan pengumuman penting langsung di layar perangkat Anda.
                </p>
                <p x-show="statusMessage" x-text="statusMessage" class="mt-1 text-[11px] font-bold text-emerald-600 dark:text-emerald-300"></p>
            </div>
        </div>

        <button type="button"
                x-show="!subscribed"
                @click="enablePush()"
                :disabled="loading"
                class="px-4 py-2 rounded-xl text-xs font-extrabold shadow transition hover:brightness-110"
                style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
            <span x-text="loading ? 'Mengaktifkan...' : '🔔 Aktifkan Notifikasi HP/Browser'"></span>
        </button>
    </div>
</x-filament-widgets::widget>
