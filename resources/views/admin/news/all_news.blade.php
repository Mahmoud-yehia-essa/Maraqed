@extends('admin.master_admin')
@section('admin')
@php
    $initialFilter = $statusFilter ?? 'all';
    $initialSort = $sortMode ?? 'latest';
    $nCounts = $newsCounts ?? ['all' => 0, 'complete' => 0, 'missing_photo' => 0, 'short_bio' => 0];
@endphp

<style>
    .mq-news-hero {
        background: linear-gradient(135deg, #0f292e 0%, #19474c 65%, #235d61 100%);
        border-radius: 18px;
        padding: 18px 22px;
        color: #ffffff;
        border-bottom: 3px solid #d4af37;
        box-shadow: 0 10px 26px rgba(15, 41, 46, 0.12);
        margin-bottom: 18px;
    }

    .mq-news-hero h4 {
        color: #ffffff !important;
        margin: 0;
        font-weight: 800;
        font-size: 19px;
    }

    .mq-news-kpis {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(185px, 1fr));
        gap: 11px;
        margin-bottom: 16px;
    }

    .mq-nkpi-card {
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

    .mq-nkpi-card:hover {
        transform: translateY(-1px);
        border-color: #9dc0c3;
    }

    .mq-nkpi-card.is-active {
        border: 1.8px solid #0f292e;
        background: linear-gradient(135deg, #f5fbfb 0%, #fffdf5 100%);
        box-shadow: 0 6px 16px rgba(15, 41, 46, 0.09);
    }

    .mq-nkpi-num {
        font-size: 21px;
        font-weight: 800;
        line-height: 1.15;
        color: #0f292e;
    }

    .mq-nkpi-icon {
        width: 39px;
        height: 39px;
        border-radius: 11px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }

    .mq-news-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2ecee;
        box-shadow: 0 6px 22px rgba(15, 41, 46, 0.05);
        overflow: hidden;
    }

    .mq-news-toolbar {
        padding: 14px 18px;
        background: #f9fbfb;
        border-bottom: 1px solid #e6eff0;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .mq-nsearch-box {
        position: relative;
        flex: 1 1 290px;
        max-width: 470px;
    }

    .mq-nsearch-box input {
        padding-right: 36px;
        padding-left: 34px;
        border-radius: 11px;
        border: 1.4px solid #cfdce0;
        height: 39px;
        font-size: 13.5px;
    }

    .mq-nsearch-box input:focus {
        border-color: #0f292e;
        box-shadow: 0 0 0 3px rgba(15, 41, 46, 0.1);
    }

    .mq-nsearch-icon {
        position: absolute;
        right: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #64748b;
        font-size: 18px;
        pointer-events: none;
    }

    .mq-nsearch-clear {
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

    .mq-nsearch-clear:hover {
        color: #dc2626;
    }

    .mq-nbulk-bar {
        padding: 10px 18px;
        background: linear-gradient(90deg, #fffbeb 0%, #fef3c7 100%);
        border-bottom: 1px solid #f5d076;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .mq-news-table {
        margin-bottom: 0;
    }

    .mq-news-table thead th {
        background: #f1f6f7;
        color: #0f292e;
        font-weight: 800;
        font-size: 12.5px;
        border-bottom: 2px solid #dce7e9;
        padding: 11px 10px;
        white-space: nowrap;
    }

    .mq-news-table tbody td {
        padding: 11px 10px;
        vertical-align: middle;
        border-bottom: 1px solid #eef3f4;
        font-size: 13.5px;
    }

    .mq-news-table tbody tr {
        transition: background-color 0.14s ease;
    }

    .mq-news-table tbody tr:hover {
        background-color: #f8fbfb;
    }

    .mq-news-table tbody tr.is-selected {
        background-color: #fffbeb !important;
    }

    .mq-ncb-cell {
        width: 42px;
        text-align: center;
        cursor: pointer;
    }

    .mq-ncb-cell .form-check-input {
        width: 18px;
        height: 18px;
        cursor: pointer;
        border-color: #94a3b8;
    }

    .mq-ncb-cell .form-check-input:checked {
        background-color: #0f292e;
        border-color: #0f292e;
    }

    /* Inline Personality Photo Widget */
    .mq-nphoto-widget {
        position: relative;
        width: 56px;
        height: 56px;
        margin: 0 auto;
        border-radius: 13px;
        transition: all 0.18s ease;
    }

    .mq-nphoto-widget.has-photo {
        border: 1.5px solid #c9d8da;
        background: #ffffff;
        box-shadow: 0 3px 8px rgba(15, 41, 46, 0.1);
    }

    .mq-nphoto-widget.has-photo:hover {
        border-color: #d4af37;
        transform: translateY(-1px);
    }

    .mq-nphoto-thumb {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 11.5px;
        cursor: pointer;
        display: block;
    }

    .mq-nphoto-cam {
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

    .mq-nphoto-cam:hover {
        background: #d4af37;
        color: #091a1e;
        transform: scale(1.1);
    }

    .mq-nphoto-widget.no-photo {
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

    .mq-nphoto-widget.no-photo:hover {
        border-color: #0f292e;
        border-style: solid;
        background: #eef6f6;
        color: #0f292e;
    }

    .mq-nphoto-widget.no-photo i {
        font-size: 18px;
        line-height: 1;
    }

    .mq-nphoto-widget.no-photo span {
        font-size: 9.5px;
        font-weight: 700;
    }

    .mq-nphoto-widget.is-dragover {
        border: 2px solid #d4af37 !important;
        background: #fef9e7 !important;
        transform: scale(1.06);
    }

    .mq-nphoto-spinner {
        position: absolute;
        inset: 0;
        border-radius: 11px;
        background: rgba(15, 41, 46, 0.68);
        color: #ffe58f;
        display: none;
        align-items: center;
        justify-content: center;
        font-size: 19px;
        z-index: 3;
    }

    .mq-nphoto-widget.is-uploading .mq-nphoto-spinner {
        display: flex;
    }

    /* Inline Chips & Biography Excerpt */
    .mq-nchip {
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

    .mq-nchip:hover {
        border-color: #0f292e;
        background: #eef6f6;
    }

    .mq-nchip .mq-npen {
        color: #94a3b8;
        font-size: 13.5px;
        flex-shrink: 0;
    }

    .mq-nchip:hover .mq-npen {
        color: #0f292e;
    }

    .mq-bio-excerpt {
        color: #334155;
        font-size: 13px;
        line-height: 1.65;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        white-space: normal;
        cursor: pointer;
    }

    .mq-bio-excerpt:hover {
        color: #0f292e;
    }

    .mq-nmini-btn {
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
        animation: mqNewsSavedPulse 1s ease;
    }

    @keyframes mqNewsSavedPulse {
        0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.65); }
        70% { box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
        100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }

    /* Fixed Equal-Size 1x4 Action Dock */
    .mq-nact-td {
        width: 158px;
        min-width: 158px;
        text-align: center;
        white-space: nowrap;
    }

    .mq-nact-dock {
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

    .mq-nact-btn {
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

    .mq-nact-bio {
        background: #fef9e7;
        color: #8a6508;
        border-color: #f3dc93;
    }
    .mq-nact-bio:hover {
        background: #d4af37;
        color: #091c20;
        border-color: #d4af37;
    }

    .mq-nact-view {
        background: #ecfdf5;
        color: #059669;
        border-color: #a7f3d0;
    }
    .mq-nact-view:hover {
        background: #059669;
        color: #ffffff;
        border-color: #059669;
    }

    .mq-nact-edit {
        background: #eff6ff;
        color: #0284c7;
        border-color: #bae6fd;
    }
    .mq-nact-edit:hover {
        background: #0284c7;
        color: #ffffff;
        border-color: #0284c7;
    }

    .mq-nact-del {
        background: #fff1f2;
        color: #e11d48;
        border-color: #fecdd3;
    }
    .mq-nact-del:hover:not(:disabled) {
        background: #e11d48;
        color: #ffffff;
        border-color: #e11d48;
    }

    .mq-nact-btn[data-ntip]::after {
        content: attr(data-ntip);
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

    .mq-nact-btn[data-ntip]:hover::after {
        opacity: 1;
        visibility: visible;
        transform: translateX(-50%) translateY(0);
    }

    /* Skeleton & Pagination */
    .mq-nskel {
        height: 14px;
        border-radius: 6px;
        background: linear-gradient(90deg, #edf2f4 25%, #f8fafb 50%, #edf2f4 75%);
        background-size: 200% 100%;
        animation: mqNShimmer 1.2s infinite;
    }

    @keyframes mqNShimmer {
        0% { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }

    .mq-nfooter-bar {
        padding: 13px 18px;
        background: #f9fbfb;
        border-top: 1px solid #e6eff0;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .mq-npage-pills {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 4px;
    }

    .mq-npage-btn {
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

    .mq-npage-btn:hover:not(:disabled) {
        border-color: #0f292e;
        background: #eef6f6;
        color: #0f292e;
    }

    .mq-npage-btn.active {
        background: #0f292e;
        border-color: #0f292e;
        color: #ffe58f;
    }

    .mq-npage-btn:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    #mqNewsPhotoModal .modal-title,
    #mqNewsBioModal .modal-title {
        color: #ffffff !important;
    }
</style>

{{-- 1. Hero Header --}}
<div class="mq-news-hero d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3">
        <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
              style="width:46px;height:46px;background:rgba(212,175,55,0.2);color:#ffe58f;border:1.5px solid rgba(212,175,55,0.5);font-size:23px;">
            <i class="bx bx-award"></i>
        </span>
        <div>
            <h4>إدارة شخصيات وسير العائلة</h4>
            <small style="color:rgba(255,255,255,0.84);font-size:12.5px;">
                بحث دقيق فوري وتعديل مباشر لصورة الشخصية والعنوان ونص السيرة من نفس الشاشة
            </small>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('add.news') }}"
           class="btn btn-sm fw-bold px-3 py-2"
           style="background:#d4af37;color:#091c20;border-radius:10px;">
            <i class="bx bx-user-plus"></i> إضافة شخصية جديدة
        </a>
    </div>
</div>

{{-- 2. Interactive Filter KPIs --}}
<div class="mq-news-kpis" id="mqNewsKpiGrid">
    <div class="mq-nkpi-card {{ $initialFilter === 'all' ? 'is-active' : '' }}" data-nfilter="all">
        <div>
            <div class="small text-muted fw-bold">إجمالي الشخصيات</div>
            <div class="mq-nkpi-num" id="mqNCountAll">{{ $nCounts['all'] ?? 0 }}</div>
        </div>
        <span class="mq-nkpi-icon" style="background:#eef6f6;color:#0f292e;">
            <i class="bx bx-book-reader"></i>
        </span>
    </div>

    <div class="mq-nkpi-card {{ $initialFilter === 'complete' ? 'is-active' : '' }}" data-nfilter="complete">
        <div>
            <div class="small text-muted fw-bold">مكتملة الصورة والسيرة</div>
            <div class="mq-nkpi-num text-success" id="mqNCountComplete">{{ $nCounts['complete'] ?? 0 }}</div>
        </div>
        <span class="mq-nkpi-icon" style="background:#ecfdf5;color:#059669;">
            <i class="bx bx-check-shield"></i>
        </span>
    </div>

    <div class="mq-nkpi-card {{ $initialFilter === 'missing_photo' ? 'is-active' : '' }}" data-nfilter="missing_photo">
        <div>
            <div class="small text-muted fw-bold">بانتظار إضافة صورة</div>
            <div class="mq-nkpi-num" style="color:#d97706;" id="mqNCountMissingPhoto">{{ $nCounts['missing_photo'] ?? 0 }}</div>
        </div>
        <span class="mq-nkpi-icon" style="background:#fffbeb;color:#d97706;">
            <i class="bx bx-image-add"></i>
        </span>
    </div>

    <div class="mq-nkpi-card {{ $initialFilter === 'short_bio' ? 'is-active' : '' }}" data-nfilter="short_bio">
        <div>
            <div class="small text-muted fw-bold">سيرة مختصرة</div>
            <div class="mq-nkpi-num text-primary" id="mqNCountShortBio">{{ $nCounts['short_bio'] ?? 0 }}</div>
        </div>
        <span class="mq-nkpi-icon" style="background:#eff6ff;color:#0284c7;">
            <i class="bx bx-edit"></i>
        </span>
    </div>
</div>

{{-- 3. Main Personalities Workspace --}}
<div class="mq-news-card">
    {{-- Search, Sort & View Controls --}}
    <div class="mq-news-toolbar">
        <div class="mq-nsearch-box">
            <i class="bx bx-search mq-nsearch-icon"></i>
            <input type="text"
                   class="form-control"
                   id="mqNewsSearchInput"
                   placeholder="ابحث بدقة باسم الشخصية، اللقب، أو أي كلمة داخل نص السيرة..."
                   autocomplete="off">
            <button type="button" class="mq-nsearch-clear d-none" id="mqNewsClearSearchBtn" title="مسح البحث">
                <i class="bx bx-x-circle"></i>
            </button>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="form-check form-switch mb-0 me-1" title="تحميل الدفعة التالية تلقائياً عند النزول لأسفل القائمة">
                <input class="form-check-input" type="checkbox" id="mqNewsLazySwitch" checked style="cursor:pointer;">
                <label class="form-check-label small fw-bold text-secondary" for="mqNewsLazySwitch" style="cursor:pointer;">
                    تحميل تلقائي
                </label>
            </div>

            <div class="d-flex align-items-center gap-1">
                <label class="small text-muted fw-bold mb-0" for="mqNewsSortSelect">ترتيب:</label>
                <select class="form-select form-select-sm w-auto fw-bold" id="mqNewsSortSelect" style="border-radius:9px;">
                    <option value="latest" {{ $initialSort === 'latest' ? 'selected' : '' }}>الأحدث إضافة</option>
                    <option value="oldest" {{ $initialSort === 'oldest' ? 'selected' : '' }}>الأقدم إضافة</option>
                    <option value="alpha" {{ $initialSort === 'alpha' ? 'selected' : '' }}>أبجدياً بالاسم</option>
                </select>
            </div>

            <div class="d-flex align-items-center gap-1">
                <label class="small text-muted fw-bold mb-0" for="mqNewsPerPageSelect">عرض:</label>
                <select class="form-select form-select-sm w-auto fw-bold" id="mqNewsPerPageSelect" style="border-radius:9px;">
                    <option value="25" selected>25 / صفحة</option>
                    <option value="50">50 / صفحة</option>
                    <option value="100">100 / صفحة</option>
                </select>
            </div>

            <button type="button" class="btn btn-sm btn-outline-secondary" id="mqNewsRefreshBtn" style="border-radius:9px;" title="تحديث القائمة">
                <i class="bx bx-refresh fs-6 align-middle"></i>
            </button>
        </div>
    </div>

    {{-- Multi-Select Bulk Delete Banner --}}
    <div class="mq-nbulk-bar d-none" id="mqNewsBulkBar">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge rounded-pill px-3 py-2" style="background:#0f292e;color:#ffe58f;font-size:12.5px;">
                <i class="bx bx-check-square align-middle"></i>
                المحدد للحذف: <strong id="mqNewsSelectedCountText">0</strong>
            </span>

            <span class="small fw-bold text-dark d-none" id="mqNewsSelectAllPrompt">
                — هل تريد <button type="button" class="btn btn-link btn-sm p-0 fw-bold text-decoration-underline" id="mqNewsSelectAllFilteredBtn" style="color:#0f292e;font-size:12.5px;">تحديد كامل النتائج المطابقة (<span id="mqNewsTotalMatchingSpan">0</span> شخصية)</button>؟
            </span>

            <span class="badge bg-warning text-dark d-none" id="mqNewsAllFilteredBadge">
                تم تحديد جميع الشخصيات المطابقة بالكامل عبر كافة الصفحات
            </span>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" class="btn btn-sm btn-outline-dark fw-bold" id="mqNewsClearSelectionBtn" style="border-radius:8px;">
                إلغاء التحديد
            </button>
            <button type="button" class="btn btn-sm btn-danger fw-bold px-3" id="mqNewsDeleteSelectedBtn" style="border-radius:8px;">
                <i class="bx bx-trash"></i> حذف المحدد (<span id="mqNewsDeleteBtnCount">0</span>)
            </button>
        </div>
    </div>

    {{-- Responsive Table --}}
    <div class="table-responsive">
        <table id="mqNewsTable" class="table mq-news-table align-middle" style="width:100%">
            <thead>
                <tr>
                    <th class="mq-ncb-cell" title="تحديد / إلغاء تحديد المعروض">
                        <input type="checkbox" class="form-check-input" id="mqNewsMasterCb" aria-label="تحديد الكل">
                    </th>
                    <th style="width:64px;">#</th>
                    <th class="text-center" style="width:84px;">الصورة</th>
                    <th style="min-width:225px;width:26%;">اسم الشخصية / العنوان</th>
                    <th style="min-width:300px;">السيرة / الخبر (تعديل مباشر)</th>
                    <th class="text-center" style="width:158px;">الإجراء</th>
                </tr>
            </thead>
            <tbody id="mqNewsTbody"></tbody>
        </table>
    </div>

    {{-- Auto-Scroll Sentinel & Manual Load More --}}
    <div id="mqNewsLazySentinel" class="text-center py-2 d-none" style="background:#fcfefe;border-top:1px dashed #e2ecee;">
        <button type="button" class="btn btn-sm btn-outline-dark fw-bold px-4" id="mqNewsLoadMoreBtn" style="border-radius:999px;">
            <i class="bx bx-chevrons-down"></i> تحميل الدفعة التالية من الشخصيات
        </button>
        <div class="py-2 small fw-bold text-secondary d-none" id="mqNewsLazySpinner">
            <span class="spinner-border spinner-border-sm me-1 align-middle" role="status"></span>
            جاري تحميل المزيد من الشخصيات...
        </div>
    </div>

    {{-- Numbered Pagination & Direct Page Jump --}}
    <div class="mq-nfooter-bar">
        <div class="small text-muted fw-bold" id="mqNewsPaginationSummary">
            جاري تحميل الشخصيات...
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="mq-npage-pills" id="mqNewsPaginationPills"></div>

            <div class="d-inline-flex align-items-center gap-1 ms-1" id="mqNewsJumpWrap">
                <span class="small text-muted">صفحة:</span>
                <input type="number"
                       min="1"
                       class="form-control form-control-sm text-center fw-bold"
                       id="mqNewsJumpInput"
                       style="width:64px;border-radius:8px;"
                       placeholder="1">
                <button type="button" class="btn btn-sm btn-dark" id="mqNewsJumpBtn" style="background:#0f292e;border-radius:8px;">
                    انتقال
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Shared Hidden File Input for 1-Click Inline Personality Photo Upload --}}
<input type="file" id="mqSharedNewsPhotoInput" class="d-none" accept="image/jpeg,image/png,image/webp,image/gif">

{{-- 1. In-Page Photo Preview & Quick Replace/Remove Modal --}}
<div class="modal fade" id="mqNewsPhotoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:440px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius:18px;overflow:hidden;">
            <div class="modal-header text-white" style="background:linear-gradient(135deg,#0d262b 0%,#1b5155 100%);border-bottom:2.5px solid #d4af37;">
                <div class="min-w-0">
                    <h6 class="modal-title fw-bold mb-0 text-truncate" id="mqNewsPhotoModalTitle" style="color:#ffffff !important;font-size:15.5px;">
                        صورة الشخصية
                    </h6>
                    <small style="color:rgba(255,255,255,0.84);font-size:11.5px;">معاينة وتعديل صورة الشخصية مباشرة في نفس الصفحة</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-4 border bg-light overflow-hidden"
                     style="width:230px;height:230px;box-shadow:0 8px 22px rgba(15,41,46,0.12);">
                    <img id="mqNewsPhotoModalImg" src="" alt="preview" style="width:100%;height:100%;object-fit:cover;">
                </div>

                <div class="d-flex justify-content-center gap-2">
                    <button type="button"
                            class="btn btn-sm fw-bold px-3 py-2"
                            id="mqNewsPhotoModalChangeBtn"
                            style="background:#0f292e;color:#ffe58f;border-radius:10px;">
                        <i class="bx bx-camera"></i> تغيير الصورة
                    </button>
                    <button type="button"
                            class="btn btn-sm btn-outline-danger fw-bold px-3 py-2"
                            id="mqNewsPhotoModalDeleteBtn"
                            style="border-radius:10px;">
                        <i class="bx bx-trash"></i> حذف الصورة
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- 2. In-Page Full Biography Reader & Quick Editor Modal --}}
<div class="modal fade" id="mqNewsBioModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius:18px;overflow:hidden;">
            <div class="modal-header text-white" style="background:linear-gradient(135deg,#0d262b 0%,#1b5155 100%);border-bottom:2.5px solid #d4af37;">
                <div class="min-w-0">
                    <h6 class="modal-title fw-bold mb-0 text-truncate" id="mqNewsBioModalHeaderTitle" style="color:#ffffff !important;font-size:16px;">
                        قراءة وتحرير سيرة الشخصية
                    </h6>
                    <small style="color:rgba(255,255,255,0.84);font-size:11.5px;">يمكنك مراجعة النص الكامل وتعديله وحفظه مباشرة دون مغادرة الصفحة</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-bold text-dark small mb-1" for="mqBioModalTitleInput">اسم الشخصية / العنوان</label>
                    <input type="text" class="form-control fw-bold" id="mqBioModalTitleInput" placeholder="اسم الشخصية..." style="border-radius:10px;">
                </div>
                <div class="mb-1">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label fw-bold text-dark small mb-0" for="mqBioModalDesInput">نص السيرة / الخبر</label>
                        <small class="text-muted fw-bold" id="mqBioModalCharCounter">0 حرف</small>
                    </div>
                    <textarea class="form-control" id="mqBioModalDesInput" rows="9" placeholder="اكتب السيرة الكاملة للشخصية..." style="border-radius:11px;line-height:1.85;font-size:14px;"></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light d-flex justify-content-between">
                <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal" style="border-radius:9px;">إغلاق</button>
                <button type="button" class="btn btn-sm fw-bold px-4 py-2" id="mqBioModalSaveBtn" style="background:#0f292e;color:#ffe58f;border-radius:10px;">
                    <i class="bx bx-save"></i> حفظ التعديلات مباشرة
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const FETCH_URL = @json(route('all.news'));
    const NEWS_BASE_URL = @json(url('/news'));
    const BULK_DELETE_URL = @json(route('news.bulk.delete'));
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

    const loadedNewsById = new Map();
    let loadedOrderedIds = [];
    let lastClickedCbId = null;

    const selectedIds = new Set();
    let selectAllFilteredActive = false;

    let activePhotoNewsId = null;
    let activeBioModalNewsId = null;
    // Active inline cell editor: { id: number, type: 'title' | 'des' }
    let activeInlineEdit = null;

    // DOM Elements
    const tbodyEl = document.getElementById('mqNewsTbody');
    const masterCbEl = document.getElementById('mqNewsMasterCb');
    const searchInputEl = document.getElementById('mqNewsSearchInput');
    const clearSearchBtn = document.getElementById('mqNewsClearSearchBtn');
    const lazySwitchEl = document.getElementById('mqNewsLazySwitch');
    const sortSelectEl = document.getElementById('mqNewsSortSelect');
    const perPageSelectEl = document.getElementById('mqNewsPerPageSelect');
    const refreshBtn = document.getElementById('mqNewsRefreshBtn');

    const bulkBarEl = document.getElementById('mqNewsBulkBar');
    const selectedCountTextEl = document.getElementById('mqNewsSelectedCountText');
    const deleteSelectedBtn = document.getElementById('mqNewsDeleteSelectedBtn');
    const deleteBtnCountEl = document.getElementById('mqNewsDeleteBtnCount');
    const clearSelectionBtn = document.getElementById('mqNewsClearSelectionBtn');
    const selectAllPromptEl = document.getElementById('mqNewsSelectAllPrompt');
    const selectAllFilteredBtn = document.getElementById('mqNewsSelectAllFilteredBtn');
    const totalMatchingSpanEl = document.getElementById('mqNewsTotalMatchingSpan');
    const allFilteredBadgeEl = document.getElementById('mqNewsAllFilteredBadge');

    const sentinelEl = document.getElementById('mqNewsLazySentinel');
    const loadMoreBtn = document.getElementById('mqNewsLoadMoreBtn');
    const lazySpinnerEl = document.getElementById('mqNewsLazySpinner');

    const summaryEl = document.getElementById('mqNewsPaginationSummary');
    const pillsEl = document.getElementById('mqNewsPaginationPills');
    const jumpWrapEl = document.getElementById('mqNewsJumpWrap');
    const jumpInputEl = document.getElementById('mqNewsJumpInput');
    const jumpBtnEl = document.getElementById('mqNewsJumpBtn');

    const fileInputEl = document.getElementById('mqSharedNewsPhotoInput');
    const photoModalEl = document.getElementById('mqNewsPhotoModal');
    const photoModalTitleEl = document.getElementById('mqNewsPhotoModalTitle');
    const photoModalImgEl = document.getElementById('mqNewsPhotoModalImg');
    const photoModalChangeBtn = document.getElementById('mqNewsPhotoModalChangeBtn');
    const photoModalDeleteBtn = document.getElementById('mqNewsPhotoModalDeleteBtn');

    const bioModalEl = document.getElementById('mqNewsBioModal');
    const bioModalHeaderTitleEl = document.getElementById('mqNewsBioModalHeaderTitle');
    const bioModalTitleInput = document.getElementById('mqBioModalTitleInput');
    const bioModalDesInput = document.getElementById('mqBioModalDesInput');
    const bioModalCharCounter = document.getElementById('mqBioModalCharCounter');
    const bioModalSaveBtn = document.getElementById('mqBioModalSaveBtn');

    function getPhotoModal() {
        if (!photoModalEl || !window.bootstrap || !window.bootstrap.Modal) return null;
        return window.bootstrap.Modal.getOrCreateInstance(photoModalEl);
    }

    function getBioModal() {
        if (!bioModalEl || !window.bootstrap || !window.bootstrap.Modal) return null;
        return window.bootstrap.Modal.getOrCreateInstance(bioModalEl);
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
        setTxt('mqNCountAll', counts.all);
        setTxt('mqNCountComplete', counts.complete);
        setTxt('mqNCountMissingPhoto', counts.missing_photo);
        setTxt('mqNCountShortBio', counts.short_bio);
    }

    function renderSkeletonRows(count) {
        let html = '';
        for (let i = 0; i < count; i++) {
            html +=
                '<tr>' +
                    '<td class="mq-ncb-cell"><div class="mq-nskel mx-auto" style="width:18px;height:18px;"></div></td>' +
                    '<td><div class="mq-nskel" style="width:34px;"></div></td>' +
                    '<td><div class="mq-nskel mx-auto" style="width:56px;height:56px;border-radius:13px;"></div></td>' +
                    '<td><div class="mq-nskel mb-2" style="width:78%;height:18px;"></div><div class="mq-nskel" style="width:45%;height:11px;"></div></td>' +
                    '<td><div class="mq-nskel mb-2" style="width:94%;"></div><div class="mq-nskel" style="width:65%;"></div></td>' +
                    '<td><div class="mq-nskel mx-auto" style="width:138px;height:32px;border-radius:10px;"></div></td>' +
                '</tr>';
        }
        return html;
    }

    // ================= Cell Builders =================

    function buildNewsPhotoWidgetHtml(n, flashSaved) {
        const flashCls = flashSaved ? ' mq-saved-flash' : '';
        if (n.has_photo && n.photo_url) {
            return (
                '<div class="mq-nphoto-widget has-photo' + flashCls + '" data-drop-news-photo="' + n.id + '">' +
                    '<img src="' + esc(n.photo_url) + '" alt="' + esc(n.title) + '" class="mq-nphoto-thumb" loading="lazy" ' +
                         'data-open-news-photo="' + n.id + '" title="اضغط لمعاينة أو تعديل صورة ' + esc(n.title) + '">' +
                    '<button type="button" class="mq-nphoto-cam" data-pick-news-photo="' + n.id + '" title="تغيير الصورة مباشرة">' +
                        '<i class="bx bx-camera"></i>' +
                    '</button>' +
                    '<span class="mq-nphoto-spinner"><i class="bx bx-loader-alt bx-spin"></i></span>' +
                '</div>'
            );
        }

        return (
            '<div class="mq-nphoto-widget no-photo' + flashCls + '" data-pick-news-photo="' + n.id + '" data-drop-news-photo="' + n.id + '" ' +
                 'title="اضغط لرفع صورة لـ ' + esc(n.title) + ' (أو اسحب الصورة هنا)">' +
                '<i class="bx bx-image-add"></i>' +
                '<span>صورة</span>' +
                '<span class="mq-nphoto-spinner"><i class="bx bx-loader-alt bx-spin"></i></span>' +
            '</div>'
        );
    }

    function buildTitleCellHtml(n, isEditing, flashSaved) {
        if (isEditing) {
            return (
                '<div class="d-flex align-items-center gap-1">' +
                    '<input type="text" class="form-control form-control-sm fw-bold" id="mqNewsTitleInp_' + n.id + '" ' +
                           'data-nkey="' + n.id + '" data-nkind="title" value="' + esc(n.title) + '" placeholder="اسم الشخصية / العنوان...">' +
                    '<button type="button" class="mq-nmini-btn bg-success text-white" data-nsave="title" data-id="' + n.id + '" title="حفظ">' +
                        '<i class="bx bx-check"></i>' +
                    '</button>' +
                    '<button type="button" class="mq-nmini-btn bg-light text-secondary border" data-ncancel="title" data-id="' + n.id + '" title="إلغاء">' +
                        '<i class="bx bx-x"></i>' +
                    '</button>' +
                '</div>'
            );
        }

        return (
            '<div class="' + (flashSaved ? 'mq-saved-flash rounded p-1' : '') + '">' +
                '<div class="mq-nchip" data-nstart="title" data-id="' + n.id + '" title="اضغط لتعديل اسم الشخصية مباشرة">' +
                    '<span class="fw-bold text-dark">' + esc(n.title || '—') + '</span>' +
                    '<i class="bx bx-edit-alt mq-npen"></i>' +
                '</div>' +
                (n.created_at
                    ? '<div class="small text-muted mt-1" style="font-size:11px;">أُضيفت: ' + esc(n.created_at) + (n.created_human ? ' (' + esc(n.created_human) + ')' : '') + '</div>'
                    : '') +
            '</div>'
        );
    }

    function buildDesCellHtml(n, isEditing, flashSaved) {
        if (isEditing) {
            return (
                '<div class="d-flex flex-column gap-1">' +
                    '<textarea class="form-control form-control-sm" id="mqNewsDesInp_' + n.id + '" rows="3" ' +
                              'placeholder="نص السيرة..." style="line-height:1.7;">' + esc(n.des) + '</textarea>' +
                    '<div class="d-flex justify-content-between align-items-center">' +
                        '<small class="text-muted">اضغط حفظ لتحديث السيرة فوراً</small>' +
                        '<div class="d-flex gap-1">' +
                            '<button type="button" class="btn btn-sm btn-success fw-bold px-2 py-0" style="height:27px;font-size:12px;" data-nsave="des" data-id="' + n.id + '">' +
                                '<i class="bx bx-check"></i> حفظ' +
                            '</button>' +
                            '<button type="button" class="btn btn-sm btn-light border text-secondary px-2 py-0" style="height:27px;font-size:12px;" data-ncancel="des" data-id="' + n.id + '">' +
                                'إلغاء' +
                            '</button>' +
                        '</div>' +
                    '</div>' +
                '</div>'
            );
        }

        const excerptText = n.excerpt
            ? esc(n.excerpt)
            : '<span class="text-muted">لا يوجد نص سيرة مضاف بعد...</span>';

        return (
            '<div class="' + (flashSaved ? 'mq-saved-flash rounded p-1' : '') + '">' +
                '<div class="mq-bio-excerpt" data-open-bio-modal="' + n.id + '" title="اضغط لقراءة وتحرير السيرة الكاملة">' +
                    excerptText +
                '</div>' +
                '<div class="mt-1 d-flex flex-wrap align-items-center gap-2">' +
                    '<button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-bold" style="color:#0f292e;font-size:11.5px;" data-nstart="des" data-id="' + n.id + '">' +
                        '<i class="bx bx-edit-alt"></i> تعديل سريع' +
                    '</button>' +
                    '<span class="text-muted" style="font-size:11px;">•</span>' +
                    '<button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-bold" style="color:#8a6508;font-size:11.5px;" data-open-bio-modal="' + n.id + '">' +
                        '<i class="bx bx-book-open"></i> قراءة وتحرير موسّع (' + Number(n.char_count || 0) + ' حرف)' +
                    '</button>' +
                '</div>' +
            '</div>'
        );
    }

    function buildNewsRowHtml(n) {
        const isChecked = selectAllFilteredActive || selectedIds.has(n.id);
        const editKind = (activeInlineEdit && activeInlineEdit.id === n.id) ? activeInlineEdit.type : null;

        return (
            '<tr id="mqNewsRow_' + n.id + '" data-news-id="' + n.id + '" class="' + (isChecked ? 'is-selected' : '') + '">' +
                '<td class="mq-ncb-cell" data-ncb-cell="' + n.id + '">' +
                    '<input type="checkbox" class="form-check-input mq-news-row-cb" data-id="' + n.id + '" ' + (isChecked ? 'checked' : '') + '>' +
                '</td>' +
                '<td class="text-muted fw-bold">#' + n.id + '</td>' +
                '<td class="text-center" id="mqNewsPhotoTd_' + n.id + '">' +
                    buildNewsPhotoWidgetHtml(n, false) +
                '</td>' +
                '<td id="mqNewsTitleTd_' + n.id + '">' +
                    buildTitleCellHtml(n, editKind === 'title', false) +
                '</td>' +
                '<td id="mqNewsDesTd_' + n.id + '">' +
                    buildDesCellHtml(n, editKind === 'des', false) +
                '</td>' +
                '<td class="mq-nact-td">' +
                    '<div class="mq-nact-dock">' +
                        '<button type="button" class="mq-nact-btn mq-nact-bio" data-open-bio-modal="' + n.id + '" data-ntip="قراءة وتحرير السيرة">' +
                            '<i class="bx bx-book-open"></i>' +
                        '</button>' +
                        '<a href="' + esc(n.public_url) + '" target="_blank" rel="noopener" class="mq-nact-btn mq-nact-view" data-ntip="معاينة الصفحة العامة">' +
                            '<i class="bx bx-link-external"></i>' +
                        '</a>' +
                        '<a href="' + esc(n.edit_url) + '" class="mq-nact-btn mq-nact-edit" data-ntip="صفحة التعديل الكامل">' +
                            '<i class="bx bx-edit-alt"></i>' +
                        '</a>' +
                        '<button type="button" class="mq-nact-btn mq-nact-del" data-delete-news="' + n.id + '" data-ntip="حذف نهائي">' +
                            '<i class="bx bx-trash"></i>' +
                        '</button>' +
                    '</div>' +
                '</td>' +
            '</tr>'
        );
    }

    function refreshSingleNewsRowDOM(n, flashTarget) {
        loadedNewsById.set(n.id, n);
        const existingTr = document.getElementById('mqNewsRow_' + n.id);
        if (!existingTr) return;

        existingTr.outerHTML = buildNewsRowHtml(n);

        if (flashTarget === 'photo') {
            const td = document.getElementById('mqNewsPhotoTd_' + n.id);
            if (td) td.innerHTML = buildNewsPhotoWidgetHtml(n, true);
        } else if (flashTarget === 'title') {
            const td = document.getElementById('mqNewsTitleTd_' + n.id);
            if (td) td.innerHTML = buildTitleCellHtml(n, false, true);
        } else if (flashTarget === 'des') {
            const td = document.getElementById('mqNewsDesTd_' + n.id);
            if (td) td.innerHTML = buildDesCellHtml(n, false, true);
        } else if (flashTarget === 'both') {
            const tTd = document.getElementById('mqNewsTitleTd_' + n.id);
            const dTd = document.getElementById('mqNewsDesTd_' + n.id);
            if (tTd) tTd.innerHTML = buildTitleCellHtml(n, false, true);
            if (dTd) dTd.innerHTML = buildDesCellHtml(n, false, true);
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
            summaryEl.textContent = 'لا توجد شخصيات مطابقة للبحث أو التصفية الحالية';
        } else if (highestLoadedPage > currentPage) {
            summaryEl.textContent = 'معروض حالياً ' + shownCount + ' شخصية (صفحات ' + currentPage + '–' + highestLoadedPage + ') من إجمالي ' + totalMatching;
        } else {
            summaryEl.textContent = 'عرض ' + pg.from + '–' + pg.to + ' من إجمالي ' + totalMatching + ' شخصية (صفحة ' + pg.current_page + ' من ' + lastPage + ')';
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

        html += '<button type="button" class="mq-npage-btn" data-goto-page="1" ' + (activePg <= 1 ? 'disabled' : '') + ' title="الصفحة الأولى">«</button>';
        html += '<button type="button" class="mq-npage-btn" data-goto-page="' + Math.max(1, activePg - 1) + '" ' + (activePg <= 1 ? 'disabled' : '') + ' title="السابق">‹</button>';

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
            html += '<button type="button" class="mq-npage-btn ' + (p === activePg ? 'active' : '') + '" data-goto-page="' + p + '">' + p + '</button>';
            prev = p;
        });

        html += '<button type="button" class="mq-npage-btn" data-goto-page="' + Math.min(lastPage, activePg + 1) + '" ' + (activePg >= lastPage ? 'disabled' : '') + ' title="التالي">›</button>';
        html += '<button type="button" class="mq-npage-btn" data-goto-page="' + lastPage + '" ' + (activePg >= lastPage ? 'disabled' : '') + ' title="الصفحة الأخيرة">»</button>';

        pillsEl.innerHTML = html;
    }

    // ================= Server AJAX Fetch =================

    function fetchNewsPage(targetPage, appendMode) {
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
            loadedNewsById.clear();
            loadedOrderedIds = [];
            tbodyEl.innerHTML = renderSkeletonRows(Math.min(perPage, 7));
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
                items.forEach(function (n) {
                    if (!loadedNewsById.has(n.id)) {
                        loadedNewsById.set(n.id, n);
                        loadedOrderedIds.push(n.id);
                        appendHtml += buildNewsRowHtml(n);
                    }
                });
                tbodyEl.insertAdjacentHTML('beforeend', appendHtml);
            } else {
                currentPage = Number(data.pagination.current_page || targetPage);
                highestLoadedPage = currentPage;
                if (items.length === 0) {
                    tbodyEl.innerHTML =
                        '<tr><td colspan="6" class="text-center py-5">' +
                            '<i class="bx bx-award fs-1 text-secondary d-block mb-2"></i>' +
                            '<div class="fw-bold text-dark">لا توجد شخصيات مطابقة</div>' +
                            '<small class="text-muted">جرّب تعديل كلمة البحث أو اختيار قسم آخر من البطاقات العلوية</small>' +
                        '</td></tr>';
                } else {
                    let rowsHtml = '';
                    items.forEach(function (n) {
                        loadedNewsById.set(n.id, n);
                        loadedOrderedIds.push(n.id);
                        rowsHtml += buildNewsRowHtml(n);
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
                tbodyEl.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4 fw-bold">تعذّر تحميل قائمة الشخصيات، يرجى المحاولة مجدداً.</td></tr>';
            }
        });
    }

    // ================= Inline Quick Updates =================

    function sendNewsQuickUpdate(newsId, payload, onSuccess, onError) {
        fetch(NEWS_BASE_URL + '/' + newsId + '/quick-update', {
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
        const n = loadedNewsById.get(prev.id);
        if (!n) return;

        if (prev.type === 'title') {
            const td = document.getElementById('mqNewsTitleTd_' + prev.id);
            if (td) td.innerHTML = buildTitleCellHtml(n, false, false);
        } else if (prev.type === 'des') {
            const td = document.getElementById('mqNewsDesTd_' + prev.id);
            if (td) td.innerHTML = buildDesCellHtml(n, false, false);
        }
    }

    function openInlineEditor(newsId, kind) {
        closeActiveInlineEditor();
        const n = loadedNewsById.get(newsId);
        if (!n) return;

        activeInlineEdit = { id: newsId, type: kind };

        if (kind === 'title') {
            const td = document.getElementById('mqNewsTitleTd_' + newsId);
            if (td) {
                td.innerHTML = buildTitleCellHtml(n, true, false);
                const inp = document.getElementById('mqNewsTitleInp_' + newsId);
                if (inp) { inp.focus(); inp.select(); }
            }
        } else if (kind === 'des') {
            const td = document.getElementById('mqNewsDesTd_' + newsId);
            if (td) {
                td.innerHTML = buildDesCellHtml(n, true, false);
                const inp = document.getElementById('mqNewsDesInp_' + newsId);
                if (inp) inp.focus();
            }
        }
    }

    function saveInlineEditor(newsId, kind) {
        const n = loadedNewsById.get(newsId);
        if (!n) return;

        if (kind === 'title') {
            const inp = document.getElementById('mqNewsTitleInp_' + newsId);
            if (!inp) return;
            const newTitle = inp.value.trim();
            if (!newTitle) {
                toast('warning', 'يرجى إدخال اسم الشخصية.');
                inp.focus();
                return;
            }
            if (newTitle === (n.title || '')) {
                closeActiveInlineEditor();
                return;
            }
            inp.disabled = true;
            sendNewsQuickUpdate(
                newsId,
                { field: 'title', title: newTitle },
                function (updated) {
                    activeInlineEdit = null;
                    refreshSingleNewsRowDOM(updated, 'title');
                },
                function () {
                    inp.disabled = false;
                    inp.focus();
                }
            );
            return;
        }

        if (kind === 'des') {
            const inp = document.getElementById('mqNewsDesInp_' + newsId);
            if (!inp) return;
            const newDes = inp.value.trim();
            if (!newDes) {
                toast('warning', 'يرجى إدخال نص السيرة.');
                inp.focus();
                return;
            }
            if (newDes === (n.des || '')) {
                closeActiveInlineEditor();
                return;
            }
            inp.disabled = true;
            sendNewsQuickUpdate(
                newsId,
                { field: 'des', des: newDes },
                function (updated) {
                    activeInlineEdit = null;
                    refreshSingleNewsRowDOM(updated, 'des');
                },
                function () {
                    inp.disabled = false;
                    inp.focus();
                }
            );
        }
    }

    // ================= Full Biography Reader & Editor Modal =================

    function openBiographyModal(newsId) {
        const n = loadedNewsById.get(newsId);
        if (!n) return;
        activeBioModalNewsId = newsId;
        if (bioModalHeaderTitleEl) bioModalHeaderTitleEl.textContent = n.title || 'سيرة الشخصية';
        if (bioModalTitleInput) bioModalTitleInput.value = n.title || '';
        if (bioModalDesInput) bioModalDesInput.value = n.des || '';
        if (bioModalCharCounter) bioModalCharCounter.textContent = (n.des ? n.des.trim().length : 0) + ' حرف';
        const m = getBioModal();
        if (m) m.show();
    }

    if (bioModalDesInput && bioModalCharCounter) {
        bioModalDesInput.addEventListener('input', function () {
            bioModalCharCounter.textContent = bioModalDesInput.value.trim().length + ' حرف';
        });
    }

    if (bioModalSaveBtn) {
        bioModalSaveBtn.addEventListener('click', function () {
            if (!activeBioModalNewsId) return;
            const newTitle = bioModalTitleInput ? bioModalTitleInput.value.trim() : '';
            const newDes = bioModalDesInput ? bioModalDesInput.value.trim() : '';
            if (!newTitle || !newDes) {
                toast('warning', 'يرجى إدخال اسم الشخصية ونص السيرة.');
                return;
            }

            bioModalSaveBtn.disabled = true;
            sendNewsQuickUpdate(
                activeBioModalNewsId,
                { field: 'both', title: newTitle, des: newDes },
                function (updated) {
                    bioModalSaveBtn.disabled = false;
                    refreshSingleNewsRowDOM(updated, 'both');
                    const m = getBioModal();
                    if (m) m.hide();
                },
                function () {
                    bioModalSaveBtn.disabled = false;
                }
            );
        });
    }

    // ================= Inline Photo Upload / Preview / Delete =================

    function uploadNewsPhoto(newsId, file) {
        if (!file || !newsId) return;
        if (!file.type || file.type.indexOf('image/') !== 0) {
            toast('warning', 'يرجى اختيار ملف صورة صالح (JPG, PNG, WEBP).');
            return;
        }
        if (file.size > 6 * 1024 * 1024) {
            toast('warning', 'حجم الصورة يجب ألا يتجاوز 6 ميجابايت.');
            return;
        }

        const photoTd = document.getElementById('mqNewsPhotoTd_' + newsId);
        const widget = photoTd ? photoTd.querySelector('.mq-nphoto-widget') : null;
        if (widget) widget.classList.add('is-uploading');
        if (photoModalChangeBtn) photoModalChangeBtn.disabled = true;

        const fd = new FormData();
        fd.append('photo', file);

        fetch(NEWS_BASE_URL + '/' + newsId + '/quick-photo', {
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
                refreshSingleNewsRowDOM(data.item, 'photo');
                if (photoModalImgEl && Number(activePhotoNewsId) === Number(newsId)) {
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

    function executeNewsDelete(payload) {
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
                fetchNewsPage(1, false);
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
        const pickBtn = e.target.closest('[data-pick-news-photo]');
        if (pickBtn) {
            e.preventDefault();
            e.stopPropagation();
            activePhotoNewsId = Number(pickBtn.getAttribute('data-pick-news-photo'));
            fileInputEl.value = '';
            fileInputEl.click();
            return;
        }

        // 2. Open Photo Preview Modal
        const openPhotoTrigger = e.target.closest('[data-open-news-photo]');
        if (openPhotoTrigger) {
            e.preventDefault();
            const nid = Number(openPhotoTrigger.getAttribute('data-open-news-photo'));
            const n = loadedNewsById.get(nid);
            if (!n || !n.photo_url) return;
            activePhotoNewsId = nid;
            if (photoModalTitleEl) photoModalTitleEl.textContent = n.title || 'صورة الشخصية';
            if (photoModalImgEl) photoModalImgEl.src = n.photo_url;
            const m = getPhotoModal();
            if (m) m.show();
            return;
        }

        // 3. Open Full Biography Modal
        const openBioTrigger = e.target.closest('[data-open-bio-modal]');
        if (openBioTrigger) {
            e.preventDefault();
            openBiographyModal(Number(openBioTrigger.getAttribute('data-open-bio-modal')));
            return;
        }

        // 4. Start Inline Edit
        const startInlineBtn = e.target.closest('[data-nstart]');
        if (startInlineBtn) {
            e.preventDefault();
            openInlineEditor(
                Number(startInlineBtn.getAttribute('data-id')),
                startInlineBtn.getAttribute('data-nstart')
            );
            return;
        }

        // 5. Save Inline Edit
        const saveInlineBtn = e.target.closest('[data-nsave]');
        if (saveInlineBtn) {
            e.preventDefault();
            saveInlineEditor(
                Number(saveInlineBtn.getAttribute('data-id')),
                saveInlineBtn.getAttribute('data-nsave')
            );
            return;
        }

        // 6. Cancel Inline Edit
        const cancelInlineBtn = e.target.closest('[data-ncancel]');
        if (cancelInlineBtn) {
            e.preventDefault();
            closeActiveInlineEditor();
            return;
        }

        // 7. Single Personality Delete
        const delNewsBtn = e.target.closest('[data-delete-news]');
        if (delNewsBtn && !delNewsBtn.disabled) {
            e.preventDefault();
            const nid = Number(delNewsBtn.getAttribute('data-delete-news'));
            const n = loadedNewsById.get(nid);
            const lbl = n && n.title ? ('«' + esc(n.title) + '»') : ('#' + nid);
            confirmDangerAction(
                'تأكيد حذف الشخصية نهائياً',
                '<div style="color:#b91c1c;font-weight:700;">تنبيه: سيتم حذف شخصية ' + lbl + ' نهائياً مع صورتها المرفقة ولا يمكن استرجاعها!</div>',
                'نعم، احذف نهائياً',
                function () {
                    executeNewsDelete({ mode: 'selected', ids: [nid] });
                }
            );
            return;
        }

        // 8. Row Checkbox Cell Click
        const cbCell = e.target.closest('[data-ncb-cell]');
        if (cbCell && !e.target.classList.contains('mq-news-row-cb')) {
            const cb = cbCell.querySelector('.mq-news-row-cb');
            if (cb) {
                cb.checked = !cb.checked;
                handleNewsCheckboxToggle(cb, e.shiftKey);
            }
            return;
        }

        if (e.target.classList.contains('mq-news-row-cb')) {
            handleNewsCheckboxToggle(e.target, e.shiftKey);
        }
    });

    // Keyboard Enter / Escape inside Title Input
    tbodyEl.addEventListener('keydown', function (e) {
        const inp = e.target.closest('[data-nkey]');
        if (!inp) return;
        const nid = Number(inp.getAttribute('data-nkey'));
        const kind = inp.getAttribute('data-nkind');
        if (e.key === 'Enter') {
            e.preventDefault();
            saveInlineEditor(nid, kind);
        } else if (e.key === 'Escape') {
            e.preventDefault();
            closeActiveInlineEditor();
        }
    });

    // Drag & Drop Photo Support on Rows
    tbodyEl.addEventListener('dragover', function (e) {
        const zone = e.target.closest('[data-drop-news-photo]');
        if (!zone) return;
        e.preventDefault();
        zone.classList.add('is-dragover');
    });

    tbodyEl.addEventListener('dragleave', function (e) {
        const zone = e.target.closest('[data-drop-news-photo]');
        if (zone) zone.classList.remove('is-dragover');
    });

    tbodyEl.addEventListener('drop', function (e) {
        const zone = e.target.closest('[data-drop-news-photo]');
        if (!zone) return;
        e.preventDefault();
        zone.classList.remove('is-dragover');
        const file = (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) ? e.dataTransfer.files[0] : null;
        if (!file) return;
        const nid = Number(zone.getAttribute('data-drop-news-photo'));
        activePhotoNewsId = nid;
        uploadNewsPhoto(nid, file);
    });

    fileInputEl.addEventListener('change', function () {
        const file = (fileInputEl.files && fileInputEl.files[0]) ? fileInputEl.files[0] : null;
        if (!file || !activePhotoNewsId) return;
        uploadNewsPhoto(activePhotoNewsId, file);
    });

    if (photoModalChangeBtn) {
        photoModalChangeBtn.addEventListener('click', function () {
            if (!activePhotoNewsId) return;
            fileInputEl.value = '';
            fileInputEl.click();
        });
    }

    if (photoModalDeleteBtn) {
        photoModalDeleteBtn.addEventListener('click', function () {
            if (!activePhotoNewsId) return;
            const targetId = activePhotoNewsId;
            const n = loadedNewsById.get(targetId);
            const nTitle = n && n.title ? ('«' + esc(n.title) + '»') : ('#' + targetId);

            confirmDangerAction(
                'حذف صورة الشخصية',
                'هل تريد حذف الصورة المرفقة بشخصية ' + nTitle + '؟',
                'نعم، احذف الصورة',
                function () {
                    photoModalDeleteBtn.disabled = true;
                    fetch(NEWS_BASE_URL + '/' + targetId + '/delete-photo', {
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
                            refreshSingleNewsRowDOM(data.item, 'photo');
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

        const tr = document.getElementById('mqNewsRow_' + id);
        if (tr) {
            tr.classList.toggle('is-selected', checked);
            const cb = tr.querySelector('.mq-news-row-cb');
            if (cb) cb.checked = checked;
        }
    }

    function handleNewsCheckboxToggle(cb, isShiftKey) {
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
                    'تأكيد الحذف الجماعي (' + count + ' شخصية)',
                    '<div style="color:#b91c1c;font-weight:700;">تنبيه هام: سيتم حذف جميع الشخصيات المطابقة للتصفية الحالية (' + count + ' شخصية) نهائياً مع صورها ولا يمكن التراجع!</div>',
                    'نعم، احذف (' + count + ') نهائياً',
                    function () {
                        executeNewsDelete({ mode: 'filtered', q: searchQuery, filter: currentFilter });
                    }
                );
            } else {
                const idsArr = Array.from(selectedIds);
                confirmDangerAction(
                    'تأكيد حذف الشخصيات المحددة (' + idsArr.length + ')',
                    '<div style="color:#b91c1c;font-weight:700;">سيتم حذف (' + idsArr.length + ') شخصية محددة نهائياً مع الصور المرفقة بها ولا يمكن استرجاعها.</div>',
                    'نعم، احذف المحدد (' + idsArr.length + ')',
                    function () {
                        executeNewsDelete({ mode: 'selected', ids: idsArr });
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
                fetchNewsPage(1, false);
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
                fetchNewsPage(1, false);
            }
        });
    }

    document.querySelectorAll('[data-nfilter]').forEach(function (card) {
        card.addEventListener('click', function () {
            const nextFilter = card.getAttribute('data-nfilter') || 'all';
            if (nextFilter === currentFilter) return;
            currentFilter = nextFilter;
            document.querySelectorAll('[data-nfilter]').forEach(function (c) {
                c.classList.toggle('is-active', c.getAttribute('data-nfilter') === currentFilter);
            });
            try {
                const url = new URL(window.location.href);
                if (currentFilter === 'all') url.searchParams.delete('filter');
                else url.searchParams.set('filter', currentFilter);
                window.history.replaceState({}, '', url.toString());
            } catch (e) {}
            selectedIds.clear();
            selectAllFilteredActive = false;
            fetchNewsPage(1, false);
        });
    });

    if (sortSelectEl) {
        sortSelectEl.addEventListener('change', function () {
            currentSort = sortSelectEl.value || 'latest';
            fetchNewsPage(1, false);
        });
    }

    if (perPageSelectEl) {
        perPageSelectEl.addEventListener('change', function () {
            perPage = Number(perPageSelectEl.value) || 25;
            fetchNewsPage(1, false);
        });
    }

    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            fetchNewsPage(currentPage, false);
        });
    }

    if (pillsEl) {
        pillsEl.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-goto-page]');
            if (!btn || btn.disabled) return;
            const target = Number(btn.getAttribute('data-goto-page'));
            if (target >= 1 && target <= lastPage) {
                fetchNewsPage(target, false);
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
        fetchNewsPage(val, false);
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
                fetchNewsPage(highestLoadedPage + 1, true);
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
                    fetchNewsPage(highestLoadedPage + 1, true);
                }
            });
        }, { rootMargin: '180px' });

        observer.observe(sentinelEl);
    }

    // Initial load of Page 1
    fetchNewsPage(1, false);
});
</script>
@endsection
