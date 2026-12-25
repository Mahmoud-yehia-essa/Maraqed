@extends('admin.master_admin')
@section('admin')
@php
    $initialFilter = $statusFilter ?? 'all';
    $initialSort = $sortMode ?? 'block_asc';
    $bCounts = $blockCounts ?? ['all' => 0, 'blocks_only' => 0, 'facilities' => 0, 'has_gps' => 0, 'missing_data' => 0];
    $statusColEnabled = (bool) ($hasStatusCol ?? false);
@endphp

<style>
    .mq-blocks-hero {
        background: linear-gradient(135deg, #0f292e 0%, #19474c 65%, #235d61 100%);
        border-radius: 18px;
        padding: 18px 22px;
        color: #ffffff;
        border-bottom: 3px solid #d4af37;
        box-shadow: 0 10px 26px rgba(15, 41, 46, 0.12);
        margin-bottom: 18px;
    }

    .mq-blocks-hero h4 {
        color: #ffffff !important;
        margin: 0;
        font-weight: 800;
        font-size: 19px;
    }

    .mq-blocks-kpis {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
        gap: 11px;
        margin-bottom: 16px;
    }

    .mq-bkpi-card {
        background: #ffffff;
        border: 1px solid #e2ecee;
        border-radius: 14px;
        padding: 12px 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        cursor: pointer;
        transition: all 0.18s ease;
        box-shadow: 0 3px 10px rgba(15, 41, 46, 0.04);
    }

    .mq-bkpi-card:hover {
        transform: translateY(-1px);
        border-color: #9dc0c3;
    }

    .mq-bkpi-card.is-active {
        border: 1.8px solid #0f292e;
        background: linear-gradient(135deg, #f5fbfb 0%, #fffdf5 100%);
        box-shadow: 0 6px 16px rgba(15, 41, 46, 0.09);
    }

    .mq-bkpi-num {
        font-size: 21px;
        font-weight: 800;
        line-height: 1.15;
        color: #0f292e;
    }

    .mq-bkpi-icon {
        width: 39px;
        height: 39px;
        border-radius: 11px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }

    .mq-blocks-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2ecee;
        box-shadow: 0 6px 22px rgba(15, 41, 46, 0.05);
        overflow: hidden;
    }

    .mq-blocks-toolbar {
        padding: 14px 18px;
        background: #f9fbfb;
        border-bottom: 1px solid #e6eff0;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .mq-bsearch-box {
        position: relative;
        flex: 1 1 290px;
        max-width: 470px;
    }

    .mq-bsearch-box input {
        padding-right: 36px;
        padding-left: 34px;
        border-radius: 11px;
        border: 1.4px solid #cfdce0;
        height: 39px;
        font-size: 13.5px;
    }

    .mq-bsearch-box input:focus {
        border-color: #0f292e;
        box-shadow: 0 0 0 3px rgba(15, 41, 46, 0.1);
    }

    .mq-bsearch-icon {
        position: absolute;
        right: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #64748b;
        font-size: 18px;
        pointer-events: none;
    }

    .mq-bsearch-clear {
        position: absolute;
        left: 8px;
        top: 50%;
        transform: translateY(-50%);
        border: none;
        background: transparent;
        color: #94a3b8;
        font-size: 17px;
        cursor: pointer;
        padding: 2px 4px;
        line-height: 1;
    }

    .mq-bsearch-clear:hover {
        color: #dc2626;
    }

    .mq-bbulk-bar {
        padding: 10px 18px;
        background: linear-gradient(90deg, #fffbeb 0%, #fef3c7 100%);
        border-bottom: 1px solid #f5d076;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .mq-blocks-table {
        margin-bottom: 0;
    }

    .mq-blocks-table thead th {
        background: #f1f6f7;
        color: #0f292e;
        font-weight: 800;
        font-size: 12.5px;
        border-bottom: 2px solid #dce7e9;
        padding: 11px 10px;
        white-space: nowrap;
    }

    .mq-blocks-table tbody td {
        padding: 10px 10px;
        vertical-align: middle;
        border-bottom: 1px solid #eef3f4;
        font-size: 13.5px;
    }

    .mq-blocks-table tbody tr {
        transition: background-color 0.14s ease;
    }

    .mq-blocks-table tbody tr:hover {
        background-color: #f8fbfb;
    }

    .mq-blocks-table tbody tr.is-selected {
        background-color: #fffbeb !important;
    }

    .mq-bcb-cell {
        width: 42px;
        text-align: center;
        cursor: pointer;
    }

    .mq-bcb-cell .form-check-input {
        width: 18px;
        height: 18px;
        cursor: pointer;
        border-color: #94a3b8;
    }

    .mq-bcb-cell .form-check-input:checked {
        background-color: #0f292e;
        border-color: #0f292e;
    }

    /* Inline Block Photo Widget */
    .mq-bphoto-widget {
        position: relative;
        width: 54px;
        height: 54px;
        margin: 0 auto;
        border-radius: 12px;
        transition: all 0.18s ease;
    }

    .mq-bphoto-widget.has-photo {
        border: 1.5px solid #c9d8da;
        background: #ffffff;
        box-shadow: 0 3px 8px rgba(15, 41, 46, 0.1);
    }

    .mq-bphoto-widget.has-photo:hover {
        border-color: #d4af37;
        transform: translateY(-1px);
    }

    .mq-bphoto-thumb {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 10.5px;
        cursor: pointer;
        display: block;
    }

    .mq-bphoto-cam {
        position: absolute;
        bottom: -5px;
        left: -5px;
        width: 22px;
        height: 22px;
        border-radius: 50%;
        background: #0f292e;
        color: #ffe58f;
        border: 1.5px solid #ffffff;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.22);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11.5px;
        padding: 0;
        cursor: pointer;
        transition: transform 0.15s ease, background 0.15s ease;
        z-index: 2;
    }

    .mq-bphoto-cam:hover {
        background: #d4af37;
        color: #091a1e;
        transform: scale(1.1);
    }

    .mq-bphoto-widget.no-photo {
        border: 1.5px dashed #cbd5e1;
        background: #f8fafc;
        color: #64748b;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 1px;
        cursor: pointer;
    }

    .mq-bphoto-widget.no-photo:hover {
        border-color: #0f292e;
        border-style: solid;
        background: #eef6f6;
        color: #0f292e;
    }

    .mq-bphoto-widget.no-photo i {
        font-size: 18px;
        line-height: 1;
    }

    .mq-bphoto-widget.no-photo span {
        font-size: 9.5px;
        font-weight: 700;
    }

    .mq-bphoto-widget.is-dragover {
        border: 2px solid #d4af37 !important;
        background: #fef9e7 !important;
        transform: scale(1.06);
    }

    .mq-bphoto-spinner {
        position: absolute;
        inset: 0;
        border-radius: 10px;
        background: rgba(15, 41, 46, 0.68);
        color: #ffe58f;
        display: none;
        align-items: center;
        justify-content: center;
        font-size: 19px;
        z-index: 3;
    }

    .mq-bphoto-widget.is-uploading .mq-bphoto-spinner {
        display: flex;
    }

    /* Inline Type Select Pill */
    .mq-btype-select {
        appearance: auto;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 800;
        padding: 4px 10px;
        cursor: pointer;
        border: 1.4px solid #cbd5e1;
        background-color: #f8fafc;
        color: #0f292e;
        min-width: 106px;
        transition: all 0.16s ease;
    }

    .mq-btype-select.type-1 {
        background-color: #eef6f6;
        color: #0f292e;
        border-color: #9dc0c3;
    }

    .mq-btype-select.type-2 {
        background-color: #ecfdf5;
        color: #065f46;
        border-color: #6ee7b7;
    }

    .mq-btype-select.type-3 {
        background-color: #fef9e7;
        color: #8a6508;
        border-color: #e5c158;
    }

    .mq-btype-select.type-4 {
        background-color: #eff6ff;
        color: #1e40af;
        border-color: #93c5fd;
    }

    /* Inline Chips & Mini Buttons */
    .mq-bchip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 9px;
        border-radius: 9px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        cursor: pointer;
        transition: all 0.15s ease;
        max-width: 100%;
    }

    .mq-bchip:hover {
        border-color: #0f292e;
        background: #eef6f6;
    }

    .mq-bchip .mq-bpen {
        color: #94a3b8;
        font-size: 13.5px;
        flex-shrink: 0;
    }

    .mq-bchip:hover .mq-bpen {
        color: #0f292e;
    }

    .mq-bmini-btn {
        width: 28px;
        height: 28px;
        border-radius: 7px;
        border: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        padding: 0;
        cursor: pointer;
        flex-shrink: 0;
    }

    .mq-saved-flash {
        animation: mqBlockSavedPulse 1s ease;
    }

    @keyframes mqBlockSavedPulse {
        0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.65); }
        70% { box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
        100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }

    /* Fixed Equal-Size Action Dock */
    .mq-bact-td {
        width: 156px;
        min-width: 130px;
        text-align: center;
        white-space: nowrap;
    }

    .mq-bact-dock {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        padding: 4px 5px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
    }

    .mq-bact-btn {
        position: relative;
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: 1px solid transparent;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        padding: 0;
        cursor: pointer;
        text-decoration: none !important;
        transition: all 0.15s ease;
        background: transparent;
        flex-shrink: 0;
    }

    .mq-bact-vis-on {
        background: #ecfdf5;
        color: #059669;
        border-color: #a7f3d0;
    }
    .mq-bact-vis-on:hover:not(:disabled) {
        background: #059669;
        color: #ffffff;
        border-color: #059669;
    }

    .mq-bact-vis-off {
        background: #fffbeb;
        color: #d97706;
        border-color: #fde68a;
    }
    .mq-bact-vis-off:hover:not(:disabled) {
        background: #d97706;
        color: #ffffff;
        border-color: #d97706;
    }

    .mq-bact-map {
        background: #f0fdf4;
        color: #0f766e;
        border-color: #99f6e4;
    }
    .mq-bact-map:hover:not(.is-disabled) {
        background: #0f766e;
        color: #ffffff;
        border-color: #0f766e;
    }
    .mq-bact-map.is-disabled {
        background: #f1f5f9;
        color: #cbd5e1;
        border-color: #e2e8f0;
        cursor: default;
    }

    .mq-bact-edit {
        background: #eff6ff;
        color: #0284c7;
        border-color: #bae6fd;
    }
    .mq-bact-edit:hover {
        background: #0284c7;
        color: #ffffff;
        border-color: #0284c7;
    }

    .mq-bact-del {
        background: #fff1f2;
        color: #e11d48;
        border-color: #fecdd3;
    }
    .mq-bact-del:hover:not(:disabled) {
        background: #e11d48;
        color: #ffffff;
        border-color: #e11d48;
    }

    .mq-bact-btn[data-btip]::after {
        content: attr(data-btip);
        position: absolute;
        bottom: calc(100% + 6px);
        left: 50%;
        transform: translateX(-50%) translateY(3px);
        background: #0f292e;
        color: #ffe58f;
        font-size: 10.5px;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 6px;
        white-space: nowrap;
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        box-shadow: 0 4px 10px rgba(15, 41, 46, 0.22);
        transition: all 0.14s ease;
        z-index: 25;
    }

    .mq-bact-btn[data-btip]:hover::after {
        opacity: 1;
        visibility: visible;
        transform: translateX(-50%) translateY(0);
    }

    /* Skeleton & Pagination */
    .mq-bskel {
        height: 14px;
        border-radius: 6px;
        background: linear-gradient(90deg, #edf2f4 25%, #f8fafb 50%, #edf2f4 75%);
        background-size: 200% 100%;
        animation: mqBShimmer 1.2s infinite;
    }

    @keyframes mqBShimmer {
        0% { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }

    .mq-bfooter-bar {
        padding: 13px 18px;
        background: #f9fbfb;
        border-top: 1px solid #e6eff0;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .mq-bpage-pills {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 4px;
    }

    .mq-bpage-btn {
        min-width: 34px;
        height: 34px;
        padding: 0 9px;
        border-radius: 9px;
        border: 1px solid #d5e0e2;
        background: #ffffff;
        color: #1e293b;
        font-size: 12.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .mq-bpage-btn:hover:not(:disabled) {
        border-color: #0f292e;
        background: #eef6f6;
        color: #0f292e;
    }

    .mq-bpage-btn.active {
        background: #0f292e;
        border-color: #0f292e;
        color: #ffe58f;
    }

    .mq-bpage-btn:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    #mqBlockPhotoModal .modal-title {
        color: #ffffff !important;
    }
</style>

{{-- 1. Hero Header --}}
<div class="mq-blocks-hero d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3">
        <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
              style="width:46px;height:46px;background:rgba(212,175,55,0.2);color:#ffe58f;border:1.5px solid rgba(212,175,55,0.5);font-size:23px;">
            <i class="bx bx-grid-alt"></i>
        </span>
        <div>
            <h4>إدارة البلوكات ومرافق المقبرة</h4>
            <small style="color:rgba(255,255,255,0.84);font-size:12.5px;">
                بحث دقيق فوري وتعديل مباشر لصورة البلوك والاسم ورقم البلوك والنوع والنطاق والإحداثيات من نفس الشاشة
            </small>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('add.block') }}"
           class="btn btn-sm fw-bold px-3 py-2"
           style="background:#d4af37;color:#091c20;border-radius:10px;">
            <i class="bx bx-plus-circle"></i> إضافة بلوك جديد
        </a>
    </div>
</div>

{{-- 2. Interactive Filter KPIs --}}
<div class="mq-blocks-kpis" id="mqBlocksKpiGrid">
    <div class="mq-bkpi-card {{ $initialFilter === 'all' ? 'is-active' : '' }}" data-bfilter="all">
        <div>
            <div class="small text-muted fw-bold">إجمالي السجلات</div>
            <div class="mq-bkpi-num" id="mqBCountAll">{{ $bCounts['all'] ?? 0 }}</div>
        </div>
        <span class="mq-bkpi-icon" style="background:#eef6f6;color:#0f292e;">
            <i class="bx bx-grid-alt"></i>
        </span>
    </div>

    <div class="mq-bkpi-card {{ $initialFilter === 'blocks_only' ? 'is-active' : '' }}" data-bfilter="blocks_only">
        <div>
            <div class="small text-muted fw-bold">البلوكات (القطع)</div>
            <div class="mq-bkpi-num text-success" id="mqBCountBlocksOnly">{{ $bCounts['blocks_only'] ?? 0 }}</div>
        </div>
        <span class="mq-bkpi-icon" style="background:#ecfdf5;color:#059669;">
            <i class="bx bx-map-alt"></i>
        </span>
    </div>

    <div class="mq-bkpi-card {{ $initialFilter === 'facilities' ? 'is-active' : '' }}" data-bfilter="facilities">
        <div>
            <div class="small text-muted fw-bold">المرافق الخدمية</div>
            <div class="mq-bkpi-num" style="color:#8a6508;" id="mqBCountFacilities">{{ $bCounts['facilities'] ?? 0 }}</div>
        </div>
        <span class="mq-bkpi-icon" style="background:#fef9e7;color:#b8860b;">
            <i class="bx bx-building-house"></i>
        </span>
    </div>

    <div class="mq-bkpi-card {{ $initialFilter === 'has_gps' ? 'is-active' : '' }}" data-bfilter="has_gps">
        <div>
            <div class="small text-muted fw-bold">محدّدة الإحداثيات GPS</div>
            <div class="mq-bkpi-num text-primary" id="mqBCountGps">{{ $bCounts['has_gps'] ?? 0 }}</div>
        </div>
        <span class="mq-bkpi-icon" style="background:#eff6ff;color:#0284c7;">
            <i class="bx bx-current-location"></i>
        </span>
    </div>

    <div class="mq-bkpi-card {{ $initialFilter === 'missing_data' ? 'is-active' : '' }}" data-bfilter="missing_data">
        <div>
            <div class="small text-muted fw-bold">ينقصها صورة أو إحداثيات</div>
            <div class="mq-bkpi-num text-danger" id="mqBCountMissing">{{ $bCounts['missing_data'] ?? 0 }}</div>
        </div>
        <span class="mq-bkpi-icon" style="background:#fff1f2;color:#e11d48;">
            <i class="bx bx-error-circle"></i>
        </span>
    </div>
</div>

{{-- 3. Main Blocks Workspace --}}
<div class="mq-blocks-card">
    {{-- Search, Sort & View Controls --}}
    <div class="mq-blocks-toolbar">
        <div class="mq-bsearch-box">
            <i class="bx bx-search mq-bsearch-icon"></i>
            <input type="text"
                   class="form-control"
                   id="mqBlockSearchInput"
                   placeholder="ابحث بدقة باسم البلوك، رقم البلوك، النوع (مسجد / صالة عزاء / مغسل)، أو النطاق..."
                   autocomplete="off">
            <button type="button" class="mq-bsearch-clear d-none" id="mqBlockClearSearchBtn" title="مسح البحث">
                <i class="bx bx-x-circle"></i>
            </button>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="form-check form-switch mb-0 me-1" title="تحميل الدفعة التالية تلقائياً عند النزول لأسفل القائمة">
                <input class="form-check-input" type="checkbox" id="mqBlockLazySwitch" checked style="cursor:pointer;">
                <label class="form-check-label small fw-bold text-secondary" for="mqBlockLazySwitch" style="cursor:pointer;">
                    تحميل تلقائي
                </label>
            </div>

            <div class="d-flex align-items-center gap-1">
                <label class="small text-muted fw-bold mb-0" for="mqBlockSortSelect">ترتيب:</label>
                <select class="form-select form-select-sm w-auto fw-bold" id="mqBlockSortSelect" style="border-radius:9px;">
                    <option value="block_asc" {{ $initialSort === 'block_asc' ? 'selected' : '' }}>رقم البلوك (تصاعدي)</option>
                    <option value="block_desc" {{ $initialSort === 'block_desc' ? 'selected' : '' }}>رقم البلوك (تنازلي)</option>
                    <option value="alpha" {{ $initialSort === 'alpha' ? 'selected' : '' }}>أبجدياً بالاسم</option>
                    <option value="type" {{ $initialSort === 'type' ? 'selected' : '' }}>حسب النوع</option>
                    <option value="recent" {{ $initialSort === 'recent' ? 'selected' : '' }}>المضاف حديثاً</option>
                </select>
            </div>

            <div class="d-flex align-items-center gap-1">
                <label class="small text-muted fw-bold mb-0" for="mqBlockPerPageSelect">عرض:</label>
                <select class="form-select form-select-sm w-auto fw-bold" id="mqBlockPerPageSelect" style="border-radius:9px;">
                    <option value="25" selected>25 / صفحة</option>
                    <option value="50">50 / صفحة</option>
                    <option value="100">100 / صفحة</option>
                </select>
            </div>

            <button type="button" class="btn btn-sm btn-outline-secondary" id="mqBlockRefreshBtn" style="border-radius:9px;" title="تحديث القائمة">
                <i class="bx bx-refresh fs-6 align-middle"></i>
            </button>
        </div>
    </div>

    {{-- Multi-Select Bulk Delete Banner --}}
    <div class="mq-bbulk-bar d-none" id="mqBlockBulkBar">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge rounded-pill px-3 py-2" style="background:#0f292e;color:#ffe58f;font-size:12.5px;">
                <i class="bx bx-check-square align-middle"></i>
                المحدد للحذف: <strong id="mqBlockSelectedCountText">0</strong>
            </span>

            <span class="small fw-bold text-dark d-none" id="mqBlockSelectAllPrompt">
                — هل تريد <button type="button" class="btn btn-link btn-sm p-0 fw-bold text-decoration-underline" id="mqBlockSelectAllFilteredBtn" style="color:#0f292e;font-size:12.5px;">تحديد كامل النتائج المطابقة (<span id="mqBlockTotalMatchingSpan">0</span> سجل)</button>؟
            </span>

            <span class="badge bg-warning text-dark d-none" id="mqBlockAllFilteredBadge">
                تم تحديد جميع السجلات المطابقة بالكامل عبر كافة الصفحات
            </span>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" class="btn btn-sm btn-outline-dark fw-bold" id="mqBlockClearSelectionBtn" style="border-radius:8px;">
                إلغاء التحديد
            </button>
            <button type="button" class="btn btn-sm btn-danger fw-bold px-3" id="mqBlockDeleteSelectedBtn" style="border-radius:8px;">
                <i class="bx bx-trash"></i> حذف المحدد (<span id="mqBlockDeleteBtnCount">0</span>)
            </button>
        </div>
    </div>

    {{-- Responsive Table --}}
    <div class="table-responsive">
        <table id="mqBlocksTable" class="table mq-blocks-table align-middle" style="width:100%">
            <thead>
                <tr>
                    <th class="mq-bcb-cell" title="تحديد / إلغاء تحديد المعروض">
                        <input type="checkbox" class="form-check-input" id="mqBlockMasterCb" aria-label="تحديد الكل">
                    </th>
                    <th style="width:64px;">#</th>
                    <th class="text-center" style="width:82px;">الصورة</th>
                    <th style="min-width:190px;">الاسم</th>
                    <th style="width:130px;">رقم البلوك</th>
                    <th style="width:140px;">النوع</th>
                    <th style="min-width:175px;">النطاق (من — إلى)</th>
                    <th style="min-width:165px;">الإحداثيات GPS</th>
                    <th class="text-center" style="width:152px;">الإجراء</th>
                </tr>
            </thead>
            <tbody id="mqBlocksTbody"></tbody>
        </table>
    </div>

    {{-- Auto-Scroll Sentinel & Manual Load More --}}
    <div id="mqBlockLazySentinel" class="text-center py-2 d-none" style="background:#fcfefe;border-top:1px dashed #e2ecee;">
        <button type="button" class="btn btn-sm btn-outline-dark fw-bold px-4" id="mqBlockLoadMoreBtn" style="border-radius:999px;">
            <i class="bx bx-chevrons-down"></i> تحميل الدفعة التالية من البلوكات
        </button>
        <div class="py-2 small fw-bold text-secondary d-none" id="mqBlockLazySpinner">
            <span class="spinner-border spinner-border-sm me-1 align-middle" role="status"></span>
            جاري تحميل المزيد من البلوكات...
        </div>
    </div>

    {{-- Numbered Pagination & Direct Page Jump --}}
    <div class="mq-bfooter-bar">
        <div class="small text-muted fw-bold" id="mqBlockPaginationSummary">
            جاري تحميل البلوكات...
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="mq-bpage-pills" id="mqBlockPaginationPills"></div>

            <div class="d-inline-flex align-items-center gap-1 ms-1" id="mqBlockJumpWrap">
                <span class="small text-muted">صفحة:</span>
                <input type="number"
                       min="1"
                       class="form-control form-control-sm text-center fw-bold"
                       id="mqBlockJumpInput"
                       style="width:64px;border-radius:8px;"
                       placeholder="1">
                <button type="button" class="btn btn-sm btn-dark" id="mqBlockJumpBtn" style="background:#0f292e;border-radius:8px;">
                    انتقال
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Shared Hidden File Input for 1-Click Inline Block Photo Upload --}}
<input type="file" id="mqSharedBlockPhotoInput" class="d-none" accept="image/jpeg,image/png,image/webp,image/gif">

{{-- In-Page Block Photo Preview & Quick Replace/Remove Modal --}}
<div class="modal fade" id="mqBlockPhotoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:460px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius:18px;overflow:hidden;">
            <div class="modal-header text-white" style="background:linear-gradient(135deg,#0d262b 0%,#1b5155 100%);border-bottom:2.5px solid #d4af37;">
                <div class="min-w-0">
                    <h6 class="modal-title fw-bold mb-0 text-truncate" id="mqBlockPhotoModalTitle" style="color:#ffffff !important;font-size:15.5px;">
                        صورة البلوك
                    </h6>
                    <small style="color:rgba(255,255,255,0.84);font-size:11.5px;">معاينة وتعديل صورة البلوك مباشرة في نفس الصفحة</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-4 border bg-light overflow-hidden"
                     style="width:260px;height:240px;box-shadow:0 8px 22px rgba(15,41,46,0.12);">
                    <img id="mqBlockPhotoModalImg" src="" alt="preview" style="width:100%;height:100%;object-fit:contain;background:#f8fafc;">
                </div>

                <div class="d-flex justify-content-center gap-2">
                    <button type="button"
                            class="btn btn-sm fw-bold px-3 py-2"
                            id="mqBlockPhotoModalChangeBtn"
                            style="background:#0f292e;color:#ffe58f;border-radius:10px;">
                        <i class="bx bx-camera"></i> تغيير الصورة
                    </button>
                    <button type="button"
                            class="btn btn-sm btn-outline-danger fw-bold px-3 py-2"
                            id="mqBlockPhotoModalDeleteBtn"
                            style="border-radius:10px;">
                        <i class="bx bx-trash"></i> حذف الصورة
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const FETCH_URL = @json(route('all.block'));
    const BLOCKS_BASE_URL = @json(url('/blocks'));
    const BULK_DELETE_URL = @json(route('blocks.bulk.delete'));
    const CSRF_TOKEN = @json(csrf_token());

    let hasStatusCol = @json($statusColEnabled);
    let currentFilter = @json($initialFilter);
    let currentSort = @json($initialSort);
    let searchQuery = '';
    let currentPage = 1;
    let highestLoadedPage = 1;
    let lastPage = 1;
    let perPage = 25;
    let totalMatching = 0;
    let isFetching = false;
    let activeAbortCtrl = null;

    const loadedBlocksById = new Map();
    let loadedOrderedIds = [];
    let lastClickedCbId = null;

    const selectedIds = new Set();
    let selectAllFilteredActive = false;

    let activePhotoBlockId = null;
    // Active inline cell editor: { id: number, type: 'name' | 'number' | 'range' | 'coords' }
    let activeInlineEdit = null;

    // DOM Elements
    const tbodyEl = document.getElementById('mqBlocksTbody');
    const masterCbEl = document.getElementById('mqBlockMasterCb');
    const searchInputEl = document.getElementById('mqBlockSearchInput');
    const clearSearchBtn = document.getElementById('mqBlockClearSearchBtn');
    const lazySwitchEl = document.getElementById('mqBlockLazySwitch');
    const sortSelectEl = document.getElementById('mqBlockSortSelect');
    const perPageSelectEl = document.getElementById('mqBlockPerPageSelect');
    const refreshBtn = document.getElementById('mqBlockRefreshBtn');

    const bulkBarEl = document.getElementById('mqBlockBulkBar');
    const selectedCountTextEl = document.getElementById('mqBlockSelectedCountText');
    const deleteSelectedBtn = document.getElementById('mqBlockDeleteSelectedBtn');
    const deleteBtnCountEl = document.getElementById('mqBlockDeleteBtnCount');
    const clearSelectionBtn = document.getElementById('mqBlockClearSelectionBtn');
    const selectAllPromptEl = document.getElementById('mqBlockSelectAllPrompt');
    const selectAllFilteredBtn = document.getElementById('mqBlockSelectAllFilteredBtn');
    const totalMatchingSpanEl = document.getElementById('mqBlockTotalMatchingSpan');
    const allFilteredBadgeEl = document.getElementById('mqBlockAllFilteredBadge');

    const sentinelEl = document.getElementById('mqBlockLazySentinel');
    const loadMoreBtn = document.getElementById('mqBlockLoadMoreBtn');
    const lazySpinnerEl = document.getElementById('mqBlockLazySpinner');

    const summaryEl = document.getElementById('mqBlockPaginationSummary');
    const pillsEl = document.getElementById('mqBlockPaginationPills');
    const jumpWrapEl = document.getElementById('mqBlockJumpWrap');
    const jumpInputEl = document.getElementById('mqBlockJumpInput');
    const jumpBtnEl = document.getElementById('mqBlockJumpBtn');

    const fileInputEl = document.getElementById('mqSharedBlockPhotoInput');
    const photoModalEl = document.getElementById('mqBlockPhotoModal');
    const photoModalTitleEl = document.getElementById('mqBlockPhotoModalTitle');
    const photoModalImgEl = document.getElementById('mqBlockPhotoModalImg');
    const photoModalChangeBtn = document.getElementById('mqBlockPhotoModalChangeBtn');
    const photoModalDeleteBtn = document.getElementById('mqBlockPhotoModalDeleteBtn');

    function getPhotoModal() {
        if (!photoModalEl || !window.bootstrap || !window.bootstrap.Modal) return null;
        return window.bootstrap.Modal.getOrCreateInstance(photoModalEl);
    }

    function esc(v) {
        return String(v == null ? '' : v)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function toast(type, msg) {
        if (window.toastr && typeof window.toastr[type] === 'function') {
            window.toastr.options = { closeButton: true, progressBar: true, positionClass: 'toast-top-left', rtl: true };
            window.toastr[type](msg);
        }
    }

    function confirmDangerAction(title, htmlBody, confirmLabel, onConfirm) {
        if (window.Swal && typeof window.Swal.fire === 'function') {
            window.Swal.fire({
                title: title,
                html: '<div style="direction:rtl;font-size:14.5px;line-height:1.7;">' + htmlBody + '</div>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: confirmLabel,
                cancelButtonText: 'إلغاء',
                focusCancel: true
            }).then(function (res) {
                if (res.isConfirmed) onConfirm();
            });
        } else {
            const plain = htmlBody.replace(/<[^>]*>/g, '');
            if (window.confirm(title + '\n' + plain)) {
                onConfirm();
            }
        }
    }

    function updateKpiCountsUI(counts) {
        if (!counts) return;
        const setTxt = function (id, val) {
            const el = document.getElementById(id);
            if (el) el.textContent = String(val ?? 0);
        };
        setTxt('mqBCountAll', counts.all);
        setTxt('mqBCountBlocksOnly', counts.blocks_only);
        setTxt('mqBCountFacilities', counts.facilities);
        setTxt('mqBCountGps', counts.has_gps);
        setTxt('mqBCountMissing', counts.missing_data);
    }

    function renderSkeletonRows(count) {
        let html = '';
        for (let i = 0; i < count; i++) {
            html +=
                '<tr>' +
                    '<td class="mq-bcb-cell"><div class="mq-bskel mx-auto" style="width:18px;height:18px;"></div></td>' +
                    '<td><div class="mq-bskel" style="width:34px;"></div></td>' +
                    '<td><div class="mq-bskel mx-auto" style="width:54px;height:54px;border-radius:12px;"></div></td>' +
                    '<td><div class="mq-bskel" style="width:72%;height:26px;border-radius:8px;"></div></td>' +
                    '<td><div class="mq-bskel" style="width:76px;height:26px;border-radius:8px;"></div></td>' +
                    '<td><div class="mq-bskel" style="width:104px;height:28px;border-radius:99px;"></div></td>' +
                    '<td><div class="mq-bskel" style="width:130px;height:26px;border-radius:8px;"></div></td>' +
                    '<td><div class="mq-bskel" style="width:115px;height:26px;border-radius:8px;"></div></td>' +
                    '<td><div class="mq-bskel mx-auto" style="width:128px;height:32px;border-radius:10px;"></div></td>' +
                '</tr>';
        }
        return html;
    }

    // ================= Cell Builders =================

    function buildBlockPhotoWidgetHtml(b, flashSaved) {
        const flashCls = flashSaved ? ' mq-saved-flash' : '';
        if (b.has_photo && b.photo_url) {
            return (
                '<div class="mq-bphoto-widget has-photo' + flashCls + '" data-drop-block-photo="' + b.id + '">' +
                    '<img src="' + esc(b.photo_url) + '" alt="' + esc(b.name) + '" class="mq-bphoto-thumb" loading="lazy" ' +
                         'data-open-block-photo="' + b.id + '" title="اضغط لمعاينة أو تعديل صورة ' + esc(b.name) + '">' +
                    '<button type="button" class="mq-bphoto-cam" data-pick-block-photo="' + b.id + '" title="تغيير صورة البلوك مباشرة">' +
                        '<i class="bx bx-camera"></i>' +
                    '</button>' +
                    '<span class="mq-bphoto-spinner"><i class="bx bx-loader-alt bx-spin"></i></span>' +
                '</div>'
            );
        }

        return (
            '<div class="mq-bphoto-widget no-photo' + flashCls + '" data-pick-block-photo="' + b.id + '" data-drop-block-photo="' + b.id + '" ' +
                 'title="اضغط لرفع صورة لـ ' + esc(b.name) + ' (أو اسحب الصورة هنا)">' +
                '<i class="bx bx-image-add"></i>' +
                '<span>صورة</span>' +
                '<span class="mq-bphoto-spinner"><i class="bx bx-loader-alt bx-spin"></i></span>' +
            '</div>'
        );
    }

    function buildNameCellHtml(b, isEditing, flashSaved) {
        if (isEditing) {
            return (
                '<div class="d-flex align-items-center gap-1">' +
                    '<input type="text" class="form-control form-control-sm fw-bold" id="mqBlockNameInp_' + b.id + '" ' +
                           'data-bkey="' + b.id + '" data-bkind="name" value="' + esc(b.name) + '" placeholder="الاسم...">' +
                    '<button type="button" class="mq-bmini-btn bg-success text-white" data-bsave="name" data-id="' + b.id + '" title="حفظ">' +
                        '<i class="bx bx-check"></i>' +
                    '</button>' +
                    '<button type="button" class="mq-bmini-btn bg-light text-secondary border" data-bcancel="name" data-id="' + b.id + '" title="إلغاء">' +
                        '<i class="bx bx-x"></i>' +
                    '</button>' +
                '</div>'
            );
        }

        const statusBadge = hasStatusCol
            ? (b.status === 'active'
                ? '<span class="badge bg-success-subtle text-success border border-success-subtle ms-1" style="font-size:10px;">معروض</span>'
                : '<span class="badge bg-warning-subtle text-dark border border-warning-subtle ms-1" style="font-size:10px;">مخفي</span>')
            : '';

        return (
            '<div class="d-flex flex-wrap align-items-center gap-1">' +
                '<div class="mq-bchip' + (flashSaved ? ' mq-saved-flash' : '') + '" data-bstart="name" data-id="' + b.id + '" title="اضغط لتعديل الاسم مباشرة">' +
                    '<span class="fw-bold text-dark">' + esc(b.name || '—') + '</span>' +
                    '<i class="bx bx-edit-alt mq-bpen"></i>' +
                '</div>' +
                statusBadge +
            '</div>'
        );
    }

    function buildBlockNumberCellHtml(b, isEditing, flashSaved) {
        if (isEditing) {
            return (
                '<div class="d-flex align-items-center gap-1">' +
                    '<input type="text" class="form-control form-control-sm text-center fw-bold" id="mqBlockNumInp_' + b.id + '" ' +
                           'data-bkey="' + b.id + '" data-bkind="number" value="' + esc(b.block_number) + '" placeholder="رقم" style="width:70px;">' +
                    '<button type="button" class="mq-bmini-btn bg-success text-white" data-bsave="number" data-id="' + b.id + '" title="حفظ">' +
                        '<i class="bx bx-check"></i>' +
                    '</button>' +
                    '<button type="button" class="mq-bmini-btn bg-light text-secondary border" data-bcancel="number" data-id="' + b.id + '" title="إلغاء">' +
                        '<i class="bx bx-x"></i>' +
                    '</button>' +
                '</div>'
            );
        }

        const numDisplay = b.block_number
            ? '<span class="fw-bold" style="color:#0f292e;">بلوك ' + esc(b.block_number) + '</span>'
            : '<span class="text-muted small">تحديد الرقم...</span>';

        return (
            '<div class="mq-bchip' + (flashSaved ? ' mq-saved-flash' : '') + '" data-bstart="number" data-id="' + b.id + '" title="اضغط لتعديل رقم البلوك مباشرة">' +
                numDisplay +
                '<i class="bx bx-edit-alt mq-bpen"></i>' +
            '</div>'
        );
    }

    function buildRangeCellHtml(b, isEditing, flashSaved) {
        if (isEditing) {
            return (
                '<div class="d-flex flex-column gap-1" style="min-width:160px;">' +
                    '<div class="d-flex align-items-center gap-1">' +
                        '<small class="text-muted fw-bold" style="width:28px;">من:</small>' +
                        '<input type="text" class="form-control form-control-sm" id="mqBlockStartInp_' + b.id + '" ' +
                               'data-bkey="' + b.id + '" data-bkind="range" value="' + esc(b.start) + '" placeholder="من...">' +
                    '</div>' +
                    '<div class="d-flex align-items-center gap-1">' +
                        '<small class="text-muted fw-bold" style="width:28px;">إلى:</small>' +
                        '<input type="text" class="form-control form-control-sm" id="mqBlockEndInp_' + b.id + '" ' +
                               'data-bkey="' + b.id + '" data-bkind="range" value="' + esc(b.end) + '" placeholder="إلى...">' +
                    '</div>' +
                    '<div class="d-flex justify-content-end gap-1">' +
                        '<button type="button" class="mq-bmini-btn bg-success text-white" data-bsave="range" data-id="' + b.id + '" title="حفظ النطاق">' +
                            '<i class="bx bx-check"></i>' +
                        '</button>' +
                        '<button type="button" class="mq-bmini-btn bg-light text-secondary border" data-bcancel="range" data-id="' + b.id + '" title="إلغاء">' +
                            '<i class="bx bx-x"></i>' +
                        '</button>' +
                    '</div>' +
                '</div>'
            );
        }

        const hasRange = Boolean(b.start || b.end);
        const rangeContent = hasRange
            ? '<span class="small fw-bold text-dark">من: <span class="text-primary">' + esc(b.start || '—') + '</span> • إلى: <span class="text-primary">' + esc(b.end || '—') + '</span></span>'
            : '<span class="small text-muted">لم يتم التحديد</span>';

        return (
            '<div class="mq-bchip' + (flashSaved ? ' mq-saved-flash' : '') + '" data-bstart="range" data-id="' + b.id + '" title="اضغط لتعديل النطاق (من / إلى) مباشرة">' +
                rangeContent +
                '<i class="bx bx-edit-alt mq-bpen"></i>' +
            '</div>'
        );
    }

    function buildCoordsCellHtml(b, isEditing, flashSaved) {
        if (isEditing) {
            return (
                '<div class="d-flex flex-column gap-1" dir="ltr" style="min-width:155px;">' +
                    '<input type="text" class="form-control form-control-sm" id="mqBlockLatInp_' + b.id + '" ' +
                           'data-bkey="' + b.id + '" data-bkind="coords" value="' + esc(b.latitude) + '" placeholder="Latitude (29.3...)">' +
                    '<input type="text" class="form-control form-control-sm" id="mqBlockLngInp_' + b.id + '" ' +
                           'data-bkey="' + b.id + '" data-bkind="coords" value="' + esc(b.longitude) + '" placeholder="Longitude (47.8...)">' +
                    '<div class="d-flex justify-content-end gap-1">' +
                        '<button type="button" class="mq-bmini-btn bg-success text-white" data-bsave="coords" data-id="' + b.id + '" title="حفظ الإحداثيات">' +
                            '<i class="bx bx-check"></i>' +
                        '</button>' +
                        '<button type="button" class="mq-bmini-btn bg-light text-secondary border" data-bcancel="coords" data-id="' + b.id + '" title="إلغاء">' +
                            '<i class="bx bx-x"></i>' +
                        '</button>' +
                    '</div>' +
                '</div>'
            );
        }

        const gpsInner = b.has_gps
            ? '<span class="badge bg-success-subtle text-success border border-success-subtle">GPS ✓</span>' +
              '<small class="text-muted fw-bold" dir="ltr" style="font-size:11px;">' + esc(b.latitude.slice(0, 7)) + ', ' + esc(b.longitude.slice(0, 7)) + '</small>'
            : '<span class="small text-muted">إضافة إحداثيات...</span>';

        return (
            '<div class="mq-bchip' + (flashSaved ? ' mq-saved-flash' : '') + '" data-bstart="coords" data-id="' + b.id + '" title="اضغط لتعديل إحداثيات Latitude / Longitude مباشرة">' +
                gpsInner +
                '<i class="bx bx-edit-alt mq-bpen"></i>' +
            '</div>'
        );
    }

    function buildBlockRowHtml(b) {
        const isChecked = selectAllFilteredActive || selectedIds.has(b.id);
        const isActive = (b.status === 'active');
        const editKind = (activeInlineEdit && activeInlineEdit.id === b.id) ? activeInlineEdit.type : null;
        const bType = b.block_type || '1';

        const statusBtnHtml = hasStatusCol
            ? '<button type="button" ' +
                      'class="mq-bact-btn ' + (isActive ? 'mq-bact-vis-on' : 'mq-bact-vis-off') + '" ' +
                      'data-toggle-block-status="' + b.id + '" ' +
                      'data-btip="' + (isActive ? 'معروض (اضغط للإخفاء)' : 'مخفي (اضغط للإظهار)') + '">' +
                  '<i class="bx ' + (isActive ? 'bx-show' : 'bx-hide') + '"></i>' +
              '</button>'
            : '';

        const mapBtnHtml = b.has_gps && b.maps_url
            ? '<a href="' + esc(b.maps_url) + '" target="_blank" rel="noopener" class="mq-bact-btn mq-bact-map" data-btip="فتح الموقع على الخريطة">' +
                  '<i class="bx bx-map"></i>' +
              '</a>'
            : '<span class="mq-bact-btn mq-bact-map is-disabled" data-btip="لم تُحدّد إحداثيات GPS بعد">' +
                  '<i class="bx bx-map-alt"></i>' +
              '</span>';

        return (
            '<tr id="mqBlockRow_' + b.id + '" data-block-id="' + b.id + '" class="' + (isChecked ? 'is-selected' : '') + '">' +
                '<td class="mq-bcb-cell" data-bcb-cell="' + b.id + '">' +
                    '<input type="checkbox" class="form-check-input mq-block-row-cb" data-id="' + b.id + '" ' + (isChecked ? 'checked' : '') + '>' +
                '</td>' +
                '<td class="text-muted fw-bold">#' + b.id + '</td>' +
                '<td class="text-center" id="mqBlockPhotoTd_' + b.id + '">' +
                    buildBlockPhotoWidgetHtml(b, false) +
                '</td>' +
                '<td id="mqBlockNameTd_' + b.id + '">' +
                    buildNameCellHtml(b, editKind === 'name', false) +
                '</td>' +
                '<td id="mqBlockNumTd_' + b.id + '">' +
                    buildBlockNumberCellHtml(b, editKind === 'number', false) +
                '</td>' +
                '<td>' +
                    '<select class="mq-btype-select type-' + esc(bType) + '" data-block-type-select="' + b.id + '" title="تغيير النوع مباشرة">' +
                        '<option value="1" ' + (bType === '1' ? 'selected' : '') + '>بلوك</option>' +
                        '<option value="2" ' + (bType === '2' ? 'selected' : '') + '>مسجد</option>' +
                        '<option value="3" ' + (bType === '3' ? 'selected' : '') + '>صالة عزاء</option>' +
                        '<option value="4" ' + (bType === '4' ? 'selected' : '') + '>مغسل</option>' +
                    '</select>' +
                '</td>' +
                '<td id="mqBlockRangeTd_' + b.id + '">' +
                    buildRangeCellHtml(b, editKind === 'range', false) +
                '</td>' +
                '<td id="mqBlockCoordsTd_' + b.id + '">' +
                    buildCoordsCellHtml(b, editKind === 'coords', false) +
                '</td>' +
                '<td class="mq-bact-td">' +
                    '<div class="mq-bact-dock">' +
                        statusBtnHtml +
                        mapBtnHtml +
                        '<a href="' + esc(b.edit_url) + '" class="mq-bact-btn mq-bact-edit" data-btip="تعديل كامل وخريطة البلوك">' +
                            '<i class="bx bx-edit-alt"></i>' +
                        '</a>' +
                        '<button type="button" class="mq-bact-btn mq-bact-del" data-delete-block="' + b.id + '" data-btip="حذف نهائي">' +
                            '<i class="bx bx-trash"></i>' +
                        '</button>' +
                    '</div>' +
                '</td>' +
            '</tr>'
        );
    }

    function refreshSingleBlockRowDOM(b, flashTarget) {
        loadedBlocksById.set(b.id, b);
        const existingTr = document.getElementById('mqBlockRow_' + b.id);
        if (!existingTr) return;

        existingTr.outerHTML = buildBlockRowHtml(b);

        if (flashTarget === 'photo') {
            const td = document.getElementById('mqBlockPhotoTd_' + b.id);
            if (td) td.innerHTML = buildBlockPhotoWidgetHtml(b, true);
        } else if (flashTarget === 'name') {
            const td = document.getElementById('mqBlockNameTd_' + b.id);
            if (td) td.innerHTML = buildNameCellHtml(b, false, true);
        } else if (flashTarget === 'number') {
            const td = document.getElementById('mqBlockNumTd_' + b.id);
            if (td) td.innerHTML = buildBlockNumberCellHtml(b, false, true);
        } else if (flashTarget === 'range') {
            const td = document.getElementById('mqBlockRangeTd_' + b.id);
            if (td) td.innerHTML = buildRangeCellHtml(b, false, true);
        } else if (flashTarget === 'coords') {
            const td = document.getElementById('mqBlockCoordsTd_' + b.id);
            if (td) td.innerHTML = buildCoordsCellHtml(b, false, true);
        }
    }

    // ================= Selection & Pagination Controls =================

    function updateSelectionUI() {
        const allLoadedChecked = loadedOrderedIds.length > 0 && loadedOrderedIds.every(function (id) {
            return selectAllFilteredActive || selectedIds.has(id);
        });

        if (masterCbEl) {
            masterCbEl.checked = allLoadedChecked;
            masterCbEl.indeterminate = !allLoadedChecked && selectedIds.size > 0;
        }

        const effectiveCount = selectAllFilteredActive ? totalMatching : selectedIds.size;

        if (effectiveCount > 0) {
            bulkBarEl.classList.remove('d-none');
            selectedCountTextEl.textContent = String(effectiveCount);
            deleteBtnCountEl.textContent = String(effectiveCount);

            if (!selectAllFilteredActive && allLoadedChecked && totalMatching > loadedOrderedIds.length) {
                selectAllPromptEl.classList.remove('d-none');
                totalMatchingSpanEl.textContent = String(totalMatching);
                allFilteredBadgeEl.classList.add('d-none');
            } else if (selectAllFilteredActive) {
                selectAllPromptEl.classList.add('d-none');
                allFilteredBadgeEl.classList.remove('d-none');
            } else {
                selectAllPromptEl.classList.add('d-none');
                allFilteredBadgeEl.classList.add('d-none');
            }
        } else {
            bulkBarEl.classList.add('d-none');
            selectAllPromptEl.classList.add('d-none');
            allFilteredBadgeEl.classList.add('d-none');
        }
    }

    function renderPaginationControls(pg) {
        lastPage = Number(pg.last_page || 1);
        totalMatching = Number(pg.total || 0);

        const shownCount = loadedOrderedIds.length;
        if (totalMatching === 0) {
            summaryEl.textContent = 'لا توجد بلوكات مطابقة للبحث أو التصفية الحالية';
        } else if (highestLoadedPage > currentPage) {
            summaryEl.textContent = 'معروض حالياً ' + shownCount + ' سجل (صفحات ' + currentPage + '–' + highestLoadedPage + ') من إجمالي ' + totalMatching;
        } else {
            summaryEl.textContent = 'عرض ' + pg.from + '–' + pg.to + ' من إجمالي ' + totalMatching + ' سجل (صفحة ' + pg.current_page + ' من ' + lastPage + ')';
        }

        const hasMore = highestLoadedPage < lastPage;
        if (sentinelEl) {
            sentinelEl.classList.toggle('d-none', !hasMore || totalMatching === 0);
        }

        if (jumpWrapEl) {
            jumpWrapEl.classList.toggle('d-none', lastPage <= 1);
        }
        if (jumpInputEl) {
            jumpInputEl.max = String(lastPage);
            jumpInputEl.placeholder = String(highestLoadedPage);
        }

        if (lastPage <= 1) {
            pillsEl.innerHTML = '';
            return;
        }

        const activePg = highestLoadedPage;
        let html = '';

        html += '<button type="button" class="mq-bpage-btn" data-goto-page="1" ' + (activePg <= 1 ? 'disabled' : '') + ' title="الصفحة الأولى">«</button>';
        html += '<button type="button" class="mq-bpage-btn" data-goto-page="' + Math.max(1, activePg - 1) + '" ' + (activePg <= 1 ? 'disabled' : '') + ' title="السابق">‹</button>';

        const pagesToShow = [1];
        for (let p = Math.max(2, activePg - 2); p <= Math.min(lastPage - 1, activePg + 2); p++) {
            pagesToShow.push(p);
        }
        if (lastPage > 1) pagesToShow.push(lastPage);

        let prev = 0;
        pagesToShow.forEach(function (p) {
            if (prev && (p - prev) > 1) {
                html += '<span class="px-1 text-muted fw-bold">…</span>';
            }
            html += '<button type="button" class="mq-bpage-btn ' + (p === activePg ? 'active' : '') + '" data-goto-page="' + p + '">' + p + '</button>';
            prev = p;
        });

        html += '<button type="button" class="mq-bpage-btn" data-goto-page="' + Math.min(lastPage, activePg + 1) + '" ' + (activePg >= lastPage ? 'disabled' : '') + ' title="التالي">›</button>';
        html += '<button type="button" class="mq-bpage-btn" data-goto-page="' + lastPage + '" ' + (activePg >= lastPage ? 'disabled' : '') + ' title="الصفحة الأخيرة">»</button>';

        pillsEl.innerHTML = html;
    }

    // ================= Server AJAX Fetch =================

    function fetchBlocksPage(targetPage, appendMode) {
        if (isFetching && appendMode) return;

        if (!appendMode && activeAbortCtrl) {
            try { activeAbortCtrl.abort(); } catch (e) {}
        }

        isFetching = true;
        activeAbortCtrl = (typeof AbortController === 'function') ? new AbortController() : null;
        activeInlineEdit = null;

        if (appendMode) {
            if (loadMoreBtn) loadMoreBtn.classList.add('d-none');
            if (lazySpinnerEl) lazySpinnerEl.classList.remove('d-none');
        } else {
            currentPage = targetPage;
            highestLoadedPage = targetPage;
            loadedBlocksById.clear();
            loadedOrderedIds = [];
            tbodyEl.innerHTML = renderSkeletonRows(Math.min(perPage, 8));
        }

        const params = new URLSearchParams({
            ajax: '1',
            page: String(targetPage),
            per_page: String(perPage),
            filter: currentFilter,
            sort: currentSort,
            q: searchQuery
        });

        fetch(FETCH_URL + '?' + params.toString(), {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            signal: activeAbortCtrl ? activeAbortCtrl.signal : undefined,
            credentials: 'same-origin'
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            isFetching = false;
            if (loadMoreBtn) loadMoreBtn.classList.remove('d-none');
            if (lazySpinnerEl) lazySpinnerEl.classList.add('d-none');

            if (!data || !data.status) return;

            if (typeof data.has_status_col === 'boolean') {
                hasStatusCol = data.has_status_col;
            }
            updateKpiCountsUI(data.counts);

            const items = Array.isArray(data.items) ? data.items : [];
            if (appendMode) {
                highestLoadedPage = Number(data.pagination.current_page || targetPage);
                let appendHtml = '';
                items.forEach(function (b) {
                    if (!loadedBlocksById.has(b.id)) {
                        loadedBlocksById.set(b.id, b);
                        loadedOrderedIds.push(b.id);
                        appendHtml += buildBlockRowHtml(b);
                    }
                });
                tbodyEl.insertAdjacentHTML('beforeend', appendHtml);
            } else {
                currentPage = Number(data.pagination.current_page || targetPage);
                highestLoadedPage = currentPage;
                if (items.length === 0) {
                    tbodyEl.innerHTML =
                        '<tr><td colspan="9" class="text-center py-5">' +
                            '<i class="bx bx-grid-alt fs-1 text-secondary d-block mb-2"></i>' +
                            '<div class="fw-bold text-dark">لا توجد بلوكات أو مرافق مطابقة</div>' +
                            '<small class="text-muted">جرّب تعديل كلمة البحث أو اختيار قسم آخر من البطاقات العلوية</small>' +
                        '</td></tr>';
                } else {
                    let rowsHtml = '';
                    items.forEach(function (b) {
                        loadedBlocksById.set(b.id, b);
                        loadedOrderedIds.push(b.id);
                        rowsHtml += buildBlockRowHtml(b);
                    });
                    tbodyEl.innerHTML = rowsHtml;
                }
            }

            renderPaginationControls(data.pagination);
            updateSelectionUI();
        })
        .catch(function (err) {
            if (err && err.name === 'AbortError') return;
            isFetching = false;
            if (loadMoreBtn) loadMoreBtn.classList.remove('d-none');
            if (lazySpinnerEl) lazySpinnerEl.classList.add('d-none');
            if (!appendMode) {
                tbodyEl.innerHTML = '<tr><td colspan="9" class="text-center text-danger py-4 fw-bold">تعذّر تحميل قائمة البلوكات، يرجى المحاولة مجدداً.</td></tr>';
            }
        });
    }

    // ================= Inline Quick Updates =================

    function sendBlockQuickUpdate(blockId, payload, onSuccess, onError) {
        fetch(BLOCKS_BASE_URL + '/' + blockId + '/quick-update', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload),
            credentials: 'same-origin'
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data && data.status && data.item) {
                updateKpiCountsUI(data.counts);
                toast('success', data.message || 'تم التحديث بنجاح');
                if (onSuccess) onSuccess(data.item);
            } else {
                toast('warning', (data && data.message) ? data.message : 'تعذّر حفظ التعديل');
                if (onError) onError();
            }
        })
        .catch(function () {
            toast('error', 'تعذّر الاتصال بالخادم');
            if (onError) onError();
        });
    }

    function closeActiveInlineEditor() {
        if (!activeInlineEdit) return;
        const prev = activeInlineEdit;
        activeInlineEdit = null;
        const b = loadedBlocksById.get(prev.id);
        if (!b) return;

        if (prev.type === 'name') {
            const td = document.getElementById('mqBlockNameTd_' + prev.id);
            if (td) td.innerHTML = buildNameCellHtml(b, false, false);
        } else if (prev.type === 'number') {
            const td = document.getElementById('mqBlockNumTd_' + prev.id);
            if (td) td.innerHTML = buildBlockNumberCellHtml(b, false, false);
        } else if (prev.type === 'range') {
            const td = document.getElementById('mqBlockRangeTd_' + prev.id);
            if (td) td.innerHTML = buildRangeCellHtml(b, false, false);
        } else if (prev.type === 'coords') {
            const td = document.getElementById('mqBlockCoordsTd_' + prev.id);
            if (td) td.innerHTML = buildCoordsCellHtml(b, false, false);
        }
    }

    function openInlineEditor(blockId, kind) {
        closeActiveInlineEditor();
        const b = loadedBlocksById.get(blockId);
        if (!b) return;

        activeInlineEdit = { id: blockId, type: kind };

        if (kind === 'name') {
            const td = document.getElementById('mqBlockNameTd_' + blockId);
            if (td) {
                td.innerHTML = buildNameCellHtml(b, true, false);
                const inp = document.getElementById('mqBlockNameInp_' + blockId);
                if (inp) { inp.focus(); inp.select(); }
            }
        } else if (kind === 'number') {
            const td = document.getElementById('mqBlockNumTd_' + blockId);
            if (td) {
                td.innerHTML = buildBlockNumberCellHtml(b, true, false);
                const inp = document.getElementById('mqBlockNumInp_' + blockId);
                if (inp) { inp.focus(); inp.select(); }
            }
        } else if (kind === 'range') {
            const td = document.getElementById('mqBlockRangeTd_' + blockId);
            if (td) {
                td.innerHTML = buildRangeCellHtml(b, true, false);
                const inp = document.getElementById('mqBlockStartInp_' + blockId);
                if (inp) { inp.focus(); inp.select(); }
            }
        } else if (kind === 'coords') {
            const td = document.getElementById('mqBlockCoordsTd_' + blockId);
            if (td) {
                td.innerHTML = buildCoordsCellHtml(b, true, false);
                const inp = document.getElementById('mqBlockLatInp_' + blockId);
                if (inp) { inp.focus(); inp.select(); }
            }
        }
    }

    function saveInlineEditor(blockId, kind) {
        const b = loadedBlocksById.get(blockId);
        if (!b) return;

        if (kind === 'name') {
            const inp = document.getElementById('mqBlockNameInp_' + blockId);
            if (!inp) return;
            const newName = inp.value.trim();
            if (!newName) {
                toast('warning', 'يرجى إدخال اسم البلوك أو المرفق.');
                inp.focus();
                return;
            }
            if (newName === (b.name || '')) {
                closeActiveInlineEditor();
                return;
            }
            inp.disabled = true;
            sendBlockQuickUpdate(
                blockId,
                { field: 'name', Name: newName },
                function (updated) {
                    activeInlineEdit = null;
                    refreshSingleBlockRowDOM(updated, 'name');
                },
                function () {
                    inp.disabled = false;
                    inp.focus();
                }
            );
            return;
        }

        if (kind === 'number') {
            const inp = document.getElementById('mqBlockNumInp_' + blockId);
            if (!inp) return;
            const newNum = inp.value.trim();
            if (newNum === (b.block_number || '')) {
                closeActiveInlineEditor();
                return;
            }
            inp.disabled = true;
            sendBlockQuickUpdate(
                blockId,
                { field: 'block_number', BlockNumber: newNum },
                function (updated) {
                    activeInlineEdit = null;
                    refreshSingleBlockRowDOM(updated, 'number');
                },
                function () {
                    inp.disabled = false;
                    inp.focus();
                }
            );
            return;
        }

        if (kind === 'range') {
            const startInp = document.getElementById('mqBlockStartInp_' + blockId);
            const endInp = document.getElementById('mqBlockEndInp_' + blockId);
            if (!startInp) return;
            const newStart = startInp.value.trim();
            const newEnd = endInp ? endInp.value.trim() : '';

            startInp.disabled = true;
            if (endInp) endInp.disabled = true;

            sendBlockQuickUpdate(
                blockId,
                { field: 'range', Start: newStart, End: newEnd },
                function (updated) {
                    activeInlineEdit = null;
                    refreshSingleBlockRowDOM(updated, 'range');
                },
                function () {
                    startInp.disabled = false;
                    if (endInp) endInp.disabled = false;
                }
            );
            return;
        }

        if (kind === 'coords') {
            const latInp = document.getElementById('mqBlockLatInp_' + blockId);
            const lngInp = document.getElementById('mqBlockLngInp_' + blockId);
            if (!latInp) return;
            const newLat = latInp.value.trim();
            const newLng = lngInp ? lngInp.value.trim() : '';

            latInp.disabled = true;
            if (lngInp) lngInp.disabled = true;

            sendBlockQuickUpdate(
                blockId,
                { field: 'coords', Latitude: newLat, Longitude: newLng },
                function (updated) {
                    activeInlineEdit = null;
                    refreshSingleBlockRowDOM(updated, 'coords');
                },
                function () {
                    latInp.disabled = false;
                    if (lngInp) lngInp.disabled = false;
                }
            );
        }
    }

    // ================= Inline Photo Upload / Preview / Delete =================

    function uploadBlockPhoto(blockId, file) {
        if (!file || !blockId) return;
        if (!file.type || file.type.indexOf('image/') !== 0) {
            toast('warning', 'يرجى اختيار ملف صورة صالح (JPG, PNG, WEBP).');
            return;
        }
        if (file.size > 6 * 1024 * 1024) {
            toast('warning', 'حجم الصورة يجب ألا يتجاوز 6 ميجابايت.');
            return;
        }

        const photoTd = document.getElementById('mqBlockPhotoTd_' + blockId);
        const widget = photoTd ? photoTd.querySelector('.mq-bphoto-widget') : null;
        if (widget) widget.classList.add('is-uploading');
        if (photoModalChangeBtn) photoModalChangeBtn.disabled = true;

        const fd = new FormData();
        fd.append('photo', file);

        fetch(BLOCKS_BASE_URL + '/' + blockId + '/quick-photo', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: fd,
            credentials: 'same-origin'
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (widget) widget.classList.remove('is-uploading');
            if (photoModalChangeBtn) photoModalChangeBtn.disabled = false;

            if (data && data.status && data.item) {
                updateKpiCountsUI(data.counts);
                refreshSingleBlockRowDOM(data.item, 'photo');
                if (photoModalImgEl && Number(activePhotoBlockId) === Number(blockId)) {
                    photoModalImgEl.src = data.item.photo_url;
                }
                toast('success', data.message || 'تم تحديث الصورة بنجاح');
            } else {
                toast('error', (data && data.message) ? data.message : 'تعذّر رفع الصورة');
            }
        })
        .catch(function () {
            if (widget) widget.classList.remove('is-uploading');
            if (photoModalChangeBtn) photoModalChangeBtn.disabled = false;
            toast('error', 'تعذّر الاتصال بالخادم أثناء رفع الصورة');
        });
    }

    // ================= Bulk & Single Permanent Delete =================

    function executeBlocksDelete(payload) {
        fetch(BULK_DELETE_URL, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload),
            credentials: 'same-origin'
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data && data.status) {
                selectedIds.clear();
                selectAllFilteredActive = false;
                updateKpiCountsUI(data.counts);
                toast('success', data.message || 'تم الحذف بنجاح');
                fetchBlocksPage(1, false);
            } else {
                toast('warning', (data && data.message) ? data.message : 'تعذّر تنفيذ الحذف');
            }
        })
        .catch(function () {
            toast('error', 'تعذّر الاتصال بالخادم أثناء الحذف');
        });
    }

    // ================= Delegated Table Events =================

    tbodyEl.addEventListener('click', function (e) {
        // 1. Pick Photo File
        const pickBtn = e.target.closest('[data-pick-block-photo]');
        if (pickBtn) {
            e.preventDefault();
            e.stopPropagation();
            activePhotoBlockId = Number(pickBtn.getAttribute('data-pick-block-photo'));
            fileInputEl.value = '';
            fileInputEl.click();
            return;
        }

        // 2. Open Photo Preview Modal
        const openModalTrigger = e.target.closest('[data-open-block-photo]');
        if (openModalTrigger) {
            e.preventDefault();
            const bid = Number(openModalTrigger.getAttribute('data-open-block-photo'));
            const b = loadedBlocksById.get(bid);
            if (!b || !b.photo_url) return;
            activePhotoBlockId = bid;
            if (photoModalTitleEl) photoModalTitleEl.textContent = b.name || 'صورة البلوك';
            if (photoModalImgEl) photoModalImgEl.src = b.photo_url;
            const m = getPhotoModal();
            if (m) m.show();
            return;
        }

        // 3. Start Inline Edit
        const startInlineBtn = e.target.closest('[data-bstart]');
        if (startInlineBtn) {
            e.preventDefault();
            openInlineEditor(
                Number(startInlineBtn.getAttribute('data-id')),
                startInlineBtn.getAttribute('data-bstart')
            );
            return;
        }

        // 4. Save Inline Edit
        const saveInlineBtn = e.target.closest('[data-bsave]');
        if (saveInlineBtn) {
            e.preventDefault();
            saveInlineEditor(
                Number(saveInlineBtn.getAttribute('data-id')),
                saveInlineBtn.getAttribute('data-bsave')
            );
            return;
        }

        // 5. Cancel Inline Edit
        const cancelInlineBtn = e.target.closest('[data-bcancel]');
        if (cancelInlineBtn) {
            e.preventDefault();
            closeActiveInlineEditor();
            return;
        }

        // 6. Toggle Active / Inactive Visibility Status
        const toggleStatusBtn = e.target.closest('[data-toggle-block-status]');
        if (toggleStatusBtn && !toggleStatusBtn.disabled) {
            e.preventDefault();
            const bid = Number(toggleStatusBtn.getAttribute('data-toggle-block-status'));
            const b = loadedBlocksById.get(bid);
            if (!b) return;
            const nextStatus = (b.status === 'active') ? 'inactive' : 'active';
            toggleStatusBtn.disabled = true;

            sendBlockQuickUpdate(
                bid,
                { field: 'status', status: nextStatus },
                function (updated) {
                    refreshSingleBlockRowDOM(updated, 'status');
                },
                function () {
                    toggleStatusBtn.disabled = false;
                }
            );
            return;
        }

        // 7. Single Block Delete
        const delBlockBtn = e.target.closest('[data-delete-block]');
        if (delBlockBtn && !delBlockBtn.disabled) {
            e.preventDefault();
            const bid = Number(delBlockBtn.getAttribute('data-delete-block'));
            const b = loadedBlocksById.get(bid);
            const lbl = b && b.name ? ('«' + esc(b.name) + '»') : ('#' + bid);
            confirmDangerAction(
                'تأكيد حذف البلوك نهائياً',
                '<div style="color:#b91c1c;font-weight:700;">تنبيه: سيتم حذف سجل ' + lbl + ' نهائياً مع صورته المرفقة ولا يمكن استرجاعه!</div>',
                'نعم، احذف نهائياً',
                function () {
                    executeBlocksDelete({ mode: 'selected', ids: [bid] });
                }
            );
            return;
        }

        // 8. Row Checkbox Cell Click
        const cbCell = e.target.closest('[data-bcb-cell]');
        if (cbCell && !e.target.classList.contains('mq-block-row-cb')) {
            const cb = cbCell.querySelector('.mq-block-row-cb');
            if (cb) {
                cb.checked = !cb.checked;
                handleBlockCheckboxToggle(cb, e.shiftKey);
            }
            return;
        }

        if (e.target.classList.contains('mq-block-row-cb')) {
            handleBlockCheckboxToggle(e.target, e.shiftKey);
        }
    });

    // Inline BlockType Select Change
    tbodyEl.addEventListener('change', function (e) {
        const typeSel = e.target.closest('[data-block-type-select]');
        if (!typeSel) return;
        const bid = Number(typeSel.getAttribute('data-block-type-select'));
        const b = loadedBlocksById.get(bid);
        const newType = typeSel.value;
        typeSel.disabled = true;

        sendBlockQuickUpdate(
            bid,
            { field: 'block_type', BlockType: newType },
            function (updated) {
                refreshSingleBlockRowDOM(updated, 'type');
            },
            function () {
                typeSel.disabled = false;
                if (b) typeSel.value = b.block_type || '1';
            }
        );
    });

    // Keyboard Enter / Escape inside Inline Editors
    tbodyEl.addEventListener('keydown', function (e) {
        const inp = e.target.closest('[data-bkey]');
        if (!inp) return;
        const bid = Number(inp.getAttribute('data-bkey'));
        const kind = inp.getAttribute('data-bkind');
        if (e.key === 'Enter') {
            e.preventDefault();
            saveInlineEditor(bid, kind);
        } else if (e.key === 'Escape') {
            e.preventDefault();
            closeActiveInlineEditor();
        }
    });

    // Drag & Drop Photo Support on Rows
    tbodyEl.addEventListener('dragover', function (e) {
        const zone = e.target.closest('[data-drop-block-photo]');
        if (!zone) return;
        e.preventDefault();
        zone.classList.add('is-dragover');
    });

    tbodyEl.addEventListener('dragleave', function (e) {
        const zone = e.target.closest('[data-drop-block-photo]');
        if (zone) zone.classList.remove('is-dragover');
    });

    tbodyEl.addEventListener('drop', function (e) {
        const zone = e.target.closest('[data-drop-block-photo]');
        if (!zone) return;
        e.preventDefault();
        zone.classList.remove('is-dragover');
        const file = (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) ? e.dataTransfer.files[0] : null;
        if (!file) return;
        const bid = Number(zone.getAttribute('data-drop-block-photo'));
        activePhotoBlockId = bid;
        uploadBlockPhoto(bid, file);
    });

    fileInputEl.addEventListener('change', function () {
        const file = (fileInputEl.files && fileInputEl.files[0]) ? fileInputEl.files[0] : null;
        if (!file || !activePhotoBlockId) return;
        uploadBlockPhoto(activePhotoBlockId, file);
    });

    if (photoModalChangeBtn) {
        photoModalChangeBtn.addEventListener('click', function () {
            if (!activePhotoBlockId) return;
            fileInputEl.value = '';
            fileInputEl.click();
        });
    }

    if (photoModalDeleteBtn) {
        photoModalDeleteBtn.addEventListener('click', function () {
            if (!activePhotoBlockId) return;
            const targetId = activePhotoBlockId;
            const b = loadedBlocksById.get(targetId);
            const bName = b && b.name ? ('«' + esc(b.name) + '»') : ('#' + targetId);

            confirmDangerAction(
                'حذف صورة البلوك',
                'هل تريد حذف الصورة المرفقة بـ ' + bName + '؟',
                'نعم، احذف الصورة',
                function () {
                    photoModalDeleteBtn.disabled = true;
                    fetch(BLOCKS_BASE_URL + '/' + targetId + '/delete-photo', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': CSRF_TOKEN,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin'
                    })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        photoModalDeleteBtn.disabled = false;
                        if (data && data.status && data.item) {
                            updateKpiCountsUI(data.counts);
                            refreshSingleBlockRowDOM(data.item, 'photo');
                            const m = getPhotoModal();
                            if (m) m.hide();
                            toast('info', data.message || 'تم حذف الصورة');
                        } else {
                            toast('error', (data && data.message) ? data.message : 'تعذّر حذف الصورة');
                        }
                    })
                    .catch(function () {
                        photoModalDeleteBtn.disabled = false;
                        toast('error', 'تعذّر الاتصال بالخادم');
                    });
                }
            );
        });
    }

    // ================= Multi-Selection Logic =================

    function setRowCheckedUI(id, checked) {
        if (checked) selectedIds.add(id);
        else selectedIds.delete(id);

        const tr = document.getElementById('mqBlockRow_' + id);
        if (tr) {
            tr.classList.toggle('is-selected', checked);
            const cb = tr.querySelector('.mq-block-row-cb');
            if (cb) cb.checked = checked;
        }
    }

    function handleBlockCheckboxToggle(cb, isShiftKey) {
        const id = Number(cb.getAttribute('data-id'));
        const checked = cb.checked;

        if (selectAllFilteredActive && !checked) {
            selectAllFilteredActive = false;
            loadedOrderedIds.forEach(function (lid) {
                if (lid !== id) selectedIds.add(lid);
            });
        }

        if (isShiftKey && lastClickedCbId !== null && lastClickedCbId !== id) {
            const idxA = loadedOrderedIds.indexOf(lastClickedCbId);
            const idxB = loadedOrderedIds.indexOf(id);
            if (idxA !== -1 && idxB !== -1) {
                const s = Math.min(idxA, idxB);
                const e = Math.max(idxA, idxB);
                for (let i = s; i <= e; i++) {
                    setRowCheckedUI(loadedOrderedIds[i], checked);
                }
            } else {
                setRowCheckedUI(id, checked);
            }
        } else {
            setRowCheckedUI(id, checked);
        }

        lastClickedCbId = id;
        updateSelectionUI();
    }

    if (masterCbEl) {
        masterCbEl.addEventListener('change', function () {
            const checked = masterCbEl.checked;
            if (!checked) selectAllFilteredActive = false;
            loadedOrderedIds.forEach(function (id) {
                setRowCheckedUI(id, checked);
            });
            updateSelectionUI();
        });
    }

    if (selectAllFilteredBtn) {
        selectAllFilteredBtn.addEventListener('click', function () {
            selectAllFilteredActive = true;
            loadedOrderedIds.forEach(function (id) {
                setRowCheckedUI(id, true);
            });
            updateSelectionUI();
        });
    }

    if (clearSelectionBtn) {
        clearSelectionBtn.addEventListener('click', function () {
            selectedIds.clear();
            selectAllFilteredActive = false;
            loadedOrderedIds.forEach(function (id) {
                setRowCheckedUI(id, false);
            });
            updateSelectionUI();
        });
    }

    if (deleteSelectedBtn) {
        deleteSelectedBtn.addEventListener('click', function () {
            const count = Number(deleteBtnCountEl.textContent || 0);
            if (count <= 0) return;

            if (selectAllFilteredActive) {
                confirmDangerAction(
                    'تأكيد الحذف الجماعي (' + count + ' سجل)',
                    '<div style="color:#b91c1c;font-weight:700;">تنبيه هام: سيتم حذف جميع البلوكات والمرافق المطابقة للتصفية الحالية (' + count + ' سجل) نهائياً مع صورها ولا يمكن التراجع!</div>',
                    'نعم، احذف (' + count + ') نهائياً',
                    function () {
                        executeBlocksDelete({ mode: 'filtered', q: searchQuery, filter: currentFilter });
                    }
                );
            } else {
                const idsArr = Array.from(selectedIds);
                confirmDangerAction(
                    'تأكيد حذف السجلات المحددة (' + idsArr.length + ')',
                    '<div style="color:#b91c1c;font-weight:700;">سيتم حذف (' + idsArr.length + ') سجل بلوك محدد نهائياً مع الصور المرفقة به ولا يمكن استرجاعها.</div>',
                    'نعم، احذف المحدد (' + idsArr.length + ')',
                    function () {
                        executeBlocksDelete({ mode: 'selected', ids: idsArr });
                    }
                );
            }
        });
    }

    // ================= Search, Sort, Filter KPIs, Pagination, Auto Scroll =================

    let searchTimer = null;
    if (searchInputEl) {
        searchInputEl.addEventListener('input', function () {
            const val = searchInputEl.value.trim();
            if (clearSearchBtn) clearSearchBtn.classList.toggle('d-none', val === '');
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                if (val === searchQuery) return;
                searchQuery = val;
                selectedIds.clear();
                selectAllFilteredActive = false;
                fetchBlocksPage(1, false);
            }, 260);
        });
    }

    if (clearSearchBtn) {
        clearSearchBtn.addEventListener('click', function () {
            searchInputEl.value = '';
            clearSearchBtn.classList.add('d-none');
            if (searchQuery !== '') {
                searchQuery = '';
                selectedIds.clear();
                selectAllFilteredActive = false;
                fetchBlocksPage(1, false);
            }
        });
    }

    document.querySelectorAll('[data-bfilter]').forEach(function (card) {
        card.addEventListener('click', function () {
            const nextFilter = card.getAttribute('data-bfilter') || 'all';
            if (nextFilter === currentFilter) return;
            currentFilter = nextFilter;
            document.querySelectorAll('[data-bfilter]').forEach(function (c) {
                c.classList.toggle('is-active', c.getAttribute('data-bfilter') === currentFilter);
            });
            try {
                const url = new URL(window.location.href);
                if (currentFilter === 'all') url.searchParams.delete('filter');
                else url.searchParams.set('filter', currentFilter);
                window.history.replaceState({}, '', url.toString());
            } catch (e) {}
            selectedIds.clear();
            selectAllFilteredActive = false;
            fetchBlocksPage(1, false);
        });
    });

    if (sortSelectEl) {
        sortSelectEl.addEventListener('change', function () {
            currentSort = sortSelectEl.value || 'block_asc';
            fetchBlocksPage(1, false);
        });
    }

    if (perPageSelectEl) {
        perPageSelectEl.addEventListener('change', function () {
            perPage = Number(perPageSelectEl.value) || 25;
            fetchBlocksPage(1, false);
        });
    }

    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            fetchBlocksPage(currentPage, false);
        });
    }

    if (pillsEl) {
        pillsEl.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-goto-page]');
            if (!btn || btn.disabled) return;
            const target = Number(btn.getAttribute('data-goto-page'));
            if (target >= 1 && target <= lastPage) {
                fetchBlocksPage(target, false);
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });
    }

    function handlePageJump() {
        if (!jumpInputEl) return;
        const val = Number(jumpInputEl.value);
        if (!val || val < 1 || val > lastPage) {
            toast('warning', 'يرجى إدخال رقم صفحة بين 1 و ' + lastPage);
            return;
        }
        jumpInputEl.value = '';
        fetchBlocksPage(val, false);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    if (jumpBtnEl) jumpBtnEl.addEventListener('click', handlePageJump);
    if (jumpInputEl) {
        jumpInputEl.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                handlePageJump();
            }
        });
    }

    if (loadMoreBtn) {
        loadMoreBtn.addEventListener('click', function () {
            if (highestLoadedPage < lastPage && !isFetching) {
                fetchBlocksPage(highestLoadedPage + 1, true);
            }
        });
    }

    if (typeof IntersectionObserver === 'function' && sentinelEl) {
        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (
                    entry.isIntersecting &&
                    lazySwitchEl &&
                    lazySwitchEl.checked &&
                    !isFetching &&
                    highestLoadedPage < lastPage
                ) {
                    fetchBlocksPage(highestLoadedPage + 1, true);
                }
            });
        }, { rootMargin: '180px' });

        observer.observe(sentinelEl);
    }

    // Initial load of Page 1
    fetchBlocksPage(1, false);
});
</script>
@endsection
