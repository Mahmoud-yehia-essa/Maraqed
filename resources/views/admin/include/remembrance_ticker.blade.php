@php
    $tickerData = $remembranceTicker ?? \App\Services\RemembranceTickerService::buildTickerPayload();
    $tTodayItems = $tickerData['today_items'] ?? [];
    $tMonthItems = $tickerData['month_items'] ?? [];
    $tTodayCount = (int) ($tickerData['today_count'] ?? count($tTodayItems));
    $tMonthCount = (int) ($tickerData['month_count'] ?? count($tMonthItems));
    $tMonthName = $tickerData['month_name'] ?? '';
    $initialChapter = $tTodayCount > 0 ? 'today' : 'month';
    $initialRenderItems = $initialChapter === 'today' ? $tTodayItems : $tMonthItems;
@endphp

<style>
    /* =====================================================================
       Maraqed Broadcast Remembrance News Ticker (Dashboard Top, Non-Sticky)
       Chapter-Based Animated Transitions: Today -> Cinematic Morph -> Month
       ===================================================================== */
    #mqNewsTickerBar.mq-ntk-bar {
        position: relative;
        width: auto;
        margin: -1.5rem -1.5rem 1.25rem -1.5rem;
        height: 48px;
        z-index: 2;
        background: linear-gradient(90deg, #08191d 0%, #0f2c32 50%, #08191d 100%) !important;
        border-bottom: 2px solid rgba(201, 162, 54, 0.45) !important;
        box-shadow: 0 6px 18px rgba(8, 25, 29, 0.18);
        display: flex;
        align-items: stretch;
        direction: rtl;
        overflow: hidden;
        user-select: none;
        font-family: "Cairo", sans-serif;
        -webkit-font-smoothing: antialiased;
    }

    @media print {
        #mqNewsTickerBar.mq-ntk-bar {
            display: none !important;
        }
    }

    /* Synchronized 2.5px Golden Chapter Progress Line along bottom edge */
    #mqNewsTickerBar .mq-ntk-progress-line {
        position: absolute;
        bottom: 0;
        right: 0;
        height: 2.5px;
        width: 100%;
        background: linear-gradient(90deg, #ffe58f 0%, #d4af37 60%, #f59e0b 100%);
        transform-origin: right center;
        transform: scaleX(0);
        z-index: 5;
        pointer-events: none;
        box-shadow: 0 0 8px rgba(255, 229, 143, 0.65);
    }

    #mqNewsTickerBar .mq-ntk-progress-line.is-running {
        animation-name: mqNtkProgressFill;
        animation-duration: var(--mq-ntk-total-time, 30s);
        animation-timing-function: linear;
        animation-iteration-count: 1;
        animation-fill-mode: both;
    }

    @keyframes mqNtkProgressFill {
        0% { transform: scaleX(0); }
        100% { transform: scaleX(1); }
    }

    /* Luminous Golden Shimmer Sweep on Chapter Transition */
    #mqNewsTickerBar .mq-ntk-shimmer {
        position: absolute;
        top: 0;
        bottom: 0;
        right: -45%;
        width: 40%;
        background: linear-gradient(
            90deg,
            rgba(212, 175, 55, 0) 0%,
            rgba(255, 229, 143, 0.22) 50%,
            rgba(212, 175, 55, 0) 100%
        );
        transform: skewX(-22deg);
        z-index: 4;
        pointer-events: none;
        opacity: 0;
    }

    #mqNewsTickerBar .mq-ntk-shimmer.sweep-active {
        animation: mqNtkShimmerSweep 0.82s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }

    @keyframes mqNtkShimmerSweep {
        0% {
            right: -40%;
            opacity: 0;
        }
        20% {
            opacity: 1;
        }
        100% {
            right: 110%;
            opacity: 0;
        }
    }

    /* Right Broadcast Crest (3D Morphing Chapter Header) */
    #mqNewsTickerBar .mq-ntk-crest {
        position: relative;
        z-index: 3;
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        padding: 0 16px 0 22px;
        background: linear-gradient(135deg, #e3c35b 0%, #c4982a 100%) !important;
        color: #07171a !important;
        font-weight: 800;
        font-size: 13.5px;
        white-space: nowrap;
        box-shadow: -6px 0 16px rgba(0, 0, 0, 0.35);
        perspective: 500px;
        transition: background 0.45s ease, color 0.45s ease;
    }

    #mqNewsTickerBar .mq-ntk-crest::after {
        content: "";
        position: absolute;
        top: 0;
        bottom: 0;
        left: -11px;
        width: 22px;
        background: inherit;
        transform: skewX(18deg);
        z-index: -1;
        border-left: 2px solid rgba(255, 255, 255, 0.45);
        transition: background 0.45s ease, border-color 0.45s ease;
    }

    /* Distinct Royal Emerald-Gold Crest Style for "في مثل هذا الشهر" Chapter */
    #mqNewsTickerBar.chapter-month .mq-ntk-crest {
        background: linear-gradient(135deg, #17525b 0%, #0d333a 100%) !important;
        color: #ffe58f !important;
    }

    #mqNewsTickerBar.chapter-month .mq-ntk-crest::after {
        border-left-color: #d4af37;
    }

    #mqNewsTickerBar .mq-ntk-crest-inner {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transform-origin: center center;
        transition: transform 0.34s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.26s ease;
    }

    #mqNewsTickerBar .mq-ntk-crest-inner.flip-out {
        transform: rotateX(88deg) translateY(-4px);
        opacity: 0;
    }

    #mqNewsTickerBar .mq-ntk-crest-inner.flip-in-prep {
        transform: rotateX(-88deg) translateY(4px);
        opacity: 0;
        transition: none !important;
    }

    #mqNewsTickerBar .mq-ntk-live-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #07171a;
        box-shadow: 0 0 0 0 rgba(7, 23, 26, 0.65);
        animation: mqNtkPulse 2s infinite;
        flex-shrink: 0;
        transition: background 0.35s ease;
    }

    #mqNewsTickerBar.chapter-month .mq-ntk-live-dot {
        background: #ffe58f;
    }

    @keyframes mqNtkPulse {
        0% { box-shadow: 0 0 0 0 rgba(212, 175, 55, 0.6); }
        70% { box-shadow: 0 0 0 6px rgba(212, 175, 55, 0); }
        100% { box-shadow: 0 0 0 0 rgba(212, 175, 55, 0); }
    }

    #mqNewsTickerBar .mq-ntk-crest-count {
        background: #081b1f !important;
        color: #ffe58f !important;
        font-size: 11.5px;
        font-weight: 800;
        padding: 2px 9px;
        border-radius: 999px;
        line-height: 1.35;
        border: 1px solid rgba(255, 229, 143, 0.25);
    }

    #mqNewsTickerBar.chapter-month .mq-ntk-crest-count {
        background: rgba(212, 175, 55, 0.2) !important;
        border-color: rgba(255, 229, 143, 0.55);
    }

    /* Center Marquee Viewport & Animated Stage */
    #mqNewsTickerBar .mq-ntk-viewport {
        flex: 1 1 auto;
        min-width: 0;
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: flex-start;
        direction: rtl;
        padding-right: 18px;
        background: transparent !important;
    }

    #mqNewsTickerBar .mq-ntk-viewport::before,
    #mqNewsTickerBar .mq-ntk-viewport::after {
        content: "";
        position: absolute;
        top: 0;
        bottom: 0;
        width: 26px;
        z-index: 2;
        pointer-events: none;
    }

    #mqNewsTickerBar .mq-ntk-viewport::before {
        right: 0;
        background: linear-gradient(to left, #0b2227, rgba(11, 34, 39, 0));
    }

    #mqNewsTickerBar .mq-ntk-viewport::after {
        left: 0;
        background: linear-gradient(to right, #08191d, rgba(8, 25, 29, 0));
    }

    /* Stage wrapper handles vertical slide + fade chapter transitions cleanly */
    #mqNewsTickerBar .mq-ntk-stage {
        display: flex;
        align-items: center;
        justify-content: flex-start;
        width: 100%;
        transition: transform 0.42s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.36s ease;
        transform: translateY(0);
        opacity: 1;
    }

    #mqNewsTickerBar .mq-ntk-stage.stage-exit {
        transform: translateY(-15px);
        opacity: 0;
    }

    #mqNewsTickerBar .mq-ntk-stage.stage-enter-prep {
        transform: translateY(16px);
        opacity: 0;
        transition: none !important;
    }

    /* Track handles horizontal single-chapter broadcast pass */
    #mqNewsTickerBar .mq-ntk-track {
        display: flex;
        flex-direction: row;
        align-items: center;
        flex-shrink: 0;
        width: max-content;
        background: transparent !important;
        will-change: transform;
    }

    #mqNewsTickerBar .mq-ntk-track.is-scrolling {
        animation-name: mqNtkChapterPass;
        animation-delay: var(--mq-ntk-delay, 1.35s);
        animation-duration: var(--mq-ntk-duration, 28s);
        animation-timing-function: linear;
        animation-iteration-count: 1;
        animation-fill-mode: both;
    }

    #mqNewsTickerBar:hover .mq-ntk-track.is-scrolling,
    #mqNewsTickerBar.is-paused .mq-ntk-track.is-scrolling,
    #mqNewsTickerBar:hover .mq-ntk-progress-line.is-running,
    #mqNewsTickerBar.is-paused .mq-ntk-progress-line.is-running {
        animation-play-state: paused !important;
    }

    @keyframes mqNtkChapterPass {
        0% {
            transform: translate3d(0, 0, 0);
        }
        100% {
            transform: translate3d(var(--mq-ntk-shift, 600px), 0, 0);
        }
    }

    #mqNewsTickerBar .mq-ntk-unit {
        display: inline-flex;
        flex-direction: row;
        align-items: center;
        flex-shrink: 0;
        background: transparent !important;
    }

    #mqNewsTickerBar .mq-ntk-entry {
        display: inline-flex !important;
        align-items: center !important;
        gap: 9px;
        white-space: nowrap;
        padding: 0 6px !important;
        margin: 0 !important;
        border: none !important;
        border-radius: 0 !important;
        background: transparent !important;
        box-shadow: none !important;
        font-size: 14.5px;
        line-height: 1.2;
    }

    #mqNewsTickerBar .mq-ntk-star {
        color: #e6be4c;
        font-size: 14px;
        margin: 0 18px;
        flex-shrink: 0;
        text-shadow: 0 0 8px rgba(230, 190, 76, 0.45);
    }

    #mqNewsTickerBar .mq-ntk-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 800;
        line-height: 1.3;
        flex-shrink: 0;
    }

    #mqNewsTickerBar .mq-ntk-badge.badge-today {
        background: linear-gradient(135deg, #ffe58f 0%, #d4af37 100%) !important;
        color: #07171a !important;
        box-shadow: 0 0 10px rgba(212, 175, 55, 0.45);
    }

    #mqNewsTickerBar .mq-ntk-badge.badge-month {
        background: rgba(212, 175, 55, 0.18) !important;
        border: 1px solid rgba(240, 204, 98, 0.55) !important;
        color: #ffe58f !important;
    }

    #mqNewsTickerBar .mq-ntk-badge.badge-dua {
        background: rgba(16, 185, 129, 0.22) !important;
        border: 1px solid rgba(110, 231, 183, 0.5) !important;
        color: #a7f3d0 !important;
    }

    #mqNewsTickerBar .mq-ntk-lead {
        color: #ffffff !important;
        font-weight: 600;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.45);
    }

    #mqNewsTickerBar .mq-ntk-name {
        color: #ffd95a !important;
        font-weight: 800;
        font-size: 15px;
        text-decoration: none !important;
        border-bottom: 1px dashed rgba(255, 217, 90, 0.55);
        padding-bottom: 1px;
        text-shadow: 0 1px 3px rgba(0, 0, 0, 0.55);
        transition: color 0.16s ease, border-color 0.16s ease;
    }

    #mqNewsTickerBar .mq-ntk-name:hover {
        color: #ffffff !important;
        border-bottom-color: #ffffff;
    }

    #mqNewsTickerBar .mq-ntk-date {
        color: #e2e8f0 !important;
        font-size: 13px;
        font-weight: 700;
    }

    #mqNewsTickerBar .mq-ntk-prayer {
        color: #6ee7b7 !important;
        font-weight: 700;
        font-size: 13.5px;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.4);
    }

    #mqNewsTickerBar .mq-ntk-dua-btn {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 9px;
        border-radius: 7px;
        background: rgba(212, 175, 55, 0.16) !important;
        border: 1px solid rgba(240, 204, 98, 0.5) !important;
        color: #ffe58f !important;
        font-size: 11.5px;
        font-weight: 700;
        text-decoration: none !important;
        transition: all 0.16s ease;
    }

    #mqNewsTickerBar .mq-ntk-dua-btn:hover {
        background: #d4af37 !important;
        border-color: #d4af37 !important;
        color: #07171a !important;
    }

    /* Left Broadcast Chapter Switcher & Pause Controls */
    #mqNewsTickerBar .mq-ntk-controls {
        position: relative;
        z-index: 3;
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 0 14px;
        background: #061417 !important;
        border-right: 1px solid rgba(212, 175, 55, 0.35);
    }

    #mqNewsTickerBar .mq-ntk-filter-group {
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    #mqNewsTickerBar .mq-ntk-filter-btn {
        border: 1px solid rgba(255, 255, 255, 0.18);
        background: rgba(255, 255, 255, 0.05);
        color: #cbd5e1 !important;
        font-size: 11.5px;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 7px;
        cursor: pointer;
        transition: all 0.25s ease;
        white-space: nowrap;
    }

    #mqNewsTickerBar .mq-ntk-filter-btn:hover {
        border-color: #e6be4c;
        color: #ffffff !important;
    }

    #mqNewsTickerBar .mq-ntk-filter-btn.active {
        background: linear-gradient(135deg, rgba(212, 175, 55, 0.28), rgba(212, 175, 55, 0.14)) !important;
        border-color: #e6be4c !important;
        color: #ffe58f !important;
        box-shadow: 0 0 10px rgba(212, 175, 55, 0.22);
    }

    #mqNewsTickerBar .mq-ntk-pause-btn {
        width: 29px;
        height: 29px;
        border-radius: 7px;
        border: 1px solid rgba(212, 175, 55, 0.45);
        background: rgba(212, 175, 55, 0.14);
        color: #ffe58f !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 17px;
        padding: 0;
        transition: all 0.15s ease;
    }

    #mqNewsTickerBar .mq-ntk-pause-btn:hover {
        background: #d4af37 !important;
        color: #07171a !important;
    }

    @media (max-width: 767.98px) {
        #mqNewsTickerBar .mq-ntk-filter-group {
            display: none;
        }
        #mqNewsTickerBar .mq-ntk-crest {
            padding: 0 10px 0 14px;
            font-size: 12px;
        }
    }
</style>

<div class="mq-ntk-bar {{ $initialChapter === 'month' ? 'chapter-month' : 'chapter-today' }}"
     id="mqNewsTickerBar"
     role="region"
     aria-label="شريط ذكرى الوفاء والدعاء">

    {{-- Golden Shimmer Wave Overlay for Chapter Transitions --}}
    <div class="mq-ntk-shimmer" id="mqNtkShimmer" aria-hidden="true"></div>

    {{-- Bottom Synchronized Chapter Progress Line --}}
    <div class="mq-ntk-progress-line" id="mqNtkProgressLine" aria-hidden="true"></div>

    {{-- Right Broadcast Crest (Morphs between "في مثل هذا اليوم" and "في مثل هذا الشهر") --}}
    <div class="mq-ntk-crest" id="mqNtkCrest">
        <div class="mq-ntk-crest-inner" id="mqNtkCrestInner">
            <span class="mq-ntk-live-dot"></span>
            <span id="mqNtkCrestTitle">
                {{ $initialChapter === 'today' ? 'في مثل هذا اليوم' : 'في مثل هذا الشهر' }}
            </span>
            <span class="mq-ntk-crest-count" id="mqNtkCrestCount">
                @if($initialChapter === 'today')
                    {{ $tTodayCount }}
                @elseif($tMonthCount > 0)
                    {{ $tMonthName }} • {{ $tMonthCount }}
                @else
                    الفاتحة
                @endif
            </span>
        </div>
    </div>

    {{-- Center Animated Stage & Marquee Track --}}
    <div class="mq-ntk-viewport" id="mqNtkViewport" title="مرّر المؤشر لإيقاف الشريط مؤقتاً وقراءة الأسماء">
        <div class="mq-ntk-stage" id="mqNtkStage">
            <div class="mq-ntk-track" id="mqNtkTrack">
                <div class="mq-ntk-unit">
                    @foreach($initialRenderItems as $item)
                        <div class="mq-ntk-entry">
                            <span class="mq-ntk-badge {{ !empty($item['is_today']) ? 'badge-today' : 'badge-month' }}">
                                {{ $item['badge'] }}
                            </span>
                            <span class="mq-ntk-lead">{{ $item['lead_phrase'] }}:</span>
                            <a href="{{ $item['edit_url'] }}" class="mq-ntk-name">{{ $item['name'] }}</a>
                            <span class="mq-ntk-date">{{ $item['date_phrase'] }}</span>
                            <span class="mq-ntk-prayer">— {{ $item['prayer_phrase'] }}</span>
                            <a href="{{ $item['prayer_url'] }}" class="mq-ntk-dua-btn" title="تجهيز إشعار دعاء للعائلة">
                                <i class="bx bx-bell"></i><span>إشعار دعاء</span>
                            </a>
                        </div>
                        <span class="mq-ntk-star" aria-hidden="true">✦</span>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Left Chapter Pills & Pause Control --}}
    <div class="mq-ntk-controls">
        @if($tTodayCount > 0 || $tMonthCount > 0)
            <div class="mq-ntk-filter-group" role="tablist" aria-label="فصول شريط الذكرى">
                @if($tTodayCount > 0)
                    <button type="button"
                            class="mq-ntk-filter-btn {{ $initialChapter === 'today' ? 'active' : '' }}"
                            data-ntk-chapter="today"
                            title="عرض وفيات مثل هذا اليوم">
                        اليوم ({{ $tTodayCount }})
                    </button>
                @endif
                @if($tMonthCount > 0)
                    <button type="button"
                            class="mq-ntk-filter-btn {{ $initialChapter === 'month' ? 'active' : '' }}"
                            data-ntk-chapter="month"
                            title="عرض وفيات مثل هذا الشهر">
                        شهر {{ $tMonthName }} ({{ $tMonthCount }})
                    </button>
                @endif
            </div>
        @endif
        <button type="button"
                class="mq-ntk-pause-btn"
                id="mqNtkPauseBtn"
                title="إيقاف مؤقت / تشغيل الشريط"
                aria-label="إيقاف مؤقت أو تشغيل الشريط">
            <i class="bx bx-pause" id="mqNtkPauseIcon"></i>
        </button>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tickerPayload = @json($tickerData);
    const barEl = document.getElementById('mqNewsTickerBar');
    const shimmerEl = document.getElementById('mqNtkShimmer');
    const progressEl = document.getElementById('mqNtkProgressLine');
    const crestInnerEl = document.getElementById('mqNtkCrestInner');
    const crestTitleEl = document.getElementById('mqNtkCrestTitle');
    const crestCountEl = document.getElementById('mqNtkCrestCount');
    const viewportEl = document.getElementById('mqNtkViewport');
    const stageEl = document.getElementById('mqNtkStage');
    const trackEl = document.getElementById('mqNtkTrack');
    const pauseBtn = document.getElementById('mqNtkPauseBtn');
    const pauseIcon = document.getElementById('mqNtkPauseIcon');
    const chapterBtns = document.querySelectorAll('[data-ntk-chapter]');

    if (!barEl || !viewportEl || !stageEl || !trackEl) return;

    const todayItems = Array.isArray(tickerPayload.today_items)
        ? tickerPayload.today_items
        : (Array.isArray(tickerPayload.items) ? tickerPayload.items.filter(function (it) { return Boolean(it.is_today); }) : []);
    const monthItems = Array.isArray(tickerPayload.month_items)
        ? tickerPayload.month_items
        : (Array.isArray(tickerPayload.items) ? tickerPayload.items : []);
    const monthName = tickerPayload.month_name || 'الشهر';

    // Determine available chapters in order: Today first, then Month
    const availableChapters = [];
    if (todayItems.length > 0) availableChapters.push('today');
    if (monthItems.length > 0) availableChapters.push('month');
    if (availableChapters.length === 0) availableChapters.push('dua');

    let currentChapter = availableChapters[0];
    let isPaused = false;
    let isTransitioning = false;
    let transitionTimers = [];

    const PIXELS_PER_SECOND = 56;
    const OPENING_HOLD_SECONDS = 1.35;

    function esc(val) {
        return String(val == null ? '' : val)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function clearPendingTimers() {
        transitionTimers.forEach(function (id) { clearTimeout(id); });
        transitionTimers = [];
    }

    function buildChapterHtml(chapter) {
        const list = chapter === 'today' ? todayItems : (chapter === 'month' ? monthItems : []);
        let html = '';

        list.forEach(function (it) {
            const badgeCls = it.is_today ? 'badge-today' : 'badge-month';
            html +=
                '<div class="mq-ntk-entry">' +
                    '<span class="mq-ntk-badge ' + badgeCls + '">' + esc(it.badge) + '</span>' +
                    '<span class="mq-ntk-lead">' + esc(it.lead_phrase) + ':</span>' +
                    '<a href="' + esc(it.edit_url) + '" class="mq-ntk-name">' + esc(it.name) + '</a>' +
                    '<span class="mq-ntk-date">' + esc(it.date_phrase) + '</span>' +
                    '<span class="mq-ntk-prayer">— ' + esc(it.prayer_phrase) + '</span>' +
                    '<a href="' + esc(it.prayer_url) + '" class="mq-ntk-dua-btn" title="تجهيز إشعار دعاء للعائلة">' +
                        '<i class="bx bx-bell"></i><span>إشعار دعاء</span>' +
                    '</a>' +
                '</div>' +
                '<span class="mq-ntk-star" aria-hidden="true">✦</span>';
        });

        if (chapter === 'today') {
            html +=
                '<div class="mq-ntk-entry">' +
                    '<span class="mq-ntk-badge badge-dua">الفاتحة والدعاء</span>' +
                    '<span class="mq-ntk-lead">رحم الله من رحلوا في مثل هذا اليوم من عائلة آل معرفي وأسكنهم فسيح جناته</span>' +
                    '<span class="mq-ntk-prayer">— الفاتحة لأرواحهم الطاهرة</span>' +
                '</div>';
        } else {
            html +=
                '<div class="mq-ntk-entry">' +
                    '<span class="mq-ntk-badge badge-dua">الفاتحة والدعاء</span>' +
                    '<span class="mq-ntk-lead">اللهم اغفر لجميع موتى عائلة آل معرفي والمسلمين، وارفع درجاتهم في عليين، واجعل قبورهم روضةً من رياض الجنة</span>' +
                    '<span class="mq-ntk-prayer">— نسألكم قراءة سورة الفاتحة لأرواحهم الطاهرة</span>' +
                '</div>';
        }

        return html;
    }

    function applyCrestAndTabs(chapter) {
        barEl.classList.toggle('chapter-month', chapter === 'month');
        barEl.classList.toggle('chapter-today', chapter !== 'month');

        if (crestTitleEl && crestCountEl) {
            if (chapter === 'today') {
                crestTitleEl.textContent = 'في مثل هذا اليوم';
                crestCountEl.textContent = String(todayItems.length);
            } else if (chapter === 'month') {
                crestTitleEl.textContent = 'في مثل هذا الشهر';
                crestCountEl.textContent = monthName + ' • ' + monthItems.length;
            } else {
                crestTitleEl.textContent = 'ذكرى الوفاء والدعاء';
                crestCountEl.textContent = 'الفاتحة';
            }
        }

        chapterBtns.forEach(function (btn) {
            btn.classList.toggle('active', btn.getAttribute('data-ntk-chapter') === chapter);
        });
    }

    function mountAndStartChapter(chapter) {
        currentChapter = chapter;
        trackEl.classList.remove('is-scrolling');
        if (progressEl) progressEl.classList.remove('is-running');

        trackEl.innerHTML = '<div class="mq-ntk-unit" id="mqNtkActiveUnit">' + buildChapterHtml(chapter) + '</div>';

        const unitEl = document.getElementById('mqNtkActiveUnit');
        const trackWidth = unitEl ? unitEl.scrollWidth : trackEl.scrollWidth;
        const vpWidth = Math.max(viewportEl.clientWidth || 0, 320);

        // Exact shift so the very last phrase of the chapter glides comfortably across the bar before transitioning
        const tailKeep = Math.min(200, Math.round(vpWidth * 0.2));
        const shiftPx = Math.max(Math.round(vpWidth * 0.45), trackWidth - tailKeep);
        const scrollDurationSec = Math.max(9, shiftPx / PIXELS_PER_SECOND);
        const totalChapterSec = OPENING_HOLD_SECONDS + scrollDurationSec;

        trackEl.style.setProperty('--mq-ntk-shift', shiftPx + 'px');
        trackEl.style.setProperty('--mq-ntk-delay', OPENING_HOLD_SECONDS + 's');
        trackEl.style.setProperty('--mq-ntk-duration', scrollDurationSec.toFixed(2) + 's');

        if (progressEl) {
            progressEl.style.setProperty('--mq-ntk-total-time', totalChapterSec.toFixed(2) + 's');
        }

        void trackEl.offsetWidth;
        trackEl.classList.add('is-scrolling');
        if (progressEl) {
            void progressEl.offsetWidth;
            progressEl.classList.add('is-running');
        }
    }

    function transitionToChapter(nextChapter) {
        if (isTransitioning) return;
        isTransitioning = true;
        clearPendingTimers();

        // 1. Fire golden shimmer wave across the bar
        if (shimmerEl) {
            shimmerEl.classList.remove('sweep-active');
            void shimmerEl.offsetWidth;
            shimmerEl.classList.add('sweep-active');
        }

        // 2. Flip out right crest + slide/fade out current chapter stage
        if (crestInnerEl) crestInnerEl.classList.add('flip-out');
        stageEl.classList.add('stage-exit');
        if (progressEl) progressEl.classList.remove('is-running');

        // 3. Swap content at mid-transition & animate new chapter in smoothly
        const t1 = setTimeout(function () {
            applyCrestAndTabs(nextChapter);

            if (crestInnerEl) {
                crestInnerEl.classList.remove('flip-out');
                crestInnerEl.classList.add('flip-in-prep');
                void crestInnerEl.offsetWidth;
                crestInnerEl.classList.remove('flip-in-prep');
            }

            stageEl.classList.remove('stage-exit');
            stageEl.classList.add('stage-enter-prep');
            mountAndStartChapter(nextChapter);

            void stageEl.offsetWidth;
            stageEl.classList.remove('stage-enter-prep');

            const t2 = setTimeout(function () {
                isTransitioning = false;
            }, 440);
            transitionTimers.push(t2);
        }, 350);

        transitionTimers.push(t1);
    }

    // Automatically advance from "في مثل هذا اليوم" -> "في مثل هذا الشهر" (and back) when chapter scroll completes
    trackEl.addEventListener('animationend', function (e) {
        if (e.animationName !== 'mqNtkChapterPass' || isTransitioning) return;

        const idx = availableChapters.indexOf(currentChapter);
        const nextChapter = availableChapters[(idx + 1) % availableChapters.length];
        transitionToChapter(nextChapter);
    });

    // Manual chapter click triggers the exact same cinematic transition immediately
    chapterBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = btn.getAttribute('data-ntk-chapter');
            if (!target || target === currentChapter || isTransitioning) return;
            transitionToChapter(target);
        });
    });

    if (pauseBtn) {
        pauseBtn.addEventListener('click', function () {
            isPaused = !isPaused;
            barEl.classList.toggle('is-paused', isPaused);
            if (pauseIcon) {
                pauseIcon.className = isPaused ? 'bx bx-play' : 'bx bx-pause';
            }
        });
    }

    // Initialize first chapter
    applyCrestAndTabs(currentChapter);
    mountAndStartChapter(currentChapter);

    let resizeTimer = null;
    window.addEventListener('resize', function () {
        if (isTransitioning) return;
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function () {
            mountAndStartChapter(currentChapter);
        }, 250);
    });
});
</script>
