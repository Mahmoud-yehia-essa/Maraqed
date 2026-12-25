@extends('admin.master_admin')
@section('admin')
@php
    $st = $stats ?? ['total_all' => 0, 'viewed_count' => 0, 'unviewed_count' => 0, 'deleted_view_count' => 0];
@endphp

<style>
    .mq-notif-hero {
        background: linear-gradient(135deg, #0f292e 0%, #19474c 65%, #235d61 100%);
        border-radius: 18px;
        padding: 18px 22px;
        color: #ffffff;
        border-bottom: 3px solid #d4af37;
        box-shadow: 0 10px 26px rgba(15, 41, 46, 0.12);
        margin-bottom: 18px;
    }

    .mq-notif-hero h4 {
        color: #ffffff !important;
        margin: 0;
        font-weight: 800;
        font-size: 19px;
    }

    .mq-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 12px;
        margin-bottom: 16px;
    }

    .mq-kpi-card {
        background: #ffffff;
        border: 1px solid #e2ecee;
        border-radius: 14px;
        padding: 12px 15px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        cursor: pointer;
        transition: all 0.18s ease;
        box-shadow: 0 3px 10px rgba(15, 41, 46, 0.04);
    }

    .mq-kpi-card:hover {
        transform: translateY(-1px);
        border-color: #9dc0c3;
    }

    .mq-kpi-card.is-active {
        border: 1.8px solid #0f292e;
        background: linear-gradient(135deg, #f5fbfb 0%, #fffdf5 100%);
        box-shadow: 0 6px 16px rgba(15, 41, 46, 0.09);
    }

    .mq-kpi-num {
        font-size: 21px;
        font-weight: 800;
        line-height: 1.15;
        color: #0f292e;
    }

    .mq-kpi-icon {
        width: 40px;
        height: 40px;
        border-radius: 11px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }

    .mq-main-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2ecee;
        box-shadow: 0 6px 22px rgba(15, 41, 46, 0.05);
        overflow: hidden;
    }

    .mq-toolbar {
        padding: 14px 18px;
        background: #f9fbfb;
        border-bottom: 1px solid #e6eff0;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .mq-search-box {
        position: relative;
        flex: 1 1 280px;
        max-width: 440px;
    }

    .mq-search-box input {
        padding-right: 36px;
        padding-left: 34px;
        border-radius: 11px;
        border: 1.4px solid #cfdce0;
        height: 39px;
        font-size: 13.5px;
    }

    .mq-search-box input:focus {
        border-color: #0f292e;
        box-shadow: 0 0 0 3px rgba(15, 41, 46, 0.1);
    }

    .mq-search-icon {
        position: absolute;
        right: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #64748b;
        font-size: 18px;
        pointer-events: none;
    }

    .mq-search-clear {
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

    .mq-search-clear:hover {
        color: #dc2626;
    }

    /* Bulk Selection Banner */
    .mq-bulk-bar {
        padding: 10px 18px;
        background: linear-gradient(90deg, #fffbeb 0%, #fef3c7 100%);
        border-bottom: 1px solid #f5d076;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    /* Table Styling */
    .mq-notif-table {
        margin-bottom: 0;
    }

    .mq-notif-table thead th {
        background: #f1f6f7;
        color: #0f292e;
        font-weight: 800;
        font-size: 12.5px;
        border-bottom: 2px solid #dce7e9;
        padding: 11px 12px;
        white-space: nowrap;
    }

    .mq-notif-table tbody td {
        padding: 11px 12px;
        vertical-align: middle;
        border-bottom: 1px solid #eef3f4;
        font-size: 13.5px;
    }

    .mq-notif-table tbody tr {
        transition: background-color 0.14s ease;
    }

    .mq-notif-table tbody tr:hover {
        background-color: #f8fbfb;
    }

    .mq-notif-table tbody tr.is-selected {
        background-color: #fffbeb !important;
    }

    .mq-cb-cell {
        width: 44px;
        text-align: center;
        cursor: pointer;
    }

    .mq-cb-cell .form-check-input {
        width: 18px;
        height: 18px;
        cursor: pointer;
        border-color: #94a3b8;
    }

    .mq-cb-cell .form-check-input:checked {
        background-color: #0f292e;
        border-color: #0f292e;
    }

    .mq-title-main {
        font-weight: 700;
        color: #0f292e;
        line-height: 1.45;
        cursor: pointer;
    }

    .mq-title-main:hover {
        color: #1d6b70;
        text-decoration: underline;
    }

    .mq-excerpt {
        font-size: 12px;
        color: #64748b;
        margin-top: 2px;
        line-height: 1.4;
    }

    /* Fixed Equal-Size Action Dock */
    .mq-act-dock {
        display: inline-grid;
        grid-template-columns: repeat(2, 32px);
        gap: 5px;
        padding: 3px 4px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
    }

    .mq-act-btn {
        width: 32px;
        height: 32px;
        border-radius: 7px;
        border: 1px solid transparent;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        padding: 0;
        cursor: pointer;
        transition: all 0.15s ease;
        background: transparent;
    }

    .mq-act-view {
        background: #eff6ff;
        color: #0284c7;
        border-color: #bae6fd;
    }
    .mq-act-view:hover {
        background: #0284c7;
        color: #ffffff;
        border-color: #0284c7;
    }

    .mq-act-del {
        background: #fff1f2;
        color: #e11d48;
        border-color: #fecdd3;
    }
    .mq-act-del:hover {
        background: #e11d48;
        color: #ffffff;
        border-color: #e11d48;
    }

    /* Skeleton Shimmer for Lazy Loading */
    .mq-skel {
        height: 14px;
        border-radius: 6px;
        background: linear-gradient(90deg, #edf2f4 25%, #f8fafb 50%, #edf2f4 75%);
        background-size: 200% 100%;
        animation: mqShimmer 1.2s infinite;
    }

    @keyframes mqShimmer {
        0% { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }

    /* Pagination & Lazy Load Footer */
    .mq-footer-bar {
        padding: 13px 18px;
        background: #f9fbfb;
        border-top: 1px solid #e6eff0;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .mq-page-pills {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 4px;
    }

    .mq-page-btn {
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

    .mq-page-btn:hover:not(:disabled) {
        border-color: #0f292e;
        background: #eef6f6;
        color: #0f292e;
    }

    .mq-page-btn.active {
        background: #0f292e;
        border-color: #0f292e;
        color: #ffe58f;
    }

    .mq-page-btn:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    #notificationDescription img {
        max-width: 100%;
        height: auto;
        max-height: 400px;
        object-fit: contain;
        display: block;
        margin: 0 auto 12px auto;
        border-radius: 10px;
    }

    #notificationModal .modal-title {
        color: #ffffff !important;
    }
</style>

{{-- 1. Hero Header --}}
<div class="mq-notif-hero d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3">
        <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
              style="width:46px;height:46px;background:rgba(212,175,55,0.2);color:#ffe58f;border:1.5px solid rgba(212,175,55,0.5);font-size:23px;">
            <i class="bx bx-bell"></i>
        </span>
        <div>
            <h4>سجل الإشعارات المرسلة</h4>
            <small style="color:rgba(255,255,255,0.82);font-size:12.5px;">
                استعراض سريع للرسائل مع البحث الفوري والتنقل بين الصفحات والحذف المتعدد
            </small>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('send.notification') }}"
           class="btn btn-sm fw-bold px-3 py-2"
           style="background:#d4af37;color:#091c20;border-radius:10px;">
            <i class="bx bx-send"></i> إرسال إشعار جديد
        </a>
        <a href="{{ route('scheduled.notifications') }}"
           class="btn btn-sm btn-outline-light px-3 py-2"
           style="border-radius:10px;">
            <i class="bx bx-time-five"></i> الإشعارات المجدولة
        </a>
        <button type="button"
                class="btn btn-sm btn-danger px-3 py-2 fw-bold"
                id="mqDeleteAllDbBtn"
                style="border-radius:10px;"
                {{ $st['total_all'] === 0 ? 'disabled' : '' }}>
            <i class="bx bx-trash"></i> حذف كل الإشعارات
        </button>
    </div>
</div>

{{-- 2. Interactive Status Filter KPIs --}}
<div class="mq-kpi-grid" id="mqStatusKpiGrid">
    <div class="mq-kpi-card is-active" data-status-filter="all">
        <div>
            <div class="small text-muted fw-bold">إجمالي كل الإشعارات</div>
            <div class="mq-kpi-num" id="mqStatTotalAll">{{ $st['total_all'] }}</div>
        </div>
        <span class="mq-kpi-icon" style="background:#eef6f6;color:#0f292e;">
            <i class="bx bx-layer"></i>
        </span>
    </div>

    <div class="mq-kpi-card" data-status-filter="yes">
        <div>
            <div class="small text-muted fw-bold">تمت مشاهدتها</div>
            <div class="mq-kpi-num text-success" id="mqStatViewed">{{ $st['viewed_count'] }}</div>
        </div>
        <span class="mq-kpi-icon" style="background:#ecfdf5;color:#059669;">
            <i class="bx bx-check-double"></i>
        </span>
    </div>

    <div class="mq-kpi-card" data-status-filter="no">
        <div>
            <div class="small text-muted fw-bold">لم تتم مشاهدتها بعد</div>
            <div class="mq-kpi-num text-dark" id="mqStatUnviewed">{{ $st['unviewed_count'] }}</div>
        </div>
        <span class="mq-kpi-icon" style="background:#f1f5f9;color:#334155;">
            <i class="bx bx-time"></i>
        </span>
    </div>

    <div class="mq-kpi-card" data-status-filter="deleted">
        <div>
            <div class="small text-muted fw-bold">محذوفة لدى المستخدم</div>
            <div class="mq-kpi-num text-danger" id="mqStatDeletedView">{{ $st['deleted_view_count'] }}</div>
        </div>
        <span class="mq-kpi-icon" style="background:#fff1f2;color:#e11d48;">
            <i class="bx bx-bell-off"></i>
        </span>
    </div>
</div>

{{-- 3. Main Notifications Workspace --}}
<div class="mq-main-card">
    {{-- Top Search, Per-Page, and Lazy-Scroll Controls --}}
    <div class="mq-toolbar">
        <div class="mq-search-box">
            <i class="bx bx-search mq-search-icon"></i>
            <input type="text"
                   class="form-control"
                   id="mqSearchInput"
                   placeholder="ابحث بعنوان الإشعار، نص الرسالة، أو اسم ورقم المستلم..."
                   autocomplete="off">
            <button type="button" class="mq-search-clear d-none" id="mqClearSearchBtn" title="مسح البحث">
                <i class="bx bx-x-circle"></i>
            </button>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="form-check form-switch mb-0 me-1" title="تحميل الدفعة التالية تلقائياً عند النزول لأسفل القائمة">
                <input class="form-check-input" type="checkbox" id="mqLazyScrollSwitch" checked style="cursor:pointer;">
                <label class="form-check-label small fw-bold text-secondary" for="mqLazyScrollSwitch" style="cursor:pointer;">
                    تحميل تلقائي
                </label>
            </div>

            <div class="d-flex align-items-center gap-1">
                <label class="small text-muted fw-bold mb-0" for="mqPerPageSelect">عرض:</label>
                <select class="form-select form-select-sm w-auto fw-bold" id="mqPerPageSelect" style="border-radius:9px;">
                    <option value="25" selected>25 / صفحة</option>
                    <option value="50">50 / صفحة</option>
                    <option value="100">100 / صفحة</option>
                </select>
            </div>

            <button type="button" class="btn btn-sm btn-outline-secondary" id="mqRefreshBtn" style="border-radius:9px;" title="تحديث القائمة">
                <i class="bx bx-refresh fs-6 align-middle"></i>
            </button>
        </div>
    </div>

    {{-- Dynamic Multi-Selection Action Bar --}}
    <div class="mq-bulk-bar d-none" id="mqBulkSelectionBar">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge rounded-pill px-3 py-2" style="background:#0f292e;color:#ffe58f;font-size:12.5px;">
                <i class="bx bx-check-square align-middle"></i>
                المحدد للحذف: <strong id="mqSelectedCountText">0</strong>
            </span>

            <span class="small fw-bold text-dark d-none" id="mqSelectAllFilteredPrompt">
                — هل تريد <button type="button" class="btn btn-link btn-sm p-0 fw-bold text-decoration-underline" id="mqSelectAllFilteredBtn" style="color:#0f292e;font-size:12.5px;">تحديد كامل النتائج المطابقة (<span id="mqTotalMatchingSpan">0</span> إشعار)</button>؟
            </span>

            <span class="badge bg-warning text-dark d-none" id="mqAllFilteredSelectedBadge">
                تم تحديد جميع النتائج المطابقة بالكامل
            </span>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" class="btn btn-sm btn-outline-dark fw-bold" id="mqClearSelectionBtn" style="border-radius:8px;">
                إلغاء التحديد
            </button>
            <button type="button" class="btn btn-sm btn-danger fw-bold px-3" id="mqDeleteSelectedBtn" style="border-radius:8px;">
                <i class="bx bx-trash"></i> حذف المحدد (<span id="mqDeleteSelectedBtnCount">0</span>)
            </button>
        </div>
    </div>

    {{-- Responsive Table --}}
    <div class="table-responsive">
        <table id="mqNotificationsTable" class="table mq-notif-table align-middle" style="width:100%">
            <thead>
                <tr>
                    <th class="mq-cb-cell" title="تحديد / إلغاء تحديد المعروض">
                        <input type="checkbox" class="form-check-input" id="mqMasterCheckbox" aria-label="تحديد الكل">
                    </th>
                    <th style="width:72px;">#</th>
                    <th>عنوان ومقتطف الإشعار</th>
                    <th style="min-width:190px;">تم الإرسال إلى</th>
                    <th style="width:150px;">وقت الإرسال</th>
                    <th style="width:135px;">حالة المشاهدة</th>
                    <th class="text-center" style="width:100px;">الإجراء</th>
                </tr>
            </thead>
            <tbody id="mqNotificationsTbody">
                {{-- Populated dynamically via AJAX & Lazy Loading --}}
            </tbody>
        </table>
    </div>

    {{-- Lazy Loading Sentinel & Load-More Button --}}
    <div id="mqLazySentinel" class="text-center py-2 d-none" style="background:#fcfefe;border-top:1px dashed #e2ecee;">
        <button type="button" class="btn btn-sm btn-outline-dark fw-bold px-4" id="mqLoadMoreBtn" style="border-radius:999px;">
            <i class="bx bx-chevrons-down"></i> تحميل الدفعة التالية من الإشعارات
        </button>
        <div class="py-2 small fw-bold text-secondary d-none" id="mqLazyLoadingSpinner">
            <span class="spinner-border spinner-border-sm me-1 align-middle" role="status"></span>
            جاري تحميل المزيد من الإشعارات...
        </div>
    </div>

    {{-- Numbered Pagination & Direct Page Jump Footer --}}
    <div class="mq-footer-bar">
        <div class="small text-muted fw-bold" id="mqPaginationSummary">
            جاري تحميل السجلات...
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="mq-page-pills" id="mqPaginationPills"></div>

            <div class="d-inline-flex align-items-center gap-1 ms-1" id="mqJumpPageWrap">
                <span class="small text-muted">صفحة:</span>
                <input type="number"
                       min="1"
                       class="form-control form-control-sm text-center fw-bold"
                       id="mqJumpPageInput"
                       style="width:64px;border-radius:8px;"
                       placeholder="1">
                <button type="button" class="btn btn-sm btn-dark" id="mqJumpPageBtn" style="background:#0f292e;border-radius:8px;">
                    انتقال
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Notification Rich Details Modal --}}
<div class="modal fade" id="notificationModal" tabindex="-1" aria-labelledby="notificationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius:16px;overflow:hidden;">
            <div class="modal-header text-white" style="background:linear-gradient(135deg,#0f292e,#1c5257);border-bottom:2.5px solid #d4af37;">
                <div class="min-w-0">
                    <h6 class="modal-title fw-bold mb-0" id="notificationModalLabel">تفاصيل الإشعار</h6>
                    <small style="color:rgba(255,255,255,0.8);font-size:11.5px;" id="notificationModalMeta"></small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <div class="modal-body p-4" id="notificationDescription" style="line-height:1.8;font-size:14.5px;"></div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">إغلاق</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const FETCH_URL = @json(route('all.notification'));
    const BULK_DELETE_URL = @json(route('notifications.bulk.delete'));
    const CSRF_TOKEN = @json(csrf_token());

    // State
    let currentPage = 1;
    let highestLoadedPage = 1;
    let lastPage = 1;
    let perPage = 25;
    let totalMatching = 0;
    let statusFilter = 'all';
    let searchQuery = '';
    let isFetching = false;
    let activeAbortCtrl = null;

    let loadedItemsById = new Map(); // id -> item object
    let loadedOrderedIds = [];       // current rendered order for Shift+Click range selection
    let lastClickedCheckboxId = null;

    const selectedIds = new Set();
    let selectAllFilteredActive = false;

    // DOM Elements
    const tbodyEl = document.getElementById('mqNotificationsTbody');
    const masterCbEl = document.getElementById('mqMasterCheckbox');
    const searchInputEl = document.getElementById('mqSearchInput');
    const clearSearchBtn = document.getElementById('mqClearSearchBtn');
    const perPageSelectEl = document.getElementById('mqPerPageSelect');
    const lazyScrollSwitchEl = document.getElementById('mqLazyScrollSwitch');
    const refreshBtn = document.getElementById('mqRefreshBtn');

    const bulkBarEl = document.getElementById('mqBulkSelectionBar');
    const selectedCountTextEl = document.getElementById('mqSelectedCountText');
    const deleteSelectedBtn = document.getElementById('mqDeleteSelectedBtn');
    const deleteSelectedBtnCountEl = document.getElementById('mqDeleteSelectedBtnCount');
    const clearSelectionBtn = document.getElementById('mqClearSelectionBtn');
    const selectAllFilteredPromptEl = document.getElementById('mqSelectAllFilteredPrompt');
    const selectAllFilteredBtn = document.getElementById('mqSelectAllFilteredBtn');
    const totalMatchingSpanEl = document.getElementById('mqTotalMatchingSpan');
    const allFilteredSelectedBadgeEl = document.getElementById('mqAllFilteredSelectedBadge');
    const deleteAllDbBtn = document.getElementById('mqDeleteAllDbBtn');

    const sentinelEl = document.getElementById('mqLazySentinel');
    const loadMoreBtn = document.getElementById('mqLoadMoreBtn');
    const lazySpinnerEl = document.getElementById('mqLazyLoadingSpinner');

    const summaryEl = document.getElementById('mqPaginationSummary');
    const pillsEl = document.getElementById('mqPaginationPills');
    const jumpWrapEl = document.getElementById('mqJumpPageWrap');
    const jumpInputEl = document.getElementById('mqJumpPageInput');
    const jumpBtnEl = document.getElementById('mqJumpPageBtn');

    const statTotalAllEl = document.getElementById('mqStatTotalAll');
    const statViewedEl = document.getElementById('mqStatViewed');
    const statUnviewedEl = document.getElementById('mqStatUnviewed');
    const statDeletedViewEl = document.getElementById('mqStatDeletedView');

    const modalEl = document.getElementById('notificationModal');
    function getDetailsModal() {
        if (!modalEl || !window.bootstrap || !window.bootstrap.Modal) return null;
        return window.bootstrap.Modal.getOrCreateInstance(modalEl);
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

    function renderSkeletonRows(count) {
        let html = '';
        for (let i = 0; i < count; i++) {
            html +=
                '<tr>' +
                    '<td class="mq-cb-cell"><div class="mq-skel mx-auto" style="width:18px;height:18px;"></div></td>' +
                    '<td><div class="mq-skel" style="width:36px;"></div></td>' +
                    '<td><div class="mq-skel mb-1" style="width:65%;"></div><div class="mq-skel" style="width:42%;height:10px;"></div></td>' +
                    '<td><div class="mq-skel" style="width:75%;"></div></td>' +
                    '<td><div class="mq-skel" style="width:80px;"></div></td>' +
                    '<td><div class="mq-skel" style="width:90px;height:22px;border-radius:99px;"></div></td>' +
                    '<td><div class="mq-skel mx-auto" style="width:68px;height:30px;border-radius:8px;"></div></td>' +
                '</tr>';
        }
        return html;
    }

    function buildStatusBadge(userView) {
        if (userView === 'yes') {
            return '<span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">✓ تمت المشاهدة</span>';
        }
        if (userView === 'no') {
            return '<span class="badge bg-secondary-subtle text-dark border px-2 py-1">لم تتم المشاهدة</span>';
        }
        return '<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">محذوف لدى المستخدم</span>';
    }

    function buildRowHtml(item) {
        const isChecked = selectAllFilteredActive || selectedIds.has(item.id);
        const recipientHtml = item.recipient_name
            ? '<div class="fw-bold text-dark">' + esc(item.recipient_name) + '</div>' +
              (item.recipient_phone ? '<small class="text-muted" dir="ltr">' + esc(item.recipient_phone) + '</small>' : '')
            : '<span class="text-muted">مستخدم محذوف' + (item.user_id ? ' (#' + item.user_id + ')' : '') + '</span>';

        return (
            '<tr id="mqNotifRow_' + item.id + '" data-row-id="' + item.id + '" class="' + (isChecked ? 'is-selected' : '') + '">' +
                '<td class="mq-cb-cell" data-cb-cell="' + item.id + '">' +
                    '<input type="checkbox" class="form-check-input mq-notif-row-cb" data-id="' + item.id + '" ' + (isChecked ? 'checked' : '') + '>' +
                '</td>' +
                '<td class="text-muted fw-bold">#' + item.id + '</td>' +
                '<td>' +
                    '<div class="mq-title-main" data-preview-id="' + item.id + '">' + esc(item.title || '— بدون عنوان —') + '</div>' +
                    (item.des_excerpt ? '<div class="mq-excerpt">' + esc(item.des_excerpt) + '</div>' : '') +
                '</td>' +
                '<td>' + recipientHtml + '</td>' +
                '<td>' +
                    '<div class="small fw-bold text-dark">' + esc(item.time_human) + '</div>' +
                    (item.time_exact ? '<small class="text-muted" dir="ltr">' + esc(item.time_exact) + '</small>' : '') +
                '</td>' +
                '<td>' + buildStatusBadge(item.user_view) + '</td>' +
                '<td class="text-center">' +
                    '<div class="mq-act-dock">' +
                        '<button type="button" class="mq-act-btn mq-act-view" data-preview-id="' + item.id + '" title="عرض تفاصيل الإشعار">' +
                            '<i class="bx bx-show"></i>' +
                        '</button>' +
                        '<button type="button" class="mq-act-btn mq-act-del" data-delete-one="' + item.id + '" title="حذف هذا الإشعار">' +
                            '<i class="bx bx-trash"></i>' +
                        '</button>' +
                    '</div>' +
                '</td>' +
            '</tr>'
        );
    }

    function updateStatsUI(stats) {
        if (!stats) return;
        if (statTotalAllEl) statTotalAllEl.textContent = String(stats.total_all ?? 0);
        if (statViewedEl) statViewedEl.textContent = String(stats.viewed_count ?? 0);
        if (statUnviewedEl) statUnviewedEl.textContent = String(stats.unviewed_count ?? 0);
        if (statDeletedViewEl) statDeletedViewEl.textContent = String(stats.deleted_view_count ?? 0);
        if (deleteAllDbBtn) deleteAllDbBtn.disabled = Number(stats.total_all || 0) === 0;
    }

    function updateSelectionUI() {
        const loadedCount = loadedOrderedIds.length;
        const allLoadedSelected = loadedCount > 0 && loadedOrderedIds.every(function (id) {
            return selectAllFilteredActive || selectedIds.has(id);
        });

        if (masterCbEl) {
            masterCbEl.checked = allLoadedSelected;
            masterCbEl.indeterminate = !allLoadedSelected && selectedIds.size > 0;
        }

        const effectiveCount = selectAllFilteredActive ? totalMatching : selectedIds.size;

        if (effectiveCount > 0) {
            bulkBarEl.classList.remove('d-none');
            selectedCountTextEl.textContent = String(effectiveCount);
            deleteSelectedBtnCountEl.textContent = String(effectiveCount);

            if (!selectAllFilteredActive && allLoadedSelected && totalMatching > loadedCount) {
                selectAllFilteredPromptEl.classList.remove('d-none');
                totalMatchingSpanEl.textContent = String(totalMatching);
                allFilteredSelectedBadgeEl.classList.add('d-none');
            } else if (selectAllFilteredActive) {
                selectAllFilteredPromptEl.classList.add('d-none');
                allFilteredSelectedBadgeEl.classList.remove('d-none');
            } else {
                selectAllFilteredPromptEl.classList.add('d-none');
                allFilteredSelectedBadgeEl.classList.add('d-none');
            }
        } else {
            bulkBarEl.classList.add('d-none');
            selectAllFilteredPromptEl.classList.add('d-none');
            allFilteredSelectedBadgeEl.classList.add('d-none');
        }
    }

    function renderPaginationControls(pg) {
        lastPage = Number(pg.last_page || 1);
        totalMatching = Number(pg.total || 0);

        const shownCount = loadedOrderedIds.length;
        if (totalMatching === 0) {
            summaryEl.textContent = 'لا توجد إشعارات مطابقة حالياً';
        } else if (highestLoadedPage > currentPage) {
            summaryEl.textContent = 'معروض حالياً ' + shownCount + ' إشعار (صفحات ' + currentPage + '–' + highestLoadedPage + ') من إجمالي ' + totalMatching;
        } else {
            summaryEl.textContent = 'عرض ' + pg.from + '–' + pg.to + ' من إجمالي ' + totalMatching + ' إشعار (صفحة ' + pg.current_page + ' من ' + lastPage + ')';
        }

        // Lazy-load sentinel visibility
        const hasMoreToAppend = highestLoadedPage < lastPage;
        if (sentinelEl) {
            sentinelEl.classList.toggle('d-none', !hasMoreToAppend || totalMatching === 0);
        }

        if (jumpWrapEl) {
            jumpWrapEl.classList.toggle('d-none', lastPage <= 1);
        }
        if (jumpInputEl) {
            jumpInputEl.max = String(lastPage);
            jumpInputEl.placeholder = String(highestLoadedPage);
        }

        // Build numbered page pills cleanly with ellipsis
        if (lastPage <= 1) {
            pillsEl.innerHTML = '';
            return;
        }

        const activePg = highestLoadedPage;
        let html = '';

        html += '<button type="button" class="mq-page-btn" data-goto-page="1" ' + (activePg <= 1 ? 'disabled' : '') + ' title="الصفحة الأولى">«</button>';
        html += '<button type="button" class="mq-page-btn" data-goto-page="' + Math.max(1, activePg - 1) + '" ' + (activePg <= 1 ? 'disabled' : '') + ' title="السابق">‹</button>';

        const pagesToShow = [];
        pagesToShow.push(1);
        for (let p = Math.max(2, activePg - 2); p <= Math.min(lastPage - 1, activePg + 2); p++) {
            pagesToShow.push(p);
        }
        if (lastPage > 1) pagesToShow.push(lastPage);

        let prev = 0;
        pagesToShow.forEach(function (p) {
            if (prev && (p - prev) > 1) {
                html += '<span class="px-1 text-muted fw-bold">…</span>';
            }
            const isAct = (p === activePg);
            html += '<button type="button" class="mq-page-btn ' + (isAct ? 'active' : '') + '" data-goto-page="' + p + '">' + p + '</button>';
            prev = p;
        });

        html += '<button type="button" class="mq-page-btn" data-goto-page="' + Math.min(lastPage, activePg + 1) + '" ' + (activePg >= lastPage ? 'disabled' : '') + ' title="التالي">›</button>';
        html += '<button type="button" class="mq-page-btn" data-goto-page="' + lastPage + '" ' + (activePg >= lastPage ? 'disabled' : '') + ' title="الصفحة الأخيرة">»</button>';

        pillsEl.innerHTML = html;
    }

    function fetchNotificationsPage(targetPage, appendMode) {
        if (isFetching && appendMode) return;

        if (!appendMode && activeAbortCtrl) {
            try { activeAbortCtrl.abort(); } catch (e) {}
        }

        isFetching = true;
        activeAbortCtrl = (typeof AbortController === 'function') ? new AbortController() : null;

        if (appendMode) {
            if (loadMoreBtn) loadMoreBtn.classList.add('d-none');
            if (lazySpinnerEl) lazySpinnerEl.classList.remove('d-none');
        } else {
            currentPage = targetPage;
            highestLoadedPage = targetPage;
            loadedItemsById.clear();
            loadedOrderedIds = [];
            tbodyEl.innerHTML = renderSkeletonRows(Math.min(perPage, 8));
        }

        const params = new URLSearchParams({
            ajax: '1',
            page: String(targetPage),
            per_page: String(perPage),
            status: statusFilter,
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

            updateStatsUI(data.stats);

            const items = Array.isArray(data.items) ? data.items : [];
            if (appendMode) {
                highestLoadedPage = Number(data.pagination.current_page || targetPage);
                let appendHtml = '';
                items.forEach(function (item) {
                    if (!loadedItemsById.has(item.id)) {
                        loadedItemsById.set(item.id, item);
                        loadedOrderedIds.push(item.id);
                        appendHtml += buildRowHtml(item);
                    }
                });
                tbodyEl.insertAdjacentHTML('beforeend', appendHtml);
            } else {
                currentPage = Number(data.pagination.current_page || targetPage);
                highestLoadedPage = currentPage;
                if (items.length === 0) {
                    tbodyEl.innerHTML =
                        '<tr><td colspan="7" class="text-center py-5">' +
                            '<i class="bx bx-bell-off fs-1 text-secondary d-block mb-2"></i>' +
                            '<div class="fw-bold text-dark">لا توجد إشعارات مطابقة</div>' +
                            '<small class="text-muted">جرّب تغيير كلمة البحث أو تصفية الحالة</small>' +
                        '</td></tr>';
                } else {
                    let rowsHtml = '';
                    items.forEach(function (item) {
                        loadedItemsById.set(item.id, item);
                        loadedOrderedIds.push(item.id);
                        rowsHtml += buildRowHtml(item);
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
                tbodyEl.innerHTML = '<tr><td colspan="7" class="text-center text-danger py-4 fw-bold">تعذّر تحميل الإشعارات، يرجى الضغط على زر التحديث.</td></tr>';
            }
        });
    }

    function openPreviewModal(id) {
        const item = loadedItemsById.get(Number(id));
        if (!item) return;

        const titleEl = document.getElementById('notificationModalLabel');
        const metaEl = document.getElementById('notificationModalMeta');
        const container = document.getElementById('notificationDescription');

        if (titleEl) titleEl.textContent = item.title || 'تفاصيل الإشعار';
        if (metaEl) {
            const rec = item.recipient_name ? ('المستلم: ' + item.recipient_name) : ('مستخدم محذوف' + (item.user_id ? ' (#' + item.user_id + ')' : ''));
            metaEl.textContent = rec + (item.time_exact ? (' • ' + item.time_exact) : '');
        }

        if (container) {
            container.innerHTML = item.des_html || '<span class="text-muted">لا يوجد نص إضافي لهذا الإشعار.</span>';

            container.querySelectorAll('iframe').forEach(function (iframe) {
                if (!iframe.parentElement || !iframe.parentElement.classList.contains('ratio')) {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'ratio ratio-16x9 my-2';
                    iframe.parentNode.insertBefore(wrapper, iframe);
                    wrapper.appendChild(iframe);
                }
            });

            container.querySelectorAll('img').forEach(function (img) {
                img.setAttribute('loading', 'lazy');
            });
        }

        const bsModal = getDetailsModal();
        if (bsModal) bsModal.show();
    }

    function executeBulkDelete(payload) {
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
                toast('success', data.message || 'تم الحذف بنجاح');
                fetchNotificationsPage(1, false);
            } else {
                toast('warning', (data && data.message) ? data.message : 'تعذّر تنفيذ الحذف');
            }
        })
        .catch(function () {
            toast('error', 'تعذّر الاتصال بالخادم أثناء الحذف');
        });
    }

    // ================= Event Listeners =================

    // 1. Table Click & Checkbox Delegation (supports Shift+Click range selection!)
    tbodyEl.addEventListener('click', function (e) {
        const previewBtn = e.target.closest('[data-preview-id]');
        if (previewBtn) {
            e.preventDefault();
            openPreviewModal(previewBtn.getAttribute('data-preview-id'));
            return;
        }

        const delOneBtn = e.target.closest('[data-delete-one]');
        if (delOneBtn) {
            e.preventDefault();
            const id = Number(delOneBtn.getAttribute('data-delete-one'));
            const item = loadedItemsById.get(id);
            const lbl = item && item.title ? ('«' + esc(item.title) + '»') : ('#' + id);
            confirmDangerAction(
                'تأكيد حذف الإشعار',
                '<div style="color:#b91c1c;font-weight:700;">سيتم حذف الإشعار ' + lbl + ' نهائياً ولا يمكن التراجع عنه.</div>',
                'نعم، احذف الإشعار',
                function () {
                    executeBulkDelete({ mode: 'selected', ids: [id] });
                }
            );
            return;
        }

        // Clicking the checkbox cell outside the input toggles the checkbox smoothly
        const cbCell = e.target.closest('[data-cb-cell]');
        if (cbCell && !e.target.classList.contains('mq-notif-row-cb')) {
            const cb = cbCell.querySelector('.mq-notif-row-cb');
            if (cb) {
                cb.checked = !cb.checked;
                handleRowCheckboxToggle(cb, e.shiftKey);
            }
            return;
        }

        if (e.target.classList.contains('mq-notif-row-cb')) {
            handleRowCheckboxToggle(e.target, e.shiftKey);
        }
    });

    function setRowCheckedUI(id, checked) {
        if (checked) selectedIds.add(id);
        else selectedIds.delete(id);

        const tr = document.getElementById('mqNotifRow_' + id);
        if (tr) {
            tr.classList.toggle('is-selected', checked);
            const cb = tr.querySelector('.mq-notif-row-cb');
            if (cb) cb.checked = checked;
        }
    }

    function handleRowCheckboxToggle(cb, isShiftKey) {
        const id = Number(cb.getAttribute('data-id'));
        const checked = cb.checked;

        if (selectAllFilteredActive && !checked) {
            // Materialize all currently loaded IDs into selectedIds except the unchecked one
            selectAllFilteredActive = false;
            loadedOrderedIds.forEach(function (lid) {
                if (lid !== id) selectedIds.add(lid);
            });
        }

        if (isShiftKey && lastClickedCheckboxId !== null && lastClickedCheckboxId !== id) {
            const idxA = loadedOrderedIds.indexOf(lastClickedCheckboxId);
            const idxB = loadedOrderedIds.indexOf(id);
            if (idxA !== -1 && idxB !== -1) {
                const start = Math.min(idxA, idxB);
                const end = Math.max(idxA, idxB);
                for (let i = start; i <= end; i++) {
                    setRowCheckedUI(loadedOrderedIds[i], checked);
                }
            } else {
                setRowCheckedUI(id, checked);
            }
        } else {
            setRowCheckedUI(id, checked);
        }

        lastClickedCheckboxId = id;
        updateSelectionUI();
    }

    // 2. Master Select-All Checkbox
    if (masterCbEl) {
        masterCbEl.addEventListener('change', function () {
            const checked = masterCbEl.checked;
            if (!checked) {
                selectAllFilteredActive = false;
            }
            loadedOrderedIds.forEach(function (id) {
                setRowCheckedUI(id, checked);
            });
            updateSelectionUI();
        });
    }

    // 3. Select ALL Matching Across All Pages
    if (selectAllFilteredBtn) {
        selectAllFilteredBtn.addEventListener('click', function () {
            selectAllFilteredActive = true;
            loadedOrderedIds.forEach(function (id) {
                setRowCheckedUI(id, true);
            });
            updateSelectionUI();
        });
    }

    // 4. Clear Selection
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

    // 5. Delete Selected Button
    if (deleteSelectedBtn) {
        deleteSelectedBtn.addEventListener('click', function () {
            const count = selectAllFilteredActive ? totalMatching : selectedIds.size;
            if (count <= 0) return;

            if (selectAllFilteredActive) {
                confirmDangerAction(
                    'تأكيد حذف جميع النتائج المحددة (' + count + ')',
                    '<div style="color:#b91c1c;font-weight:700;">تنبيه: سيتم حذف جميع الإشعارات المطابقة للتصفية الحالية وعددها (' + count + ' إشعار) نهائياً ولا يمكن استرجاعها!</div>',
                    'نعم، احذف (' + count + ') نهائياً',
                    function () {
                        executeBulkDelete({ mode: 'filtered', q: searchQuery, status: statusFilter });
                    }
                );
            } else {
                const idsArr = Array.from(selectedIds);
                confirmDangerAction(
                    'تأكيد حذف الإشعارات المحددة (' + idsArr.length + ')',
                    '<div style="color:#b91c1c;font-weight:700;">سيتم حذف (' + idsArr.length + ') إشعار محدد نهائياً ولا يمكن التراجع عن الحذف.</div>',
                    'نعم، احذف المحدد (' + idsArr.length + ')',
                    function () {
                        executeBulkDelete({ mode: 'selected', ids: idsArr });
                    }
                );
            }
        });
    }

    // 6. Delete ALL Notifications in Database Button
    if (deleteAllDbBtn) {
        deleteAllDbBtn.addEventListener('click', function () {
            confirmDangerAction(
                'تأكيد حذف كل الإشعارات نهائياً',
                '<div style="color:#b91c1c;font-weight:700;">تنبيه هام: سيتم مسح سجل الإشعارات بالكامل من قاعدة البيانات نهائياً ولا يمكن استرجاعه!</div>',
                'نعم، احذف الكل نهائياً',
                function () {
                    executeBulkDelete({ mode: 'all' });
                }
            );
        });
    }

    // 7. Debounced Instant Search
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
                fetchNotificationsPage(1, false);
            }, 300);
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
                fetchNotificationsPage(1, false);
            }
        });
    }

    // 8. Status Filter KPI Cards
    document.querySelectorAll('[data-status-filter]').forEach(function (card) {
        card.addEventListener('click', function () {
            const nextStatus = card.getAttribute('data-status-filter') || 'all';
            if (nextStatus === statusFilter) return;
            statusFilter = nextStatus;
            document.querySelectorAll('[data-status-filter]').forEach(function (c) {
                c.classList.toggle('is-active', c.getAttribute('data-status-filter') === statusFilter);
            });
            selectedIds.clear();
            selectAllFilteredActive = false;
            fetchNotificationsPage(1, false);
        });
    });

    // 9. Per-Page Count Selector & Refresh
    if (perPageSelectEl) {
        perPageSelectEl.addEventListener('change', function () {
            perPage = Number(perPageSelectEl.value) || 25;
            fetchNotificationsPage(1, false);
        });
    }

    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            fetchNotificationsPage(currentPage, false);
        });
    }

    // 10. Numbered Pagination Clicks & Direct Page Jump
    if (pillsEl) {
        pillsEl.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-goto-page]');
            if (!btn || btn.disabled) return;
            const target = Number(btn.getAttribute('data-goto-page'));
            if (target >= 1 && target <= lastPage) {
                fetchNotificationsPage(target, false);
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });
    }

    function handleDirectPageJump() {
        if (!jumpInputEl) return;
        const val = Number(jumpInputEl.value);
        if (!val || val < 1 || val > lastPage) {
            toast('warning', 'يرجى إدخال رقم صفحة بين 1 و ' + lastPage);
            return;
        }
        jumpInputEl.value = '';
        fetchNotificationsPage(val, false);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    if (jumpBtnEl) jumpBtnEl.addEventListener('click', handleDirectPageJump);
    if (jumpInputEl) {
        jumpInputEl.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                handleDirectPageJump();
            }
        });
    }

    // 11. Lazy Loading (Manual Button + Automatic IntersectionObserver Scroll)
    if (loadMoreBtn) {
        loadMoreBtn.addEventListener('click', function () {
            if (highestLoadedPage < lastPage && !isFetching) {
                fetchNotificationsPage(highestLoadedPage + 1, true);
            }
        });
    }

    if (typeof IntersectionObserver === 'function' && sentinelEl) {
        const lazyObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (
                    entry.isIntersecting &&
                    lazyScrollSwitchEl &&
                    lazyScrollSwitchEl.checked &&
                    !isFetching &&
                    highestLoadedPage < lastPage
                ) {
                    fetchNotificationsPage(highestLoadedPage + 1, true);
                }
            });
        }, { rootMargin: '180px' });

        lazyObserver.observe(sentinelEl);
    }

    // Initial fast load of Page 1
    fetchNotificationsPage(1, false);
});
</script>
@endsection
