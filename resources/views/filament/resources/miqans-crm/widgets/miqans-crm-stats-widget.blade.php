<x-filament-widgets::widget>
    <style>
        .miqa-cmd-kpi-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 16px;
            align-items: stretch;
        }
        @media (min-width: 640px) {
            .miqa-cmd-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (min-width: 1024px) {
            .miqa-cmd-kpi-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }
        .miqa-cmd-kpi-card {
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
        .miqa-cmd-kpi-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 8px 20px -6px rgba(6, 30, 58, 0.1);
            transform: translateY(-2px);
        }
    </style>

    <div class="miqa-cmd-kpi-grid">
        @foreach ($cards as $card)
            <div class="miqa-cmd-kpi-card">
                {{-- Top Row: Uppercase Label + Rounded Icon Box --}}
                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                    <span style="font-size: 11px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: #64748b; line-height: 1.35; padding-top: 2px;">
                        {{ $card['label'] }}
                    </span>

                    <div style="width: 38px; height: 38px; border-radius: 10px; background-color: {{ $card['iconBg'] }}; color: {{ $card['accent'] }}; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        @if ($card['icon'] === 'users')
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        @elseif ($card['icon'] === 'bag')
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                            </svg>
                        @elseif ($card['icon'] === 'repeat')
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                        @else
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222" />
                            </svg>
                        @endif
                    </div>
                </div>

                {{-- Middle Row: Bold Tabular Number + Small Percentage Pill --}}
                <div style="display: flex; align-items: baseline; justify-content: space-between; gap: 10px; margin: 12px 0 10px; flex-wrap: wrap;">
                    <span style="font-size: 30px; line-height: 1.1; font-weight: 800; color: #061E3A; font-variant-numeric: tabular-nums; letter-spacing: -0.02em;">
                        {{ $card['value'] }}
                    </span>

                    <span style="font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 9999px; background-color: {{ $card['pillBg'] }}; color: {{ $card['pillText'] }}; white-space: nowrap;">
                        {{ $card['pill'] }}
                    </span>
                </div>

                {{-- Bottom Row: Concise Description + Thin 4px Progress Bar --}}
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
</x-filament-widgets::widget>
