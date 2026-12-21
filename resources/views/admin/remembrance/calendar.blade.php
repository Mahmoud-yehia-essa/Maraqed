@extends('admin.master_admin')
@section('admin')

<style>
    /* =====================================================================
       Maraqed Annual Remembrance Calendar & Bulk Prayer Scheduler Studio
       ===================================================================== */
    .mq-cal-hero {
        background: linear-gradient(135deg, #0d262b 0%, #174449 62%, #1f585b 100%);
        border-radius: 18px;
        padding: 20px 24px;
        color: #ffffff;
        border-bottom: 3px solid #d4af37;
        box-shadow: 0 10px 28px rgba(13, 38, 43, 0.16);
        position: relative;
        overflow: visible;
    }

    .mq-cal-emblem {
        width: 52px;
        height: 52px;
        border-radius: 15px;
        background: rgba(212, 175, 55, 0.18);
        border: 1.5px solid rgba(212, 175, 55, 0.5);
        color: #ffe58f;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 26px;
        flex-shrink: 0;
    }

    .mq-cal-kpi-strip {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
        gap: 10px;
        margin-top: 16px;
    }

    .mq-cal-kpi {
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.14);
        border-radius: 12px;
        padding: 10px 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .mq-cal-kpi-val {
        font-size: 21px;
        font-weight: 800;
        color: #ffe58f;
        line-height: 1.1;
    }

    .mq-cal-kpi-lbl {
        font-size: 12px;
        color: rgba(255, 255, 255, 0.82);
    }

    /* Instant Annual Search Dropdown */
    .mq-cal-search-wrap {
        position: relative;
        min-width: 270px;
        flex: 1 1 280px;
        max-width: 400px;
    }

    .mq-cal-search-input {
        background: rgba(255, 255, 255, 0.95);
        border: 1.5px solid rgba(212, 175, 55, 0.55);
        border-radius: 11px;
        padding: 8px 36px 8px 12px;
        font-size: 13px;
        color: #0f292e;
        width: 100%;
    }

    .mq-cal-search-input:focus {
        outline: none;
        background: #ffffff;
        box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.28);
    }

    .mq-cal-search-icon {
        position: absolute;
        right: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #64748b;
        font-size: 17px;
        pointer-events: none;
    }

    .mq-cal-search-results {
        position: absolute;
        top: calc(100% + 6px);
        right: 0;
        left: 0;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 13px;
        box-shadow: 0 16px 36px rgba(15, 41, 46, 0.22);
        max-height: 310px;
        overflow-y: auto;
        z-index: 120;
        display: none;
        color: #0f172a;
    }

    .mq-cal-search-item {
        padding: 9px 13px;
        border-bottom: 1px solid #f1f5f9;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        transition: background 0.15s ease;
    }

    .mq-cal-search-item:last-child {
        border-bottom: none;
    }

    .mq-cal-search-item:hover {
        background: #f4faf9;
    }

    /* 12-Month Panoramic Ribbon */
    .mq-months-ribbon {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 9px;
    }

    @media (max-width: 1199.98px) {
        .mq-months-ribbon {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
    }

    @media (max-width: 767.98px) {
        .mq-months-ribbon {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    .mq-month-tile {
        background: #ffffff;
        border: 1.5px solid #e2ecee;
        border-radius: 13px;
        padding: 10px 12px;
        cursor: pointer;
        transition: all 0.18s ease;
        position: relative;
        text-align: right;
        min-width: 0;
    }

    .mq-month-tile:hover {
        border-color: #1b5255;
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(15, 41, 46, 0.07);
    }

    .mq-month-tile.active {
        background: linear-gradient(135deg, #0f292e 0%, #1d5457 100%);
        border-color: #d4af37;
        color: #ffffff;
        box-shadow: 0 8px 20px rgba(15, 41, 46, 0.18);
    }

    .mq-month-tile-name {
        font-size: 14px;
        font-weight: 800;
        color: #0f292e;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 4px;
    }

    .mq-month-tile.active .mq-month-tile-name {
        color: #ffe58f;
    }

    .mq-month-tile-sub {
        font-size: 11.5px;
        color: #64748b;
        margin-top: 4px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .mq-month-tile.active .mq-month-tile-sub {
        color: rgba(255, 255, 255, 0.84);
    }

    .mq-month-now-tag {
        font-size: 9.5px;
        font-weight: 800;
        padding: 1px 6px;
        border-radius: 999px;
        background: #fef3c7;
        color: #92400e;
        border: 1px solid #fcd34d;
    }

    .mq-month-tile.active .mq-month-now-tag {
        background: #d4af37;
        color: #091b1e;
        border-color: #ffe58f;
    }

    /* Monthly Visual Calendar Grid */
    .mq-cal-board {
        background: #ffffff;
        border-radius: 18px;
        border: 1px solid rgba(15, 41, 46, 0.12);
        box-shadow: 0 8px 24px rgba(15, 41, 46, 0.05);
        max-width: 100%;
        min-width: 0;
    }

    .mq-cal-board-head {
        padding: 14px 18px;
        background: #f8fbfb;
        border-bottom: 1px solid #e5eff0;
        border-radius: 18px 18px 0 0;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    /* Smooth Horizontal Scroll Viewport (Trackpad + Visible Scrollbar + Grab-to-Pan) */
    #mqCalendarGridWrap {
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
        overflow-y: hidden;
        -webkit-overflow-scrolling: touch;
        overscroll-behavior-x: contain;
        touch-action: pan-x pan-y;
        border-radius: 0 0 18px 18px;
        scrollbar-width: auto;
        scrollbar-color: #194d50 #eaf1f2;
        position: relative;
    }

    #mqCalendarGridWrap.is-scrollable {
        cursor: grab;
    }

    #mqCalendarGridWrap.is-dragging {
        cursor: grabbing !important;
        user-select: none;
    }

    #mqCalendarGridWrap.is-dragging .mq-day-cell {
        cursor: grabbing !important;
    }

    #mqCalendarGridWrap::-webkit-scrollbar {
        height: 11px;
    }

    #mqCalendarGridWrap::-webkit-scrollbar-track {
        background: #eaf1f2;
        border-radius: 0 0 18px 18px;
    }

    #mqCalendarGridWrap::-webkit-scrollbar-thumb {
        background: linear-gradient(90deg, #1b5255, #0f292e);
        border-radius: 999px;
        border: 2px solid #eaf1f2;
    }

    #mqCalendarGridWrap::-webkit-scrollbar-thumb:hover {
        background: #c89b3c;
    }

    .mq-cal-grid-inner {
        min-width: 875px;
        width: 100%;
    }

    .mq-cal-grid-inner.is-fit-screen {
        min-width: 0;
    }

    .mq-weekdays-row {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        background: #0f292e;
        color: #f6e08d;
        font-size: 12px;
        font-weight: 800;
        text-align: center;
    }

    .mq-weekdays-row > div {
        padding: 9px 4px;
        border-left: 1px solid rgba(255, 255, 255, 0.08);
        min-width: 0;
    }

    .mq-days-grid {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        background: #e8eff1;
        gap: 1px;
    }

    .mq-day-cell {
        background: #ffffff;
        min-height: 112px;
        min-width: 0;
        overflow: hidden;
        padding: 7px 8px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        cursor: pointer;
        transition: background 0.16s ease, box-shadow 0.16s ease;
        position: relative;
    }

    .mq-day-cell.is-empty {
        background: #f8fafb;
        cursor: default;
    }

    .mq-day-cell:not(.is-empty):hover {
        background: #f5fbfa;
    }

    .mq-day-cell.has-events {
        background: #fffefb;
    }

    .mq-day-cell.is-today {
        background: linear-gradient(180deg, #fffbeb 0%, #ffffff 100%);
        box-shadow: inset 0 0 0 2px #d4af37;
    }

    .mq-day-cell.is-selected {
        background: #eef8f6 !important;
        box-shadow: inset 0 0 0 2.5px #0f766e !important;
    }

    .mq-day-cell.pulse-highlight {
        animation: mqDayPulse 1.4s ease 2;
    }

    @keyframes mqDayPulse {
        0%, 100% { box-shadow: inset 0 0 0 2px #d4af37; }
        50% { box-shadow: inset 0 0 0 4px #f59e0b; background: #fef3c7; }
    }

    .mq-day-num-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 4px;
        margin-bottom: 2px;
    }

    .mq-day-num {
        font-size: 13px;
        font-weight: 800;
        color: #334155;
        width: 25px;
        height: 25px;
        border-radius: 7px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .mq-day-cell.is-today .mq-day-num {
        background: #d4af37;
        color: #091b1e;
    }

    .mq-day-person-chip {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 4px;
        padding: 3px 6px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 700;
        background: #f1f5f9;
        color: #0f292e;
        border-right: 3px solid #c89b3c;
        min-width: 0;
        overflow: hidden;
    }

    .mq-day-person-chip.chip-scheduled {
        background: #ecfdf5;
        color: #065f46;
        border-right-color: #10b981;
    }

    .mq-day-person-chip span.chip-name {
        min-width: 0;
        flex: 1 1 auto;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .mq-cal-grid-inner.is-fit-screen .mq-day-person-chip span.chip-name {
        white-space: normal;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        line-height: 1.25;
        font-size: 10.5px;
    }

    .mq-day-more-pill {
        font-size: 10.5px;
        font-weight: 800;
        color: #92400e;
        background: #fef3c7;
        border-radius: 5px;
        padding: 1px 6px;
        text-align: center;
    }

    @media (max-width: 767.98px) {
        .mq-day-cell {
            min-height: 76px;
            padding: 5px;
        }
        .mq-day-person-chip {
            font-size: 10px;
            padding: 2px 4px;
        }
    }

    /* Side Inspector Panel */
    .mq-inspector-card {
        background: #ffffff;
        border-radius: 18px;
        border: 1px solid rgba(15, 41, 46, 0.12);
        box-shadow: 0 8px 24px rgba(15, 41, 46, 0.05);
        overflow: hidden;
        height: 100%;
        display: flex;
        flex-direction: column;
    }

    .mq-inspector-head {
        background: linear-gradient(135deg, #0f292e 0%, #1c4e52 100%);
        color: #ffffff;
        padding: 14px 16px;
        border-bottom: 2px solid #d4af37;
    }

    .mq-inspector-body {
        padding: 14px;
        max-height: 615px;
        overflow-y: auto;
        flex: 1 1 auto;
    }

    .mq-person-card {
        border: 1px solid #e4ecee;
        border-radius: 13px;
        padding: 12px;
        margin-bottom: 10px;
        background: #fcfdfd;
        transition: border-color 0.16s ease, background 0.16s ease;
    }

    .mq-person-card:hover {
        border-color: #c89b3c;
        background: #fffdf8;
    }

    .mq-person-card.is-sched {
        border-right: 4px solid #10b981;
        background: #f7fdf9;
    }

    .mq-person-avatar {
        width: 46px;
        height: 46px;
        border-radius: 11px;
        object-fit: cover;
        border: 1.5px solid #d4af37;
        flex-shrink: 0;
    }

    .mq-person-avatar-fallback {
        width: 46px;
        height: 46px;
        border-radius: 11px;
        background: #0f292e;
        color: #ffe58f;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 18px;
        flex-shrink: 0;
    }

    /* High-Contrast Date & Today Pills (avoids theme's red-orange .text-warning / murky .bg-dark) */
    .mq-date-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 3px 9px;
        border-radius: 7px;
        background: #ecf5f5;
        color: #0d363a !important;
        border: 1px solid #bfdadb;
        font-size: 11px;
        font-weight: 800;
        line-height: 1.35;
        white-space: nowrap;
    }

    .mq-today-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 3px 9px;
        border-radius: 7px;
        background: #fef3c7;
        color: #78350f !important;
        border: 1px solid #f59e0b;
        font-size: 11px;
        font-weight: 800;
        line-height: 1.35;
        white-space: nowrap;
    }

    /* Bulk Modal Option Cards & Header Contrast */
    #mqBulkScheduleModal .modal-title {
        color: #ffffff !important;
        font-size: 17.5px;
        letter-spacing: 0.1px;
    }

    .mq-bulk-choice {
        border: 1.5px solid #dbe4e6;
        border-radius: 12px;
        padding: 11px 13px;
        cursor: pointer;
        background: #ffffff;
        transition: all 0.16s ease;
    }

    .mq-bulk-choice:hover {
        border-color: #94b8bc;
    }

    .mq-bulk-choice.active {
        border-color: #0f292e;
        background: #f3faf8;
        box-shadow: 0 3px 10px rgba(15, 41, 46, 0.06);
    }

    /* Expandable Interactive Manual Checklist inside Bulk Modal */
    .mq-modal-manual-drawer {
        border: 1.5px solid #1b5255;
        border-radius: 13px;
        background: #f9fcfc;
        padding: 11px 12px;
        margin-top: 8px;
    }

    .mq-modal-manual-list {
        max-height: 230px;
        overflow-y: auto;
        border: 1px solid #e2ecee;
        border-radius: 10px;
        background: #ffffff;
    }

    .mq-modal-manual-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 8px 11px;
        border-bottom: 1px solid #f1f5f9;
        cursor: pointer;
        margin-bottom: 0;
        transition: background 0.14s ease;
    }

    .mq-modal-manual-item:last-child {
        border-bottom: none;
    }

    .mq-modal-manual-item:hover {
        background: #f5fbfa;
    }

    .mq-modal-manual-item.is-checked {
        background: #f1faf7;
    }

    .mq-modal-manual-item.is-disabled {
        background: #f8fafc;
        opacity: 0.72;
        cursor: default;
    }

    .mq-time-chip {
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #1e293b;
        border-radius: 999px;
        padding: 4px 11px;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
    }

    .mq-time-chip.active,
    .mq-time-chip:hover {
        background: #0f292e;
        border-color: #0f292e;
        color: #ffe58f;
    }
</style>

{{-- 1. Executive Hero Header --}}
<div class="mq-cal-hero mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="mq-cal-emblem">
                <i class="bx bx-calendar-heart"></i>
            </div>
            <div>
                <h4 class="mb-1 fw-bold text-white" style="font-size:19px;">
                    الرزنامة السنوية لذكرى الوفيات والجدولة الجماعية
                </h4>
                <div style="font-size:13px;color:rgba(255,255,255,0.82);">
                    خريطة زمنية شاملة لذكريات وفاة أفراد العائلة من يناير إلى ديسمبر مع جدولة تلقائية لإشعارات الدعاء لشهر كامل بضغطة زر
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            {{-- Annual Instant Search --}}
            <div class="mq-cal-search-wrap">
                <i class="bx bx-search mq-cal-search-icon"></i>
                <input type="text"
                       class="mq-cal-search-input"
                       id="mqCalSearchInput"
                       placeholder="ابحث باسم أي متوفى للانتقال ليوم ذكراه..."
                       autocomplete="off">
                <div class="mq-cal-search-results" id="mqCalSearchResults"></div>
            </div>

            <button type="button"
                    class="btn fw-bold px-3 py-2"
                    id="mqOpenBulkModalBtn"
                    style="background:linear-gradient(135deg,#dfc05a,#c4982a);color:#08191d;border-radius:11px;font-size:13px;">
                <i class="bx bx-calendar-check fs-6 align-middle"></i>
                <span id="mqBulkBtnLabel">جدولة شهر ... بالكامل</span>
            </button>

            <a href="{{ route('scheduled.notifications') }}"
               class="btn btn-outline-light py-2 px-3"
               style="border-radius:11px;font-size:12.5px;">
                <i class="bx bx-timer"></i> الإشعارات المجدولة ({{ $totalActiveScheduledInDb }})
            </a>
        </div>
    </div>

    <div class="mq-cal-kpi-strip">
        <div class="mq-cal-kpi">
            <div>
                <div class="mq-cal-kpi-lbl">إجمالي الذكريات السنوية</div>
                <div class="mq-cal-kpi-val">{{ $totalAnnualCount }}</div>
            </div>
            <i class="bx bx-calendar-star fs-3 opacity-75" style="color:#ffe58f;"></i>
        </div>
        <div class="mq-cal-kpi">
            <div>
                <div class="mq-cal-kpi-lbl">ذكريات <span id="mqKpiMonthName">الشهر</span></div>
                <div class="mq-cal-kpi-val" id="mqKpiMonthTotal">0</div>
            </div>
            <i class="bx bx-book-heart fs-3 text-info opacity-75"></i>
        </div>
        <div class="mq-cal-kpi">
            <div>
                <div class="mq-cal-kpi-lbl">مجدولة تلقائياً في الشهر</div>
                <div class="mq-cal-kpi-val text-success" style="color:#6ee7b7 !important;" id="mqKpiMonthScheduled">0</div>
            </div>
            <i class="bx bx-check-shield fs-3" style="color:#6ee7b7;"></i>
        </div>
        <div class="mq-cal-kpi">
            <div>
                <div class="mq-cal-kpi-lbl">ذكريات قادمة جاهزة للجدولة</div>
                <div class="mq-cal-kpi-val" id="mqKpiMonthReady">0</div>
            </div>
            <i class="bx bx-bell-plus fs-3 opacity-75" style="color:#ffe58f;"></i>
        </div>
    </div>
</div>

{{-- 2. 12-Month Panoramic Ribbon --}}
<div class="mq-months-ribbon mb-4" id="mqMonthsRibbon"></div>

{{-- 3. Interactive Calendar Grid + Side Inspector / Checklist --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-xl-8" style="min-width:0;">
        <div class="mq-cal-board">
            <div class="mq-cal-board-head">
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="mqPrevMonthBtn" title="الشهر السابق">
                        <i class="bx bx-chevron-right"></i>
                    </button>
                    <h5 class="mb-0 fw-bold" style="color:#0f292e;min-width:165px;text-align:center;" id="mqActiveMonthHeading">
                        ...
                    </h5>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="mqNextMonthBtn" title="الشهر التالي">
                        <i class="bx bx-chevron-left"></i>
                    </button>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    {{-- Horizontal Scroll Quick Controls & Fit-Screen Toggle --}}
                    <div class="btn-group btn-group-sm d-none" role="group" id="mqHScrollGroup" title="التمرير الأفقي لأيام الأسبوع">
                        <button type="button" class="btn btn-outline-secondary" id="mqScrollRightBtn" title="تمرير لليمين (السبت)">
                            <i class="bx bx-right-arrow-alt"></i>
                        </button>
                        <button type="button" class="btn btn-outline-secondary" id="mqScrollLeftBtn" title="تمرير لليسار (الجمعة)">
                            <i class="bx bx-left-arrow-alt"></i>
                        </button>
                    </div>

                    <button type="button"
                            class="btn btn-sm btn-outline-secondary"
                            id="mqToggleFitScreenBtn"
                            title="عرض الأيام السبعة كاملة في الشاشة بدون تمرير أفقي">
                        <i class="bx bx-fullscreen"></i> <span id="mqFitBtnLabel">احتواء الـ 7 أيام</span>
                    </button>

                    {{-- View Switcher: Calendar Grid vs Checklist Table --}}
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-dark active" id="mqViewGridBtn">
                            <i class="bx bx-grid-alt"></i> شبكة التقويم
                        </button>
                        <button type="button" class="btn btn-outline-dark" id="mqViewTableBtn">
                            <i class="bx bx-list-check"></i> قائمة التحديد اليدوي
                        </button>
                    </div>

                    <button type="button"
                            class="btn btn-sm btn-outline-danger d-none"
                            id="mqClearMonthSchedBtn"
                            title="إلغاء جميع الإشعارات المجدولة المعلّقة لهذا الشهر">
                        <i class="bx bx-calendar-x"></i> إلغاء جدولة الشهر
                    </button>
                </div>
            </div>

            {{-- View A: 7-Column Calendar Grid --}}
            <div id="mqCalendarGridWrap">
                <div class="mq-cal-grid-inner" id="mqCalGridInner">
                    <div class="mq-weekdays-row">
                        <div>السبت</div>
                        <div>الأحد</div>
                        <div>الاثنين</div>
                        <div>الثلاثاء</div>
                        <div>الأربعاء</div>
                        <div>الخميس</div>
                        <div>الجمعة</div>
                    </div>
                    <div class="mq-days-grid" id="mqDaysGrid"></div>
                </div>
            </div>

            {{-- View B: Full Month Checklist Table for Manual Multi-Select --}}
            <div id="mqChecklistTableWrap" class="d-none p-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" id="mqCheckAllMonth" checked>
                            <label class="form-check-label fw-bold small" for="mqCheckAllMonth" id="mqCheckAllMonthLabel">
                                تحديد جميع الذكريات غير المجدولة في هذا الشهر
                            </label>
                        </div>
                        <select class="form-select form-select-sm w-auto fw-bold" id="mqChecklistDayFilter" style="font-size:12px;border-radius:8px;">
                            <option value="all">كل أيام الشهر</option>
                        </select>
                        <input type="text"
                               class="form-control form-control-sm w-auto"
                               id="mqChecklistSearchInput"
                               placeholder="بحث بالاسم داخل القائمة..."
                               autocomplete="off"
                               style="min-width:175px;font-size:12px;border-radius:8px;">
                    </div>
                    <button type="button" class="btn btn-sm fw-bold" id="mqScheduleSelectedBtn" style="background:#0f292e;color:#ffe58f;border-radius:8px;">
                        <i class="bx bx-calendar-plus"></i> جدولة المحددين (<span id="mqSelectedManualCount">0</span>)
                    </button>
                </div>
                <div class="table-responsive" style="max-height:540px;overflow-y:auto;">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width:38px;"></th>
                                <th>اليوم</th>
                                <th>الاسم</th>
                                <th>سنة الوفاة</th>
                                <th>البلوك</th>
                                <th>الحالة</th>
                                <th>إجراء فردي</th>
                            </tr>
                        </thead>
                        <tbody id="mqChecklistTbody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Side Inspector Panel --}}
    <div class="col-12 col-xl-4">
        <div class="mq-inspector-card">
            <div class="mq-inspector-head d-flex align-items-center justify-content-between gap-2">
                <div>
                    <h6 class="mb-0 fw-bold text-white" id="mqInspectorTitle">ذكريات الشهر</h6>
                    <small style="color:rgba(255,255,255,0.8);font-size:11.5px;" id="mqInspectorSub">اضغط على أي يوم في التقويم لتصفيته</small>
                </div>
                <button type="button" class="btn btn-sm btn-outline-light d-none py-1 px-2" id="mqShowAllMonthDaysBtn" style="font-size:11px;">
                    كل أيام الشهر
                </button>
            </div>
            <div class="mq-inspector-body" id="mqInspectorBody"></div>
        </div>
    </div>
</div>

{{-- 4. Bulk Prayer Notification Scheduler Modal --}}
<div class="modal fade" id="mqBulkScheduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius:18px;overflow:hidden;">
            <div class="modal-header text-white" style="background:linear-gradient(135deg,#0d262b 0%,#1b5155 100%);border-bottom:2.5px solid #d4af37;">
                <div>
                    <h5 class="modal-title fw-bold mb-1 text-white" style="color:#ffffff !important;">
                        <i class="bx bx-calendar-check align-middle" style="color:#ffe58f;"></i>
                        <span style="color:#ffffff;">الجدولة الجماعية لإشعارات الدعاء —</span>
                        <span id="mqModalMonthLabel" style="color:#ffe58f;"></span>
                    </h5>
                    <div style="color:rgba(255,255,255,0.88);font-size:12.5px;">
                        تجهيز وجدولة إشعارات الدعاء والصور تلقائياً لترسل في مواعيدها بدقة
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                {{-- A. Scope --}}
                <div class="mb-3">
                    <label class="form-label fw-bold text-dark mb-2">1. نطاق الذكريات المشمولة بالجدولة:</label>
                    <div class="row g-2">
                        <div class="col-12 col-md-6">
                            <div class="mq-bulk-choice active" data-bulk-scope="upcoming">
                                <div class="fw-bold text-dark small">
                                    <i class="bx bx-check-circle text-success"></i>
                                    الأيام القادمة واليوم (غير المجدولة بعد)
                                </div>
                                <small class="text-muted">يشمل <strong id="mqScopeUpcomingCount">0</strong> ذكرى قادمة في الدورة الحالية</small>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="mq-bulk-choice" data-bulk-scope="all_unscheduled">
                                <div class="fw-bold text-dark small">
                                    <i class="bx bx-calendar-star" style="color:#c4921d;"></i>
                                    كامل الشهر (وجدولة ما مضى للعام القادم)
                                </div>
                                <small class="text-muted">يشمل <strong id="mqScopeAllCount">0</strong> ذكرى غير مجدولة في الشهر</small>
                            </div>
                        </div>
                        <div class="col-12" id="mqScopeManualWrap">
                            <div class="mq-bulk-choice d-flex flex-wrap align-items-center justify-content-between gap-2" data-bulk-scope="manual" id="mqManualScopeCard">
                                <div>
                                    <div class="fw-bold text-dark small">
                                        <i class="bx bx-list-check text-primary"></i>
                                        الأفراد المحددون يدوياً من القائمة فقط (<strong id="mqScopeManualCount">0</strong>)
                                    </div>
                                    <small class="text-muted">اضغط لفتح القائمة وتحديد أو إلغاء تحديد أي متوفى بحرية</small>
                                </div>
                                <span class="badge rounded-pill px-2 py-1" id="mqManualDrawerToggleBadge" style="background:#0f292e;color:#ffe58f;font-size:11px;">
                                    <span id="mqManualDrawerToggleText">فتح القائمة للتحديد</span>
                                    <i class="bx bx-chevron-down align-middle" id="mqManualDrawerToggleIcon"></i>
                                </span>
                            </div>

                            {{-- Expandable Checklist Drawer inside Modal --}}
                            <div class="mq-modal-manual-drawer d-none" id="mqModalManualDrawer">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                    <div class="d-flex flex-wrap align-items-center gap-1 flex-grow-1" style="min-width:220px;">
                                        <select class="form-select form-select-sm w-auto fw-bold" id="mqModalManualDayFilter" style="font-size:11.5px;">
                                            <option value="all">كل الأيام</option>
                                        </select>
                                        <input type="text"
                                               class="form-control form-control-sm flex-grow-1"
                                               id="mqModalManualSearchInput"
                                               placeholder="ابحث بالاسم داخل قائمة الشهر..."
                                               autocomplete="off"
                                               style="min-width:150px;">
                                    </div>
                                    <div class="d-flex align-items-center gap-1">
                                        <button type="button" class="btn btn-sm btn-dark py-1 px-2" id="mqModalSelectAllBtn" style="font-size:11.5px;">
                                            <i class="bx bx-check-square"></i> تحديد المعروض
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2" id="mqModalUnselectAllBtn" style="font-size:11.5px;">
                                            <i class="bx bx-x-circle"></i> إلغاء المعروض
                                        </button>
                                    </div>
                                </div>
                                <div class="mq-modal-manual-list" id="mqModalManualList"></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- B. Delivery Hour & Day Offset --}}
                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-bold text-dark mb-1">2. ساعة الإرسال التلقائي:</label>
                        <input type="time" class="form-control fw-bold mb-2" id="mqBulkTimeInput" value="09:00" dir="ltr" style="border-color:#c89b3c;font-size:15px;">
                        <div class="d-flex flex-wrap gap-1">
                            <button type="button" class="mq-time-chip" data-pick-time="08:00">08:00 ص</button>
                            <button type="button" class="mq-time-chip active" data-pick-time="09:00">09:00 ص</button>
                            <button type="button" class="mq-time-chip" data-pick-time="13:00">01:00 م</button>
                            <button type="button" class="mq-time-chip" data-pick-time="17:00">05:00 م</button>
                            <button type="button" class="mq-time-chip" data-pick-time="20:00">08:00 م</button>
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-bold text-dark mb-1">3. يوم التنبيه:</label>
                        <select class="form-select" id="mqBulkDayOffsetSelect">
                            <option value="0" selected>في نفس يوم الذكرى السنوية</option>
                            <option value="-1">قبل يوم الذكرى بـ 24 ساعة (عشية الذكرى)</option>
                        </select>
                        <small class="text-muted d-block mt-1">يُحسب التوقيت بدقة وفق التوقيت المحلي لجهازك</small>
                    </div>
                </div>

                {{-- C. Same-Day Multiple Anniversaries Strategy --}}
                <div class="mb-3">
                    <label class="form-label fw-bold text-dark mb-1">4. عند مصادفة أكثر من ذكرى وفاة في نفس اليوم:</label>
                    <div class="row g-2">
                        <div class="col-12 col-md-7">
                            <div class="mq-bulk-choice active" data-sameday-mode="staggered">
                                <div class="fw-bold text-dark small">إشعار مستقل لكل متوفى بصورته (بفاصل 15 دقيقة)</div>
                                <small class="text-muted">موصى به — يبرز اسم وصورة كل فقيد دون إزعاج الهواتف في نفس الثانية</small>
                            </div>
                        </div>
                        <div class="col-12 col-md-5">
                            <div class="mq-bulk-choice" data-sameday-mode="merged">
                                <div class="fw-bold text-dark small">دمج وفيات اليوم في إشعار موحّد</div>
                                <small class="text-muted">إشعار واحد يجمع أسماء الراحلين في ذلك اليوم</small>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- D. Auto-Photos & Recipients --}}
                <div class="p-3 rounded-3 bg-light border">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" id="mqBulkAttachPhotosCheck" checked>
                            <label class="form-check-label fw-bold small text-dark" for="mqBulkAttachPhotosCheck">
                                إرفاق صورة كل متوفى تلقائياً مع الإشعار (الشخصية أو الشاهد إن وُجدت)
                            </label>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <label class="small fw-bold text-secondary mb-0" for="mqBulkTargetTypeSelect">المستلمون:</label>
                            <select class="form-select form-select-sm w-auto fw-bold" id="mqBulkTargetTypeSelect">
                                <option value="all" selected>جميع الأجهزة المفعّلة ({{ $recipientUsersCount }})</option>
                                <option value="selected">تحديد مستخدمين معينين...</option>
                            </select>
                        </div>
                    </div>

                    <div id="mqBulkSpecificUsersWrap" class="mt-2 pt-2 border-top d-none">
                        <label class="form-label small fw-bold text-dark mb-1">اختر مستخدمي التطبيق المستلمين (يمكن اختيار أكثر من مستخدم بـ Ctrl/Cmd):</label>
                        <select class="form-select form-select-sm" id="mqBulkUsersSelect" multiple size="4">
                            @foreach($recipientUsers as $ru)
                                <option value="{{ $ru->id }}">{{ $ru->Name }} (#{{ $ru->id }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light d-flex align-items-center justify-content-between">
                <div class="small fw-bold" style="color:#0f292e;" id="mqBulkSummaryLine">
                    جاهز لجدولة الإشعارات
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">إلغاء</button>
                    <button type="button"
                            class="btn btn-sm px-4 py-2 fw-bold"
                            id="mqConfirmBulkScheduleBtn"
                            style="background:#0f292e;color:#ffe58f;border-radius:9px;">
                        <i class="bx bx-check-double"></i> اعتماد الجدولة الجماعية الآن
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const MONTHS_DATA = @json($monthsData);
    const CURRENT_MONTH = Number(@json($currentMonth));
    const CURRENT_DAY = Number(@json($currentDay));
    const CSRF_TOKEN = @json(csrf_token());
    const BULK_URL = @json(route('remembrance.calendar.bulk'));
    const CLEAR_MONTH_URL = @json(route('remembrance.calendar.clear.month'));

    let activeMonth = Number(@json($selectedMonth)) || CURRENT_MONTH;
    let selectedDayFilter = null; // null = show all month entries
    let viewMode = 'grid'; // 'grid' | 'table'
    let bulkScope = 'upcoming'; // 'upcoming' | 'all_unscheduled' | 'manual'
    let sameDayMode = 'staggered'; // 'staggered' | 'merged'
    let manualCheckedKeys = new Set();

    const ribbonEl = document.getElementById('mqMonthsRibbon');
    const daysGridEl = document.getElementById('mqDaysGrid');
    const activeHeadingEl = document.getElementById('mqActiveMonthHeading');
    const inspectorTitleEl = document.getElementById('mqInspectorTitle');
    const inspectorSubEl = document.getElementById('mqInspectorSub');
    const inspectorBodyEl = document.getElementById('mqInspectorBody');
    const showAllDaysBtn = document.getElementById('mqShowAllMonthDaysBtn');
    const bulkBtnLabelEl = document.getElementById('mqBulkBtnLabel');
    const clearMonthBtn = document.getElementById('mqClearMonthSchedBtn');

    const kpiMonthNameEl = document.getElementById('mqKpiMonthName');
    const kpiMonthTotalEl = document.getElementById('mqKpiMonthTotal');
    const kpiMonthSchedEl = document.getElementById('mqKpiMonthScheduled');
    const kpiMonthReadyEl = document.getElementById('mqKpiMonthReady');

    const gridWrapEl = document.getElementById('mqCalendarGridWrap');
    const gridInnerEl = document.getElementById('mqCalGridInner');
    const hScrollGroupEl = document.getElementById('mqHScrollGroup');
    const scrollRightBtn = document.getElementById('mqScrollRightBtn');
    const scrollLeftBtn = document.getElementById('mqScrollLeftBtn');
    const toggleFitBtn = document.getElementById('mqToggleFitScreenBtn');
    const fitBtnLabelEl = document.getElementById('mqFitBtnLabel');
    const tableWrapEl = document.getElementById('mqChecklistTableWrap');
    const checklistTbodyEl = document.getElementById('mqChecklistTbody');
    const checkAllMonthEl = document.getElementById('mqCheckAllMonth');
    const checkAllMonthLabelEl = document.getElementById('mqCheckAllMonthLabel');
    const checklistDayFilterEl = document.getElementById('mqChecklistDayFilter');
    const checklistSearchInputEl = document.getElementById('mqChecklistSearchInput');
    const selectedManualCountEl = document.getElementById('mqSelectedManualCount');

    let isFitScreen = false;
    try {
        isFitScreen = window.localStorage.getItem('mq_cal_fit_screen') === '1';
    } catch (e) {}
    let suppressNextCellClick = false;

    function syncHorizontalScrollState() {
        if (!gridWrapEl || !gridInnerEl) return;
        gridInnerEl.classList.toggle('is-fit-screen', isFitScreen);
        if (toggleFitBtn && fitBtnLabelEl) {
            toggleFitBtn.classList.toggle('btn-dark', isFitScreen);
            toggleFitBtn.classList.toggle('btn-outline-secondary', !isFitScreen);
            fitBtnLabelEl.textContent = isFitScreen ? 'عرض واسع' : 'احتواء الـ 7 أيام';
        }

        const hasOverflow = (gridWrapEl.scrollWidth - gridWrapEl.clientWidth) > 4;
        gridWrapEl.classList.toggle('is-scrollable', hasOverflow && viewMode === 'grid');
        if (hScrollGroupEl) {
            hScrollGroupEl.classList.toggle('d-none', !hasOverflow || viewMode !== 'grid');
        }
    }

    const modalEl = document.getElementById('mqBulkScheduleModal');
    function getBulkModal() {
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

    function getMonthObj(m) {
        return MONTHS_DATA.find(function (x) { return Number(x.month) === Number(m); }) || MONTHS_DATA[0];
    }

    function toast(type, msg) {
        if (window.toastr && typeof window.toastr[type] === 'function') {
            window.toastr.options = { closeButton: true, progressBar: true, positionClass: 'toast-top-left', rtl: true };
            window.toastr[type](msg);
        } else {
            alert(msg);
        }
    }

    function renderMonthsRibbon() {
        let html = '';
        MONTHS_DATA.forEach(function (mObj) {
            const isActive = Number(mObj.month) === Number(activeMonth);
            let tag = '';
            if (mObj.is_current_month) {
                tag = '<span class="mq-month-now-tag">الحالي</span>';
            } else if (mObj.is_next_month) {
                tag = '<span class="mq-month-now-tag">القادم</span>';
            }

            const schedBadge = mObj.scheduled_count > 0
                ? '<span class="text-success fw-bold" style="' + (isActive ? 'color:#6ee7b7 !important;' : '') + '">✓ ' + mObj.scheduled_count + ' مجدول</span>'
                : '<span>' + mObj.target_year + 'م</span>';

            html +=
                '<div class="mq-month-tile ' + (isActive ? 'active' : '') + '" data-pick-month="' + mObj.month + '">' +
                    '<div class="mq-month-tile-name">' +
                        '<span>' + mObj.month + '. ' + esc(mObj.name) + '</span>' +
                        tag +
                    '</div>' +
                    '<div class="mq-month-tile-sub">' +
                        '<span><strong>' + mObj.total_count + '</strong> ذكرى</span>' +
                        schedBadge +
                    '</div>' +
                '</div>';
        });
        ribbonEl.innerHTML = html;
    }

    function renderActiveMonth() {
        const mObj = getMonthObj(activeMonth);
        if (!mObj) return;

        // Update URL query cleanly without page reload
        try {
            const url = new URL(window.location.href);
            url.searchParams.set('month', String(mObj.month));
            window.history.replaceState({}, '', url.toString());
        } catch (e) {}

        // Update Hero KPIs & Buttons
        activeHeadingEl.textContent = 'شهر ' + mObj.name + ' ' + mObj.target_year + 'م (' + mObj.total_count + ' ذكرى)';
        kpiMonthNameEl.textContent = 'شهر ' + mObj.name;
        kpiMonthTotalEl.textContent = String(mObj.total_count);
        kpiMonthSchedEl.textContent = String(mObj.scheduled_count);
        kpiMonthReadyEl.textContent = String(mObj.schedulable_unscheduled_count);
        bulkBtnLabelEl.textContent = 'الجدولة الجماعية لشهر ' + mObj.name;

        if (clearMonthBtn) {
            clearMonthBtn.classList.toggle('d-none', mObj.scheduled_count === 0);
        }

        // Index entries by day
        const byDay = {};
        mObj.entries.forEach(function (e) {
            if (!byDay[e.day]) byDay[e.day] = [];
            byDay[e.day].push(e);
        });

        // Initialize manualCheckedKeys for unscheduled entries of this month
        manualCheckedKeys = new Set();
        mObj.entries.forEach(function (e) {
            if (!e.is_scheduled && !e.is_past_in_month) {
                manualCheckedKeys.add(e.norm_key);
            }
        });
        if (manualCheckedKeys.size === 0) {
            mObj.entries.forEach(function (e) {
                if (!e.is_scheduled) manualCheckedKeys.add(e.norm_key);
            });
        }

        // Render 7-column calendar cells
        let gridHtml = '';
        for (let b = 0; b < mObj.grid_offset; b++) {
            gridHtml += '<div class="mq-day-cell is-empty"></div>';
        }

        for (let d = 1; d <= mObj.days_in_month; d++) {
            const list = byDay[d] || [];
            const isToday = mObj.is_current_month && d === CURRENT_DAY;
            const isSelected = selectedDayFilter === d;
            let cls = 'mq-day-cell';
            if (list.length > 0) cls += ' has-events';
            if (isToday) cls += ' is-today';
            if (isSelected) cls += ' is-selected';

            let chipsHtml = '';
            const maxVisible = 2;
            list.slice(0, maxVisible).forEach(function (p) {
                chipsHtml +=
                    '<div class="mq-day-person-chip ' + (p.is_scheduled ? 'chip-scheduled' : '') + '" title="' + esc(p.name) + '">' +
                        '<span class="chip-name">' + esc(p.short_name) + '</span>' +
                        (p.is_scheduled ? '<span>✓</span>' : '') +
                    '</div>';
            });
            if (list.length > maxVisible) {
                chipsHtml += '<div class="mq-day-more-pill">+' + (list.length - maxVisible) + ' آخرين</div>';
            }

            gridHtml +=
                '<div class="' + cls + '" data-day-cell="' + d + '">' +
                    '<div class="mq-day-num-row">' +
                        '<span class="mq-day-num">' + d + '</span>' +
                        (isToday ? '<span class="mq-today-pill" style="font-size:9.5px;padding:1px 6px;">اليوم</span>' :
                            (list.length > 0 ? '<span class="badge bg-light text-secondary border" style="font-size:10px;">' + list.length + '</span>' : '')) +
                    '</div>' +
                    chipsHtml +
                '</div>';
        }

        const totalCells = mObj.grid_offset + mObj.days_in_month;
        const trailing = (7 - (totalCells % 7)) % 7;
        for (let t = 0; t < trailing; t++) {
            gridHtml += '<div class="mq-day-cell is-empty"></div>';
        }
        daysGridEl.innerHTML = gridHtml;

        populateDayFilterOptions(mObj, byDay);
        renderChecklistTable(mObj);
        renderInspector(mObj);
        syncHorizontalScrollState();
    }

    function populateDayFilterOptions(mObj, byDay) {
        const dayKeys = Object.keys(byDay).map(Number).sort(function (a, b) { return a - b; });
        let tableOpts = '<option value="all">كل أيام الشهر (' + mObj.entries.length + ')</option>';
        let modalOpts = '<option value="all">كل الأيام (' + mObj.entries.length + ')</option>';
        dayKeys.forEach(function (d) {
            const cnt = byDay[d] ? byDay[d].length : 0;
            if (cnt > 0) {
                const lbl = d + ' ' + esc(mObj.name) + ' (' + cnt + ')';
                tableOpts += '<option value="' + d + '">' + lbl + '</option>';
                modalOpts += '<option value="' + d + '">' + lbl + '</option>';
            }
        });
        if (checklistDayFilterEl) {
            checklistDayFilterEl.innerHTML = tableOpts;
            checklistDayFilterEl.value = 'all';
        }
        if ( checklistSearchInputEl ) {
            checklistSearchInputEl.value = '';
        }
        const modalDaySel = document.getElementById('mqModalManualDayFilter');
        if (modalDaySel) {
            modalDaySel.innerHTML = modalOpts;
            modalDaySel.value = 'all';
        }
    }

    function getVisibleChecklistEntries(mObj) {
        if (!mObj || !Array.isArray(mObj.entries)) return [];
        const dayVal = checklistDayFilterEl ? checklistDayFilterEl.value : 'all';
        const q = checklistSearchInputEl ? checklistSearchInputEl.value.trim() : '';
        return mObj.entries.filter(function (e) {
            if (dayVal !== 'all' && Number(e.day) !== Number(dayVal)) return false;
            if (q.length > 0 && e.name.indexOf(q) === -1 && String(e.day).indexOf(q) === -1) return false;
            return true;
        });
    }

    function renderChecklistTable(mObj) {
        if (!checklistTbodyEl) return;
        if (mObj.entries.length === 0) {
            checklistTbodyEl.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">لا توجد ذكريات مسجّلة في هذا الشهر</td></tr>';
            updateManualCountUI();
            return;
        }

        const visibleEntries = getVisibleChecklistEntries(mObj);
        if (visibleEntries.length === 0) {
            checklistTbodyEl.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">لا توجد نتائج مطابقة للتصفية الحالية</td></tr>';
            updateManualCountUI();
            return;
        }

        let rows = '';
        visibleEntries.forEach(function (e) {
            const checked = manualCheckedKeys.has(e.norm_key);
            const disabled = e.is_scheduled;
            rows +=
                '<tr>' +
                    '<td>' +
                        '<input type="checkbox" class="form-check-input mq-manual-row-check" ' +
                            'data-norm-key="' + esc(e.norm_key) + '" ' +
                            (checked ? 'checked ' : '') +
                            (disabled ? 'disabled ' : '') + '>' +
                    '</td>' +
                    '<td class="fw-bold">' + e.day + ' ' + esc(mObj.name) + '</td>' +
                    '<td class="fw-bold text-dark">' + esc(e.name) + '</td>' +
                    '<td class="small text-muted">' + esc(e.formatted_death_date) + ' (' + esc(e.years_label) + ')</td>' +
                    '<td>' + (e.block ? '<span class="badge bg-light text-dark border">بلوك ' + esc(e.block) + '</span>' : '—') + '</td>' +
                    '<td>' +
                        (e.is_scheduled
                            ? '<span class="badge bg-success-subtle text-success border border-success-subtle">✓ مجدول</span>'
                            : (e.is_past_in_month
                                ? '<span class="badge bg-light text-muted border">يجدول لعام ' + e.next_future_year + '</span>'
                                : '<span class="badge bg-warning-subtle text-dark border border-warning-subtle">جاهز للجدولة</span>')) +
                    '</td>' +
                    '<td>' +
                        '<a href="' + esc(e.schedule_url) + '" class="btn btn-sm btn-outline-dark py-0 px-2" style="font-size:11px;">جدولة</a>' +
                    '</td>' +
                '</tr>';
        });

        checklistTbodyEl.innerHTML = rows;
        updateManualCountUI();
    }

    function updateManualCountUI() {
        if (selectedManualCountEl) {
            selectedManualCountEl.textContent = String(manualCheckedKeys.size);
        }
        const scopeManualCountEl = document.getElementById('mqScopeManualCount');
        if (scopeManualCountEl) {
            scopeManualCountEl.textContent = String(manualCheckedKeys.size);
        }
        if (checkAllMonthEl) {
            const mObj = getMonthObj(activeMonth);
            const visibleUnsched = getVisibleChecklistEntries(mObj).filter(function (e) { return !e.is_scheduled; });
            const allVisibleChecked = visibleUnsched.length > 0 && visibleUnsched.every(function (e) { return manualCheckedKeys.has(e.norm_key); });
            checkAllMonthEl.checked = allVisibleChecked;
            if (checkAllMonthLabelEl) {
                const isFiltered = (checklistDayFilterEl && checklistDayFilterEl.value !== 'all') || (checklistSearchInputEl && checklistSearchInputEl.value.trim() !== '');
                checkAllMonthLabelEl.textContent = isFiltered
                    ? 'تحديد / إلغاء تحديد النتائج المعروضة (' + visibleUnsched.length + ')'
                    : 'تحديد جميع الذكريات غير المجدولة في هذا الشهر';
            }
        }
    }

    function renderInspector(mObj) {
        let filtered = mObj.entries;
        if (selectedDayFilter !== null) {
            filtered = mObj.entries.filter(function (e) { return Number(e.day) === Number(selectedDayFilter); });
            inspectorTitleEl.textContent = 'ذكريات يوم ' + selectedDayFilter + ' ' + mObj.name;
            inspectorSubEl.textContent = filtered.length + ' حالة وفاة مسجّلة في هذا اليوم';
            showAllDaysBtn.classList.remove('d-none');
        } else {
            inspectorTitleEl.textContent = 'جميع ذكريات شهر ' + mObj.name + ' (' + mObj.entries.length + ')';
            inspectorSubEl.textContent = 'اضغط على أي خلية يوم في التقويم لعرض ذلك اليوم فقط';
            showAllDaysBtn.classList.add('d-none');
        }

        if (filtered.length === 0) {
            inspectorBodyEl.innerHTML =
                '<div class="text-center py-5 text-muted">' +
                    '<i class="bx bx-calendar-event fs-1 d-block mb-2 text-secondary"></i>' +
                    '<div class="fw-bold text-dark">لا توجد ذكرى وفاة مسجّلة في هذا اليوم</div>' +
                    '<small>اختر يوماً آخر أو اضغط «كل أيام الشهر»</small>' +
                '</div>';
            return;
        }

        let html = '';
        filtered.forEach(function (item) {
            const initChar = item.name ? item.name.trim().charAt(0) : 'م';
            const avatarHtml = item.photo_url
                ? '<img src="' + esc(item.photo_url) + '" class="mq-person-avatar" alt="photo" onerror="this.style.display=\'none\';">'
                : '<div class="mq-person-avatar-fallback">' + esc(initChar) + '</div>';

            let schedInfo = '';
            if (item.is_scheduled && item.scheduled_epoch_ms) {
                let fTime = '';
                try {
                    const rawTime = new Date(Number(item.scheduled_epoch_ms)).toLocaleString('ar-KW-u-nu-latn', {
                        month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit', numberingSystem: 'latn'
                    });
                    fTime = (typeof window.mqToLatinDigits === 'function')
                        ? window.mqToLatinDigits(rawTime)
                        : rawTime
                            .replace(/[\u0660-\u0669]/g, function (ch) { return String(ch.charCodeAt(0) - 0x0660); })
                            .replace(/[\u06F0-\u06F9]/g, function (ch) { return String(ch.charCodeAt(0) - 0x06F0); });
                } catch (e) {}
                schedInfo = '<div class="mt-1"><span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:11px;">✓ مجدول تلقائياً (' + esc(fTime) + ')</span></div>';
            }

            html +=
                '<div class="mq-person-card ' + (item.is_scheduled ? 'is-sched' : '') + '">' +
                    '<div class="d-flex align-items-start gap-2">' +
                        avatarHtml +
                        '<div class="flex-grow-1 min-w-0">' +
                            '<div class="d-flex align-items-center justify-content-between gap-1">' +
                                '<span class="' + (item.is_today ? 'mq-today-pill' : 'mq-date-pill') + '">' +
                                    item.day + ' ' + esc(mObj.name) + (item.is_today ? ' • اليوم' : '') +
                                '</span>' +
                                '<span class="badge bg-light text-muted border" style="font-size:10px;">' + esc(item.source_label) + '</span>' +
                            '</div>' +
                            '<div class="fw-bold text-dark mt-1" style="font-size:13.5px;word-break:break-word;">' + esc(item.name) + '</div>' +
                            '<div class="text-muted" style="font-size:11.5px;">' +
                                'تاريخ الوفاة: ' + esc(item.formatted_death_date) + ' • ' + esc(item.years_label) +
                                (item.block ? ' • بلوك ' + esc(item.block) : '') +
                            '</div>' +
                            schedInfo +
                        '</div>' +
                    '</div>' +
                    '<div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mt-2 pt-2 border-top">' +
                        '<div class="d-flex gap-1">' +
                            '<a href="' + esc(item.schedule_url) + '" class="btn btn-sm fw-bold py-1 px-2" style="background:#0f292e;color:#ffe58f;font-size:11px;border-radius:7px;">' +
                                '<i class="bx bx-time-five"></i> جدولة' +
                            '</a>' +
                            '<a href="' + esc(item.prayer_url) + '" class="btn btn-sm btn-outline-dark py-1 px-2" style="font-size:11px;border-radius:7px;">' +
                                'إرسال فوري' +
                            '</a>' +
                        '</div>' +
                        '<a href="' + esc(item.edit_url) + '" class="btn btn-sm btn-light border py-1 px-2" style="font-size:11px;border-radius:7px;">' +
                            'السجل' +
                        '</a>' +
                    '</div>' +
                '</div>';
        });

        inspectorBodyEl.innerHTML = html;
    }

    // Ribbon Month Click
    ribbonEl.addEventListener('click', function (e) {
        const tile = e.target.closest('[data-pick-month]');
        if (!tile) return;
        activeMonth = Number(tile.getAttribute('data-pick-month'));
        selectedDayFilter = null;
        if (gridWrapEl) gridWrapEl.scrollLeft = 0;
        renderMonthsRibbon();
        renderActiveMonth();
    });

    document.getElementById('mqPrevMonthBtn').addEventListener('click', function () {
        activeMonth = activeMonth <= 1 ? 12 : activeMonth - 1;
        selectedDayFilter = null;
        if (gridWrapEl) gridWrapEl.scrollLeft = 0;
        renderMonthsRibbon();
        renderActiveMonth();
    });

    document.getElementById('mqNextMonthBtn').addEventListener('click', function () {
        activeMonth = activeMonth >= 12 ? 1 : activeMonth + 1;
        selectedDayFilter = null;
        if (gridWrapEl) gridWrapEl.scrollLeft = 0;
        renderMonthsRibbon();
        renderActiveMonth();
    });

    // Day Cell Click (ignores drag-to-scroll gestures)
    daysGridEl.addEventListener('click', function (e) {
        if (suppressNextCellClick) {
            suppressNextCellClick = false;
            return;
        }
        const cell = e.target.closest('[data-day-cell]');
        if (!cell) return;
        const d = Number(cell.getAttribute('data-day-cell'));
        selectedDayFilter = (selectedDayFilter === d) ? null : d;
        daysGridEl.querySelectorAll('[data-day-cell]').forEach(function (c) {
            c.classList.toggle('is-selected', Number(c.getAttribute('data-day-cell')) === selectedDayFilter);
        });
        const curMonthObj = getMonthObj(activeMonth);
        if (checklistDayFilterEl) {
            const optExists = selectedDayFilter !== null && checklistDayFilterEl.querySelector('option[value="' + selectedDayFilter + '"]');
            checklistDayFilterEl.value = optExists ? String(selectedDayFilter) : 'all';
            renderChecklistTable(curMonthObj);
        }
        renderInspector(curMonthObj);
    });

    // Smooth Horizontal Scrolling: Mouse Drag-to-Pan + Quick Arrow Buttons + Fit Toggle
    if (gridWrapEl) {
        let isMouseDown = false;
        let dragStartX = 0;
        let dragStartScrollLeft = 0;
        let hasDragged = false;

        gridWrapEl.addEventListener('mousedown', function (e) {
            if (e.button !== 0 || isFitScreen) return;
            if ((gridWrapEl.scrollWidth - gridWrapEl.clientWidth) <= 4) return;
            isMouseDown = true;
            hasDragged = false;
            dragStartX = e.clientX;
            dragStartScrollLeft = gridWrapEl.scrollLeft;
        });

        window.addEventListener('mousemove', function (e) {
            if (!isMouseDown) return;
            const dx = e.clientX - dragStartX;
            if (!hasDragged && Math.abs(dx) >= 6) {
                hasDragged = true;
                gridWrapEl.classList.add('is-dragging');
            }
            if (hasDragged) {
                e.preventDefault();
                gridWrapEl.scrollLeft = dragStartScrollLeft - dx;
            }
        });

        window.addEventListener('mouseup', function () {
            if (!isMouseDown) return;
            isMouseDown = false;
            gridWrapEl.classList.remove('is-dragging');
            if (hasDragged) {
                suppressNextCellClick = true;
                setTimeout(function () { suppressNextCellClick = false; }, 120);
            }
        });

        window.addEventListener('resize', syncHorizontalScrollState);
    }

    if (scrollLeftBtn && gridWrapEl) {
        scrollLeftBtn.addEventListener('click', function () {
            gridWrapEl.scrollBy({ left: -280, behavior: 'smooth' });
        });
    }

    if (scrollRightBtn && gridWrapEl) {
        scrollRightBtn.addEventListener('click', function () {
            gridWrapEl.scrollBy({ left: 280, behavior: 'smooth' });
        });
    }

    if (toggleFitBtn) {
        toggleFitBtn.addEventListener('click', function () {
            isFitScreen = !isFitScreen;
            try {
                window.localStorage.setItem('mq_cal_fit_screen', isFitScreen ? '1' : '0');
            } catch (e) {}
            syncHorizontalScrollState();
        });
    }

    showAllDaysBtn.addEventListener('click', function () {
        selectedDayFilter = null;
        daysGridEl.querySelectorAll('[data-day-cell]').forEach(function (c) { c.classList.remove('is-selected'); });
        const curMonthObj = getMonthObj(activeMonth);
        if (checklistDayFilterEl && checklistDayFilterEl.value !== 'all') {
            checklistDayFilterEl.value = 'all';
            renderChecklistTable(curMonthObj);
        }
        renderInspector(curMonthObj);
    });

    // View Toggle (Grid vs Checklist)
    const viewGridBtn = document.getElementById('mqViewGridBtn');
    const viewTableBtn = document.getElementById('mqViewTableBtn');

    viewGridBtn.addEventListener('click', function () {
        viewMode = 'grid';
        viewGridBtn.className = 'btn btn-dark active';
        viewTableBtn.className = 'btn btn-outline-dark';
        gridWrapEl.classList.remove('d-none');
        tableWrapEl.classList.add('d-none');
        if (toggleFitBtn) toggleFitBtn.classList.remove('d-none');
        syncHorizontalScrollState();
    });

    viewTableBtn.addEventListener('click', function () {
        viewMode = 'table';
        viewTableBtn.className = 'btn btn-dark active';
        viewGridBtn.className = 'btn btn-outline-dark';
        tableWrapEl.classList.remove('d-none');
        gridWrapEl.classList.add('d-none');
        if (toggleFitBtn) toggleFitBtn.classList.add('d-none');
        if (hScrollGroupEl) hScrollGroupEl.classList.add('d-none');
    });

    // Manual Checklist Checkboxes
    if (checklistTbodyEl) {
        checklistTbodyEl.addEventListener('change', function (e) {
            const cb = e.target.closest('.mq-manual-row-check');
            if (!cb) return;
            const k = cb.getAttribute('data-norm-key');
            if (cb.checked) manualCheckedKeys.add(k);
            else manualCheckedKeys.delete(k);
            updateManualCountUI();
        });
    }

    if (checkAllMonthEl) {
        checkAllMonthEl.addEventListener('change', function () {
            const mObj = getMonthObj(activeMonth);
            const visibleUnsched = getVisibleChecklistEntries(mObj).filter(function (e) { return !e.is_scheduled; });
            if (checkAllMonthEl.checked) {
                visibleUnsched.forEach(function (e) {
                    manualCheckedKeys.add(e.norm_key);
                });
            } else {
                visibleUnsched.forEach(function (e) {
                    manualCheckedKeys.delete(e.norm_key);
                });
            }
            checklistTbodyEl.querySelectorAll('.mq-manual-row-check:not(:disabled)').forEach(function (cb) {
                cb.checked = manualCheckedKeys.has(cb.getAttribute('data-norm-key'));
            });
            updateManualCountUI();
        });
    }

    if (checklistDayFilterEl) {
        checklistDayFilterEl.addEventListener('change', function () {
            const mObj = getMonthObj(activeMonth);
            selectedDayFilter = checklistDayFilterEl.value === 'all' ? null : Number(checklistDayFilterEl.value);
            daysGridEl.querySelectorAll('[data-day-cell]').forEach(function (c) {
                c.classList.toggle('is-selected', Number(c.getAttribute('data-day-cell')) === selectedDayFilter);
            });
            renderChecklistTable(mObj);
            renderInspector(mObj);
        });
    }

    if (checklistSearchInputEl) {
        checklistSearchInputEl.addEventListener('input', function () {
            renderChecklistTable(getMonthObj(activeMonth));
        });
    }

    // Instant Annual Search across all 12 months
    const searchInput = document.getElementById('mqCalSearchInput');
    const searchResultsEl = document.getElementById('mqCalSearchResults');

    searchInput.addEventListener('input', function () {
        const q = searchInput.value.trim();
        if (q.length < 2) {
            searchResultsEl.style.display = 'none';
            return;
        }

        const matches = [];
        MONTHS_DATA.forEach(function (mObj) {
            mObj.entries.forEach(function (item) {
                if (item.name.indexOf(q) !== -1) {
                    matches.push({ mObj: mObj, item: item });
                }
            });
        });

        if (matches.length === 0) {
            searchResultsEl.innerHTML = '<div class="p-3 text-center text-muted small">لا توجد نتائج مطابقة في الرزنامة</div>';
            searchResultsEl.style.display = 'block';
            return;
        }

        let html = '';
        matches.slice(0, 15).forEach(function (hit) {
            html +=
                '<div class="mq-cal-search-item" data-jump-month="' + hit.mObj.month + '" data-jump-day="' + hit.item.day + '">' +
                    '<div>' +
                        '<div class="fw-bold small text-dark">' + esc(hit.item.name) + '</div>' +
                        '<div class="text-muted" style="font-size:11px;">تاريخ الوفاة: ' + esc(hit.item.formatted_death_date) + '</div>' +
                    '</div>' +
                    '<span class="mq-date-pill">' + hit.item.day + ' ' + esc(hit.mObj.name) + '</span>' +
                '</div>';
        });
        searchResultsEl.innerHTML = html;
        searchResultsEl.style.display = 'block';
    });

    searchResultsEl.addEventListener('click', function (e) {
        const row = e.target.closest('[data-jump-month]');
        if (!row) return;
        activeMonth = Number(row.getAttribute('data-jump-month'));
        selectedDayFilter = Number(row.getAttribute('data-jump-day'));
        searchResultsEl.style.display = 'none';
        searchInput.value = '';

        if (viewMode !== 'grid') viewGridBtn.click();
        renderMonthsRibbon();
        renderActiveMonth();

        const targetCell = daysGridEl.querySelector('[data-day-cell="' + selectedDayFilter + '"]');
        if (targetCell) {
            targetCell.classList.add('pulse-highlight');
            targetCell.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'center' });
        }
    });

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.mq-cal-search-wrap')) {
            searchResultsEl.style.display = 'none';
        }
    });

    // ================= Bulk Prayer Notification Scheduler Modal =================
    function getCandidatesForScope(mObj, scope) {
        if (scope === 'manual') {
            return mObj.entries.filter(function (e) { return !e.is_scheduled && manualCheckedKeys.has(e.norm_key); });
        }
        if (scope === 'all_unscheduled') {
            return mObj.entries.filter(function (e) { return !e.is_scheduled; });
        }
        // 'upcoming'
        return mObj.entries.filter(function (e) { return !e.is_scheduled && !e.is_past_in_month; });
    }

    const modalManualDrawerEl = document.getElementById('mqModalManualDrawer');
    const modalManualListEl = document.getElementById('mqModalManualList');
    const modalManualDayFilterEl = document.getElementById('mqModalManualDayFilter');
    const modalManualSearchEl = document.getElementById('mqModalManualSearchInput');
    const modalSelectAllBtn = document.getElementById('mqModalSelectAllBtn');
    const modalUnselectAllBtn = document.getElementById('mqModalUnselectAllBtn');
    const manualToggleTextEl = document.getElementById('mqManualDrawerToggleText');
    const manualToggleIconEl = document.getElementById('mqManualDrawerToggleIcon');
    let isManualDrawerOpen = false;

    function setManualDrawerOpen(openState) {
        isManualDrawerOpen = Boolean(openState);
        if (modalManualDrawerEl) {
            modalManualDrawerEl.classList.toggle('d-none', !isManualDrawerOpen);
        }
        if (manualToggleTextEl) {
            manualToggleTextEl.textContent = isManualDrawerOpen ? 'إخفاء القائمة' : 'فتح القائمة للتحديد';
        }
        if (manualToggleIconEl) {
            manualToggleIconEl.className = isManualDrawerOpen ? 'bx bx-chevron-up align-middle' : 'bx bx-chevron-down align-middle';
        }
    }

    function syncAllManualCheckboxesUI() {
        // Sync background checklist table
        if (checklistTbodyEl) {
            checklistTbodyEl.querySelectorAll('.mq-manual-row-check:not(:disabled)').forEach(function (cb) {
                cb.checked = manualCheckedKeys.has(cb.getAttribute('data-norm-key'));
            });
        }
        // Sync modal checklist drawer
        if (modalManualListEl) {
            modalManualListEl.querySelectorAll('.mq-modal-manual-check:not(:disabled)').forEach(function (cb) {
                const k = cb.getAttribute('data-norm-key');
                const isChecked = manualCheckedKeys.has(k);
                cb.checked = isChecked;
                const row = cb.closest('.mq-modal-manual-item');
                if (row) row.classList.toggle('is-checked', isChecked);
            });
        }
        updateManualCountUI();
        updateBulkSummaryLine();
    }

    function getFilteredModalEntries(mObj) {
        if (!mObj || !Array.isArray(mObj.entries)) return [];
        const dayVal = modalManualDayFilterEl ? modalManualDayFilterEl.value : 'all';
        const q = modalManualSearchEl ? modalManualSearchEl.value.trim() : '';
        return mObj.entries.filter(function (e) {
            if (dayVal !== 'all' && Number(e.day) !== Number(dayVal)) return false;
            if (q.length > 0 && e.name.indexOf(q) === -1 && String(e.day).indexOf(q) === -1) return false;
            return true;
        });
    }

    function renderModalManualChecklist() {
        if (!modalManualListEl) return;
        const mObj = getMonthObj(activeMonth);

        if (!mObj || mObj.entries.length === 0) {
            modalManualListEl.innerHTML = '<div class="p-3 text-center text-muted small">لا توجد ذكريات مسجّلة في هذا الشهر</div>';
            return;
        }

        const filteredEntries = getFilteredModalEntries(mObj);

        if (filteredEntries.length === 0) {
            modalManualListEl.innerHTML = '<div class="p-3 text-center text-muted small">لا توجد أسماء مطابقة للبحث أو اليوم المحدد</div>';
            return;
        }

        let html = '';
        filteredEntries.forEach(function (e) {
            const isChecked = !e.is_scheduled && manualCheckedKeys.has(e.norm_key);
            const isDisabled = e.is_scheduled;
            const rowCls = 'mq-modal-manual-item' + (isChecked ? ' is-checked' : '') + (isDisabled ? ' is-disabled' : '');

            let badgeHtml = '';
            if (e.is_scheduled) {
                badgeHtml = '<span class="badge bg-success-subtle text-success border border-success-subtle">✓ مجدول مسبقاً</span>';
            } else if (e.is_past_in_month) {
                badgeHtml = '<span class="badge bg-light text-secondary border" style="font-size:10px;">لعام ' + e.next_future_year + '</span>';
            }

            html +=
                '<label class="' + rowCls + '">' +
                    '<div class="d-flex align-items-center gap-2 min-w-0">' +
                        '<input type="checkbox" class="form-check-input mt-0 flex-shrink-0 mq-modal-manual-check" ' +
                            'data-norm-key="' + esc(e.norm_key) + '" ' +
                            (isChecked ? 'checked ' : '') +
                            (isDisabled ? 'disabled ' : '') + '>' +
                        '<span class="' + (e.is_today ? 'mq-today-pill' : 'mq-date-pill') + ' flex-shrink-0">' +
                            e.day + ' ' + esc(mObj.name) +
                        '</span>' +
                        '<div class="min-w-0">' +
                            '<div class="fw-bold text-dark text-truncate" style="font-size:12.5px;">' + esc(e.name) + '</div>' +
                            '<div class="text-muted" style="font-size:11px;">' +
                                esc(e.formatted_death_date) + (e.block ? ' • بلوك ' + esc(e.block) : '') +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="flex-shrink-0">' + badgeHtml + '</div>' +
                '</label>';
        });

        modalManualListEl.innerHTML = html;
    }

    if (modalManualListEl) {
        modalManualListEl.addEventListener('change', function (e) {
            const cb = e.target.closest('.mq-modal-manual-check');
            if (!cb) return;
            const k = cb.getAttribute('data-norm-key');
            if (cb.checked) manualCheckedKeys.add(k);
            else manualCheckedKeys.delete(k);

            const row = cb.closest('.mq-modal-manual-item');
            if (row) row.classList.toggle('is-checked', cb.checked);

            // Ensure scope automatically stays 'manual' when editing individuals
            if (bulkScope !== 'manual') {
                bulkScope = 'manual';
                document.querySelectorAll('[data-bulk-scope]').forEach(function (x) {
                    x.classList.toggle('active', x.getAttribute('data-bulk-scope') === 'manual');
                });
            }
            syncAllManualCheckboxesUI();
        });
    }

    if (modalManualSearchEl) {
        modalManualSearchEl.addEventListener('input', renderModalManualChecklist);
    }

    if (modalManualDayFilterEl) {
        modalManualDayFilterEl.addEventListener('change', renderModalManualChecklist);
    }

    if (modalSelectAllBtn) {
        modalSelectAllBtn.addEventListener('click', function () {
            const mObj = getMonthObj(activeMonth);
            if (!mObj) return;
            getFilteredModalEntries(mObj).forEach(function (e) {
                if (!e.is_scheduled) manualCheckedKeys.add(e.norm_key);
            });
            bulkScope = 'manual';
            document.querySelectorAll('[data-bulk-scope]').forEach(function (x) {
                x.classList.toggle('active', x.getAttribute('data-bulk-scope') === 'manual');
            });
            syncAllManualCheckboxesUI();
        });
    }

    if (modalUnselectAllBtn) {
        modalUnselectAllBtn.addEventListener('click', function () {
            const mObj = getMonthObj(activeMonth);
            if (!mObj) return;
            getFilteredModalEntries(mObj).forEach(function (e) {
                manualCheckedKeys.delete(e.norm_key);
            });
            bulkScope = 'manual';
            document.querySelectorAll('[data-bulk-scope]').forEach(function (x) {
                x.classList.toggle('active', x.getAttribute('data-bulk-scope') === 'manual');
            });
            syncAllManualCheckboxesUI();
        });
    }

    function openBulkModal(preferManual) {
        const bsBulkModal = getBulkModal();
        if (!bsBulkModal) return;
        const mObj = getMonthObj(activeMonth);
        document.getElementById('mqModalMonthLabel').textContent = 'شهر ' + mObj.name + ' ' + mObj.target_year + 'م';

        if (modalManualSearchEl) modalManualSearchEl.value = '';
        if (modalManualDayFilterEl) {
            modalManualDayFilterEl.value = (preferManual && checklistDayFilterEl) ? checklistDayFilterEl.value : 'all';
        }
        renderModalManualChecklist();

        const upcomingList = getCandidatesForScope(mObj, 'upcoming');
        const allUnschedList = getCandidatesForScope(mObj, 'all_unscheduled');
        const manualList = getCandidatesForScope(mObj, 'manual');

        document.getElementById('mqScopeUpcomingCount').textContent = String(upcomingList.length);
        document.getElementById('mqScopeAllCount').textContent = String(allUnschedList.length);
        document.getElementById('mqScopeManualCount').textContent = String(manualList.length);

        if (preferManual) {
            bulkScope = 'manual';
            setManualDrawerOpen(true);
        } else {
            bulkScope = upcomingList.length > 0 ? 'upcoming' : 'all_unscheduled';
            setManualDrawerOpen(false);
        }

        document.querySelectorAll('[data-bulk-scope]').forEach(function (el) {
            el.classList.toggle('active', el.getAttribute('data-bulk-scope') === bulkScope);
        });

        updateBulkSummaryLine();
        bsBulkModal.show();
    }

    function updateBulkSummaryLine() {
        const mObj = getMonthObj(activeMonth);
        const list = getCandidatesForScope(mObj, bulkScope);
        const timeVal = document.getElementById('mqBulkTimeInput').value || '09:00';
        const summaryEl = document.getElementById('mqBulkSummaryLine');
        const confirmBtn = document.getElementById('mqConfirmBulkScheduleBtn');

        if (list.length === 0) {
            summaryEl.innerHTML = '<span class="text-danger">لا توجد ذكريات غير مجدولة في هذا النطاق</span>';
            confirmBtn.disabled = true;
        } else {
            summaryEl.innerHTML = 'سيتم جدولة <strong>(' + list.length + ')</strong> ذكرى تلقائياً عند الساعة <strong dir="ltr">' + esc(timeVal) + '</strong>';
            confirmBtn.disabled = false;
        }
    }

    document.getElementById('mqOpenBulkModalBtn').addEventListener('click', function () {
        openBulkModal(false);
    });

    const schedSelectedBtn = document.getElementById('mqScheduleSelectedBtn');
    if (schedSelectedBtn) {
        schedSelectedBtn.addEventListener('click', function () {
            openBulkModal(true);
        });
    }

    document.querySelectorAll('[data-bulk-scope]').forEach(function (el) {
        el.addEventListener('click', function () {
            const clickedScope = el.getAttribute('data-bulk-scope');
            if (clickedScope === 'manual') {
                if (bulkScope === 'manual') {
                    // Clicking again toggles opening/closing the manual checklist drawer
                    setManualDrawerOpen(!isManualDrawerOpen);
                } else {
                    bulkScope = 'manual';
                    renderModalManualChecklist();
                    setManualDrawerOpen(true);
                }
            } else {
                bulkScope = clickedScope;
                setManualDrawerOpen(false);
            }
            document.querySelectorAll('[data-bulk-scope]').forEach(function (x) {
                x.classList.toggle('active', x.getAttribute('data-bulk-scope') === bulkScope);
            });
            updateBulkSummaryLine();
        });
    });

    document.querySelectorAll('[data-sameday-mode]').forEach(function (el) {
        el.addEventListener('click', function () {
            sameDayMode = el.getAttribute('data-sameday-mode');
            document.querySelectorAll('[data-sameday-mode]').forEach(function (x) { x.classList.remove('active'); });
            el.classList.add('active');
        });
    });

    document.querySelectorAll('[data-pick-time]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const t = btn.getAttribute('data-pick-time');
            document.getElementById('mqBulkTimeInput').value = t;
            document.querySelectorAll('[data-pick-time]').forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            updateBulkSummaryLine();
        });
    });

    const targetTypeSelect = document.getElementById('mqBulkTargetTypeSelect');
    const specificUsersWrap = document.getElementById('mqBulkSpecificUsersWrap');
    const bulkUsersSelect = document.getElementById('mqBulkUsersSelect');
    if (targetTypeSelect && specificUsersWrap) {
        targetTypeSelect.addEventListener('change', function () {
            specificUsersWrap.classList.toggle('d-none', targetTypeSelect.value !== 'selected');
        });
    }

    document.getElementById('mqBulkTimeInput').addEventListener('input', updateBulkSummaryLine);

    // Execute Bulk Schedule
    document.getElementById('mqConfirmBulkScheduleBtn').addEventListener('click', function () {
        const confirmBtn = this;
        const mObj = getMonthObj(activeMonth);
        const candidates = getCandidatesForScope(mObj, bulkScope);
        if (candidates.length === 0) return;

        let chosenUserSelect = ['all'];
        if (targetTypeSelect && targetTypeSelect.value === 'selected') {
            chosenUserSelect = bulkUsersSelect
                ? Array.from(bulkUsersSelect.selectedOptions).map(function (o) { return o.value; })
                : [];
            if (chosenUserSelect.length === 0) {
                toast('warning', 'يرجى اختيار مستخدم واحد على الأقل من القائمة');
                return;
            }
        }

        const timeParts = (document.getElementById('mqBulkTimeInput').value || '09:00').split(':');
        const hh = Number(timeParts[0] || 9);
        const mm = Number(timeParts[1] || 0);
        const dayOffset = Number(document.getElementById('mqBulkDayOffsetSelect').value || 0);
        const attachPhotos = document.getElementById('mqBulkAttachPhotosCheck').checked;
        const tzLabel = (Intl && Intl.DateTimeFormat) ? (Intl.DateTimeFormat().resolvedOptions().timeZone || '') : '';

        const itemsPayload = candidates.map(function (entry) {
            const iso = entry.next_future_iso; // YYYY-MM-DD
            const parts = iso.split('-').map(Number);
            const localDate = new Date(parts[0], parts[1] - 1, parts[2] + dayOffset, hh, mm, 0);
            return {
                norm_key: entry.norm_key,
                date_iso: iso,
                scheduled_unix_ts: Math.floor(localDate.getTime() / 1000)
            };
        });

        confirmBtn.disabled = true;
        const origHtml = confirmBtn.innerHTML;
        confirmBtn.innerHTML = '<span>جاري حفظ الجدولة الجماعية...</span>';

        fetch(BULK_URL, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                items: itemsPayload,
                same_day_mode: sameDayMode,
                attach_photos: attachPhotos ? 1 : 0,
                stagger_minutes: 15,
                timezone_label: tzLabel,
                user_select: chosenUserSelect
            }),
            credentials: 'same-origin'
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data && data.status) {
                toast('success', data.message || 'تمت الجدولة الجماعية بنجاح');
                setTimeout(function () {
                    window.location.href = window.location.pathname + '?month=' + mObj.month;
                }, 650);
            } else {
                confirmBtn.disabled = false;
                confirmBtn.innerHTML = origHtml;
                toast('warning', (data && data.message) ? data.message : 'تعذّرت الجدولة');
            }
        })
        .catch(function () {
            confirmBtn.disabled = false;
            confirmBtn.innerHTML = origHtml;
            toast('error', 'تعذّر الاتصال بالخادم');
        });
    });

    // Clear Pending Month Schedule
    if (clearMonthBtn) {
        clearMonthBtn.addEventListener('click', function () {
            const mObj = getMonthObj(activeMonth);
            if (!window.confirm('هل تريد إلغاء جميع الإشعارات المجدولة المعلّقة لشهر ' + mObj.name + '؟')) {
                return;
            }
            clearMonthBtn.disabled = true;

            fetch(CLEAR_MONTH_URL, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ month: mObj.month }),
                credentials: 'same-origin'
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data && data.status) {
                    toast('info', data.message || 'تم إلغاء جدولة الشهر');
                    setTimeout(function () {
                        window.location.href = window.location.pathname + '?month=' + mObj.month;
                    }, 500);
                } else {
                    clearMonthBtn.disabled = false;
                }
            })
            .catch(function () {
                clearMonthBtn.disabled = false;
            });
        });
    }

    // Initial mount
    renderMonthsRibbon();
    renderActiveMonth();
});
</script>

@endsection
