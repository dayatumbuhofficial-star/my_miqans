<style id="miqa-admin-saas-design-system">
/* ============================================================================
   MIQA Executive SaaS Design System — High-Specificity Filament v5 Override
   Loaded via PanelsRenderHook::STYLES_AFTER
   ============================================================================ */

/* 1. KPI Stat Overview Cards (.fi-wi-stats-overview-stat) */
.fi-body .fi-wi-stats-overview-stat {
    background: #FFFFFF !important;
    border: 1px solid #E2E8F0 !important;
    border-top: 3.5px solid #061E3A !important;
    border-radius: 16px !important;
    padding: 1.25rem 1.35rem !important;
    box-shadow: 0 4px 20px -4px rgba(15, 23, 42, 0.06), 0 1px 3px rgba(15, 23, 42, 0.03) !important;
    transition: transform 0.2s ease, box-shadow 0.2s ease !important;
}

.fi-body .fi-wi-stats-overview-ctn > .fi-wi-stats-overview-stat:nth-child(4n+1),
.fi-body .fi-wi-stats-overview > div > .fi-wi-stats-overview-stat:nth-child(4n+1) {
    border-top-color: #061E3A !important;
}

.fi-body .fi-wi-stats-overview-ctn > .fi-wi-stats-overview-stat:nth-child(4n+2),
.fi-body .fi-wi-stats-overview > div > .fi-wi-stats-overview-stat:nth-child(4n+2) {
    border-top-color: #D4AF37 !important;
}

.fi-body .fi-wi-stats-overview-ctn > .fi-wi-stats-overview-stat:nth-child(4n+3),
.fi-body .fi-wi-stats-overview > div > .fi-wi-stats-overview-stat:nth-child(4n+3) {
    border-top-color: #10B981 !important;
}

.fi-body .fi-wi-stats-overview-ctn > .fi-wi-stats-overview-stat:nth-child(4n+4),
.fi-body .fi-wi-stats-overview > div > .fi-wi-stats-overview-stat:nth-child(4n+4) {
    border-top-color: #3B82F6 !important;
}

.fi-body .fi-wi-stats-overview-stat:hover {
    transform: translateY(-2px) !important;
    box-shadow: 0 12px 28px -6px rgba(6, 30, 58, 0.12) !important;
}

.fi-body .fi-wi-stats-overview-stat-label {
    font-size: 11px !important;
    font-weight: 700 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.06em !important;
    color: #64748B !important;
}

.fi-body .fi-wi-stats-overview-stat-value {
    font-size: 28px !important;
    line-height: 1.2 !important;
    font-weight: 800 !important;
    letter-spacing: -0.025em !important;
    font-variant-numeric: tabular-nums !important;
    color: #061E3A !important;
    margin-top: 0.35rem !important;
}

.fi-body .fi-wi-stats-overview-stat-description {
    font-size: 12px !important;
    font-weight: 500 !important;
    margin-top: 0.35rem !important;
}

.dark .fi-body .fi-wi-stats-overview-stat {
    background: #061E3A !important;
    border-color: rgba(212, 175, 55, 0.2) !important;
}

.dark .fi-body .fi-wi-stats-overview-stat-label {
    color: #94A3B8 !important;
}

.dark .fi-body .fi-wi-stats-overview-stat-value {
    color: #FFFFFF !important;
}

/* 2. Modern SaaS Data Table (.fi-ta-ctn, toolbar, thead, rows, pagination) */
.fi-body .fi-ta-ctn {
    background-color: #FFFFFF !important;
    border: 1px solid #E2E8F0 !important;
    border-radius: 16px !important;
    box-shadow: 0 4px 24px -6px rgba(15, 23, 42, 0.06), 0 1px 3px rgba(15, 23, 42, 0.03) !important;
    overflow: hidden !important;
}

.fi-body .fi-ta-header-ctn {
    background-color: #F8FAFC !important;
    border-bottom: 1px solid #E2E8F0 !important;
}

.fi-body .fi-ta-header-toolbar {
    background-color: #F8FAFC !important;
    padding: 0.75rem 1.25rem !important;
    min-height: 0 !important;
    gap: 0.75rem !important;
}

.fi-body .fi-ta-header-toolbar:empty {
    display: none !important;
}

/* Compact Excel-style Inline Filter Bar (FiltersLayout::AboveContent) */
.fi-body .fi-ta-filters-above-content-ctn {
    background-color: #F8FAFC !important;
    border-bottom: 1px solid #E2E8F0 !important;
    padding: 0.75rem 1.25rem !important;
}

.fi-body .fi-ta-filters-above-content-ctn .fi-fo-field-wrp-label {
    font-size: 11px !important;
    font-weight: 700 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.04em !important;
    color: #64748B !important;
}

.dark .fi-body .fi-ta-filters-above-content-ctn {
    background-color: rgba(4, 20, 40, 0.72) !important;
    border-bottom-color: rgba(212, 175, 55, 0.16) !important;
}

.fi-body .fi-ta-table thead,
.fi-body .fi-ta-table thead tr {
    background-color: #f1f5f9 !important;
    border-bottom: 1.5px solid #cbd5e1 !important;
}

.fi-body .fi-ta-header-cell {
    background-color: #f1f5f9 !important;
    padding: 0.65rem 0.85rem !important;
}

.fi-body .fi-ta-header-cell-label {
    font-size: 11px !important;
    font-weight: 800 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.04em !important;
    color: #061E3A !important;
}

.fi-body .fi-ta-table tbody tr,
.fi-body .fi-ta-row {
    border-bottom: 1px solid #F1F5F9 !important;
    transition: background-color 0.16s ease !important;
}

.fi-body .fi-ta-table tbody tr:nth-child(even) {
    background-color: #fafcff !important;
}

.fi-body .fi-ta-table tbody tr:hover,
.fi-body .fi-ta-row:hover {
    background-color: #eff6ff !important;
}

.fi-body .fi-ta-cell {
    padding: 10px 12px !important;
    color: #0F172A !important;
}

.fi-body .fi-ta-actions .fi-link,
.fi-body .fi-ta-actions .fi-btn {
    border-radius: 9999px !important;
    font-weight: 600 !important;
}

.fi-body .fi-pagination {
    background-color: #F8FAFC !important;
    border-top: 1px solid #E2E8F0 !important;
    padding: 0.85rem 1.25rem !important;
}

.dark .fi-body .fi-ta-ctn {
    background-color: #061E3A !important;
    border-color: rgba(212, 175, 55, 0.18) !important;
}

.dark .fi-body .fi-ta-header-ctn,
.dark .fi-body .fi-ta-header-toolbar,
.dark .fi-body .fi-pagination {
    background-color: rgba(4, 20, 40, 0.72) !important;
    border-color: rgba(212, 175, 55, 0.16) !important;
}

.dark .fi-body .fi-ta-table thead,
.dark .fi-body .fi-ta-table thead tr,
.dark .fi-body .fi-ta-header-cell {
    background-color: #041428 !important;
    border-bottom-color: rgba(212, 175, 55, 0.18) !important;
}

.dark .fi-body .fi-ta-header-cell-label {
    color: #CBD5E1 !important;
}

.dark .fi-body .fi-ta-cell {
    color: #F1F5F9 !important;
}

.dark .fi-body .fi-ta-table tbody tr:hover,
.dark .fi-body .fi-ta-row:hover {
    background-color: rgba(212, 175, 55, 0.08) !important;
}

/* 3. Segmented Pill Tabs (.fi-tabs) */
.fi-body .fi-tabs {
    background-color: #FFFFFF !important;
    border: 1px solid #E2E8F0 !important;
    border-radius: 9999px !important;
    padding: 0.3rem !important;
    box-shadow: 0 2px 10px -2px rgba(15, 23, 42, 0.04) !important;
    display: inline-flex !important;
    width: auto !important;
    max-width: 100%;
    overflow-x: auto;
}

.fi-body .fi-tabs-item {
    border-radius: 9999px !important;
    font-weight: 600 !important;
    padding: 0.45rem 1rem !important;
    transition: all 0.16s ease !important;
}

.fi-body .fi-tabs-item.fi-active {
    background-color: #061E3A !important;
    color: #FFFFFF !important;
    box-shadow: 0 4px 12px -2px rgba(6, 30, 58, 0.25) !important;
}

.fi-body .fi-tabs-item.fi-active .fi-tabs-item-label,
.fi-body .fi-tabs-item.fi-active .fi-icon {
    color: #FFFFFF !important;
}

.dark .fi-body .fi-tabs {
    background-color: #061E3A !important;
    border-color: rgba(212, 175, 55, 0.22) !important;
}

.dark .fi-body .fi-tabs-item.fi-active {
    background-color: #D4AF37 !important;
    color: #041428 !important;
}

.dark .fi-body .fi-tabs-item.fi-active .fi-tabs-item-label,
.dark .fi-body .fi-tabs-item.fi-active .fi-icon {
    color: #041428 !important;
}

/* 4. Form Sections, Inputs & Badges */
.fi-body .fi-section:not(.fi-section-not-contained):not(.fi-aside) {
    background-color: #FFFFFF !important;
    border: 1px solid #E2E8F0 !important;
    border-radius: 16px !important;
    box-shadow: 0 4px 20px -6px rgba(15, 23, 42, 0.05) !important;
    overflow: hidden;
}

.fi-body .fi-section:not(.fi-section-not-contained):not(.fi-aside) > .fi-section-header {
    background-color: #F8FAFC !important;
    border-bottom: 1px solid #E2E8F0 !important;
    padding: 1rem 1.35rem !important;
}

.dark .fi-body .fi-section:not(.fi-section-not-contained):not(.fi-aside) {
    background-color: #061E3A !important;
    border-color: rgba(212, 175, 55, 0.18) !important;
}

.dark .fi-body .fi-section:not(.fi-section-not-contained):not(.fi-aside) > .fi-section-header {
    background-color: rgba(4, 20, 40, 0.65) !important;
    border-bottom-color: rgba(212, 175, 55, 0.16) !important;
}

.fi-body .fi-input-wrp {
    border-radius: 0.75rem !important;
    border-color: #CBD5E1 !important;
}

.fi-body .fi-input-wrp:focus-within {
    border-color: #061E3A !important;
    box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.28) !important;
}

.fi-body .fi-badge {
    border-radius: 9999px !important;
    font-weight: 600 !important;
}

/* 5. Modern Empty State */
.fi-body .fi-ta-empty-state-icon-ctn {
    background: linear-gradient(135deg, rgba(6, 30, 58, 0.08) 0%, rgba(212, 175, 55, 0.2) 100%) !important;
    border: 1px solid rgba(212, 175, 55, 0.4) !important;
}

.fi-body .fi-ta-empty-state-icon-ctn .fi-icon {
    color: #061E3A !important;
}

.dark .fi-body .fi-ta-empty-state-icon-ctn .fi-icon {
    color: #F4D57B !important;
}

/* 6. Single Clean Chevron on Native & Filament <select> (Eliminates Double Arrow) */
.fi-body select:not([multiple]):not([size]):not(.fi-hidden):not([hidden]),
select.fi-select-input:not([multiple]):not([size]) {
    -webkit-appearance: none !important;
    -moz-appearance: none !important;
    appearance: none !important;
    background-image: url("data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3E%3Cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3E%3C/svg%3E") !important;
    background-position: right 0.55rem center !important;
    background-repeat: no-repeat !important;
    background-size: 1.25rem 1.25rem !important;
    padding-inline-end: 2.15rem !important;
}

.fi-body select::-ms-expand,
select.fi-select-input::-ms-expand {
    display: none !important;
}

.fi-input-wrp:has(> select),
.fi-select-input:has(> select) {
    background-image: none !important;
}
</style>
