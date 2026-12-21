@php
    $schedList = $scheduledNotifications ?? collect();
    $isWidget = !empty($isDashboardWidget);
    $activePendingCount = $schedList->where('status', 'pending')->count();
    $pausedCount = $schedList->where('status', 'paused')->count();
@endphp

<style>
    .mq-sched-card {
        border-radius: 18px;
        border: 1px solid rgba(15, 41, 46, 0.12);
        box-shadow: 0 8px 26px rgba(15, 41, 46, 0.06);
        overflow: hidden;
        background: #ffffff;
    }

    .mq-sched-head {
        background: linear-gradient(135deg, #0f292e 0%, #19484d 70%, #21595c 100%);
        color: #ffffff;
        padding: 15px 20px;
        border-bottom: 2px solid #d4af37;
    }

    .mq-sched-row {
        border: 1px solid #e6eef0;
        border-radius: 14px;
        padding: 14px 16px;
        background: #fcfdfd;
        margin-bottom: 11px;
        transition: all 0.22s ease;
    }

    .mq-sched-row:last-child {
        margin-bottom: 0;
    }

    .mq-sched-row.status-pending {
        border-right: 4px solid #0f766e;
        background: linear-gradient(90deg, #ffffff 0%, #f6fcfb 100%);
    }

    .mq-sched-row.status-paused {
        border-right: 4px solid #d97706;
        background: linear-gradient(90deg, #ffffff 0%, #fffbeb 100%);
    }

    .mq-sched-row.status-sent {
        border-right: 4px solid #10b981;
        background: #f8fafc;
        opacity: 0.92;
    }

    .mq-sched-row.is-removing {
        opacity: 0;
        transform: translateX(-20px);
        pointer-events: none;
    }

    .mq-sched-thumb {
        width: 52px;
        height: 52px;
        border-radius: 12px;
        object-fit: cover;
        border: 1.5px solid #d4af37;
        flex-shrink: 0;
        background: #f1f5f9;
    }

    .mq-sched-thumb-placeholder {
        width: 52px;
        height: 52px;
        border-radius: 12px;
        background: linear-gradient(135deg, #0f292e, #1d5659);
        color: #f6e08d;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        flex-shrink: 0;
    }

    /* Digital Countdown Boxes */
    .mq-cd-wrap {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        direction: rtl;
    }

    .mq-cd-box {
        min-width: 48px;
        padding: 4px 7px;
        border-radius: 9px;
        background: #0f292e;
        color: #ffe58f;
        text-align: center;
        box-shadow: 0 2px 8px rgba(15, 41, 46, 0.14);
        border: 1px solid rgba(212, 175, 55, 0.35);
    }

    .mq-sched-row.status-paused .mq-cd-box {
        background: #78350f;
        color: #fde68a;
        opacity: 0.72;
    }

    .mq-cd-num {
        font-family: "Roboto", "Cairo", sans-serif;
        font-size: 15px;
        font-weight: 800;
        line-height: 1.1;
        display: block;
    }

    .mq-cd-lbl {
        font-size: 9.5px;
        color: rgba(255, 255, 255, 0.78);
        font-weight: 700;
        display: block;
        margin-top: 1px;
    }

    .mq-cd-sep {
        font-weight: 800;
        color: #0f292e;
        font-size: 14px;
    }

    .mq-sched-ctrl-btn {
        border-radius: 8px;
        font-size: 11.5px;
        font-weight: 700;
        padding: 4px 10px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        cursor: pointer;
        transition: all 0.16s ease;
    }
</style>

<div class="mq-sched-card" id="mqScheduledCenterCard">
    <div class="mq-sched-head d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
                  style="width:38px;height:38px;background:rgba(212,175,55,0.2);color:#f6e08d;border:1px solid rgba(212,175,55,0.45);">
                <i class="bx bx-timer fs-4"></i>
            </span>
            <div>
                <h6 class="mb-0 fw-bold text-white" style="font-size:15.5px;">
                    الإشعارات المجدولة وعداد الإرسال التلقائي
                </h6>
                <small style="color:rgba(255,255,255,0.8);font-size:12px;">
                    متابعة الوقت المتبقي بالثانية مع تحكم كامل لتعديل الموعد أو إيقاف الإرسال أو الإرسال الفوري
                </small>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge rounded-pill px-3 py-2" style="background:rgba(16,185,129,0.2);color:#a7f3d0;border:1px solid rgba(110,231,183,0.4);">
                مجدولة نشطة: <strong id="mqSchedActiveBadgeCount">{{ $activePendingCount }}</strong>
            </span>
            @if($pausedCount > 0)
                <span class="badge rounded-pill px-3 py-2" style="background:rgba(245,158,11,0.22);color:#fde68a;border:1px solid rgba(252,211,77,0.45);">
                    متوقفة مؤقتاً: <strong>{{ $pausedCount }}</strong>
                </span>
            @endif
            <a href="{{ route('send.notification', ['schedule_mode' => 1]) }}"
               class="btn btn-sm fw-bold"
               style="background:#d4af37;color:#091b1e;border-radius:9px;font-size:12px;">
                <i class="bx bx-plus-circle"></i> جدولة إشعار جديد
            </a>
            @if($isWidget)
                <a href="{{ route('scheduled.notifications') }}"
                   class="btn btn-sm btn-outline-light"
                   style="border-radius:9px;font-size:12px;">
                    عرض السجل الكامل
                </a>
            @endif
        </div>
    </div>

    <div class="card-body p-3" id="mqScheduledRowsContainer">
        @if($schedList->isEmpty())
            <div class="text-center py-4 my-1" id="mqSchedEmptyState">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2"
                     style="width:52px;height:52px;background:#f0fdf4;color:#0f766e;font-size:26px;">
                    <i class="bx bx-calendar-check"></i>
                </div>
                <div class="fw-bold text-dark" style="font-size:14px;">لا توجد إشعارات مجدولة حالياً</div>
                <small class="text-muted d-block mb-3">يمكنك جدولة أي إشعار عام أو إشعار دعاء ليُرسل تلقائياً في اليوم والساعة التي تحددها</small>
                <a href="{{ route('send.notification', ['schedule_mode' => 1]) }}" class="btn btn-sm btn-dark px-3" style="border-radius:9px;background:#0f292e;">
                    <i class="bx bx-time-five"></i> جدولة أول إشعار الآن
                </a>
            </div>
        @else
            @foreach($schedList as $sn)
                @php
                    $epochMs = $sn->scheduledEpochMs();
                    $sentMs = $sn->sentAtUtc() ? ($sn->sentAtUtc()->getTimestamp() * 1000) : null;
                    $isPending = ($sn->status === 'pending');
                    $isPaused = ($sn->status === 'paused');
                    $isSent = ($sn->status === 'sent');
                @endphp
                <div class="mq-sched-row status-{{ $sn->status }}"
                     id="mqSchedRow_{{ $sn->id }}"
                     data-sched-id="{{ $sn->id }}"
                     data-sched-status="{{ $sn->status }}"
                     data-sched-epoch-ms="{{ $epochMs }}"
                     data-sched-title="{{ $sn->title }}">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        {{-- Right Info: Thumbnail + Title + Scheduled Date/Scope --}}
                        <div class="d-flex align-items-center gap-3 min-w-0" style="flex: 1 1 300px;">
                            @if(!empty($sn->photo_url))
                                <img src="{{ $sn->photo_url }}"
                                     alt="thumb"
                                     class="mq-sched-thumb"
                                     onerror="this.style.display='none';">
                            @else
                                <div class="mq-sched-thumb-placeholder">
                                    <i class="bx bx-bell"></i>
                                </div>
                            @endif

                            <div class="min-w-0">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <span class="mq-sched-status-pill badge {{ $isPending ? 'bg-success' : ($isPaused ? 'bg-warning text-dark' : ($isSent ? 'bg-secondary' : 'bg-danger')) }}">
                                        @if($isPending)
                                            مجدول ونشط
                                        @elseif($isPaused)
                                            متوقف مؤقتاً
                                        @elseif($isSent)
                                            ✓ تم الإرسال تلقائياً ({{ $sn->recipients_count }} جهاز)
                                        @else
                                            تعذّر الإرسال
                                        @endif
                                    </span>

                                    <span class="badge bg-light text-dark border">
                                        @if($sn->target_type === 'all')
                                            <i class="bx bx-group"></i> جميع المستخدمين
                                        @else
                                            <i class="bx bx-user-check"></i> {{ is_array($sn->target_user_ids) ? count($sn->target_user_ids) : 0 }} مستخدم محدد
                                        @endif
                                    </span>
                                </div>

                                <div class="fw-bold text-dark mq-sched-title-text" style="font-size:14px;word-break:break-word;">
                                    {{ $sn->title }}
                                </div>

                                <div class="text-muted small mt-1 d-flex flex-wrap align-items-center gap-2">
                                    <span>
                                        <i class="bx bx-calendar text-warning"></i>
                                        موعد الإرسال:
                                        <strong class="text-dark mq-sched-local-time" data-format-epoch="{{ $epochMs }}">...</strong>
                                    </span>
                                    @if($isSent && $sentMs)
                                        <span class="text-success fw-bold">
                                            • أُرسل في: <span data-format-epoch="{{ $sentMs }}"></span>
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Center: Live Digital Countdown --}}
                        <div class="mq-sched-countdown-zone">
                            @if($isPending || $isPaused)
                                <div class="mq-cd-wrap" data-countdown-for="{{ $sn->id }}">
                                    <div class="mq-cd-box">
                                        <span class="mq-cd-num" data-cd-days>00</span>
                                        <span class="mq-cd-lbl">يوم</span>
                                    </div>
                                    <span class="mq-cd-sep">:</span>
                                    <div class="mq-cd-box">
                                        <span class="mq-cd-num" data-cd-hours>00</span>
                                        <span class="mq-cd-lbl">ساعة</span>
                                    </div>
                                    <span class="mq-cd-sep">:</span>
                                    <div class="mq-cd-box">
                                        <span class="mq-cd-num" data-cd-mins>00</span>
                                        <span class="mq-cd-lbl">دقيقة</span>
                                    </div>
                                    <span class="mq-cd-sep">:</span>
                                    <div class="mq-cd-box">
                                        <span class="mq-cd-num" data-cd-secs>00</span>
                                        <span class="mq-cd-lbl">ثانية</span>
                                    </div>
                                </div>
                            @elseif($isSent)
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2" style="font-size:12px;">
                                    <i class="bx bx-check-double fs-6 align-middle"></i> مكتمل الإرسال
                                </span>
                            @endif
                        </div>

                        {{-- Left: Full Admin Action Controls --}}
                        <div class="d-flex flex-wrap align-items-center gap-1 mq-sched-actions-zone">
                            @if(!$isSent)
                                <button type="button"
                                        class="btn btn-outline-dark mq-sched-ctrl-btn"
                                        data-sched-edit="{{ $sn->id }}"
                                        data-update-url="{{ route('scheduled.notification.update', $sn->id) }}"
                                        title="تعديل وقت أو عنوان الإشعار">
                                    <i class="bx bx-time"></i><span>تعديل الوقت</span>
                                </button>

                                <button type="button"
                                        class="btn {{ $isPaused ? 'btn-success' : 'btn-outline-warning text-dark' }} mq-sched-ctrl-btn"
                                        data-sched-toggle="{{ $sn->id }}"
                                        data-toggle-url="{{ route('scheduled.notification.toggle', $sn->id) }}"
                                        title="{{ $isPaused ? 'استئناف الجدولة التلقائية' : 'إيقاف الإشعار عن الإرسال مؤقتاً' }}">
                                    <i class="bx {{ $isPaused ? 'bx-play' : 'bx-pause' }}"></i>
                                    <span class="mq-toggle-lbl">{{ $isPaused ? 'استئناف الإرسال' : 'إيقاف الإرسال' }}</span>
                                </button>

                                <button type="button"
                                        class="btn btn-outline-primary mq-sched-ctrl-btn"
                                        data-sched-sendnow="{{ $sn->id }}"
                                        data-sendnow-url="{{ route('scheduled.notification.send.now', $sn->id) }}"
                                        title="إرسال الإشعار الآن فوراً بدون انتظار الموعد">
                                    <i class="bx bx-send"></i><span>إرسال الآن</span>
                                </button>
                            @endif

                            <button type="button"
                                    class="btn btn-outline-danger mq-sched-ctrl-btn"
                                    data-sched-delete="{{ $sn->id }}"
                                    data-delete-url="{{ route('scheduled.notification.delete', $sn->id) }}"
                                    title="إلغاء وحذف الإشعار المجدول">
                                <i class="bx bx-trash"></i><span>حذف</span>
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        @endif
    </div>
</div>

{{-- Inline Edit Scheduled Time Modal --}}
<div class="modal fade" id="mqEditSchedModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;overflow:hidden;">
            <div class="modal-header text-white" style="background:linear-gradient(135deg,#0f292e,#1d5659);border-bottom:2px solid #d4af37;">
                <h6 class="modal-title fw-bold mb-0">
                    <i class="bx bx-time-five text-warning"></i> تعديل موعد الإشعار المجدول
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="mqModalSchedId">
                <input type="hidden" id="mqModalUpdateUrl">

                <div class="mb-3">
                    <label class="form-label fw-bold small">عنوان الإشعار</label>
                    <input type="text" class="form-control" id="mqModalSchedTitle">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold small">اليوم والوقت الجديد للإرسال التلقائي</label>
                    <input type="datetime-local" class="form-control fw-bold" id="mqModalSchedDatetime" dir="ltr" style="font-size:15px;border-color:#c89b3c;">
                    <div class="small fw-bold mt-2 text-success" id="mqModalRemainingHint"></div>
                </div>

                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="mqModalResumeCheck" checked>
                    <label class="form-check-label small" for="mqModalResumeCheck">
                        تفعيل الجدولة تلقائياً إذا كان الإشعار متوقفاً مؤقتاً
                    </label>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">إلغاء</button>
                <button type="button" class="btn btn-dark btn-sm px-4 fw-bold" id="mqModalSaveSchedBtn" style="background:#0f292e;">
                    <i class="bx bx-check"></i> حفظ الموعد الجديد
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.__mqScheduledPanelInitialized) return;
    window.__mqScheduledPanelInitialized = true;

    const csrfToken = @json(csrf_token());
    const dispatchDueUrl = @json(route('scheduled.notification.dispatch.due'));
    let isDispatchingDue = false;

    function pad2(n) {
        return String(Math.max(0, Math.floor(n))).padStart(2, '0');
    }

    function toLocalDatetimeInput(epochMs) {
        const d = new Date(Number(epochMs));
        return d.getFullYear() + '-' +
            pad2(d.getMonth() + 1) + '-' +
            pad2(d.getDate()) + 'T' +
            pad2(d.getHours()) + ':' +
            pad2(d.getMinutes());
    }

    function toLatinDigits(str) {
        if (typeof window.mqToLatinDigits === 'function') {
            return window.mqToLatinDigits(str);
        }
        return String(str === null || str === undefined ? '' : str)
            .replace(/[\u0660-\u0669]/g, function (ch) { return String(ch.charCodeAt(0) - 0x0660); })
            .replace(/[\u06F0-\u06F9]/g, function (ch) { return String(ch.charCodeAt(0) - 0x06F0); });
    }

    function formatArabicDateTime(epochMs) {
        const d = new Date(Number(epochMs));
        if (isNaN(d.getTime())) return '—';
        try {
            return toLatinDigits(d.toLocaleString('ar-KW-u-nu-latn', {
                weekday: 'short',
                year: 'numeric',
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                numberingSystem: 'latn'
            }));
        } catch (e) {
            return toLatinDigits(d.toLocaleString('en-GB'));
        }
    }

    function toastMsg(type, msg) {
        if (window.toastr && typeof window.toastr[type] === 'function') {
            window.toastr.options = { closeButton: true, progressBar: true, positionClass: 'toast-top-left', rtl: true };
            window.toastr[type](msg);
        }
    }

    function refreshFormattedDates() {
        document.querySelectorAll('[data-format-epoch]').forEach(function (el) {
            const ms = Number(el.getAttribute('data-format-epoch') || 0);
            if (ms > 0) {
                el.textContent = formatArabicDateTime(ms);
            }
        });
    }

    function updateActiveBadgeCounter() {
        const badgeEl = document.getElementById('mqSchedActiveBadgeCount');
        if (!badgeEl) return;
        const cnt = document.querySelectorAll('.mq-sched-row[data-sched-status="pending"]').length;
        badgeEl.textContent = String(cnt);
    }

    function markRowAsSentUI(row, recipientsCount) {
        row.setAttribute('data-sched-status', 'sent');
        row.className = 'mq-sched-row status-sent';

        const pill = row.querySelector('.mq-sched-status-pill');
        if (pill) {
            pill.className = 'mq-sched-status-pill badge bg-secondary';
            pill.textContent = '✓ تم الإرسال تلقائياً (' + Number(recipientsCount || 0) + ' جهاز)';
        }

        const cdZone = row.querySelector('.mq-sched-countdown-zone');
        if (cdZone) {
            cdZone.innerHTML = '<span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2" style="font-size:12px;"><i class="bx bx-check-double fs-6 align-middle"></i> مكتمل الإرسال</span>';
        }

        row.querySelectorAll('[data-sched-edit], [data-sched-toggle], [data-sched-sendnow]').forEach(function (b) {
            b.remove();
        });

        updateActiveBadgeCounter();
    }

    function triggerDueDispatch() {
        if (isDispatchingDue) return;
        isDispatchingDue = true;

        fetch(dispatchDueUrl, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data && data.status && Array.isArray(data.items)) {
                data.items.forEach(function (srvItem) {
                    if (srvItem.status === 'sent') {
                        const row = document.getElementById('mqSchedRow_' + srvItem.id);
                        if (row && row.getAttribute('data-sched-status') !== 'sent') {
                            markRowAsSentUI(row, srvItem.recipients_count);
                            toastMsg('success', 'تم إرسال الإشعار المجدول «' + srvItem.title + '» تلقائياً في موعده!');
                        }
                    }
                });
            }
        })
        .catch(function () {})
        .finally(function () {
            setTimeout(function () { isDispatchingDue = false; }, 4000);
        });
    }

    function tickAllCountdowns() {
        const nowMs = Date.now();
        let hasDuePending = false;

        document.querySelectorAll('.mq-sched-row').forEach(function (row) {
            const status = row.getAttribute('data-sched-status');
            if (status !== 'pending' && status !== 'paused') return;

            const targetMs = Number(row.getAttribute('data-sched-epoch-ms') || 0);
            const diffSec = Math.max(0, Math.floor((targetMs - nowMs) / 1000));

            const daysEl = row.querySelector('[data-cd-days]');
            const hoursEl = row.querySelector('[data-cd-hours]');
            const minsEl = row.querySelector('[data-cd-mins]');
            const secsEl = row.querySelector('[data-cd-secs]');

            if (daysEl) daysEl.textContent = pad2(Math.floor(diffSec / 86400));
            if (hoursEl) hoursEl.textContent = pad2(Math.floor((diffSec % 86400) / 3600));
            if (minsEl) minsEl.textContent = pad2(Math.floor((diffSec % 3600) / 60));
            if (secsEl) secsEl.textContent = pad2(diffSec % 60);

            if (status === 'pending' && targetMs > 0 && targetMs <= nowMs) {
                hasDuePending = true;
            }
        });

        if (hasDuePending) {
            triggerDueDispatch();
        }
    }

    refreshFormattedDates();
    tickAllCountdowns();
    setInterval(tickAllCountdowns, 1000);

    // Edit Modal Handling
    const modalEl = document.getElementById('mqEditSchedModal');
    const bsModal = (modalEl && window.bootstrap) ? new window.bootstrap.Modal(modalEl) : null;
    const modalIdInput = document.getElementById('mqModalSchedId');
    const modalUrlInput = document.getElementById('mqModalUpdateUrl');
    const modalTitleInput = document.getElementById('mqModalSchedTitle');
    const modalDtInput = document.getElementById('mqModalSchedDatetime');
    const modalHintEl = document.getElementById('mqModalRemainingHint');
    const modalResumeCheck = document.getElementById('mqModalResumeCheck');
    const modalSaveBtn = document.getElementById('mqModalSaveSchedBtn');

    function updateModalHint() {
        if (!modalDtInput || !modalHintEl || !modalDtInput.value) return;
        const chosen = new Date(modalDtInput.value);
        const diff = Math.floor((chosen.getTime() - Date.now()) / 1000);
        if (isNaN(diff) || diff <= 0) {
            modalHintEl.className = 'small fw-bold mt-2 text-danger';
            modalHintEl.textContent = 'يرجى اختيار وقت مستقبلي';
            return;
        }
        modalHintEl.className = 'small fw-bold mt-2 text-success';
        const d = Math.floor(diff / 86400);
        const h = Math.floor((diff % 86400) / 3600);
        const m = Math.floor((diff % 3600) / 60);
        modalHintEl.textContent = 'المتبقي للموعد الجديد: ' + (d > 0 ? d + ' يوم و ' : '') + h + ' ساعة و ' + m + ' دقيقة';
    }

    if (modalDtInput) {
        modalDtInput.addEventListener('input', updateModalHint);
        modalDtInput.addEventListener('change', updateModalHint);
    }

    // Event Delegation for Control Buttons
    document.addEventListener('click', function (e) {
        // 1. Open Edit Time Modal
        const editBtn = e.target.closest('[data-sched-edit]');
        if (editBtn && bsModal) {
            const id = editBtn.getAttribute('data-sched-edit');
            const row = document.getElementById('mqSchedRow_' + id);
            if (!row) return;

            modalIdInput.value = id;
            modalUrlInput.value = editBtn.getAttribute('data-update-url');
            modalTitleInput.value = row.getAttribute('data-sched-title') || '';
            modalDtInput.value = toLocalDatetimeInput(Number(row.getAttribute('data-sched-epoch-ms')));
            updateModalHint();
            bsModal.show();
            return;
        }

        // 2. Toggle Pause / Resume
        const toggleBtn = e.target.closest('[data-sched-toggle]');
        if (toggleBtn) {
            if (toggleBtn.disabled) return;
            const id = toggleBtn.getAttribute('data-sched-toggle');
            const url = toggleBtn.getAttribute('data-toggle-url');
            const row = document.getElementById('mqSchedRow_' + id);
            toggleBtn.disabled = true;

            fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data && data.status && data.item && row) {
                    const st = data.item.status;
                    row.setAttribute('data-sched-status', st);
                    row.className = 'mq-sched-row status-' + st;

                    const pill = row.querySelector('.mq-sched-status-pill');
                    if (pill) {
                        pill.className = 'mq-sched-status-pill badge ' + (st === 'paused' ? 'bg-warning text-dark' : 'bg-success');
                        pill.textContent = st === 'paused' ? 'متوقف مؤقتاً' : 'مجدول ونشط';
                    }

                    toggleBtn.className = 'btn ' + (st === 'paused' ? 'btn-success' : 'btn-outline-warning text-dark') + ' mq-sched-ctrl-btn';
                    toggleBtn.innerHTML = '<i class="bx ' + (st === 'paused' ? 'bx-play' : 'bx-pause') + '"></i><span class="mq-toggle-lbl">' + (st === 'paused' ? 'استئناف الإرسال' : 'إيقاف الإرسال') + '</span>';
                    updateActiveBadgeCounter();
                    toastMsg('info', data.message);
                }
            })
            .catch(function () {
                toastMsg('error', 'تعذّر تحديث حالة الجدولة');
            })
            .finally(function () {
                toggleBtn.disabled = false;
            });
            return;
        }

        // 3. Send Now Immediately
        const sendNowBtn = e.target.closest('[data-sched-sendnow]');
        if (sendNowBtn) {
            if (sendNowBtn.disabled) return;
            const id = sendNowBtn.getAttribute('data-sched-sendnow');
            const url = sendNowBtn.getAttribute('data-sendnow-url');
            const row = document.getElementById('mqSchedRow_' + id);
            const title = row ? row.getAttribute('data-sched-title') : '';

            if (!window.confirm('هل تريد إرسال الإشعار «' + title + '» الآن فوراً لجميع المستلمين المحددين؟')) {
                return;
            }

            sendNowBtn.disabled = true;
            sendNowBtn.innerHTML = '<span>جاري الإرسال...</span>';

            fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data && data.status && row) {
                    markRowAsSentUI(row, data.item ? data.item.recipients_count : 0);
                    toastMsg('success', data.message || 'تم الإرسال بنجاح');
                } else {
                    sendNowBtn.disabled = false;
                    sendNowBtn.innerHTML = '<i class="bx bx-send"></i><span>إرسال الآن</span>';
                    toastMsg('error', (data && data.message) ? data.message : 'تعذّر الإرسال');
                }
            })
            .catch(function () {
                sendNowBtn.disabled = false;
                sendNowBtn.innerHTML = '<i class="bx bx-send"></i><span>إرسال الآن</span>';
                toastMsg('error', 'تعذّر الاتصال بالخادم');
            });
            return;
        }

        // 4. Delete Scheduled Notification
        const delBtn = e.target.closest('[data-sched-delete]');
        if (delBtn) {
            if (delBtn.disabled) return;
            const id = delBtn.getAttribute('data-sched-delete');
            const url = delBtn.getAttribute('data-delete-url');
            const row = document.getElementById('mqSchedRow_' + id);

            if (!window.confirm('هل تريد إلغاء وحذف هذا الإشعار المجدول؟')) {
                return;
            }

            delBtn.disabled = true;
            if (row) row.classList.add('is-removing');

            fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data && data.status && row) {
                    setTimeout(function () {
                        row.remove();
                        updateActiveBadgeCounter();
                    }, 180);
                    toastMsg('info', data.message || 'تم حذف الجدولة');
                } else {
                    delBtn.disabled = false;
                    if (row) row.classList.remove('is-removing');
                }
            })
            .catch(function () {
                delBtn.disabled = false;
                if (row) row.classList.remove('is-removing');
                toastMsg('error', 'تعذّر الحذف');
            });
        }
    });

    // Save Edited Time from Modal
    if (modalSaveBtn) {
        modalSaveBtn.addEventListener('click', function () {
            const id = modalIdInput.value;
            const url = modalUrlInput.value;
            const chosen = modalDtInput.value ? new Date(modalDtInput.value) : null;

            if (!chosen || isNaN(chosen.getTime()) || chosen.getTime() <= Date.now() + 5000) {
                alert('يرجى اختيار تاريخ ووقت مستقبلي صالح.');
                return;
            }

            modalSaveBtn.disabled = true;

            fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    title: modalTitleInput.value,
                    scheduled_unix_ts: Math.floor(chosen.getTime() / 1000),
                    scheduled_at_local: modalDtInput.value,
                    tz_offset_minutes: chosen.getTimezoneOffset(),
                    timezone_label: (Intl && Intl.DateTimeFormat) ? (Intl.DateTimeFormat().resolvedOptions().timeZone || '') : '',
                    resume_if_paused: modalResumeCheck && modalResumeCheck.checked ? 1 : 0
                }),
                credentials: 'same-origin'
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data && data.status && data.item) {
                    const row = document.getElementById('mqSchedRow_' + id);
                    if (row) {
                        row.setAttribute('data-sched-epoch-ms', String(data.item.scheduled_epoch_ms));
                        row.setAttribute('data-sched-title', data.item.title);
                        row.setAttribute('data-sched-status', data.item.status);
                        row.className = 'mq-sched-row status-' + data.item.status;

                        const titleEl = row.querySelector('.mq-sched-title-text');
                        if (titleEl) titleEl.textContent = data.item.title;

                        const timeEl = row.querySelector('.mq-sched-local-time');
                        if (timeEl) {
                            timeEl.setAttribute('data-format-epoch', String(data.item.scheduled_epoch_ms));
                            timeEl.textContent = formatArabicDateTime(data.item.scheduled_epoch_ms);
                        }

                        const pill = row.querySelector('.mq-sched-status-pill');
                        if (pill) {
                            pill.className = 'mq-sched-status-pill badge ' + (data.item.status === 'paused' ? 'bg-warning text-dark' : 'bg-success');
                            pill.textContent = data.item.status === 'paused' ? 'متوقف مؤقتاً' : 'مجدول ونشط';
                        }

                        const tBtn = row.querySelector('[data-sched-toggle]');
                        if (tBtn) {
                            const isP = data.item.status === 'paused';
                            tBtn.className = 'btn ' + (isP ? 'btn-success' : 'btn-outline-warning text-dark') + ' mq-sched-ctrl-btn';
                            tBtn.innerHTML = '<i class="bx ' + (isP ? 'bx-play' : 'bx-pause') + '"></i><span class="mq-toggle-lbl">' + (isP ? 'استئناف الإرسال' : 'إيقاف الإرسال') + '</span>';
                        }
                    }
                    tickAllCountdowns();
                    updateActiveBadgeCounter();
                    if (bsModal) bsModal.hide();
                    toastMsg('success', data.message || 'تم تحديث الموعد');
                } else {
                    toastMsg('warning', (data && data.message) ? data.message : 'يرجى التحقق من الموعد');
                }
            })
            .catch(function () {
                toastMsg('error', 'تعذّر حفظ التعديل');
            })
            .finally(function () {
                modalSaveBtn.disabled = false;
            });
        });
    }
});
</script>
