@extends('admin.master_admin')
@section('admin')
@php
    $initialFilter = $statusFilter ?? 'all';
    $uCounts = $userCounts ?? ['all' => 0, 'online' => 0, 'inactive' => 0, 'active' => 0, 'admins' => 0, 'has_token' => 0];
@endphp

<style>
    .mq-users-hero {
        background: linear-gradient(135deg, #0f292e 0%, #19474c 65%, #235d61 100%);
        border-radius: 18px;
        padding: 18px 22px;
        color: #ffffff;
        border-bottom: 3px solid #d4af37;
        box-shadow: 0 10px 26px rgba(15, 41, 46, 0.12);
        margin-bottom: 18px;
    }

    .mq-users-hero h4 {
        color: #ffffff !important;
        margin: 0;
        font-weight: 800;
        font-size: 19px;
    }

    .mq-users-kpis {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
        gap: 11px;
        margin-bottom: 16px;
    }

    .mq-ukpi-card {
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

    .mq-ukpi-card:hover {
        transform: translateY(-1px);
        border-color: #9dc0c3;
    }

    .mq-ukpi-card.is-active {
        border: 1.8px solid #0f292e;
        background: linear-gradient(135deg, #f5fbfb 0%, #fffdf5 100%);
        box-shadow: 0 6px 16px rgba(15, 41, 46, 0.09);
    }

    .mq-ukpi-num {
        font-size: 21px;
        font-weight: 800;
        line-height: 1.15;
        color: #0f292e;
    }

    .mq-ukpi-icon {
        width: 39px;
        height: 39px;
        border-radius: 11px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }

    .mq-users-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2ecee;
        box-shadow: 0 6px 22px rgba(15, 41, 46, 0.05);
        overflow: hidden;
    }

    .mq-users-toolbar {
        padding: 14px 18px;
        background: #f9fbfb;
        border-bottom: 1px solid #e6eff0;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .mq-usearch-box {
        position: relative;
        flex: 1 1 290px;
        max-width: 460px;
    }

    .mq-usearch-box input {
        padding-right: 36px;
        padding-left: 34px;
        border-radius: 11px;
        border: 1.4px solid #cfdce0;
        height: 39px;
        font-size: 13.5px;
    }

    .mq-usearch-box input:focus {
        border-color: #0f292e;
        box-shadow: 0 0 0 3px rgba(15, 41, 46, 0.1);
    }

    .mq-usearch-icon {
        position: absolute;
        right: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #64748b;
        font-size: 18px;
        pointer-events: none;
    }

    .mq-usearch-clear {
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

    .mq-usearch-clear:hover {
        color: #dc2626;
    }

    .mq-ubulk-bar {
        padding: 10px 18px;
        background: linear-gradient(90deg, #fffbeb 0%, #fef3c7 100%);
        border-bottom: 1px solid #f5d076;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .mq-users-table {
        margin-bottom: 0;
    }

    .mq-users-table thead th {
        background: #f1f6f7;
        color: #0f292e;
        font-weight: 800;
        font-size: 12.5px;
        border-bottom: 2px solid #dce7e9;
        padding: 11px 10px;
        white-space: nowrap;
    }

    .mq-users-table tbody td {
        padding: 10px 10px;
        vertical-align: middle;
        border-bottom: 1px solid #eef3f4;
        font-size: 13.5px;
    }

    .mq-users-table tbody tr {
        transition: background-color 0.14s ease;
    }

    .mq-users-table tbody tr:hover {
        background-color: #f8fbfb;
    }

    .mq-users-table tbody tr.is-selected {
        background-color: #fffbeb !important;
    }

    .mq-ucb-cell {
        width: 42px;
        text-align: center;
        cursor: pointer;
    }

    .mq-ucb-cell .form-check-input {
        width: 18px;
        height: 18px;
        cursor: pointer;
        border-color: #94a3b8;
    }

    .mq-ucb-cell .form-check-input:checked {
        background-color: #0f292e;
        border-color: #0f292e;
    }

    /* Inline Photo Widget */
    .mq-uphoto-widget {
        position: relative;
        width: 52px;
        height: 52px;
        margin: 0 auto;
        border-radius: 12px;
        transition: all 0.18s ease;
    }

    .mq-uphoto-widget.has-photo {
        border: 1.5px solid #c9d8da;
        background: #ffffff;
        box-shadow: 0 3px 8px rgba(15, 41, 46, 0.1);
    }

    .mq-uphoto-widget.has-photo:hover {
        border-color: #d4af37;
        transform: translateY(-1px);
    }

    .mq-uphoto-thumb {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 10.5px;
        cursor: pointer;
        display: block;
    }

    .mq-uphoto-cam {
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

    .mq-uphoto-cam:hover {
        background: #d4af37;
        color: #091a1e;
        transform: scale(1.1);
    }

    .mq-uphoto-widget.no-photo {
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

    .mq-uphoto-widget.no-photo:hover {
        border-color: #0f292e;
        border-style: solid;
        background: #eef6f6;
        color: #0f292e;
    }

    .mq-uphoto-widget.no-photo i {
        font-size: 18px;
        line-height: 1;
    }

    .mq-uphoto-widget.no-photo span {
        font-size: 9.5px;
        font-weight: 700;
    }

    .mq-uphoto-widget.is-dragover {
        border: 2px solid #d4af37 !important;
        background: #fef9e7 !important;
        transform: scale(1.06);
    }

    .mq-uphoto-spinner {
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

    .mq-uphoto-widget.is-uploading .mq-uphoto-spinner {
        display: flex;
    }

    /* Inline Role Select Pill */
    .mq-role-select {
        appearance: auto;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 800;
        padding: 4px 10px;
        cursor: pointer;
        border: 1.4px solid #cbd5e1;
        background-color: #f8fafc;
        color: #334155;
        min-width: 96px;
        transition: all 0.16s ease;
    }

    .mq-role-select.is-admin {
        background-color: #0f292e;
        color: #ffe58f;
        border-color: #d4af37;
    }

    .mq-role-select:disabled {
        opacity: 0.72;
        cursor: not-allowed;
    }

    /* Inline Phone Editor */
    .mq-phone-display {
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

    .mq-phone-display:hover {
        border-color: #0f292e;
        background: #eef6f6;
    }

    .mq-phone-text {
        font-weight: 700;
        color: #0f292e;
        font-size: 13px;
        letter-spacing: 0.2px;
    }

    .mq-phone-edit-icon {
        color: #64748b;
        font-size: 14px;
    }

    .mq-phone-display:hover .mq-phone-edit-icon {
        color: #0f292e;
    }

    .mq-phone-editor-wrap {
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .mq-phone-input {
        width: 142px;
        height: 31px;
        font-size: 13px;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 8px;
        border: 1.5px solid #0f292e;
    }

    .mq-phone-mini-btn {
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
    }

    .mq-saved-flash {
        animation: mqSavedGreenPulse 1s ease;
    }

    @keyframes mqSavedGreenPulse {
        0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.65); }
        70% { box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
        100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }

    /* Fixed Equal-Size 3-Button Action Dock */
    .mq-uact-td {
        width: 126px;
        min-width: 126px;
        text-align: center;
        white-space: nowrap;
    }

    .mq-uact-dock {
        display: inline-grid;
        grid-template-columns: repeat(3, 32px);
        gap: 5px;
        padding: 4px 5px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        align-items: center;
        justify-content: center;
    }

    .mq-uact-btn {
        position: relative;
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: 1px solid transparent;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 16.5px;
        padding: 0;
        cursor: pointer;
        text-decoration: none !important;
        transition: all 0.15s ease;
        background: transparent;
    }

    .mq-uact-status-on {
        background: #ecfdf5;
        color: #059669;
        border-color: #a7f3d0;
    }
    .mq-uact-status-on:hover:not(:disabled) {
        background: #059669;
        color: #ffffff;
        border-color: #059669;
    }

    .mq-uact-status-off {
        background: #fffbeb;
        color: #d97706;
        border-color: #fde68a;
    }
    .mq-uact-status-off:hover:not(:disabled) {
        background: #d97706;
        color: #ffffff;
        border-color: #d97706;
    }

    .mq-uact-edit {
        background: #eff6ff;
        color: #0284c7;
        border-color: #bae6fd;
    }
    .mq-uact-edit:hover {
        background: #0284c7;
        color: #ffffff;
        border-color: #0284c7;
    }

    .mq-uact-del {
        background: #fff1f2;
        color: #e11d48;
        border-color: #fecdd3;
    }
    .mq-uact-del:hover:not(:disabled) {
        background: #e11d48;
        color: #ffffff;
        border-color: #e11d48;
    }

    .mq-uact-btn:disabled {
        opacity: 0.4;
        cursor: not-allowed;
    }

    .mq-uact-btn[data-utip]::after {
        content: attr(data-utip);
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

    .mq-uact-btn[data-utip]:hover:not(:disabled)::after {
        opacity: 1;
        visibility: visible;
        transform: translateX(-50%) translateY(0);
    }

    /* Skeleton & Pagination */
    .mq-uskel {
        height: 14px;
        border-radius: 6px;
        background: linear-gradient(90deg, #edf2f4 25%, #f8fafb 50%, #edf2f4 75%);
        background-size: 200% 100%;
        animation: mqUShimmer 1.2s infinite;
    }

    @keyframes mqUShimmer {
        0% { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }

    .mq-ufooter-bar {
        padding: 13px 18px;
        background: #f9fbfb;
        border-top: 1px solid #e6eff0;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .mq-upage-pills {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 4px;
    }

    .mq-upage-btn {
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

    .mq-upage-btn:hover:not(:disabled) {
        border-color: #0f292e;
        background: #eef6f6;
        color: #0f292e;
    }

    .mq-upage-btn.active {
        background: #0f292e;
        border-color: #0f292e;
        color: #ffe58f;
    }

    .mq-upage-btn:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    #mqUserPhotoModal .modal-title {
        color: #ffffff !important;
    }
</style>

{{-- 1. Hero Header --}}
<div class="mq-users-hero d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3">
        <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
              style="width:46px;height:46px;background:rgba(212,175,55,0.2);color:#ffe58f;border:1.5px solid rgba(212,175,55,0.5);font-size:23px;">
            <i class="bx bx-group"></i>
        </span>
        <div>
            <h4>إدارة مستخدمي التطبيق</h4>
            <small style="color:rgba(255,255,255,0.84);font-size:12.5px;">
                بحث دقيق فوري وتعديل مباشر للصورة والصلاحية ورقم الهاتف وتفعيل الحسابات من نفس الشاشة
            </small>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('add.user') }}"
           class="btn btn-sm fw-bold px-3 py-2"
           style="background:#d4af37;color:#091c20;border-radius:10px;">
            <i class="bx bx-user-plus"></i> إضافة مستخدم جديد
        </a>
    </div>
</div>

{{-- 2. Interactive Filter KPIs --}}
<div class="mq-users-kpis" id="mqUsersKpiGrid">
    <div class="mq-ukpi-card {{ $initialFilter === 'all' ? 'is-active' : '' }}" data-ufilter="all">
        <div>
            <div class="small text-muted fw-bold">إجمالي المستخدمين</div>
            <div class="mq-ukpi-num" id="mqUCountAll">{{ $uCounts['all'] ?? 0 }}</div>
        </div>
        <span class="mq-ukpi-icon" style="background:#eef6f6;color:#0f292e;">
            <i class="bx bx-group"></i>
        </span>
    </div>

    <div class="mq-ukpi-card {{ $initialFilter === 'online' ? 'is-active' : '' }}" data-ufilter="online">
        <div>
            <div class="small text-muted fw-bold">متواجدون الآن</div>
            <div class="mq-ukpi-num" style="color:#059669;" id="mqUCountOnline">{{ $uCounts['online'] ?? 0 }}</div>
        </div>
        <span class="mq-ukpi-icon" style="background:#ecfdf5;color:#059669;">
            <i class="bx bx-broadcast"></i>
        </span>
    </div>

    <div class="mq-ukpi-card {{ $initialFilter === 'inactive' ? 'is-active' : '' }}" data-ufilter="inactive">
        <div>
            <div class="small text-muted fw-bold">بانتظار التفعيل</div>
            <div class="mq-ukpi-num" style="color:#d97706;" id="mqUCountInactive">{{ $uCounts['inactive'] ?? 0 }}</div>
        </div>
        <span class="mq-ukpi-icon" style="background:#fffbeb;color:#d97706;">
            <i class="bx bx-user-plus"></i>
        </span>
    </div>

    <div class="mq-ukpi-card {{ $initialFilter === 'active' ? 'is-active' : '' }}" data-ufilter="active">
        <div>
            <div class="small text-muted fw-bold">المفعّلون</div>
            <div class="mq-ukpi-num text-success" id="mqUCountActive">{{ $uCounts['active'] ?? 0 }}</div>
        </div>
        <span class="mq-ukpi-icon" style="background:#ecfdf5;color:#059669;">
            <i class="bx bx-user-check"></i>
        </span>
    </div>

    <div class="mq-ukpi-card {{ $initialFilter === 'admins' ? 'is-active' : '' }}" data-ufilter="admins">
        <div>
            <div class="small text-muted fw-bold">مديرو النظام</div>
            <div class="mq-ukpi-num" style="color:#8a6508;" id="mqUCountAdmins">{{ $uCounts['admins'] ?? 0 }}</div>
        </div>
        <span class="mq-ukpi-icon" style="background:#fef9e7;color:#b8860b;">
            <i class="bx bx-shield-quarter"></i>
        </span>
    </div>

    <div class="mq-ukpi-card {{ $initialFilter === 'has_token' ? 'is-active' : '' }}" data-ufilter="has_token">
        <div>
            <div class="small text-muted fw-bold">إشعارات مفعّلة</div>
            <div class="mq-ukpi-num text-primary" id="mqUCountTokens">{{ $uCounts['has_token'] ?? 0 }}</div>
        </div>
        <span class="mq-ukpi-icon" style="background:#eff6ff;color:#0284c7;">
            <i class="bx bx-bell"></i>
        </span>
    </div>
</div>

{{-- 3. Main Users Workspace --}}
<div class="mq-users-card">
    {{-- Search & View Controls --}}
    <div class="mq-users-toolbar">
        <div class="mq-usearch-box">
            <i class="bx bx-search mq-usearch-icon"></i>
            <input type="text"
                   class="form-control"
                   id="mqUserSearchInput"
                   placeholder="ابحث بدقة بالاسم، رقم الهاتف، البريد الإلكتروني، أو رقم الحساب..."
                   autocomplete="off">
            <button type="button" class="mq-usearch-clear d-none" id="mqUserClearSearchBtn" title="مسح البحث">
                <i class="bx bx-x-circle"></i>
            </button>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="form-check form-switch mb-0 me-1" title="تحميل الدفعة التالية تلقائياً عند النزول لأسفل القائمة">
                <input class="form-check-input" type="checkbox" id="mqUserLazySwitch" checked style="cursor:pointer;">
                <label class="form-check-label small fw-bold text-secondary" for="mqUserLazySwitch" style="cursor:pointer;">
                    تحميل تلقائي
                </label>
            </div>

            <div class="d-flex align-items-center gap-1">
                <label class="small text-muted fw-bold mb-0" for="mqUserPerPageSelect">عرض:</label>
                <select class="form-select form-select-sm w-auto fw-bold" id="mqUserPerPageSelect" style="border-radius:9px;">
                    <option value="25" selected>25 / صفحة</option>
                    <option value="50">50 / صفحة</option>
                    <option value="100">100 / صفحة</option>
                </select>
            </div>

            <button type="button" class="btn btn-sm btn-outline-secondary" id="mqUserRefreshBtn" style="border-radius:9px;" title="تحديث القائمة">
                <i class="bx bx-refresh fs-6 align-middle"></i>
            </button>
        </div>
    </div>

    {{-- Multi-Select Bulk Delete Banner --}}
    <div class="mq-ubulk-bar d-none" id="mqUserBulkBar">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge rounded-pill px-3 py-2" style="background:#0f292e;color:#ffe58f;font-size:12.5px;">
                <i class="bx bx-check-square align-middle"></i>
                المحدد للحذف: <strong id="mqUserSelectedCountText">0</strong>
            </span>

            <span class="small fw-bold text-dark d-none" id="mqUserSelectAllPrompt">
                — هل تريد <button type="button" class="btn btn-link btn-sm p-0 fw-bold text-decoration-underline" id="mqUserSelectAllFilteredBtn" style="color:#0f292e;font-size:12.5px;">تحديد كامل النتائج المطابقة (<span id="mqUserTotalMatchingSpan">0</span> مستخدم)</button>؟
            </span>

            <span class="badge bg-warning text-dark d-none" id="mqUserAllFilteredBadge">
                تم تحديد جميع النتائج المطابقة بالكامل (مع استثناء حسابك الحالي)
            </span>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" class="btn btn-sm btn-outline-dark fw-bold" id="mqUserClearSelectionBtn" style="border-radius:8px;">
                إلغاء التحديد
            </button>
            <button type="button" class="btn btn-sm btn-danger fw-bold px-3" id="mqUserDeleteSelectedBtn" style="border-radius:8px;">
                <i class="bx bx-trash"></i> حذف المحدد (<span id="mqUserDeleteBtnCount">0</span>)
            </button>
        </div>
    </div>

    {{-- Responsive Table --}}
    <div class="table-responsive">
        <table id="mqUsersTable" class="table mq-users-table align-middle" style="width:100%">
            <thead>
                <tr>
                    <th class="mq-ucb-cell" title="تحديد / إلغاء تحديد المعروض">
                        <input type="checkbox" class="form-check-input" id="mqUserMasterCb" aria-label="تحديد الكل">
                    </th>
                    <th style="width:66px;">#</th>
                    <th class="text-center" style="width:76px;">الصورة</th>
                    <th style="min-width:195px;">الاسم</th>
                    <th style="width:125px;">الصلاحية</th>
                    <th style="min-width:175px;">الهاتف (تعديل مباشر)</th>
                    <th style="min-width:165px;">البريد الإلكتروني</th>
                    <th class="text-center" style="min-width:195px;">التواجد والجهاز والشاشة</th>
                    <th class="text-center" style="width:126px;">الإجراء</th>
                </tr>
            </thead>
            <tbody id="mqUsersTbody"></tbody>
        </table>
    </div>

    {{-- Lazy Sentinel & Manual Load More --}}
    <div id="mqUserLazySentinel" class="text-center py-2 d-none" style="background:#fcfefe;border-top:1px dashed #e2ecee;">
        <button type="button" class="btn btn-sm btn-outline-dark fw-bold px-4" id="mqUserLoadMoreBtn" style="border-radius:999px;">
            <i class="bx bx-chevrons-down"></i> تحميل الدفعة التالية من المستخدمين
        </button>
        <div class="py-2 small fw-bold text-secondary d-none" id="mqUserLazySpinner">
            <span class="spinner-border spinner-border-sm me-1 align-middle" role="status"></span>
            جاري تحميل المزيد من المستخدمين...
        </div>
    </div>

    {{-- Numbered Pagination & Direct Page Jump --}}
    <div class="mq-ufooter-bar">
        <div class="small text-muted fw-bold" id="mqUserPaginationSummary">
            جاري تحميل المستخدمين...
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="mq-upage-pills" id="mqUserPaginationPills"></div>

            <div class="d-inline-flex align-items-center gap-1 ms-1" id="mqUserJumpWrap">
                <span class="small text-muted">صفحة:</span>
                <input type="number"
                       min="1"
                       class="form-control form-control-sm text-center fw-bold"
                       id="mqUserJumpInput"
                       style="width:64px;border-radius:8px;"
                       placeholder="1">
                <button type="button" class="btn btn-sm btn-dark" id="mqUserJumpBtn" style="background:#0f292e;border-radius:8px;">
                    انتقال
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Shared Hidden File Input for 1-Click Inline User Photo Upload --}}
<input type="file" id="mqSharedUserPhotoInput" class="d-none" accept="image/jpeg,image/png,image/webp,image/gif">

{{-- In-Page User Photo Preview & Quick Replace/Remove Modal --}}
<div class="modal fade" id="mqUserPhotoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:430px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius:18px;overflow:hidden;">
            <div class="modal-header text-white" style="background:linear-gradient(135deg,#0d262b 0%,#1b5155 100%);border-bottom:2.5px solid #d4af37;">
                <div class="min-w-0">
                    <h6 class="modal-title fw-bold mb-0 text-truncate" id="mqPhotoModalUserName" style="color:#ffffff !important;font-size:15.5px;">
                        الصورة الشخصية
                    </h6>
                    <small style="color:rgba(255,255,255,0.84);font-size:11.5px;">معاينة وتعديل صورة المستخدم مباشرة في نفس الصفحة</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-4 border bg-light overflow-hidden"
                     style="width:220px;height:220px;box-shadow:0 8px 22px rgba(15,41,46,0.12);">
                    <img id="mqPhotoModalImg" src="" alt="preview" style="width:100%;height:100%;object-fit:cover;">
                </div>

                <div class="d-flex justify-content-center gap-2">
                    <button type="button"
                            class="btn btn-sm fw-bold px-3 py-2"
                            id="mqPhotoModalChangeBtn"
                            style="background:#0f292e;color:#ffe58f;border-radius:10px;">
                        <i class="bx bx-camera"></i> تغيير الصورة
                    </button>
                    <button type="button"
                            class="btn btn-sm btn-outline-danger fw-bold px-3 py-2"
                            id="mqPhotoModalDeleteBtn"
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
    const FETCH_URL = @json(route('all.users'));
    const USERS_BASE_URL = @json(url('/users'));
    const BULK_DELETE_URL = @json(route('users.bulk.delete'));
    const CSRF_TOKEN = @json(csrf_token());

    let currentFilter = @json($initialFilter);
    let searchQuery = '';
    let currentPage = 1;
    let highestLoadedPage = 1;
    let lastPage = 1;
    let perPage = 25;
    let totalMatching = 0;
    let isFetching = false;
    let activeAbortCtrl = null;

    const loadedUsersById = new Map();
    let loadedOrderedIds = [];
    let lastClickedCbId = null;

    const selectedIds = new Set();
    let selectAllFilteredActive = false;
    let activePhotoUserId = null;
    let editingPhoneUserId = null;

    // DOM Elements
    const tbodyEl = document.getElementById('mqUsersTbody');
    const masterCbEl = document.getElementById('mqUserMasterCb');
    const searchInputEl = document.getElementById('mqUserSearchInput');
    const clearSearchBtn = document.getElementById('mqUserClearSearchBtn');
    const lazySwitchEl = document.getElementById('mqUserLazySwitch');
    const perPageSelectEl = document.getElementById('mqUserPerPageSelect');
    const refreshBtn = document.getElementById('mqUserRefreshBtn');

    const bulkBarEl = document.getElementById('mqUserBulkBar');
    const selectedCountTextEl = document.getElementById('mqUserSelectedCountText');
    const deleteSelectedBtn = document.getElementById('mqUserDeleteSelectedBtn');
    const deleteBtnCountEl = document.getElementById('mqUserDeleteBtnCount');
    const clearSelectionBtn = document.getElementById('mqUserClearSelectionBtn');
    const selectAllPromptEl = document.getElementById('mqUserSelectAllPrompt');
    const selectAllFilteredBtn = document.getElementById('mqUserSelectAllFilteredBtn');
    const totalMatchingSpanEl = document.getElementById('mqUserTotalMatchingSpan');
    const allFilteredBadgeEl = document.getElementById('mqUserAllFilteredBadge');

    const sentinelEl = document.getElementById('mqUserLazySentinel');
    const loadMoreBtn = document.getElementById('mqUserLoadMoreBtn');
    const lazySpinnerEl = document.getElementById('mqUserLazySpinner');

    const summaryEl = document.getElementById('mqUserPaginationSummary');
    const pillsEl = document.getElementById('mqUserPaginationPills');
    const jumpWrapEl = document.getElementById('mqUserJumpWrap');
    const jumpInputEl = document.getElementById('mqUserJumpInput');
    const jumpBtnEl = document.getElementById('mqUserJumpBtn');

    const fileInputEl = document.getElementById('mqSharedUserPhotoInput');
    const photoModalEl = document.getElementById('mqUserPhotoModal');
    const photoModalNameEl = document.getElementById('mqPhotoModalUserName');
    const photoModalImgEl = document.getElementById('mqPhotoModalImg');
    const photoModalChangeBtn = document.getElementById('mqPhotoModalChangeBtn');
    const photoModalDeleteBtn = document.getElementById('mqPhotoModalDeleteBtn');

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
        setTxt('mqUCountAll', counts.all);
        setTxt('mqUCountOnline', counts.online);
        setTxt('mqUCountInactive', counts.inactive);
        setTxt('mqUCountActive', counts.active);
        setTxt('mqUCountAdmins', counts.admins);
        setTxt('mqUCountTokens', counts.has_token);
    }

    function renderSkeletonRows(count) {
        let html = '';
        for (let i = 0; i < count; i++) {
            html +=
                '<tr>' +
                    '<td class="mq-ucb-cell"><div class="mq-uskel mx-auto" style="width:18px;height:18px;"></div></td>' +
                    '<td><div class="mq-uskel" style="width:34px;"></div></td>' +
                    '<td><div class="mq-uskel mx-auto" style="width:52px;height:52px;border-radius:12px;"></div></td>' +
                    '<td><div class="mq-uskel mb-1" style="width:72%;"></div><div class="mq-uskel" style="width:45%;height:10px;"></div></td>' +
                    '<td><div class="mq-uskel" style="width:88px;height:28px;border-radius:99px;"></div></td>' +
                    '<td><div class="mq-uskel" style="width:128px;height:28px;border-radius:8px;"></div></td>' +
                    '<td><div class="mq-uskel" style="width:80%;"></div></td>' +
                    '<td><div class="mq-uskel mx-auto" style="width:68px;height:22px;border-radius:99px;"></div></td>' +
                    '<td><div class="mq-uskel mx-auto" style="width:108px;height:32px;border-radius:10px;"></div></td>' +
                '</tr>';
        }
        return html;
    }

    function buildPhotoWidgetHtml(u, flashSaved) {
        const flashCls = flashSaved ? ' mq-saved-flash' : '';
        if (u.has_photo && u.photo_url) {
            return (
                '<div class="mq-uphoto-widget has-photo' + flashCls + '" data-drop-photo="' + u.id + '">' +
                    '<img src="' + esc(u.photo_url) + '" alt="' + esc(u.name) + '" class="mq-uphoto-thumb" loading="lazy" ' +
                         'data-open-photo-modal="' + u.id + '" title="اضغط لمعاينة أو تعديل صورة ' + esc(u.name) + '">' +
                    '<button type="button" class="mq-uphoto-cam" data-pick-photo="' + u.id + '" title="تغيير الصورة مباشرة">' +
                        '<i class="bx bx-camera"></i>' +
                    '</button>' +
                    '<span class="mq-uphoto-spinner"><i class="bx bx-loader-alt bx-spin"></i></span>' +
                '</div>'
            );
        }
        return (
            '<div class="mq-uphoto-widget no-photo' + flashCls + '" data-pick-photo="' + u.id + '" data-drop-photo="' + u.id + '" ' +
                 'title="اضغط لرفع صورة لـ ' + esc(u.name) + ' (أو اسحب الصورة هنا)">' +
                '<i class="bx bx-image-add"></i>' +
                '<span>صورة</span>' +
                '<span class="mq-uphoto-spinner"><i class="bx bx-loader-alt bx-spin"></i></span>' +
            '</div>'
        );
    }

    function buildPhoneCellInnerHtml(u, isEditing, flashSaved) {
        if (isEditing) {
            return (
                '<div class="mq-phone-editor-wrap" dir="ltr">' +
                    '<input type="tel" class="form-control mq-phone-input" id="mqPhoneInput_' + u.id + '" ' +
                           'value="' + esc(u.tel || '+965') + '" data-phone-input-for="' + u.id + '" placeholder="+965...">' +
                    '<button type="button" class="mq-phone-mini-btn bg-success text-white" data-save-phone="' + u.id + '" title="حفظ الرقم">' +
                        '<i class="bx bx-check"></i>' +
                    '</button>' +
                    '<button type="button" class="mq-phone-mini-btn bg-light text-secondary border" data-cancel-phone="' + u.id + '" title="إلغاء">' +
                        '<i class="bx bx-x"></i>' +
                    '</button>' +
                '</div>'
            );
        }

        const telDisplay = u.tel ? esc(u.tel) : 'إضافة رقم...';
        return (
            '<div class="mq-phone-display' + (flashSaved ? ' mq-saved-flash' : '') + '" data-start-edit-phone="' + u.id + '" title="اضغط لتعديل رقم الهاتف مباشرة">' +
                '<span class="mq-phone-text" dir="ltr">' + telDisplay + '</span>' +
                '<i class="bx bx-edit-alt mq-phone-edit-icon"></i>' +
            '</div>' +
            (u.tel2 ? '<div class="small text-muted mt-1" dir="ltr">' + esc(u.tel2) + '</div>' : '')
        );
    }

    function formatUserClockWestern(isoStr, fallbackClock) {
        if (!isoStr) return fallbackClock || '';
        const dt = new Date(isoStr);
        if (isNaN(dt.getTime())) return fallbackClock || '';
        let h = dt.getHours();
        const ampm = h >= 12 ? 'م' : 'ص';
        h = h % 12;
        if (h === 0) h = 12;
        const hh = h < 10 ? ('0' + h) : String(h);
        const mm = dt.getMinutes() < 10 ? ('0' + dt.getMinutes()) : String(dt.getMinutes());
        return hh + ':' + mm + ' ' + ampm;
    }

    function buildUserRowHtml(u) {
        const isChecked = !u.is_self && (selectAllFilteredActive || selectedIds.has(u.id));
        const isActive = (u.status === 'active');
        const isAdmin = (u.role === 'admin');

        const selfBadge = u.is_self
            ? ' <span class="badge bg-dark-subtle text-dark border" style="font-size:10px;">حسابك الحالي</span>'
            : '';

        const statusBadge = isActive
            ? '<span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:10.5px;">مفعّل</span>'
            : '<span class="badge bg-warning-subtle text-dark border border-warning-subtle" style="font-size:10.5px;">بانتظار التفعيل</span>';

        const pushBadge = u.has_push_token
            ? '<span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" style="font-size:10px;">إشعارات مفعّلة</span>'
            : '<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1" style="font-size:10px;">غير مفعّلة</span>';

        let deviceSessionHtml = '';
        if (u.has_active_session) {
            const platIcon = (u.device_platform === 'ios') ? 'bxl-apple' : ((u.device_platform === 'android') ? 'bxl-android' : 'bx-mobile-alt');
            const seenTip = u.device_last_seen ? ('آخر نشاط: ' + esc(u.device_last_seen)) : 'جلسة نشطة حالياً';
            const localClk = formatUserClockWestern(u.last_seen_iso, u.clock_time);

            let livePresencePill = '';
            if (u.presence_state === 'online') {
                livePresencePill =
                    '<div class="mb-1">' +
                        '<span class="badge rounded-pill" style="background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;font-size:10.5px;">' +
                            '<span class="d-inline-block rounded-circle me-1" style="width:7px;height:7px;background:#10b981;vertical-align:middle;"></span>' +
                            'متصل الآن' + (localClk ? (' • ' + esc(localClk)) : '') +
                        '</span>' +
                    '</div>';
            } else if (u.presence_state === 'idle') {
                livePresencePill =
                    '<div class="mb-1">' +
                        '<span class="badge rounded-pill" style="background:#fffbeb;color:#b45309;border:1px solid #fde68a;font-size:10.5px;">' +
                            '<span class="d-inline-block rounded-circle me-1" style="width:7px;height:7px;background:#f59e0b;vertical-align:middle;"></span>' +
                            esc(u.presence_label || 'نشط قبل قليل') + (localClk ? (' • ' + esc(localClk)) : '') +
                        '</span>' +
                    '</div>';
            } else if (localClk || u.ago_human) {
                livePresencePill =
                    '<div class="small text-muted mb-1" style="font-size:10.5px;" title="' + seenTip + '">' +
                        '<i class="bx bx-time-five align-middle"></i> ' +
                        (localClk ? ('الساعة ' + esc(localClk)) : '') +
                        (u.ago_human ? (' (' + esc(u.ago_human) + ')') : '') +
                    '</div>';
            }

            const screenHtml = u.current_screen
                ? '<div class="mb-1">' +
                      '<span class="badge" style="background:#eef6f6;color:#0f292e;border:1px solid #cbe0e2;font-size:10.5px;">' +
                          '<i class="bx bx-window-open align-middle text-success"></i> ' +
                          (u.presence_state === 'online' ? 'يتصفح: ' : 'الشاشة: ') + esc(u.current_screen) +
                      '</span>' +
                  '</div>'
                : '';

            deviceSessionHtml =
                livePresencePill +
                screenHtml +
                '<div class="d-inline-flex align-items-center justify-content-center gap-1 mb-1">' +
                    '<span class="badge bg-dark-subtle text-dark border px-2 py-1 text-truncate" style="max-width:150px;font-size:10.5px;" title="' + esc(u.device_name) + ' • ' + seenTip + '">' +
                        '<i class="bx ' + platIcon + ' align-middle"></i> ' + esc(u.device_name) +
                    '</span>' +
                    '<button type="button" class="btn btn-sm btn-outline-danger p-0 d-inline-flex align-items-center justify-content-center" ' +
                            'style="width:22px;height:22px;border-radius:6px;" ' +
                            'data-revoke-session="' + u.id + '" title="إخراج الجهاز وإنهاء الجلسة فوراً">' +
                        '<i class="bx bx-log-out-circle" style="font-size:13.5px;"></i>' +
                    '</button>' +
                '</div>';
        } else {
            deviceSessionHtml = '<div class="small text-muted mb-1" style="font-size:11px;">لا يوجد جهاز متصل</div>';
        }

        const switchWarnBadge = (Number(u.switches_24h || 0) >= 3)
            ? '<div class="mt-1"><span class="badge bg-warning text-dark" style="font-size:10px;" title="تم تبديل الأجهزة على هذا الحساب عدة مرات خلال 24 ساعة">' +
                  '<i class="bx bx-error"></i> تبديل أجهزة (' + Number(u.switches_24h) + '/24س)' +
              '</span></div>'
            : '';

        return (
            '<tr id="mqUserRow_' + u.id + '" data-user-id="' + u.id + '" class="' + (isChecked ? 'is-selected' : '') + '">' +
                '<td class="mq-ucb-cell" data-ucb-cell="' + u.id + '">' +
                    '<input type="checkbox" class="form-check-input mq-user-row-cb" data-id="' + u.id + '" ' +
                        (isChecked ? 'checked ' : '') +
                        (u.is_self ? 'disabled title="لا يمكن حذف حسابك الحالي"' : '') + '>' +
                '</td>' +
                '<td class="text-muted fw-bold">#' + u.id + '</td>' +
                '<td class="text-center" id="mqUserPhotoTd_' + u.id + '">' +
                    buildPhotoWidgetHtml(u, false) +
                '</td>' +
                '<td>' +
                    '<div class="fw-bold text-dark">' + esc(u.name || '—') + selfBadge + '</div>' +
                    '<div class="mt-1 d-flex align-items-center gap-1 flex-wrap">' +
                        statusBadge +
                        (u.created_at ? '<small class="text-muted" style="font-size:11px;">• ' + esc(u.created_at) + '</small>' : '') +
                    '</div>' +
                '</td>' +
                '<td>' +
                    '<select class="mq-role-select ' + (isAdmin ? 'is-admin' : '') + '" ' +
                            'data-role-select="' + u.id + '" ' +
                            (u.is_self ? 'disabled title="لا يمكن تغيير صلاحية حسابك الحالي"' : 'title="تغيير الصلاحية مباشرة"') + '>' +
                        '<option value="user" ' + (!isAdmin ? 'selected' : '') + '>مستخدم</option>' +
                        '<option value="admin" ' + (isAdmin ? 'selected' : '') + '>مدير</option>' +
                    '</select>' +
                '</td>' +
                '<td id="mqUserPhoneTd_' + u.id + '">' +
                    buildPhoneCellInnerHtml(u, editingPhoneUserId === u.id, false) +
                '</td>' +
                '<td>' +
                    (u.email
                        ? '<span class="small fw-bold text-secondary" dir="ltr">' + esc(u.email) + '</span>'
                        : '<span class="text-muted small">—</span>') +
                '</td>' +
                '<td class="text-center">' + deviceSessionHtml + '<div>' + pushBadge + '</div>' + switchWarnBadge + '</td>' +
                '<td class="mq-uact-td">' +
                    '<div class="mq-uact-dock">' +
                        '<button type="button" ' +
                                'class="mq-uact-btn ' + (isActive ? 'mq-uact-status-on' : 'mq-uact-status-off') + '" ' +
                                'data-toggle-status="' + u.id + '" ' +
                                'data-utip="' + (isActive ? 'مفعّل (اضغط للإيقاف)' : 'غير مفعّل (اضغط للتفعيل)') + '" ' +
                                (u.is_self ? 'disabled' : '') + '>' +
                            '<i class="bx ' + (isActive ? 'bx-user-check' : 'bx-user-x') + '"></i>' +
                        '</button>' +
                        '<a href="' + esc(u.edit_url) + '" class="mq-uact-btn mq-uact-edit" data-utip="تعديل كامل">' +
                            '<i class="bx bx-edit-alt"></i>' +
                        '</a>' +
                        '<button type="button" class="mq-uact-btn mq-uact-del" data-delete-user="' + u.id + '" ' +
                                'data-utip="حذف نهائي" ' + (u.is_self ? 'disabled' : '') + '>' +
                            '<i class="bx bx-trash"></i>' +
                        '</button>' +
                    '</div>' +
                '</td>' +
            '</tr>'
        );
    }

    function refreshSingleUserRowDOM(u, flashType) {
        loadedUsersById.set(u.id, u);
        const existingTr = document.getElementById('mqUserRow_' + u.id);
        if (!existingTr) return;

        existingTr.outerHTML = buildUserRowHtml(u);

        if (flashType === 'photo') {
            const photoTd = document.getElementById('mqUserPhotoTd_' + u.id);
            if (photoTd) photoTd.innerHTML = buildPhotoWidgetHtml(u, true);
        } else if (flashType === 'phone') {
            const phoneTd = document.getElementById('mqUserPhoneTd_' + u.id);
            if (phoneTd) phoneTd.innerHTML = buildPhoneCellInnerHtml(u, false, true);
        }
    }

    function getSelectableLoadedIds() {
        return loadedOrderedIds.filter(function (id) {
            const u = loadedUsersById.get(id);
            return u && !u.is_self;
        });
    }

    function updateSelectionUI() {
        const selectableLoaded = getSelectableLoadedIds();
        const allLoadedChecked = selectableLoaded.length > 0 && selectableLoaded.every(function (id) {
            return selectAllFilteredActive || selectedIds.has(id);
        });

        if (masterCbEl) {
            masterCbEl.checked = allLoadedChecked;
            masterCbEl.indeterminate = !allLoadedChecked && selectedIds.size > 0;
        }

        const selfInLoaded = loadedOrderedIds.some(function (id) {
            const u = loadedUsersById.get(id);
            return u && u.is_self;
        });
        const maxDeletableMatching = Math.max(0, totalMatching - (selfInLoaded ? 1 : 0));
        const effectiveCount = selectAllFilteredActive ? maxDeletableMatching : selectedIds.size;

        if (effectiveCount > 0) {
            bulkBarEl.classList.remove('d-none');
            selectedCountTextEl.textContent = String(effectiveCount);
            deleteBtnCountEl.textContent = String(effectiveCount);

            if (!selectAllFilteredActive && allLoadedChecked && maxDeletableMatching > selectableLoaded.length) {
                selectAllPromptEl.classList.remove('d-none');
                totalMatchingSpanEl.textContent = String(maxDeletableMatching);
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
            summaryEl.textContent = 'لا يوجد مستخدمون مطابقون للبحث أو التصفية الحالية';
        } else if (highestLoadedPage > currentPage) {
            summaryEl.textContent = 'معروض حالياً ' + shownCount + ' مستخدم (صفحات ' + currentPage + '–' + highestLoadedPage + ') من إجمالي ' + totalMatching;
        } else {
            summaryEl.textContent = 'عرض ' + pg.from + '–' + pg.to + ' من إجمالي ' + totalMatching + ' مستخدم (صفحة ' + pg.current_page + ' من ' + lastPage + ')';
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

        html += '<button type="button" class="mq-upage-btn" data-goto-page="1" ' + (activePg <= 1 ? 'disabled' : '') + ' title="الصفحة الأولى">«</button>';
        html += '<button type="button" class="mq-upage-btn" data-goto-page="' + Math.max(1, activePg - 1) + '" ' + (activePg <= 1 ? 'disabled' : '') + ' title="السابق">‹</button>';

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
            html += '<button type="button" class="mq-upage-btn ' + (p === activePg ? 'active' : '') + '" data-goto-page="' + p + '">' + p + '</button>';
            prev = p;
        });

        html += '<button type="button" class="mq-upage-btn" data-goto-page="' + Math.min(lastPage, activePg + 1) + '" ' + (activePg >= lastPage ? 'disabled' : '') + ' title="التالي">›</button>';
        html += '<button type="button" class="mq-upage-btn" data-goto-page="' + lastPage + '" ' + (activePg >= lastPage ? 'disabled' : '') + ' title="الصفحة الأخيرة">»</button>';

        pillsEl.innerHTML = html;
    }

    function fetchUsersPage(targetPage, appendMode) {
        if (isFetching && appendMode) return;

        if (!appendMode && activeAbortCtrl) {
            try { activeAbortCtrl.abort(); } catch (e) {}
        }

        isFetching = true;
        activeAbortCtrl = (typeof AbortController === 'function') ? new AbortController() : null;
        editingPhoneUserId = null;

        if (appendMode) {
            if (loadMoreBtn) loadMoreBtn.classList.add('d-none');
            if (lazySpinnerEl) lazySpinnerEl.classList.remove('d-none');
        } else {
            currentPage = targetPage;
            highestLoadedPage = targetPage;
            loadedUsersById.clear();
            loadedOrderedIds = [];
            tbodyEl.innerHTML = renderSkeletonRows(Math.min(perPage, 8));
        }

        const params = new URLSearchParams({
            ajax: '1',
            page: String(targetPage),
            per_page: String(perPage),
            filter: currentFilter,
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
                items.forEach(function (u) {
                    if (!loadedUsersById.has(u.id)) {
                        loadedUsersById.set(u.id, u);
                        loadedOrderedIds.push(u.id);
                        appendHtml += buildUserRowHtml(u);
                    }
                });
                tbodyEl.insertAdjacentHTML('beforeend', appendHtml);
            } else {
                currentPage = Number(data.pagination.current_page || targetPage);
                highestLoadedPage = currentPage;
                if (items.length === 0) {
                    tbodyEl.innerHTML =
                        '<tr><td colspan="9" class="text-center py-5">' +
                            '<i class="bx bx-user-x fs-1 text-secondary d-block mb-2"></i>' +
                            '<div class="fw-bold text-dark">لا يوجد مستخدمون مطابقون</div>' +
                            '<small class="text-muted">جرّب تعديل كلمة البحث أو اختيار قسم آخر من الأعلى</small>' +
                        '</td></tr>';
                } else {
                    let rowsHtml = '';
                    items.forEach(function (u) {
                        loadedUsersById.set(u.id, u);
                        loadedOrderedIds.push(u.id);
                        rowsHtml += buildUserRowHtml(u);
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
                tbodyEl.innerHTML = '<tr><td colspan="9" class="text-center text-danger py-4 fw-bold">تعذّر تحميل قائمة المستخدمين، يرجى المحاولة مجدداً.</td></tr>';
            }
        });
    }

    // ================= Inline Quick Updates (Role, Phone, Status) =================

    function sendQuickUpdate(userId, payload, onSuccess, onError) {
        fetch(USERS_BASE_URL + '/' + userId + '/quick-update', {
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

    function openInlinePhoneEditor(userId) {
        const prevId = editingPhoneUserId;
        editingPhoneUserId = userId;
        if (prevId && prevId !== userId && loadedUsersById.has(prevId)) {
            const prevTd = document.getElementById('mqUserPhoneTd_' + prevId);
            if (prevTd) prevTd.innerHTML = buildPhoneCellInnerHtml(loadedUsersById.get(prevId), false, false);
        }

        const u = loadedUsersById.get(userId);
        const td = document.getElementById('mqUserPhoneTd_' + userId);
        if (!u || !td) return;

        td.innerHTML = buildPhoneCellInnerHtml(u, true, false);
        const inp = document.getElementById('mqPhoneInput_' + userId);
        if (inp) {
            inp.focus();
            inp.select();
        }
    }

    function cancelInlinePhoneEditor(userId) {
        if (editingPhoneUserId === userId) editingPhoneUserId = null;
        const u = loadedUsersById.get(userId);
        const td = document.getElementById('mqUserPhoneTd_' + userId);
        if (u && td) {
            td.innerHTML = buildPhoneCellInnerHtml(u, false, false);
        }
    }

    function saveInlinePhoneEditor(userId) {
        const inp = document.getElementById('mqPhoneInput_' + userId);
        if (!inp) return;
        const newTel = inp.value.trim();
        const u = loadedUsersById.get(userId);
        if (!newTel) {
            toast('warning', 'يرجى إدخال رقم الهاتف.');
            inp.focus();
            return;
        }
        if (u && newTel === (u.tel || '').trim()) {
            cancelInlinePhoneEditor(userId);
            return;
        }

        inp.disabled = true;
        sendQuickUpdate(
            userId,
            { field: 'phone', Tel: newTel },
            function (updatedUser) {
                editingPhoneUserId = null;
                refreshSingleUserRowDOM(updatedUser, 'phone');
            },
            function () {
                inp.disabled = false;
                inp.focus();
            }
        );
    }

    // ================= Inline User Photo Upload / Preview / Delete =================

    function uploadUserPhoto(userId, file) {
        if (!file || !userId) return;
        if (!file.type || file.type.indexOf('image/') !== 0) {
            toast('warning', 'يرجى اختيار ملف صورة صالح (JPG, PNG, WEBP).');
            return;
        }
        if (file.size > 6 * 1024 * 1024) {
            toast('warning', 'حجم الصورة يجب ألا يتجاوز 6 ميجابايت.');
            return;
        }

        const photoTd = document.getElementById('mqUserPhotoTd_' + userId);
        const widget = photoTd ? photoTd.querySelector('.mq-uphoto-widget') : null;
        if (widget) widget.classList.add('is-uploading');
        if (photoModalChangeBtn) photoModalChangeBtn.disabled = true;

        const fd = new FormData();
        fd.append('photo', file);

        fetch(USERS_BASE_URL + '/' + userId + '/quick-photo', {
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
                refreshSingleUserRowDOM(data.item, 'photo');
                if (photoModalImgEl && Number(activePhotoUserId) === Number(userId)) {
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

    // ================= Bulk & Single Delete =================

    function executeUsersDelete(payload) {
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
                fetchUsersPage(1, false);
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
        const pickPhotoBtn = e.target.closest('[data-pick-photo]');
        if (pickPhotoBtn) {
            e.preventDefault();
            e.stopPropagation();
            activePhotoUserId = Number(pickPhotoBtn.getAttribute('data-pick-photo'));
            fileInputEl.value = '';
            fileInputEl.click();
            return;
        }

        // 2. Open Photo Preview Modal
        const openModalTrigger = e.target.closest('[data-open-photo-modal]');
        if (openModalTrigger) {
            e.preventDefault();
            const uid = Number(openModalTrigger.getAttribute('data-open-photo-modal'));
            const u = loadedUsersById.get(uid);
            if (!u || !u.photo_url) return;
            activePhotoUserId = uid;
            if (photoModalNameEl) photoModalNameEl.textContent = u.name || 'الصورة الشخصية';
            if (photoModalImgEl) photoModalImgEl.src = u.photo_url;
            const m = getPhotoModal();
            if (m) m.show();
            return;
        }

        // 3. Start Inline Phone Edit
        const startPhoneBtn = e.target.closest('[data-start-edit-phone]');
        if (startPhoneBtn) {
            e.preventDefault();
            openInlinePhoneEditor(Number(startPhoneBtn.getAttribute('data-start-edit-phone')));
            return;
        }

        // 4. Save Inline Phone
        const savePhoneBtn = e.target.closest('[data-save-phone]');
        if (savePhoneBtn) {
            e.preventDefault();
            saveInlinePhoneEditor(Number(savePhoneBtn.getAttribute('data-save-phone')));
            return;
        }

        // 5. Cancel Inline Phone
        const cancelPhoneBtn = e.target.closest('[data-cancel-phone]');
        if (cancelPhoneBtn) {
            e.preventDefault();
            cancelInlinePhoneEditor(Number(cancelPhoneBtn.getAttribute('data-cancel-phone')));
            return;
        }

        // 6. Toggle Active / Inactive Status
        const toggleStatusBtn = e.target.closest('[data-toggle-status]');
        if (toggleStatusBtn && !toggleStatusBtn.disabled) {
            e.preventDefault();
            const uid = Number(toggleStatusBtn.getAttribute('data-toggle-status'));
            const u = loadedUsersById.get(uid);
            if (!u) return;
            const nextStatus = u.status === 'active' ? 'inactive' : 'active';
            toggleStatusBtn.disabled = true;
            sendQuickUpdate(
                uid,
                { field: 'status', status: nextStatus },
                function (updatedUser) {
                    refreshSingleUserRowDOM(updatedUser, 'status');
                },
                function () {
                    toggleStatusBtn.disabled = false;
                }
            );
            return;
        }

        // 6b. Remote Revoke Active Mobile Device Session
        const revokeSessionBtn = e.target.closest('[data-revoke-session]');
        if (revokeSessionBtn && !revokeSessionBtn.disabled) {
            e.preventDefault();
            const uid = Number(revokeSessionBtn.getAttribute('data-revoke-session'));
            const u = loadedUsersById.get(uid);
            const lbl = u && u.name ? ('«' + esc(u.name) + '»') : ('#' + uid);
            const devLbl = u && u.device_name ? (' (' + esc(u.device_name) + ')') : '';
            confirmDangerAction(
                'إنهاء جلسة الجهاز المتصل',
                'هل تريد تسجيل الخروج إجبارياً من الجهاز المتصل' + devLbl + ' لحساب ' + lbl + '؟',
                'نعم، أنهِ الجلسة فوراً',
                function () {
                    revokeSessionBtn.disabled = true;
                    sendQuickUpdate(
                        uid,
                        { field: 'revoke_session' },
                        function (updatedUser) {
                            refreshSingleUserRowDOM(updatedUser, 'status');
                        },
                        function () {
                            revokeSessionBtn.disabled = false;
                        }
                    );
                }
            );
            return;
        }

        // 7. Single User Delete
        const delUserBtn = e.target.closest('[data-delete-user]');
        if (delUserBtn && !delUserBtn.disabled) {
            e.preventDefault();
            const uid = Number(delUserBtn.getAttribute('data-delete-user'));
            const u = loadedUsersById.get(uid);
            const lbl = u && u.name ? ('«' + esc(u.name) + '»') : ('#' + uid);
            confirmDangerAction(
                'تأكيد حذف المستخدم نهائياً',
                '<div style="color:#b91c1c;font-weight:700;">تنبيه: سيتم حذف حساب ' + lbl + ' نهائياً مع جلساته وإشعاراته ولا يمكن استرجاعه!</div>',
                'نعم، احذف الحساب نهائياً',
                function () {
                    executeUsersDelete({ mode: 'selected', ids: [uid] });
                }
            );
            return;
        }

        // 8. Row Checkbox Cell Click
        const cbCell = e.target.closest('[data-ucb-cell]');
        if (cbCell && !e.target.classList.contains('mq-user-row-cb')) {
            const cb = cbCell.querySelector('.mq-user-row-cb');
            if (cb && !cb.disabled) {
                cb.checked = !cb.checked;
                handleUserCheckboxToggle(cb, e.shiftKey);
            }
            return;
        }

        if (e.target.classList.contains('mq-user-row-cb') && !e.target.disabled) {
            handleUserCheckboxToggle(e.target, e.shiftKey);
        }
    });

    // Inline Role Change Delegation
    tbodyEl.addEventListener('change', function (e) {
        const roleSel = e.target.closest('[data-role-select]');
        if (!roleSel) return;
        const uid = Number(roleSel.getAttribute('data-role-select'));
        const u = loadedUsersById.get(uid);
        const newRole = roleSel.value === 'admin' ? 'admin' : 'user';
        roleSel.disabled = true;

        sendQuickUpdate(
            uid,
            { field: 'role', role: newRole },
            function (updatedUser) {
                refreshSingleUserRowDOM(updatedUser, 'role');
            },
            function () {
                roleSel.disabled = false;
                if (u) roleSel.value = u.role;
            }
        );
    });

    // Enter / Escape inside Inline Phone Input
    tbodyEl.addEventListener('keydown', function (e) {
        const phoneInp = e.target.closest('[data-phone-input-for]');
        if (!phoneInp) return;
        const uid = Number(phoneInp.getAttribute('data-phone-input-for'));
        if (e.key === 'Enter') {
            e.preventDefault();
            saveInlinePhoneEditor(uid);
        } else if (e.key === 'Escape') {
            e.preventDefault();
            cancelInlinePhoneEditor(uid);
        }
    });

    // Drag & Drop Photo Support on Rows
    tbodyEl.addEventListener('dragover', function (e) {
        const zone = e.target.closest('[data-drop-photo]');
        if (!zone) return;
        e.preventDefault();
        zone.classList.add('is-dragover');
    });

    tbodyEl.addEventListener('dragleave', function (e) {
        const zone = e.target.closest('[data-drop-photo]');
        if (zone) zone.classList.remove('is-dragover');
    });

    tbodyEl.addEventListener('drop', function (e) {
        const zone = e.target.closest('[data-drop-photo]');
        if (!zone) return;
        e.preventDefault();
        zone.classList.remove('is-dragover');
        const file = (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) ? e.dataTransfer.files[0] : null;
        if (!file) return;
        const uid = Number(zone.getAttribute('data-drop-photo'));
        activePhotoUserId = uid;
        uploadUserPhoto(uid, file);
    });

    fileInputEl.addEventListener('change', function () {
        const file = (fileInputEl.files && fileInputEl.files[0]) ? fileInputEl.files[0] : null;
        if (!file || !activePhotoUserId) return;
        uploadUserPhoto(activePhotoUserId, file);
    });

    if (photoModalChangeBtn) {
        photoModalChangeBtn.addEventListener('click', function () {
            if (!activePhotoUserId) return;
            fileInputEl.value = '';
            fileInputEl.click();
        });
    }

    if (photoModalDeleteBtn) {
        photoModalDeleteBtn.addEventListener('click', function () {
            if (!activePhotoUserId) return;
            const targetUid = activePhotoUserId;
            const u = loadedUsersById.get(targetUid);
            const uName = u && u.name ? ('«' + esc(u.name) + '»') : ('#' + targetUid);

            confirmDangerAction(
                'حذف الصورة الشخصية',
                'هل تريد حذف الصورة الشخصية للمستخدم ' + uName + '؟',
                'نعم، احذف الصورة',
                function () {
                    photoModalDeleteBtn.disabled = true;
                    fetch(USERS_BASE_URL + '/' + targetUid + '/delete-photo', {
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
                            refreshSingleUserRowDOM(data.item, 'photo');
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
        const u = loadedUsersById.get(id);
        if (u && u.is_self) return;

        if (checked) selectedIds.add(id);
        else selectedIds.delete(id);

        const tr = document.getElementById('mqUserRow_' + id);
        if (tr) {
            tr.classList.toggle('is-selected', checked);
            const cb = tr.querySelector('.mq-user-row-cb');
            if (cb && !cb.disabled) cb.checked = checked;
        }
    }

    function handleUserCheckboxToggle(cb, isShiftKey) {
        const id = Number(cb.getAttribute('data-id'));
        const checked = cb.checked;

        if (selectAllFilteredActive && !checked) {
            selectAllFilteredActive = false;
            getSelectableLoadedIds().forEach(function (lid) {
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
            getSelectableLoadedIds().forEach(function (id) {
                setRowCheckedUI(id, checked);
            });
            updateSelectionUI();
        });
    }

    if (selectAllFilteredBtn) {
        selectAllFilteredBtn.addEventListener('click', function () {
            selectAllFilteredActive = true;
            getSelectableLoadedIds().forEach(function (id) {
                setRowCheckedUI(id, true);
            });
            updateSelectionUI();
        });
    }

    if (clearSelectionBtn) {
        clearSelectionBtn.addEventListener('click', function () {
            selectedIds.clear();
            selectAllFilteredActive = false;
            getSelectableLoadedIds().forEach(function (id) {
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
                    'تأكيد الحذف الجماعي (' + count + ' مستخدم)',
                    '<div style="color:#b91c1c;font-weight:700;">تنبيه هام: سيتم حذف جميع الحسابات المطابقة للتصفية الحالية (' + count + ' مستخدم، باستثناء حسابك الحالي) نهائياً ولا يمكن التراجع!</div>',
                    'نعم، احذف (' + count + ') نهائياً',
                    function () {
                        executeUsersDelete({ mode: 'filtered', q: searchQuery, filter: currentFilter });
                    }
                );
            } else {
                const idsArr = Array.from(selectedIds);
                confirmDangerAction(
                    'تأكيد حذف المستخدمين المحددين (' + idsArr.length + ')',
                    '<div style="color:#b91c1c;font-weight:700;">سيتم حذف (' + idsArr.length + ') حساب مستخدم محدد نهائياً مع إشعاراته وجلساته ولا يمكن استرجاعها.</div>',
                    'نعم، احذف المحدد (' + idsArr.length + ')',
                    function () {
                        executeUsersDelete({ mode: 'selected', ids: idsArr });
                    }
                );
            }
        });
    }

    // ================= Search, Filter KPIs, Pagination, Auto Scroll =================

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
                fetchUsersPage(1, false);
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
                fetchUsersPage(1, false);
            }
        });
    }

    document.querySelectorAll('[data-ufilter]').forEach(function (card) {
        card.addEventListener('click', function () {
            const nextFilter = card.getAttribute('data-ufilter') || 'all';
            if (nextFilter === currentFilter) return;
            currentFilter = nextFilter;
            document.querySelectorAll('[data-ufilter]').forEach(function (c) {
                c.classList.toggle('is-active', c.getAttribute('data-ufilter') === currentFilter);
            });
            try {
                const url = new URL(window.location.href);
                if (currentFilter === 'all') url.searchParams.delete('filter');
                else url.searchParams.set('filter', currentFilter);
                window.history.replaceState({}, '', url.toString());
            } catch (e) {}
            selectedIds.clear();
            selectAllFilteredActive = false;
            fetchUsersPage(1, false);
        });
    });

    if (perPageSelectEl) {
        perPageSelectEl.addEventListener('change', function () {
            perPage = Number(perPageSelectEl.value) || 25;
            fetchUsersPage(1, false);
        });
    }

    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            fetchUsersPage(currentPage, false);
        });
    }

    if (pillsEl) {
        pillsEl.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-goto-page]');
            if (!btn || btn.disabled) return;
            const target = Number(btn.getAttribute('data-goto-page'));
            if (target >= 1 && target <= lastPage) {
                fetchUsersPage(target, false);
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
        fetchUsersPage(val, false);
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
                fetchUsersPage(highestLoadedPage + 1, true);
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
                    fetchUsersPage(highestLoadedPage + 1, true);
                }
            });
        }, { rootMargin: '180px' });

        observer.observe(sentinelEl);
    }

    // Initial load of Page 1
    fetchUsersPage(1, false);
});
</script>
@endsection
