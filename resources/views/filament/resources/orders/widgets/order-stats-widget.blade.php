<x-filament-widgets::widget>
    <style>
        .miqa-order-kpi-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 16px;
            align-items: stretch;
        }
        @media (min-width: 640px) {
            .miqa-order-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (min-width: 1024px) {
            .miqa-order-kpi-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }
        .miqa-order-kpi-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 18px 20px;
            box-shadow: 0 2px 10px -2px rgba(6, 30, 58, 0.05);
            transition: all 0.2s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-sizing: border-box;
        }
        .miqa-order-kpi-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 8px 20px -6px rgba(6, 30, 58, 0.1);
            transform: translateY(-2px);
        }
    </style>

    <div class="miqa-order-kpi-grid">
        @foreach ($cards as $card)
            <div class="miqa-order-kpi-card">
                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                    <span style="font-size: 11px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: #64748b; line-height: 1.35; padding-top: 2px;">
                        {{ $card['label'] }}
                    </span>

                    <div style="width: 38px; height: 38px; border-radius: 10px; background-color: {{ $card['iconBg'] }}; color: {{ $card['accent'] }}; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        @if ($card['icon'] === 'orders')
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        @elseif ($card['icon'] === 'money')
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        @elseif ($card['icon'] === 'clock')
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        @elseif ($card['icon'] === 'conversion')
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                            </svg>
                        @else
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        @endif
                    </div>
                </div>

                <div style="display: flex; align-items: baseline; justify-content: space-between; gap: 10px; margin: 12px 0 10px; flex-wrap: wrap;">
                    <span style="font-size: {{ !empty($card['isCurrency']) ? '22px' : '30px' }}; line-height: 1.15; font-weight: 800; color: {{ $card['key'] === 'paid_revenue' ? '#059669' : ($card['key'] === 'conversion_rate' ? $card['accent'] : '#061E3A') }}; font-variant-numeric: tabular-nums; letter-spacing: -0.02em;">
                        {{ $card['value'] }}
                    </span>

                    <span style="font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 9999px; background-color: {{ $card['pillBg'] }}; color: {{ $card['pillText'] }}; white-space: nowrap;">
                        {{ $card['pill'] }}
                    </span>
                </div>

                <div style="display: flex; flex-direction: column; gap: 7px;">
                    <span style="font-size: 12px; color: #64748b; line-height: 1.35;">
                        {{ $card['sub'] }}
                    </span>
                    <div style="width: 100%; height: 4px; border-radius: 999px; background-color: #f1f5f9; overflow: hidden;">
                        <div style="height: 100%; width: {{ $card['percent'] }}%; border-radius: 999px; background-color: {{ $card['accent'] }}; transition: width 0.3s ease;"></div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- FULL-SIZE TRANSFER PROOF PREVIEW MODAL (LISTEN TO miqa-open-proof-modal) --}}
    <div
        x-data="{ open: false, url: '', orderNumber: '', zoomed: false }"
        @miqa-open-proof-modal.window="url = $event.detail.url; orderNumber = $event.detail.orderNumber; zoomed = false; open = true"
        @keydown.escape.window="open = false"
    >
        <template x-teleport="body">
            <div
                x-show="open"
                x-cloak
                @click.self="open = false"
                style="position: fixed; inset: 0; z-index: 999999; background: rgba(4, 20, 40, 0.78); display: flex; align-items: center; justify-content: center; padding: 20px;"
            >
                <div style="width: 100%; max-width: 760px; background: #ffffff; border-radius: 16px; border: 1px solid #cbd5e1; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.45); overflow: hidden; display: flex; flex-direction: column; max-height: 92vh;">
                    <div style="background: #061E3A; color: #ffffff; padding: 13px 18px; display: flex; align-items: center; justify-content: space-between; gap: 12px; border-bottom: 2px solid #D4AF37;">
                        <div style="font-size: 14px; font-weight: 800;">
                            🧾 Pratinjau Bukti Transfer — <span style="color: #F4D57B; font-family: ui-monospace, monospace;" x-text="'#' + orderNumber"></span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <button
                                type="button"
                                @click="zoomed = !zoomed"
                                style="background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.22); color: #ffffff; padding: 5px 10px; border-radius: 8px; font-size: 11.5px; font-weight: 700; cursor: pointer;"
                                x-text="zoomed ? '🔍 Perkecil' : '🔍 Perbesar (Zoom)'"
                            ></button>
                            <a
                                :href="url"
                                target="_blank"
                                rel="noopener noreferrer"
                                style="background: #D4AF37; color: #041428; padding: 5px 11px; border-radius: 8px; font-size: 11.5px; font-weight: 800; text-decoration: none;"
                            >
                                ↗ Buka di Tab Baru
                            </a>
                            <button
                                type="button"
                                @click="open = false"
                                style="background: rgba(255,255,255,0.14); border: none; color: #ffffff; width: 28px; height: 28px; border-radius: 8px; cursor: pointer; font-weight: 700;"
                            >✕</button>
                        </div>
                    </div>

                    <div style="padding: 16px; background: #f8fafc; overflow: auto; display: flex; align-items: center; justify-content: center; flex: 1;">
                        <img
                            :src="url"
                            alt="Bukti Transfer"
                            :style="zoomed ? 'max-width: none; width: auto; max-height: none; cursor: zoom-out;' : 'max-width: 100%; max-height: 70vh; object-fit: contain; border-radius: 10px; cursor: zoom-in;'"
                            @click="zoomed = !zoomed"
                        />
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-filament-widgets::widget>
