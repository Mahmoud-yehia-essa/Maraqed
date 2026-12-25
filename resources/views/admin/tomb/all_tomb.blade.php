@extends('admin.master_admin')
@section('admin')
@php
    $initialFilter = $statusFilter ?? 'all';
    $initialSort = $sortMode ?? 'latest';
    $tCounts = $tombCounts ?? ['all' => 0, 'active' => 0, 'inactive' => 0, 'has_gps' => 0, 'missing_data' => 0];
    $placesList = $burialPlaces ?? [];
@endphp

<style>
    .mq-tombs-hero {
        background: linear-gradient(135deg, #0f292e 0%, #19474c 65%, #235d61 100%);
        border-radius: 18px;
        padding: 18px 22px;
        color: #ffffff;
        border-bottom: 3px solid #d4af37;
        box-shadow: 0 10px 26px rgba(15, 41, 46, 0.12);
        margin-bottom: 18px;
    }

    .mq-tombs-hero h4 {
        color: #ffffff !important;
        margin: 0;
        font-weight: 800;
        font-size: 19px;
    }

    .mq-tombs-kpis {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
        gap: 11px;
        margin-bottom: 16px;
    }

    .mq-tkpi-card {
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

    .mq-tkpi-card:hover {
        transform: translateY(-1px);
        border-color: #9dc0c3;
    }

    .mq-tkpi-card.is-active {
        border: 1.8px solid #0f292e;
        background: linear-gradient(135deg, #f5fbfb 0%, #fffdf5 100%);
        box-shadow: 0 6px 16px rgba(15, 41, 46, 0.09);
    }

    .mq-tkpi-num {
        font-size: 21px;
        font-weight: 800;
        line-height: 1.15;
        color: #0f292e;
    }

    .mq-tkpi-icon {
        width: 39px;
        height: 39px;
        border-radius: 11px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }

    .mq-tombs-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2ecee;
        box-shadow: 0 6px 22px rgba(15, 41, 46, 0.05);
        overflow: hidden;
    }

    .mq-tombs-toolbar {
        padding: 14px 18px;
        background: #f9fbfb;
        border-bottom: 1px solid #e6eff0;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .mq-tsearch-box {
        position: relative;
        flex: 1 1 290px;
        max-width: 470px;
    }

    .mq-tsearch-box input {
        padding-right: 36px;
        padding-left: 34px;
        border-radius: 11px;
        border: 1.4px solid #cfdce0;
        height: 39px;
        font-size: 13.5px;
    }

    .mq-tsearch-box input:focus {
        border-color: #0f292e;
        box-shadow: 0 0 0 3px rgba(15, 41, 46, 0.1);
    }

    .mq-tsearch-icon {
        position: absolute;
        right: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #64748b;
        font-size: 18px;
        pointer-events: none;
    }

    .mq-tsearch-clear {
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

    .mq-tsearch-clear:hover {
        color: #dc2626;
    }

    .mq-tbulk-bar {
        padding: 10px 18px;
        background: linear-gradient(90deg, #fffbeb 0%, #fef3c7 100%);
        border-bottom: 1px solid #f5d076;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .mq-tombs-table {
        margin-bottom: 0;
    }

    .mq-tombs-table thead th {
        background: #f1f6f7;
        color: #0f292e;
        font-weight: 800;
        font-size: 12.5px;
        border-bottom: 2px solid #dce7e9;
        padding: 11px 10px;
        white-space: nowrap;
    }

    .mq-tombs-table tbody td {
        padding: 10px 10px;
        vertical-align: middle;
        border-bottom: 1px solid #eef3f4;
        font-size: 13.5px;
    }

    .mq-tombs-table tbody tr {
        transition: background-color 0.14s ease;
    }

    .mq-tombs-table tbody tr:hover {
        background-color: #f8fbfb;
    }

    .mq-tombs-table tbody tr.is-selected {
        background-color: #fffbeb !important;
    }

    .mq-tombs-table tbody tr.is-hidden-tomb {
        background-color: #fafafa;
    }

    .mq-tcb-cell {
        width: 42px;
        text-align: center;
        cursor: pointer;
    }

    .mq-tcb-cell .form-check-input {
        width: 18px;
        height: 18px;
        cursor: pointer;
        border-color: #94a3b8;
    }

    .mq-tcb-cell .form-check-input:checked {
        background-color: #0f292e;
        border-color: #0f292e;
    }

    /* Dual Inline Photo Widgets (Headstone & Portrait) */
    .mq-tphoto-widget {
        position: relative;
        width: 52px;
        height: 52px;
        margin: 0 auto;
        border-radius: 12px;
        transition: all 0.18s ease;
    }

    .mq-tphoto-widget.has-photo {
        border: 1.5px solid #c9d8da;
        background: #ffffff;
        box-shadow: 0 3px 8px rgba(15, 41, 46, 0.1);
    }

    .mq-tphoto-widget.has-photo:hover {
        border-color: #d4af37;
        transform: translateY(-1px);
    }

    .mq-tphoto-thumb {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 10.5px;
        cursor: pointer;
        display: block;
    }

    .mq-tphoto-cam {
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

    .mq-tphoto-cam:hover {
        background: #d4af37;
        color: #091a1e;
        transform: scale(1.1);
    }

    .mq-tphoto-widget.no-photo {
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

    .mq-tphoto-widget.no-photo:hover {
        border-color: #0f292e;
        border-style: solid;
        background: #eef6f6;
        color: #0f292e;
    }

    .mq-tphoto-widget.no-photo i {
        font-size: 17px;
        line-height: 1;
    }

    .mq-tphoto-widget.no-photo span {
        font-size: 9.5px;
        font-weight: 700;
    }

    .mq-tphoto-widget.is-dragover {
        border: 2px solid #d4af37 !important;
        background: #fef9e7 !important;
        transform: scale(1.06);
    }

    .mq-tphoto-spinner {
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

    .mq-tphoto-widget.is-uploading .mq-tphoto-spinner {
        display: flex;
    }

    /* Inline Clickable Chips & Editors */
    .mq-inline-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 9px;
        border-radius: 9px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        cursor: pointer;
        transition: all 0.15s ease;
        max-width: 100%;
    }

    .mq-inline-chip:hover {
        border-color: #0f292e;
        background: #eef6f6;
    }

    .mq-inline-chip .mq-edit-pen {
        color: #94a3b8;
        font-size: 13.5px;
        flex-shrink: 0;
    }

    .mq-inline-chip:hover .mq-edit-pen {
        color: #0f292e;
    }

    .mq-name-edit-trigger {
        border: none;
        background: transparent;
        color: #94a3b8;
        padding: 2px 5px;
        border-radius: 6px;
        cursor: pointer;
        font-size: 14px;
        transition: all 0.14s ease;
    }

    .mq-name-edit-trigger:hover {
        background: #eef6f6;
        color: #0f292e;
    }

    .mq-mini-btn {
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
        animation: mqTombSavedPulse 1s ease;
    }

    @keyframes mqTombSavedPulse {
        0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.65); }
        70% { box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
        100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }

    /* Fixed Equal-Size 1x4 Action Dock */
    .mq-tact-td {
        width: 158px;
        min-width: 158px;
        text-align: center;
        white-space: nowrap;
    }

    .mq-tact-dock {
        display: inline-grid;
        grid-template-columns: repeat(4, 32px);
        gap: 5px;
        padding: 4px 5px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        align-items: center;
        justify-content: center;
    }

    .mq-tact-btn {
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
    }

    .mq-tact-vis-on {
        background: #ecfdf5;
        color: #059669;
        border-color: #a7f3d0;
    }
    .mq-tact-vis-on:hover:not(:disabled) {
        background: #059669;
        color: #ffffff;
        border-color: #059669;
    }

    .mq-tact-vis-off {
        background: #fffbeb;
        color: #d97706;
        border-color: #fde68a;
    }
    .mq-tact-vis-off:hover:not(:disabled) {
        background: #d97706;
        color: #ffffff;
        border-color: #d97706;
    }

    .mq-tact-map {
        background: #f0fdf4;
        color: #0f766e;
        border-color: #99f6e4;
    }
    .mq-tact-map:hover:not(.is-disabled) {
        background: #0f766e;
        color: #ffffff;
        border-color: #0f766e;
    }
    .mq-tact-map.is-disabled {
        background: #f1f5f9;
        color: #cbd5e1;
        border-color: #e2e8f0;
        cursor: default;
    }

    .mq-tact-edit {
        background: #eff6ff;
        color: #0284c7;
        border-color: #bae6fd;
    }
    .mq-tact-edit:hover {
        background: #0284c7;
        color: #ffffff;
        border-color: #0284c7;
    }

    .mq-tact-del {
        background: #fff1f2;
        color: #e11d48;
        border-color: #fecdd3;
    }
    .mq-tact-del:hover:not(:disabled) {
        background: #e11d48;
        color: #ffffff;
        border-color: #e11d48;
    }

    .mq-tact-btn[data-ttip]::after {
        content: attr(data-ttip);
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

    .mq-tact-btn[data-ttip]:hover::after {
        opacity: 1;
        visibility: visible;
        transform: translateX(-50%) translateY(0);
    }

    /* Skeleton & Pagination */
    .mq-tskel {
        height: 14px;
        border-radius: 6px;
        background: linear-gradient(90deg, #edf2f4 25%, #f8fafb 50%, #edf2f4 75%);
        background-size: 200% 100%;
        animation: mqTShimmer 1.2s infinite;
    }

    @keyframes mqTShimmer {
        0% { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }

    .mq-tfooter-bar {
        padding: 13px 18px;
        background: #f9fbfb;
        border-top: 1px solid #e6eff0;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .mq-tpage-pills {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 4px;
    }

    .mq-tpage-btn {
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

    .mq-tpage-btn:hover:not(:disabled) {
        border-color: #0f292e;
        background: #eef6f6;
        color: #0f292e;
    }

    .mq-tpage-btn.active {
        background: #0f292e;
        border-color: #0f292e;
        color: #ffe58f;
    }

    .mq-tpage-btn:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    #mqTombPhotoModal .modal-title {
        color: #ffffff !important;
    }
</style>

{{-- 1. Hero Header --}}
<div class="mq-tombs-hero d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3">
        <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
              style="width:46px;height:46px;background:rgba(212,175,55,0.2);color:#ffe58f;border:1.5px solid rgba(212,175,55,0.5);font-size:23px;">
            <i class="bx bx-map-pin"></i>
        </span>
        <div>
            <h4>إدارة المقابر والمراقد</h4>
            <small style="color:rgba(255,255,255,0.84);font-size:12.5px;">
                بحث دقيق فوري وتعديل مباشر لصورة الشاهد والصورة الشخصية والتواريخ ومكان الدفن والقطعة من نفس الشاشة
            </small>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('add.tomb') }}"
           class="btn btn-sm fw-bold px-3 py-2"
           style="background:#d4af37;color:#091c20;border-radius:10px;">
            <i class="bx bx-plus-circle"></i> إضافة مرقد جديد
        </a>
    </div>
</div>

{{-- 2. Interactive Filter KPIs --}}
<div class="mq-tombs-kpis" id="mqTombsKpiGrid">
    <div class="mq-tkpi-card {{ $initialFilter === 'all' ? 'is-active' : '' }}" data-tfilter="all">
        <div>
            <div class="small text-muted fw-bold">إجمالي المراقد</div>
            <div class="mq-tkpi-num" id="mqTCountAll">{{ $tCounts['all'] ?? 0 }}</div>
        </div>
        <span class="mq-tkpi-icon" style="background:#eef6f6;color:#0f292e;">
            <i class="bx bx-buildings"></i>
        </span>
    </div>

    <div class="mq-tkpi-card {{ $initialFilter === 'active' ? 'is-active' : '' }}" data-tfilter="active">
        <div>
            <div class="small text-muted fw-bold">المعروضة في التطبيق</div>
            <div class="mq-tkpi-num text-success" id="mqTCountActive">{{ $tCounts['active'] ?? 0 }}</div>
        </div>
        <span class="mq-tkpi-icon" style="background:#ecfdf5;color:#059669;">
            <i class="bx bx-show"></i>
        </span>
    </div>

    <div class="mq-tkpi-card {{ $initialFilter === 'inactive' ? 'is-active' : '' }}" data-tfilter="inactive">
        <div>
            <div class="small text-muted fw-bold">المخفية</div>
            <div class="mq-tkpi-num" style="color:#d97706;" id="mqTCountInactive">{{ $tCounts['inactive'] ?? 0 }}</div>
        </div>
        <span class="mq-tkpi-icon" style="background:#fffbeb;color:#d97706;">
            <i class="bx bx-hide"></i>
        </span>
    </div>

    <div class="mq-tkpi-card {{ $initialFilter === 'has_gps' ? 'is-active' : '' }}" data-tfilter="has_gps">
        <div>
            <div class="small text-muted fw-bold">محدّدة الإحداثيات GPS</div>
            <div class="mq-tkpi-num text-primary" id="mqTCountGps">{{ $tCounts['has_gps'] ?? 0 }}</div>
        </div>
        <span class="mq-tkpi-icon" style="background:#eff6ff;color:#0284c7;">
            <i class="bx bx-current-location"></i>
        </span>
    </div>

    <div class="mq-tkpi-card {{ $initialFilter === 'missing_data' ? 'is-active' : '' }}" data-tfilter="missing_data">
        <div>
            <div class="small text-muted fw-bold">ينقصها إحداثيات أو شاهد</div>
            <div class="mq-tkpi-num text-danger" id="mqTCountMissing">{{ $tCounts['missing_data'] ?? 0 }}</div>
        </div>
        <span class="mq-tkpi-icon" style="background:#fff1f2;color:#e11d48;">
            <i class="bx bx-error-circle"></i>
        </span>
    </div>
</div>

{{-- 3. Main Tombs Workspace --}}
<div class="mq-tombs-card">
    {{-- Search, Sort & View Controls --}}
    <div class="mq-tombs-toolbar">
        <div class="mq-tsearch-box">
            <i class="bx bx-search mq-tsearch-icon"></i>
            <input type="text"
                   class="form-control"
                   id="mqTombSearchInput"
                   placeholder="ابحث بدقة باسم المرحوم، مكان الدفن، رقم القطعة، سنة الوفاة، أو رقم المرقد..."
                   autocomplete="off">
            <button type="button" class="mq-tsearch-clear d-none" id="mqTombClearSearchBtn" title="مسح البحث">
                <i class="bx bx-x-circle"></i>
            </button>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="form-check form-switch mb-0 me-1" title="تحميل الدفعة التالية تلقائياً عند النزول لأسفل القائمة">
                <input class="form-check-input" type="checkbox" id="mqTombLazySwitch" checked style="cursor:pointer;">
                <label class="form-check-label small fw-bold text-secondary" for="mqTombLazySwitch" style="cursor:pointer;">
                    تحميل تلقائي
                </label>
            </div>

            <div class="d-flex align-items-center gap-1">
                <label class="small text-muted fw-bold mb-0" for="mqTombSortSelect">ترتيب:</label>
                <select class="form-select form-select-sm w-auto fw-bold" id="mqTombSortSelect" style="border-radius:9px;">
                    <option value="latest" {{ $initialSort === 'latest' ? 'selected' : '' }}>الأحدث وفاة</option>
                    <option value="oldest" {{ $initialSort === 'oldest' ? 'selected' : '' }}>الأقدم وفاة</option>
                    <option value="alpha" {{ $initialSort === 'alpha' ? 'selected' : '' }}>أبجدياً بالاسم</option>
                    <option value="block" {{ $initialSort === 'block' ? 'selected' : '' }}>حسب رقم القطعة</option>
                    <option value="recent_added" {{ $initialSort === 'recent_added' ? 'selected' : '' }}>المضاف حديثاً</option>
                </select>
            </div>

            <div class="d-flex align-items-center gap-1">
                <label class="small text-muted fw-bold mb-0" for="mqTombPerPageSelect">عرض:</label>
                <select class="form-select form-select-sm w-auto fw-bold" id="mqTombPerPageSelect" style="border-radius:9px;">
                    <option value="25" selected>25 / صفحة</option>
                    <option value="50">50 / صفحة</option>
                    <option value="100">100 / صفحة</option>
                </select>
            </div>

            <button type="button" class="btn btn-sm btn-outline-secondary" id="mqTombRefreshBtn" style="border-radius:9px;" title="تحديث القائمة">
                <i class="bx bx-refresh fs-6 align-middle"></i>
            </button>
        </div>
    </div>

    {{-- Multi-Select Bulk Delete Banner --}}
    <div class="mq-tbulk-bar d-none" id="mqTombBulkBar">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge rounded-pill px-3 py-2" style="background:#0f292e;color:#ffe58f;font-size:12.5px;">
                <i class="bx bx-check-square align-middle"></i>
                المحدد للحذف: <strong id="mqTombSelectedCountText">0</strong>
            </span>

            <span class="small fw-bold text-dark d-none" id="mqTombSelectAllPrompt">
                — هل تريد <button type="button" class="btn btn-link btn-sm p-0 fw-bold text-decoration-underline" id="mqTombSelectAllFilteredBtn" style="color:#0f292e;font-size:12.5px;">تحديد كامل النتائج المطابقة (<span id="mqTombTotalMatchingSpan">0</span> مرقد)</button>؟
            </span>

            <span class="badge bg-warning text-dark d-none" id="mqTombAllFilteredBadge">
                تم تحديد جميع المراقد المطابقة بالكامل عبر كافة الصفحات
            </span>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" class="btn btn-sm btn-outline-dark fw-bold" id="mqTombClearSelectionBtn" style="border-radius:8px;">
                إلغاء التحديد
            </button>
            <button type="button" class="btn btn-sm btn-danger fw-bold px-3" id="mqTombDeleteSelectedBtn" style="border-radius:8px;">
                <i class="bx bx-trash"></i> حذف المحدد (<span id="mqTombDeleteBtnCount">0</span>)
            </button>
        </div>
    </div>

    {{-- Responsive Table --}}
    <div class="table-responsive">
        <table id="mqTombsTable" class="table mq-tombs-table align-middle" style="width:100%">
            <thead>
                <tr>
                    <th class="mq-tcb-cell" title="تحديد / إلغاء تحديد المعروض">
                        <input type="checkbox" class="form-check-input" id="mqTombMasterCb" aria-label="تحديد الكل">
                    </th>
                    <th style="width:62px;">#</th>
                    <th class="text-center" style="width:78px;">صورة الشاهد</th>
                    <th class="text-center" style="width:78px;">الصورة الشخصية</th>
                    <th style="min-width:210px;">اسم المرحوم والعمر</th>
                    <th style="min-width:170px;">تاريخ الوفاة والميلاد</th>
                    <th style="min-width:165px;">مكان الدفن</th>
                    <th style="min-width:148px;">القطعة / المرقد</th>
                    <th class="text-center" style="width:158px;">الإجراء</th>
                </tr>
            </thead>
            <tbody id="mqTombsTbody"></tbody>
        </table>
    </div>

    {{-- Auto-Scroll Sentinel & Manual Load More --}}
    <div id="mqTombLazySentinel" class="text-center py-2 d-none" style="background:#fcfefe;border-top:1px dashed #e2ecee;">
        <button type="button" class="btn btn-sm btn-outline-dark fw-bold px-4" id="mqTombLoadMoreBtn" style="border-radius:999px;">
            <i class="bx bx-chevrons-down"></i> تحميل الدفعة التالية من المراقد
        </button>
        <div class="py-2 small fw-bold text-secondary d-none" id="mqTombLazySpinner">
            <span class="spinner-border spinner-border-sm me-1 align-middle" role="status"></span>
            جاري تحميل المزيد من المراقد...
        </div>
    </div>

    {{-- Numbered Pagination & Direct Page Jump --}}
    <div class="mq-tfooter-bar">
        <div class="small text-muted fw-bold" id="mqTombPaginationSummary">
            جاري تحميل المراقد...
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="mq-tpage-pills" id="mqTombPaginationPills"></div>

            <div class="d-inline-flex align-items-center gap-1 ms-1" id="mqTombJumpWrap">
                <span class="small text-muted">صفحة:</span>
                <input type="number"
                       min="1"
                       class="form-control form-control-sm text-center fw-bold"
                       id="mqTombJumpInput"
                       style="width:64px;border-radius:8px;"
                       placeholder="1">
                <button type="button" class="btn btn-sm btn-dark" id="mqTombJumpBtn" style="background:#0f292e;border-radius:8px;">
                    انتقال
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Autocomplete Datalist for Burial Places --}}
<datalist id="mqBurialPlacesList">
    @foreach($placesList as $pl)
        <option value="{{ $pl }}"></option>
    @endforeach
</datalist>

{{-- Shared Hidden File Input for 1-Click Inline Tomb Photo Upload (Portrait or Headstone) --}}
<input type="file" id="mqSharedTombPhotoInput" class="d-none" accept="image/jpeg,image/png,image/webp,image/gif">

{{-- In-Page Tomb Photo Preview & Quick Replace/Remove Modal --}}
<div class="modal fade" id="mqTombPhotoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:450px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius:18px;overflow:hidden;">
            <div class="modal-header text-white" style="background:linear-gradient(135deg,#0d262b 0%,#1b5155 100%);border-bottom:2.5px solid #d4af37;">
                <div class="min-w-0">
                    <h6 class="modal-title fw-bold mb-0 text-truncate" id="mqTombPhotoModalTitle" style="color:#ffffff !important;font-size:15.5px;">
                        معاينة الصورة
                    </h6>
                    <small id="mqTombPhotoModalSubtitle" style="color:rgba(255,255,255,0.84);font-size:11.5px;">
                        تعديل الصورة مباشرة في نفس الصفحة
                    </small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-4 border bg-light overflow-hidden"
                     style="width:240px;height:240px;box-shadow:0 8px 22px rgba(15,41,46,0.12);">
                    <img id="mqTombPhotoModalImg" src="" alt="preview" style="width:100%;height:100%;object-fit:cover;">
                </div>

                <div class="d-flex justify-content-center gap-2">
                    <button type="button"
                            class="btn btn-sm fw-bold px-3 py-2"
                            id="mqTombPhotoModalChangeBtn"
                            style="background:#0f292e;color:#ffe58f;border-radius:10px;">
                        <i class="bx bx-camera"></i> تغيير الصورة
                    </button>
                    <button type="button"
                            class="btn btn-sm btn-outline-danger fw-bold px-3 py-2"
                            id="mqTombPhotoModalDeleteBtn"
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
    const FETCH_URL = @json(route('all.tomb'));
    const TOMBS_BASE_URL = @json(url('/tombs'));
    const BULK_DELETE_URL = @json(route('tombs.bulk.delete'));
    const CSRF_TOKEN = @json(csrf_token());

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

    const loadedTombsById = new Map();
    let loadedOrderedIds = [];
    let lastClickedCbId = null;

    const selectedIds = new Set();
    let selectAllFilteredActive = false;

    // Active inline photo target: { id: number, type: 'headstone' | 'portrait' }
    let activePhotoTarget = null;
    // Active inline cell editor: { id: number, type: 'name' | 'dates' | 'place' | 'location' }
    let activeInlineEdit = null;

    // DOM Elements
    const tbodyEl = document.getElementById('mqTombsTbody');
    const masterCbEl = document.getElementById('mqTombMasterCb');
    const searchInputEl = document.getElementById('mqTombSearchInput');
    const clearSearchBtn = document.getElementById('mqTombClearSearchBtn');
    const lazySwitchEl = document.getElementById('mqTombLazySwitch');
    const sortSelectEl = document.getElementById('mqTombSortSelect');
    const perPageSelectEl = document.getElementById('mqTombPerPageSelect');
    const refreshBtn = document.getElementById('mqTombRefreshBtn');

    const bulkBarEl = document.getElementById('mqTombBulkBar');
    const selectedCountTextEl = document.getElementById('mqTombSelectedCountText');
    const deleteSelectedBtn = document.getElementById('mqTombDeleteSelectedBtn');
    const deleteBtnCountEl = document.getElementById('mqTombDeleteBtnCount');
    const clearSelectionBtn = document.getElementById('mqTombClearSelectionBtn');
    const selectAllPromptEl = document.getElementById('mqTombSelectAllPrompt');
    const selectAllFilteredBtn = document.getElementById('mqTombSelectAllFilteredBtn');
    const totalMatchingSpanEl = document.getElementById('mqTombTotalMatchingSpan');
    const allFilteredBadgeEl = document.getElementById('mqTombAllFilteredBadge');

    const sentinelEl = document.getElementById('mqTombLazySentinel');
    const loadMoreBtn = document.getElementById('mqTombLoadMoreBtn');
    const lazySpinnerEl = document.getElementById('mqTombLazySpinner');

    const summaryEl = document.getElementById('mqTombPaginationSummary');
    const pillsEl = document.getElementById('mqTombPaginationPills');
    const jumpWrapEl = document.getElementById('mqTombJumpWrap');
    const jumpInputEl = document.getElementById('mqTombJumpInput');
    const jumpBtnEl = document.getElementById('mqTombJumpBtn');

    const fileInputEl = document.getElementById('mqSharedTombPhotoInput');
    const photoModalEl = document.getElementById('mqTombPhotoModal');
    const photoModalTitleEl = document.getElementById('mqTombPhotoModalTitle');
    const photoModalSubEl = document.getElementById('mqTombPhotoModalSubtitle');
    const photoModalImgEl = document.getElementById('mqTombPhotoModalImg');
    const photoModalChangeBtn = document.getElementById('mqTombPhotoModalChangeBtn');
    const photoModalDeleteBtn = document.getElementById('mqTombPhotoModalDeleteBtn');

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
        setTxt('mqTCountAll', counts.all);
        setTxt('mqTCountActive', counts.active);
        setTxt('mqTCountInactive', counts.inactive);
        setTxt('mqTCountGps', counts.has_gps);
        setTxt('mqTCountMissing', counts.missing_data);
    }

    function renderSkeletonRows(count) {
        let html = '';
        for (let i = 0; i < count; i++) {
            html +=
                '<tr>' +
                    '<td class="mq-tcb-cell"><div class="mq-tskel mx-auto" style="width:18px;height:18px;"></div></td>' +
                    '<td><div class="mq-tskel" style="width:34px;"></div></td>' +
                    '<td><div class="mq-tskel mx-auto" style="width:52px;height:52px;border-radius:12px;"></div></td>' +
                    '<td><div class="mq-tskel mx-auto" style="width:52px;height:52px;border-radius:12px;"></div></td>' +
                    '<td><div class="mq-tskel mb-1" style="width:76%;"></div><div class="mq-tskel" style="width:45%;height:10px;"></div></td>' +
                    '<td><div class="mq-tskel mb-1" style="width:110px;"></div><div class="mq-tskel" style="width:80px;height:10px;"></div></td>' +
                    '<td><div class="mq-tskel" style="width:125px;height:27px;border-radius:8px;"></div></td>' +
                    '<td><div class="mq-tskel" style="width:105px;height:27px;border-radius:8px;"></div></td>' +
                    '<td><div class="mq-tskel mx-auto" style="width:138px;height:32px;border-radius:10px;"></div></td>' +
                '</tr>';
        }
        return html;
    }

    // ================= Cell Builders =================

    function buildTombPhotoWidgetHtml(t, photoType, flashSaved) {
        const isHeadstone = (photoType === 'headstone');
        const hasPhoto = isHeadstone ? t.has_headstone : t.has_portrait;
        const photoUrl = isHeadstone ? t.headstone_url : t.portrait_url;
        const shortLabel = isHeadstone ? 'شاهد' : 'شخصية';
        const fullLabel = isHeadstone ? 'صورة الشاهد' : 'الصورة الشخصية';
        const emptyIcon = isHeadstone ? 'bx-Detail' : 'bx-user-pin';
        const flashCls = flashSaved ? ' mq-saved-flash' : '';

        if (hasPhoto && photoUrl) {
            return (
                '<div class="mq-tphoto-widget has-photo' + flashCls + '" data-drop-tomb-photo="' + t.id + '" data-photo-kind="' + photoType + '">' +
                    '<img src="' + esc(photoUrl) + '" alt="' + esc(fullLabel) + '" class="mq-tphoto-thumb" loading="lazy" ' +
                         'data-open-tomb-photo="' + t.id + '" data-photo-kind="' + photoType + '" ' +
                         'title="معاينة أو تعديل ' + fullLabel + '">' +
                    '<button type="button" class="mq-tphoto-cam" data-pick-tomb-photo="' + t.id + '" data-photo-kind="' + photoType + '" ' +
                            'title="تغيير ' + fullLabel + ' مباشرة">' +
                        '<i class="bx bx-camera"></i>' +
                    '</button>' +
                    '<span class="mq-tphoto-spinner"><i class="bx bx-loader-alt bx-spin"></i></span>' +
                '</div>'
            );
        }

        return (
            '<div class="mq-tphoto-widget no-photo' + flashCls + '" ' +
                 'data-pick-tomb-photo="' + t.id + '" data-drop-tomb-photo="' + t.id + '" data-photo-kind="' + photoType + '" ' +
                 'title="اضغط لرفع ' + fullLabel + ' (أو اسحب الصورة هنا)">' +
                '<i class="bx ' + (isHeadstone ? 'bx-image-add' : 'bx-user-plus') + '"></i>' +
                '<span>' + shortLabel + '</span>' +
                '<span class="mq-tphoto-spinner"><i class="bx bx-loader-alt bx-spin"></i></span>' +
            '</div>'
        );
    }

    function buildNameAndAgeCellHtml(t, isEditing, flashSaved) {
        if (isEditing) {
            return (
                '<div class="d-flex flex-column gap-1">' +
                    '<input type="text" class="form-control form-control-sm fw-bold" id="mqTombNameInp_' + t.id + '" ' +
                           'data-inline-key="' + t.id + '" data-inline-kind="name" ' +
                           'value="' + esc(t.name) + '" placeholder="اسم المرحوم...">' +
                    '<div class="d-flex align-items-center gap-1">' +
                        '<input type="number" min="0" max="160" class="form-control form-control-sm" id="mqTombAgeInp_' + t.id + '" ' +
                               'data-inline-key="' + t.id + '" data-inline-kind="name" ' +
                               'value="' + esc(t.age) + '" placeholder="العمر" style="width:92px;">' +
                        '<button type="button" class="mq-mini-btn bg-success text-white" data-save-inline="name" data-id="' + t.id + '" title="حفظ">' +
                            '<i class="bx bx-check"></i>' +
                        '</button>' +
                        '<button type="button" class="mq-mini-btn bg-light text-secondary border" data-cancel-inline="name" data-id="' + t.id + '" title="إلغاء">' +
                            '<i class="bx bx-x"></i>' +
                        '</button>' +
                    '</div>' +
                '</div>'
            );
        }

        const isActive = (t.status === 'active');
        const visBadge = isActive
            ? '<span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:10px;">معروض</span>'
            : '<span class="badge bg-warning-subtle text-dark border border-warning-subtle" style="font-size:10px;">مخفي</span>';

        const ageBadge = t.age
            ? '<span class="badge bg-light text-dark border" style="font-size:10.5px;">العمر: ' + esc(t.age) + '</span>'
            : '<span class="badge bg-light text-muted border" style="font-size:10px;">العمر غير محدد</span>';

        return (
            '<div class="' + (flashSaved ? 'mq-saved-flash rounded p-1' : '') + '">' +
                '<div class="d-flex align-items-center gap-1">' +
                    '<span class="fw-bold text-dark">' + esc(t.name || '—') + '</span>' +
                    '<button type="button" class="mq-name-edit-trigger" data-start-inline="name" data-id="' + t.id + '" title="تعديل الاسم والعمر مباشرة">' +
                        '<i class="bx bx-edit-alt"></i>' +
                    '</button>' +
                '</div>' +
                '<div class="mt-1 d-flex flex-wrap align-items-center gap-1">' +
                    visBadge +
                    ageBadge +
                '</div>' +
            '</div>'
        );
    }

    function buildDatesCellHtml(t, isEditing, flashSaved) {
        if (isEditing) {
            return (
                '<div class="d-flex flex-column gap-1" style="min-width:162px;">' +
                    '<div class="d-flex align-items-center gap-1">' +
                        '<small class="text-muted fw-bold" style="width:38px;">وفاة:</small>' +
                        '<input type="date" class="form-control form-control-sm" id="mqTombDeathInp_' + t.id + '" ' +
                               'data-inline-key="' + t.id + '" data-inline-kind="dates" value="' + esc(t.death_date) + '">' +
                    '</div>' +
                    '<div class="d-flex align-items-center gap-1">' +
                        '<small class="text-muted fw-bold" style="width:38px;">ميلاد:</small>' +
                        '<input type="date" class="form-control form-control-sm" id="mqTombBirthInp_' + t.id + '" ' +
                               'data-inline-key="' + t.id + '" data-inline-kind="dates" value="' + esc(t.birth_date) + '">' +
                    '</div>' +
                    '<div class="d-flex justify-content-end gap-1 mt-1">' +
                        '<button type="button" class="mq-mini-btn bg-success text-white" data-save-inline="dates" data-id="' + t.id + '" title="حفظ التواريخ">' +
                            '<i class="bx bx-check"></i>' +
                        '</button>' +
                        '<button type="button" class="mq-mini-btn bg-light text-secondary border" data-cancel-inline="dates" data-id="' + t.id + '" title="إلغاء">' +
                            '<i class="bx bx-x"></i>' +
                        '</button>' +
                    '</div>' +
                '</div>'
            );
        }

        const deathLine = t.death_date
            ? '<span class="fw-bold text-dark" dir="ltr">' + esc(t.death_date) + '</span>'
            : '<span class="text-muted small">لم يحدد تاريخ الوفاة</span>';

        return (
            '<div class="' + (flashSaved ? 'mq-saved-flash rounded p-1' : '') + '">' +
                '<div class="mq-inline-chip" data-start-inline="dates" data-id="' + t.id + '" title="اضغط لتعديل تاريخ الوفاة أو الميلاد مباشرة">' +
                    deathLine +
                    '<i class="bx bx-edit-alt mq-edit-pen"></i>' +
                '</div>' +
                (t.death_human ? '<div class="small text-secondary mt-1" style="font-size:11.5px;">' + esc(t.death_human) + '</div>' : '') +
                (t.birth_date ? '<div class="small text-muted" style="font-size:11px;">الميلاد: <span dir="ltr">' + esc(t.birth_date) + '</span></div>' : '') +
            '</div>'
        );
    }

    function buildPlaceCellHtml(t, isEditing, flashSaved) {
        if (isEditing) {
            return (
                '<div class="d-flex align-items-center gap-1">' +
                    '<input type="text" list="mqBurialPlacesList" class="form-control form-control-sm fw-bold" ' +
                           'id="mqTombPlaceInp_' + t.id + '" data-inline-key="' + t.id + '" data-inline-kind="place" ' +
                           'value="' + esc(t.place) + '" placeholder="مكان الدفن..." style="min-width:130px;">' +
                    '<button type="button" class="mq-mini-btn bg-success text-white" data-save-inline="place" data-id="' + t.id + '" title="حفظ المكان">' +
                        '<i class="bx bx-check"></i>' +
                    '</button>' +
                    '<button type="button" class="mq-mini-btn bg-light text-secondary border" data-cancel-inline="place" data-id="' + t.id + '" title="إلغاء">' +
                        '<i class="bx bx-x"></i>' +
                    '</button>' +
                '</div>'
            );
        }

        const placeLabel = t.place ? esc(t.place) : '<span class="text-muted">تحديد المكان...</span>';
        return (
            '<div class="mq-inline-chip' + (flashSaved ? ' mq-saved-flash' : '') + '" data-start-inline="place" data-id="' + t.id + '" title="اضغط لتعديل مكان الدفن مباشرة">' +
                '<span class="fw-bold text-dark" style="font-size:12.5px;">' + placeLabel + '</span>' +
                '<i class="bx bx-edit-alt mq-edit-pen"></i>' +
            '</div>'
        );
    }

    function buildLocationNumsCellHtml(t, isEditing, flashSaved) {
        if (isEditing) {
            return (
                '<div class="d-flex flex-column gap-1" style="min-width:142px;">' +
                    '<div class="d-flex align-items-center gap-1">' +
                        '<input type="text" class="form-control form-control-sm text-center fw-bold" id="mqTombBlockInp_' + t.id + '" ' +
                               'data-inline-key="' + t.id + '" data-inline-kind="location" ' +
                               'value="' + esc(t.block_number) + '" placeholder="القطعة" title="رقم القطعة" style="width:52px;">' +
                        '<input type="text" class="form-control form-control-sm text-center" id="mqTombLineInp_' + t.id + '" ' +
                               'data-inline-key="' + t.id + '" data-inline-kind="location" ' +
                               'value="' + esc(t.vertical) + '" placeholder="لاين" title="رقم اللاين" style="width:46px;">' +
                        '<input type="text" class="form-control form-control-sm text-center" id="mqTombNumInp_' + t.id + '" ' +
                               'data-inline-key="' + t.id + '" data-inline-kind="location" ' +
                               'value="' + esc(t.tomb_number) + '" placeholder="مرقد" title="رقم المرقد" style="width:50px;">' +
                    '</div>' +
                    '<div class="d-flex justify-content-end gap-1">' +
                        '<button type="button" class="mq-mini-btn bg-success text-white" data-save-inline="location" data-id="' + t.id + '" title="حفظ الموقع">' +
                            '<i class="bx bx-check"></i>' +
                        '</button>' +
                        '<button type="button" class="mq-mini-btn bg-light text-secondary border" data-cancel-inline="location" data-id="' + t.id + '" title="إلغاء">' +
                            '<i class="bx bx-x"></i>' +
                        '</button>' +
                    '</div>' +
                '</div>'
            );
        }

        const blockLabel = t.block_number ? ('قطعة ' + esc(t.block_number)) : 'تحديد القطعة...';
        const subParts = [];
        if (t.vertical) subParts.push('لاين ' + esc(t.vertical));
        if (t.tomb_number) subParts.push('مرقد ' + esc(t.tomb_number));

        const gpsPill = t.has_gps
            ? '<span class="badge bg-info-subtle text-primary border border-info-subtle" style="font-size:9.5px;">GPS ✓</span>'
            : '<span class="badge bg-light text-muted border" style="font-size:9.5px;">بدون GPS</span>';

        return (
            '<div class="' + (flashSaved ? 'mq-saved-flash rounded p-1' : '') + '">' +
                '<div class="mq-inline-chip" data-start-inline="location" data-id="' + t.id + '" title="اضغط لتعديل رقم القطعة واللاين ورقم المرقد مباشرة">' +
                    '<span class="fw-bold" style="color:#0f292e;font-size:12.5px;">' + blockLabel + '</span>' +
                    '<i class="bx bx-edit-alt mq-edit-pen"></i>' +
                '</div>' +
                '<div class="mt-1 d-flex flex-wrap align-items-center gap-1">' +
                    (subParts.length ? '<small class="text-muted fw-bold" style="font-size:11px;">' + subParts.join(' • ') + '</small>' : '') +
                    gpsPill +
                '</div>' +
            '</div>'
        );
    }

    function buildTombRowHtml(t) {
        const isChecked = selectAllFilteredActive || selectedIds.has(t.id);
        const isActive = (t.status === 'active');
        const editKind = (activeInlineEdit && activeInlineEdit.id === t.id) ? activeInlineEdit.type : null;

        const mapBtnHtml = t.has_gps && t.maps_url
            ? '<a href="' + esc(t.maps_url) + '" target="_blank" rel="noopener" class="mq-tact-btn mq-tact-map" data-ttip="فتح الموقع على الخريطة">' +
                  '<i class="bx bx-map"></i>' +
              '</a>'
            : '<span class="mq-tact-btn mq-tact-map is-disabled" data-ttip="لم تُحدّد إحداثيات GPS بعد">' +
                  '<i class="bx bx-map-alt"></i>' +
              '</span>';

        return (
            '<tr id="mqTombRow_' + t.id + '" data-tomb-id="' + t.id + '" class="' + (isChecked ? 'is-selected ' : '') + (!isActive ? 'is-hidden-tomb' : '') + '">' +
                '<td class="mq-tcb-cell" data-tcb-cell="' + t.id + '">' +
                    '<input type="checkbox" class="form-check-input mq-tomb-row-cb" data-id="' + t.id + '" ' + (isChecked ? 'checked' : '') + '>' +
                '</td>' +
                '<td class="text-muted fw-bold">#' + t.id + '</td>' +
                '<td class="text-center" id="mqTombHeadstoneTd_' + t.id + '">' +
                    buildTombPhotoWidgetHtml(t, 'headstone', false) +
                '</td>' +
                '<td class="text-center" id="mqTombPortraitTd_' + t.id + '">' +
                    buildTombPhotoWidgetHtml(t, 'portrait', false) +
                '</td>' +
                '<td id="mqTombNameTd_' + t.id + '">' +
                    buildNameAndAgeCellHtml(t, editKind === 'name', false) +
                '</td>' +
                '<td id="mqTombDatesTd_' + t.id + '">' +
                    buildDatesCellHtml(t, editKind === 'dates', false) +
                '</td>' +
                '<td id="mqTombPlaceTd_' + t.id + '">' +
                    buildPlaceCellHtml(t, editKind === 'place', false) +
                '</td>' +
                '<td id="mqTombLocTd_' + t.id + '">' +
                    buildLocationNumsCellHtml(t, editKind === 'location', false) +
                '</td>' +
                '<td class="mq-tact-td">' +
                    '<div class="mq-tact-dock">' +
                        '<button type="button" ' +
                                'class="mq-tact-btn ' + (isActive ? 'mq-tact-vis-on' : 'mq-tact-vis-off') + '" ' +
                                'data-toggle-tomb-status="' + t.id + '" ' +
                                'data-ttip="' + (isActive ? 'معروض (اضغط للإخفاء)' : 'مخفي (اضغط للإظهار)') + '">' +
                            '<i class="bx ' + (isActive ? 'bx-show' : 'bx-hide') + '"></i>' +
                        '</button>' +
                        mapBtnHtml +
                        '<a href="' + esc(t.edit_url) + '" class="mq-tact-btn mq-tact-edit" data-ttip="تعديل كامل وخريطة المرقد">' +
                            '<i class="bx bx-edit-alt"></i>' +
                        '</a>' +
                        '<button type="button" class="mq-tact-btn mq-tact-del" data-delete-tomb="' + t.id + '" data-ttip="حذف نهائي">' +
                            '<i class="bx bx-trash"></i>' +
                        '</button>' +
                    '</div>' +
                '</td>' +
            '</tr>'
        );
    }

    function refreshSingleTombRowDOM(t, flashTarget) {
        loadedTombsById.set(t.id, t);
        const existingTr = document.getElementById('mqTombRow_' + t.id);
        if (!existingTr) return;

        existingTr.outerHTML = buildTombRowHtml(t);

        if (flashTarget === 'headstone') {
            const td = document.getElementById('mqTombHeadstoneTd_' + t.id);
            if (td) td.innerHTML = buildTombPhotoWidgetHtml(t, 'headstone', true);
        } else if (flashTarget === 'portrait') {
            const td = document.getElementById('mqTombPortraitTd_' + t.id);
            if (td) td.innerHTML = buildTombPhotoWidgetHtml(t, 'portrait', true);
        } else if (flashTarget === 'name') {
            const td = document.getElementById('mqTombNameTd_' + t.id);
            if (td) td.innerHTML = buildNameAndAgeCellHtml(t, false, true);
        } else if (flashTarget === 'dates') {
            const td = document.getElementById('mqTombDatesTd_' + t.id);
            if (td) td.innerHTML = buildDatesCellHtml(t, false, true);
        } else if (flashTarget === 'place') {
            const td = document.getElementById('mqTombPlaceTd_' + t.id);
            if (td) td.innerHTML = buildPlaceCellHtml(t, false, true);
        } else if (flashTarget === 'location') {
            const td = document.getElementById('mqTombLocTd_' + t.id);
            if (td) td.innerHTML = buildLocationNumsCellHtml(t, false, true);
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
            summaryEl.textContent = 'لا توجد مراقد مطابقة للبحث أو التصفية الحالية';
        } else if (highestLoadedPage > currentPage) {
            summaryEl.textContent = 'معروض حالياً ' + shownCount + ' مرقد (صفحات ' + currentPage + '–' + highestLoadedPage + ') من إجمالي ' + totalMatching;
        } else {
            summaryEl.textContent = 'عرض ' + pg.from + '–' + pg.to + ' من إجمالي ' + totalMatching + ' مرقد (صفحة ' + pg.current_page + ' من ' + lastPage + ')';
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

        html += '<button type="button" class="mq-tpage-btn" data-goto-page="1" ' + (activePg <= 1 ? 'disabled' : '') + ' title="الصفحة الأولى">«</button>';
        html += '<button type="button" class="mq-tpage-btn" data-goto-page="' + Math.max(1, activePg - 1) + '" ' + (activePg <= 1 ? 'disabled' : '') + ' title="السابق">‹</button>';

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
            html += '<button type="button" class="mq-tpage-btn ' + (p === activePg ? 'active' : '') + '" data-goto-page="' + p + '">' + p + '</button>';
            prev = p;
        });

        html += '<button type="button" class="mq-tpage-btn" data-goto-page="' + Math.min(lastPage, activePg + 1) + '" ' + (activePg >= lastPage ? 'disabled' : '') + ' title="التالي">›</button>';
        html += '<button type="button" class="mq-tpage-btn" data-goto-page="' + lastPage + '" ' + (activePg >= lastPage ? 'disabled' : '') + ' title="الصفحة الأخيرة">»</button>';

        pillsEl.innerHTML = html;
    }

    // ================= Server AJAX Fetch =================

    function fetchTombsPage(targetPage, appendMode) {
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
            loadedTombsById.clear();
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

            updateKpiCountsUI(data.counts);

            const items = Array.isArray(data.items) ? data.items : [];
            if (appendMode) {
                highestLoadedPage = Number(data.pagination.current_page || targetPage);
                let appendHtml = '';
                items.forEach(function (t) {
                    if (!loadedTombsById.has(t.id)) {
                        loadedTombsById.set(t.id, t);
                        loadedOrderedIds.push(t.id);
                        appendHtml += buildTombRowHtml(t);
                    }
                });
                tbodyEl.insertAdjacentHTML('beforeend', appendHtml);
            } else {
                currentPage = Number(data.pagination.current_page || targetPage);
                highestLoadedPage = currentPage;
                if (items.length === 0) {
                    tbodyEl.innerHTML =
                        '<tr><td colspan="9" class="text-center py-5">' +
                            '<i class="bx bx-search-alt fs-1 text-secondary d-block mb-2"></i>' +
                            '<div class="fw-bold text-dark">لا توجد مراقد مطابقة</div>' +
                            '<small class="text-muted">جرّب تعديل كلمة البحث أو اختيار قسم آخر من البطاقات العلوية</small>' +
                        '</td></tr>';
                } else {
                    let rowsHtml = '';
                    items.forEach(function (t) {
                        loadedTombsById.set(t.id, t);
                        loadedOrderedIds.push(t.id);
                        rowsHtml += buildTombRowHtml(t);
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
                tbodyEl.innerHTML = '<tr><td colspan="9" class="text-center text-danger py-4 fw-bold">تعذّر تحميل قائمة المراقد، يرجى المحاولة مجدداً.</td></tr>';
            }
        });
    }

    // ================= Inline Field Updates =================

    function sendTombQuickUpdate(tombId, payload, onSuccess, onError) {
        fetch(TOMBS_BASE_URL + '/' + tombId + '/quick-update', {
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
        const t = loadedTombsById.get(prev.id);
        if (!t) return;

        if (prev.type === 'name') {
            const td = document.getElementById('mqTombNameTd_' + prev.id);
            if (td) td.innerHTML = buildNameAndAgeCellHtml(t, false, false);
        } else if (prev.type === 'dates') {
            const td = document.getElementById('mqTombDatesTd_' + prev.id);
            if (td) td.innerHTML = buildDatesCellHtml(t, false, false);
        } else if (prev.type === 'place') {
            const td = document.getElementById('mqTombPlaceTd_' + prev.id);
            if (td) td.innerHTML = buildPlaceCellHtml(t, false, false);
        } else if (prev.type === 'location') {
            const td = document.getElementById('mqTombLocTd_' + prev.id);
            if (td) td.innerHTML = buildLocationNumsCellHtml(t, false, false);
        }
    }

    function openInlineEditor(tombId, kind) {
        closeActiveInlineEditor();
        const t = loadedTombsById.get(tombId);
        if (!t) return;

        activeInlineEdit = { id: tombId, type: kind };

        if (kind === 'name') {
            const td = document.getElementById('mqTombNameTd_' + tombId);
            if (td) {
                td.innerHTML = buildNameAndAgeCellHtml(t, true, false);
                const inp = document.getElementById('mqTombNameInp_' + tombId);
                if (inp) { inp.focus(); inp.select(); }
            }
        } else if (kind === 'dates') {
            const td = document.getElementById('mqTombDatesTd_' + tombId);
            if (td) {
                td.innerHTML = buildDatesCellHtml(t, true, false);
                const inp = document.getElementById('mqTombDeathInp_' + tombId);
                if (inp) inp.focus();
            }
        } else if (kind === 'place') {
            const td = document.getElementById('mqTombPlaceTd_' + tombId);
            if (td) {
                td.innerHTML = buildPlaceCellHtml(t, true, false);
                const inp = document.getElementById('mqTombPlaceInp_' + tombId);
                if (inp) { inp.focus(); inp.select(); }
            }
        } else if (kind === 'location') {
            const td = document.getElementById('mqTombLocTd_' + tombId);
            if (td) {
                td.innerHTML = buildLocationNumsCellHtml(t, true, false);
                const inp = document.getElementById('mqTombBlockInp_' + tombId);
                if (inp) { inp.focus(); inp.select(); }
            }
        }
    }

    function saveInlineEditor(tombId, kind) {
        const t = loadedTombsById.get(tombId);
        if (!t) return;

        if (kind === 'name') {
            const nameInp = document.getElementById('mqTombNameInp_' + tombId);
            const ageInp = document.getElementById('mqTombAgeInp_' + tombId);
            if (!nameInp) return;
            const newName = nameInp.value.trim();
            const newAge = ageInp ? ageInp.value.trim() : '';
            if (!newName) {
                toast('warning', 'يرجى إدخال اسم المرحوم.');
                nameInp.focus();
                return;
            }
            nameInp.disabled = true;
            if (ageInp) ageInp.disabled = true;
            sendTombQuickUpdate(
                tombId,
                { field: 'name', Name: newName, BirtDate: newAge },
                function (updated) {
                    activeInlineEdit = null;
                    refreshSingleTombRowDOM(updated, 'name');
                },
                function () {
                    nameInp.disabled = false;
                    if (ageInp) ageInp.disabled = false;
                    nameInp.focus();
                }
            );
            return;
        }

        if (kind === 'dates') {
            const deathInp = document.getElementById('mqTombDeathInp_' + tombId);
            const birthInp = document.getElementById('mqTombBirthInp_' + tombId);
            if (!deathInp) return;
            const newDeath = deathInp.value.trim();
            const newBirth = birthInp ? birthInp.value.trim() : '';

            deathInp.disabled = true;
            if (birthInp) birthInp.disabled = true;

            const finishBirthIfNeeded = function (afterDeathItem) {
                if (newBirth !== (t.birth_date || '')) {
                    sendTombQuickUpdate(
                        tombId,
                        { field: 'birth_date', birthDateFull: newBirth },
                        function (finalItem) {
                            activeInlineEdit = null;
                            refreshSingleTombRowDOM(finalItem, 'dates');
                        },
                        function () {
                            activeInlineEdit = null;
                            refreshSingleTombRowDOM(afterDeathItem, 'dates');
                        }
                    );
                } else {
                    activeInlineEdit = null;
                    refreshSingleTombRowDOM(afterDeathItem, 'dates');
                }
            };

            if (newDeath !== (t.death_date || '')) {
                sendTombQuickUpdate(
                    tombId,
                    { field: 'death_date', DeathDate: newDeath },
                    function (updated) {
                        finishBirthIfNeeded(updated);
                    },
                    function () {
                        deathInp.disabled = false;
                        if (birthInp) birthInp.disabled = false;
                    }
                );
            } else if (newBirth !== (t.birth_date || '')) {
                sendTombQuickUpdate(
                    tombId,
                    { field: 'birth_date', birthDateFull: newBirth },
                    function (updated) {
                        activeInlineEdit = null;
                        refreshSingleTombRowDOM(updated, 'dates');
                    },
                    function () {
                        deathInp.disabled = false;
                        if (birthInp) birthInp.disabled = false;
                    }
                );
            } else {
                closeActiveInlineEditor();
            }
            return;
        }

        if (kind === 'place') {
            const placeInp = document.getElementById('mqTombPlaceInp_' + tombId);
            if (!placeInp) return;
            const newPlace = placeInp.value.trim();
            if (newPlace === (t.place || '')) {
                closeActiveInlineEditor();
                return;
            }
            placeInp.disabled = true;
            sendTombQuickUpdate(
                tombId,
                { field: 'place', TombPlace: newPlace },
                function (updated) {
                    activeInlineEdit = null;
                    refreshSingleTombRowDOM(updated, 'place');
                },
                function () {
                    placeInp.disabled = false;
                    placeInp.focus();
                }
            );
            return;
        }

        if (kind === 'location') {
            const blockInp = document.getElementById('mqTombBlockInp_' + tombId);
            const lineInp = document.getElementById('mqTombLineInp_' + tombId);
            const numInp = document.getElementById('mqTombNumInp_' + tombId);
            if (!blockInp) return;

            const newBlock = blockInp.value.trim();
            const newLine = lineInp ? lineInp.value.trim() : '';
            const newNum = numInp ? numInp.value.trim() : '';

            blockInp.disabled = true;
            if (lineInp) lineInp.disabled = true;
            if (numInp) numInp.disabled = true;

            sendTombQuickUpdate(
                tombId,
                { field: 'location_nums', BlockNumber: newBlock, Vertical: newLine, TombNumber: newNum },
                function (updated) {
                    activeInlineEdit = null;
                    refreshSingleTombRowDOM(updated, 'location');
                },
                function () {
                    blockInp.disabled = false;
                    if (lineInp) lineInp.disabled = false;
                    if (numInp) numInp.disabled = false;
                }
            );
        }
    }

    // ================= Dual Inline Photo Upload / Preview / Delete =================

    function uploadTombPhoto(tombId, photoKind, file) {
        if (!file || !tombId || !photoKind) return;
        if (!file.type || file.type.indexOf('image/') !== 0) {
            toast('warning', 'يرجى اختيار ملف صورة صالح (JPG, PNG, WEBP).');
            return;
        }
        if (file.size > 6 * 1024 * 1024) {
            toast('warning', 'حجم الصورة يجب ألا يتجاوز 6 ميجابايت.');
            return;
        }

        const tdId = (photoKind === 'headstone') ? ('mqTombHeadstoneTd_' + tombId) : ('mqTombPortraitTd_' + tombId);
        const photoTd = document.getElementById(tdId);
        const widget = photoTd ? photoTd.querySelector('.mq-tphoto-widget') : null;
        if (widget) widget.classList.add('is-uploading');
        if (photoModalChangeBtn) photoModalChangeBtn.disabled = true;

        const fd = new FormData();
        fd.append('type', photoKind);
        fd.append('photo', file);

        fetch(TOMBS_BASE_URL + '/' + tombId + '/quick-photo', {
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
                refreshSingleTombRowDOM(data.item, photoKind);
                if (
                    photoModalImgEl &&
                    activePhotoTarget &&
                    Number(activePhotoTarget.id) === Number(tombId) &&
                    activePhotoTarget.type === photoKind
                ) {
                    photoModalImgEl.src = (photoKind === 'headstone') ? data.item.headstone_url : data.item.portrait_url;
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

    function executeTombsDelete(payload) {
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
                toast('success', data.message || 'تم حذف المراقد المحددة');
                fetchTombsPage(1, false);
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
        // 1. Pick Photo File (Headstone or Portrait)
        const pickBtn = e.target.closest('[data-pick-tomb-photo]');
        if (pickBtn) {
            e.preventDefault();
            e.stopPropagation();
            activePhotoTarget = {
                id: Number(pickBtn.getAttribute('data-pick-tomb-photo')),
                type: pickBtn.getAttribute('data-photo-kind') || 'portrait'
            };
            fileInputEl.value = '';
            fileInputEl.click();
            return;
        }

        // 2. Open Photo Preview Modal
        const openModalTrigger = e.target.closest('[data-open-tomb-photo]');
        if (openModalTrigger) {
            e.preventDefault();
            const tid = Number(openModalTrigger.getAttribute('data-open-tomb-photo'));
            const kind = openModalTrigger.getAttribute('data-photo-kind') || 'portrait';
            const t = loadedTombsById.get(tid);
            if (!t) return;
            const imgUrl = (kind === 'headstone') ? t.headstone_url : t.portrait_url;
            if (!imgUrl) return;

            activePhotoTarget = { id: tid, type: kind };
            if (photoModalTitleEl) photoModalTitleEl.textContent = t.name || 'معاينة الصورة';
            if (photoModalSubEl) {
                photoModalSubEl.textContent = (kind === 'headstone')
                    ? 'صورة الشاهد — تعديل أو حذف مباشر في نفس الصفحة'
                    : 'الصورة الشخصية — تعديل أو حذف مباشر في نفس الصفحة';
            }
            if (photoModalImgEl) photoModalImgEl.src = imgUrl;
            const m = getPhotoModal();
            if (m) m.show();
            return;
        }

        // 3. Start Inline Edit
        const startInlineBtn = e.target.closest('[data-start-inline]');
        if (startInlineBtn) {
            e.preventDefault();
            openInlineEditor(
                Number(startInlineBtn.getAttribute('data-id')),
                startInlineBtn.getAttribute('data-start-inline')
            );
            return;
        }

        // 4. Save Inline Edit
        const saveInlineBtn = e.target.closest('[data-save-inline]');
        if (saveInlineBtn) {
            e.preventDefault();
            saveInlineEditor(
                Number(saveInlineBtn.getAttribute('data-id')),
                saveInlineBtn.getAttribute('data-save-inline')
            );
            return;
        }

        // 5. Cancel Inline Edit
        const cancelInlineBtn = e.target.closest('[data-cancel-inline]');
        if (cancelInlineBtn) {
            e.preventDefault();
            closeActiveInlineEditor();
            return;
        }

        // 6. Toggle Active / Inactive Visibility Status
        const toggleStatusBtn = e.target.closest('[data-toggle-tomb-status]');
        if (toggleStatusBtn && !toggleStatusBtn.disabled) {
            e.preventDefault();
            const tid = Number(toggleStatusBtn.getAttribute('data-toggle-tomb-status'));
            const t = loadedTombsById.get(tid);
            if (!t) return;
            const nextStatus = (t.status === 'active') ? 'inactive' : 'active';
            toggleStatusBtn.disabled = true;

            sendTombQuickUpdate(
                tid,
                { field: 'status', status: nextStatus },
                function (updated) {
                    refreshSingleTombRowDOM(updated, 'status');
                },
                function () {
                    toggleStatusBtn.disabled = false;
                }
            );
            return;
        }

        // 7. Single Tomb Delete
        const delTombBtn = e.target.closest('[data-delete-tomb]');
        if (delTombBtn && !delTombBtn.disabled) {
            e.preventDefault();
            const tid = Number(delTombBtn.getAttribute('data-delete-tomb'));
            const t = loadedTombsById.get(tid);
            const lbl = t && t.name ? ('«' + esc(t.name) + '»') : ('#' + tid);
            confirmDangerAction(
                'تأكيد حذف المرقد نهائياً',
                '<div style="color:#b91c1c;font-weight:700;">تنبيه: سيتم حذف مرقد ' + lbl + ' نهائياً مع صوره المرفقة ولا يمكن استرجاعه!</div>',
                'نعم، احذف المرقد نهائياً',
                function () {
                    executeTombsDelete({ mode: 'selected', ids: [tid] });
                }
            );
            return;
        }

        // 8. Row Checkbox Cell Click
        const cbCell = e.target.closest('[data-tcb-cell]');
        if (cbCell && !e.target.classList.contains('mq-tomb-row-cb')) {
            const cb = cbCell.querySelector('.mq-tomb-row-cb');
            if (cb) {
                cb.checked = !cb.checked;
                handleTombCheckboxToggle(cb, e.shiftKey);
            }
            return;
        }

        if (e.target.classList.contains('mq-tomb-row-cb')) {
            handleTombCheckboxToggle(e.target, e.shiftKey);
        }
    });

    // Keyboard Enter / Escape inside Inline Editors
    tbodyEl.addEventListener('keydown', function (e) {
        const inp = e.target.closest('[data-inline-key]');
        if (!inp) return;
        const tid = Number(inp.getAttribute('data-inline-key'));
        const kind = inp.getAttribute('data-inline-kind');
        if (e.key === 'Enter') {
            e.preventDefault();
            saveInlineEditor(tid, kind);
        } else if (e.key === 'Escape') {
            e.preventDefault();
            closeActiveInlineEditor();
        }
    });

    // Drag & Drop Photo Support on Both Headstone & Portrait Cells
    tbodyEl.addEventListener('dragover', function (e) {
        const zone = e.target.closest('[data-drop-tomb-photo]');
        if (!zone) return;
        e.preventDefault();
        zone.classList.add('is-dragover');
    });

    tbodyEl.addEventListener('dragleave', function (e) {
        const zone = e.target.closest('[data-drop-tomb-photo]');
        if (zone) zone.classList.remove('is-dragover');
    });

    tbodyEl.addEventListener('drop', function (e) {
        const zone = e.target.closest('[data-drop-tomb-photo]');
        if (!zone) return;
        e.preventDefault();
        zone.classList.remove('is-dragover');
        const file = (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) ? e.dataTransfer.files[0] : null;
        if (!file) return;
        const tid = Number(zone.getAttribute('data-drop-tomb-photo'));
        const kind = zone.getAttribute('data-photo-kind') || 'portrait';
        activePhotoTarget = { id: tid, type: kind };
        uploadTombPhoto(tid, kind, file);
    });

    fileInputEl.addEventListener('change', function () {
        const file = (fileInputEl.files && fileInputEl.files[0]) ? fileInputEl.files[0] : null;
        if (!file || !activePhotoTarget) return;
        uploadTombPhoto(activePhotoTarget.id, activePhotoTarget.type, file);
    });

    if (photoModalChangeBtn) {
        photoModalChangeBtn.addEventListener('click', function () {
            if (!activePhotoTarget) return;
            fileInputEl.value = '';
            fileInputEl.click();
        });
    }

    if (photoModalDeleteBtn) {
        photoModalDeleteBtn.addEventListener('click', function () {
            if (!activePhotoTarget) return;
            const targetId = activePhotoTarget.id;
            const targetKind = activePhotoTarget.type;
            const t = loadedTombsById.get(targetId);
            const tName = t && t.name ? ('«' + esc(t.name) + '»') : ('#' + targetId);
            const kindLabel = (targetKind === 'headstone') ? 'صورة الشاهد' : 'الصورة الشخصية';

            confirmDangerAction(
                'حذف ' + kindLabel,
                'هل تريد حذف ' + kindLabel + ' الخاصة بمرقد ' + tName + '؟',
                'نعم، احذف الصورة',
                function () {
                    photoModalDeleteBtn.disabled = true;
                    fetch(TOMBS_BASE_URL + '/' + targetId + '/delete-photo', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': CSRF_TOKEN,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({ type: targetKind }),
                        credentials: 'same-origin'
                    })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        photoModalDeleteBtn.disabled = false;
                        if (data && data.status && data.item) {
                            updateKpiCountsUI(data.counts);
                            refreshSingleTombRowDOM(data.item, targetKind);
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

        const tr = document.getElementById('mqTombRow_' + id);
        if (tr) {
            tr.classList.toggle('is-selected', checked);
            const cb = tr.querySelector('.mq-tomb-row-cb');
            if (cb) cb.checked = checked;
        }
    }

    function handleTombCheckboxToggle(cb, isShiftKey) {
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
                    'تأكيد الحذف الجماعي (' + count + ' مرقد)',
                    '<div style="color:#b91c1c;font-weight:700;">تنبيه هام: سيتم حذف جميع المراقد المطابقة للتصفية الحالية (' + count + ' مرقد) نهائياً مع صورها ولا يمكن التراجع!</div>',
                    'نعم، احذف (' + count + ') نهائياً',
                    function () {
                        executeTombsDelete({ mode: 'filtered', q: searchQuery, filter: currentFilter });
                    }
                );
            } else {
                const idsArr = Array.from(selectedIds);
                confirmDangerAction(
                    'تأكيد حذف المراقد المحددة (' + idsArr.length + ')',
                    '<div style="color:#b91c1c;font-weight:700;">سيتم حذف (' + idsArr.length + ') مرقد محدد نهائياً مع صور الشواهد والصور الشخصية المرفقة بها ولا يمكن استرجاعها.</div>',
                    'نعم، احذف المحدد (' + idsArr.length + ')',
                    function () {
                        executeTombsDelete({ mode: 'selected', ids: idsArr });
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
                fetchTombsPage(1, false);
            }, 280);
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
                fetchTombsPage(1, false);
            }
        });
    }

    document.querySelectorAll('[data-tfilter]').forEach(function (card) {
        card.addEventListener('click', function () {
            const nextFilter = card.getAttribute('data-tfilter') || 'all';
            if (nextFilter === currentFilter) return;
            currentFilter = nextFilter;
            document.querySelectorAll('[data-tfilter]').forEach(function (c) {
                c.classList.toggle('is-active', c.getAttribute('data-tfilter') === currentFilter);
            });
            try {
                const url = new URL(window.location.href);
                if (currentFilter === 'all') url.searchParams.delete('filter');
                else url.searchParams.set('filter', currentFilter);
                window.history.replaceState({}, '', url.toString());
            } catch (e) {}
            selectedIds.clear();
            selectAllFilteredActive = false;
            fetchTombsPage(1, false);
        });
    });

    if (sortSelectEl) {
        sortSelectEl.addEventListener('change', function () {
            currentSort = sortSelectEl.value || 'latest';
            fetchTombsPage(1, false);
        });
    }

    if (perPageSelectEl) {
        perPageSelectEl.addEventListener('change', function () {
            perPage = Number(perPageSelectEl.value) || 25;
            fetchTombsPage(1, false);
        });
    }

    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            fetchTombsPage(currentPage, false);
        });
    }

    if (pillsEl) {
        pillsEl.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-goto-page]');
            if (!btn || btn.disabled) return;
            const target = Number(btn.getAttribute('data-goto-page'));
            if (target >= 1 && target <= lastPage) {
                fetchTombsPage(target, false);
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
        fetchTombsPage(val, false);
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
                fetchTombsPage(highestLoadedPage + 1, true);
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
                    fetchTombsPage(highestLoadedPage + 1, true);
                }
            });
        }, { rootMargin: '180px' });

        observer.observe(sentinelEl);
    }

    // Initial load of Page 1
    fetchTombsPage(1, false);
});
</script>
@endsection
