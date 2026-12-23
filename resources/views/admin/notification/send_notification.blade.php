@extends('admin.master_admin')
@section('admin')
@php
    $pPhotos = $prefillPhotos ?? ['primary_url' => null, 'primary_label' => null, 'portrait_url' => null, 'headstone_url' => null];
    $autoPhotoUrl = old('existing_photo_url', $pPhotos['primary_url'] ?? '');
    $autoPhotoLabel = $pPhotos['primary_label'] ?? 'صورة السجل';
    $portraitUrl = $pPhotos['portrait_url'] ?? '';
    $headstoneUrl = $pPhotos['headstone_url'] ?? '';
    $initialDeliveryMode = old('delivery_mode', !empty($prefillScheduleMode) ? 'scheduled' : 'immediate');
    $initialGender = old('memorial_gender', ($prefillGender ?? 'male') === 'female' ? 'female' : 'male');
    $targetDateIso = $prefillTargetDate ?? '';
    $oldUsers = old('user_select', !empty($isMemorialPrefill) ? ['all'] : []);
@endphp

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>

<style>
    .mq-send-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 16px;
    }

    .mq-delivery-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
        gap: 12px;
    }

    .mq-delivery-option {
        position: relative;
        border: 2px solid #dce5e7;
        border-radius: 14px;
        padding: 14px 16px;
        background: #ffffff;
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        align-items: flex-start;
        gap: 12px;
    }

    .mq-delivery-option:hover {
        border-color: #1d5b5d;
        background: #f9fcfc;
    }

    .mq-delivery-option.active {
        border-color: #0f292e;
        background: linear-gradient(135deg, #f4faf9 0%, #fdfaf0 100%);
        box-shadow: 0 6px 18px rgba(15, 41, 46, 0.08);
    }

    .mq-delivery-icon {
        width: 42px;
        height: 42px;
        border-radius: 11px;
        background: #eef4f5;
        color: #0f292e;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 21px;
        flex-shrink: 0;
        transition: all 0.2s ease;
    }

    .mq-delivery-option.active .mq-delivery-icon {
        background: #0f292e;
        color: #f3d27a;
    }

    .mq-schedule-drawer {
        margin-top: 14px;
        border: 1px solid rgba(200, 155, 60, 0.45);
        background: linear-gradient(135deg, #fffdf7 0%, #f7fbfa 100%);
        border-radius: 14px;
        padding: 16px 18px;
    }

    .mq-preset-pill {
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #1e293b;
        font-size: 12px;
        font-weight: 700;
        padding: 5px 11px;
        border-radius: 999px;
        cursor: pointer;
        transition: all 0.16s ease;
    }

    .mq-preset-pill:hover,
    .mq-preset-pill.active {
        background: #0f292e;
        border-color: #0f292e;
        color: #f6e08d;
    }

    .mq-auto-photo-box {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 14px;
        padding: 12px 14px;
        border-radius: 13px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
    }

    .mq-auto-photo-box.has-auto {
        border-color: rgba(200, 155, 60, 0.55);
        background: #fffdf7;
    }

    .mq-photo-thumb {
        width: 118px;
        height: 118px;
        border-radius: 12px;
        object-fit: cover;
        border: 2px solid #d4af37;
        background: #ffffff;
        box-shadow: 0 4px 12px rgba(15, 41, 46, 0.1);
    }

    .mq-photo-chip {
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        font-size: 11.5px;
        font-weight: 700;
        padding: 4px 11px;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.16s ease;
    }

    .mq-photo-chip.active {
        background: #0f292e;
        border-color: #0f292e;
        color: #f6e08d;
    }

    .mq-photo-chip.chip-danger:hover {
        background: #fef2f2;
        border-color: #fca5a5;
        color: #dc2626;
    }

    /* Male / Female Prayer Wording Switch Bar */
    .mq-gender-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 14px;
        margin-bottom: 10px;
        border-radius: 12px;
        border: 1px solid #dce6e8;
        background: linear-gradient(135deg, #f8fbfb 0%, #fffdf6 100%);
    }

    .mq-gender-switch-wrap {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        background: #ffffff;
        padding: 5px 12px;
        border-radius: 999px;
        border: 1px solid #d7e2e5;
        box-shadow: 0 2px 8px rgba(15, 41, 46, 0.05);
    }

    .mq-gender-side-btn {
        border: none;
        background: transparent;
        padding: 2px 6px;
        font-size: 12.5px;
        font-weight: 700;
        color: #64748b;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        border-radius: 999px;
        transition: all 0.18s ease;
    }

    .mq-gender-side-btn.is-active-male {
        color: #0f292e;
        background: #e6f4f1;
        padding: 3px 10px;
    }

    .mq-gender-side-btn.is-active-female {
        color: #9d174d;
        background: #fce7f3;
        padding: 3px 10px;
    }

    .mq-toggle-track {
        position: relative;
        display: inline-block;
        width: 48px;
        height: 26px;
        margin: 0;
        cursor: pointer;
        flex-shrink: 0;
    }

    .mq-toggle-track input {
        opacity: 0;
        width: 0;
        height: 0;
    }

    .mq-toggle-slider {
        position: absolute;
        inset: 0;
        background: #0f292e;
        border-radius: 999px;
        transition: background-color 0.22s ease;
        box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.2);
    }

    .mq-toggle-slider::before {
        content: "";
        position: absolute;
        width: 20px;
        height: 20px;
        right: 3px;
        top: 3px;
        background: #ffe58f;
        border-radius: 50%;
        transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), background-color 0.22s ease;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.22);
    }

    .mq-toggle-track input:checked + .mq-toggle-slider {
        background: #9d174d;
    }

    .mq-toggle-track input:checked + .mq-toggle-slider::before {
        transform: translateX(-22px);
        background: #ffffff;
    }

    .mq-gender-status-pill {
        font-size: 11.5px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
        transition: all 0.2s ease;
    }

    .mq-gender-status-pill.mode-male {
        background: #eef6f6;
        color: #0f292e;
        border: 1px solid #bcd6d8;
    }

    .mq-gender-status-pill.mode-female {
        background: #fdf2f8;
        color: #9d174d;
        border: 1px solid #f5c2d9;
    }
</style>

<div class="mq-send-head">
    <div>
        <h5 class="mb-0 fw-bold" style="color:#0f292e;">إرسال وجدولة الإشعارات</h5>
        <small class="text-muted">إرسال فوري لمستخدمي التطبيق أو جدولة تلقائية في اليوم والوقت المحددين</small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('scheduled.notifications') }}" class="btn btn-outline-dark btn-sm fw-bold">
            <i class="bx bx-time-five"></i> الإشعارات المجدولة
        </a>
        <a href="{{ route('all.notification') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bx bx-list-ul"></i> سجل الإشعارات المرسلة
        </a>
    </div>
</div>

<div class="col-lg-12">
    <div class="card border-0 shadow-sm" style="border-radius:16px;">
        <form action="{{ route('send.notification.store') }}" method="POST" enctype="multipart/form-data" id="mqSendNotifForm">
            @csrf
            <input type="hidden" name="existing_photo_url" id="existingPhotoUrlInput" value="{{ $autoPhotoUrl }}">
            <input type="hidden" name="memorial_name" value="{{ $memorialName ?? '' }}">
            <input type="hidden" name="memorial_key" value="{{ $memorialNormKey ?? '' }}">
            <input type="hidden" name="memorial_gender" id="mqMemorialGenderInput" value="{{ $initialGender }}">
            <input type="hidden" name="delivery_mode" id="mqDeliveryModeInput" value="{{ $initialDeliveryMode }}">
            <input type="hidden" name="scheduled_unix_ts" id="mqScheduledUnixInput" value="">
            <input type="hidden" name="tz_offset_minutes" id="mqTzOffsetInput" value="">
            <input type="hidden" name="timezone_label" id="mqTimezoneLabelInput" value="">

            <div class="card-body p-4">
                @if(!empty($isMemorialPrefill))
                    <div class="alert border-0 mb-4 d-flex align-items-center gap-2"
                         style="background:#fdf8e8;color:#5c430d;border-right:4px solid #c89b3c !important;border-radius:10px;">
                        <i class="bx bx-book-heart fs-4 text-warning"></i>
                        <div>
                            <strong>تم تجهيز إشعار الدعاء تلقائياً من «ذكرى الوفاء»</strong> — يمكنك مراجعة النص والصورة المرفقة تلقائياً ثم الإرسال فوراً أو جدولته ليُرسل تلقائياً في الموعد الذي تحدده.
                        </div>
                    </div>
                @endif

                {{-- 1. Notification Title --}}
                <div class="row mb-3 align-items-center">
                    <div class="col-sm-3">
                        <h6 class="mb-0 fw-bold">عنوان الإشعار</h6>
                    </div>
                    <div class="col-sm-9 text-secondary">
                        <input type="text" class="form-control" name="title" value="{{ old('title', $prefillTitle ?? '') }}" placeholder="أدخل عنوان الإشعار..." required>
                        @error('title') <span class="text-danger small">{{ $message }}</span> @enderror
                    </div>
                </div>

                {{-- 2. Auto-Loaded Photo & Optional File Upload --}}
                <div class="row mb-3">
                    <div class="col-sm-3">
                        <h6 class="mb-0 fw-bold">الصورة المرفقة</h6>
                        <small class="text-muted d-block mt-1">تُحمّل تلقائياً إن وُجدت للمتوفى</small>
                    </div>
                    <div class="col-sm-9 text-secondary">
                        <div class="mq-auto-photo-box {{ !empty($autoPhotoUrl) ? 'has-auto' : '' }}" id="mqPhotoPreviewBox">
                            <img id="showImage"
                                 class="mq-photo-thumb"
                                 src="{{ !empty($autoPhotoUrl) ? $autoPhotoUrl : url('no_image.jpg') }}"
                                 data-no-image="{{ url('no_image.jpg') }}"
                                 alt="Notification Photo">

                            <div class="flex-grow-1" style="min-width:220px;">
                                <div id="mqAutoPhotoStatus" class="{{ !empty($autoPhotoUrl) ? '' : 'd-none' }} mb-2">
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" style="font-size:12px;">
                                        <i class="bx bx-check-circle"></i>
                                        <span id="mqAutoPhotoBadgeText">تم إرفاق صورة المتوفى تلقائياً ({{ $autoPhotoLabel }})</span>
                                    </span>
                                </div>
                                <div id="mqNoPhotoStatus" class="{{ empty($autoPhotoUrl) ? '' : 'd-none' }} mb-2">
                                    <span class="text-muted small">لا توجد صورة مرفقة حالياً — يمكنك اختيار صورة من جهازك (اختياري)</span>
                                </div>

                                @if(!empty($portraitUrl) || !empty($headstoneUrl))
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2" id="mqPhotoSourceChips">
                                        @if(!empty($portraitUrl))
                                            <button type="button"
                                                    class="mq-photo-chip {{ $autoPhotoUrl === $portraitUrl ? 'active' : '' }}"
                                                    data-photo-pick="{{ $portraitUrl }}"
                                                    data-photo-label="الصورة الشخصية">
                                                <i class="bx bx-user-circle"></i> الصورة الشخصية
                                            </button>
                                        @endif
                                        @if(!empty($headstoneUrl))
                                            <button type="button"
                                                    class="mq-photo-chip {{ $autoPhotoUrl === $headstoneUrl ? 'active' : '' }}"
                                                    data-photo-pick="{{ $headstoneUrl }}"
                                                    data-photo-label="صورة الشاهد">
                                                <i class="bx bx-image"></i> صورة الشاهد
                                            </button>
                                        @endif
                                        <button type="button"
                                                class="mq-photo-chip chip-danger {{ empty($autoPhotoUrl) ? 'd-none' : '' }}"
                                                id="mqClearPhotoBtn">
                                            <i class="bx bx-x"></i> بدون صورة
                                        </button>
                                    </div>
                                @else
                                    <button type="button"
                                            class="mq-photo-chip chip-danger mb-2 {{ empty($autoPhotoUrl) ? 'd-none' : '' }}"
                                            id="mqClearPhotoBtn">
                                        <i class="bx bx-x"></i> إزالة الصورة
                                    </button>
                                @endif

                                <div>
                                    <label class="form-label small text-muted mb-1">أو استبدالها برفع صورة من جهازك:</label>
                                    <input name="Photo" type="file" id="image" class="form-control form-control-sm" accept="image/*" />
                                    @error('Photo') <span class="text-danger small">{{ $message }}</span> @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 3. Rich Description --}}
                <div class="row mb-3">
                    <div class="col-sm-3">
                        <h6 class="mb-0 fw-bold">نص الإشعار / الدعاء</h6>
                        <small class="text-muted d-block mt-1">يمكنك التبديل الفوري بين صيغة الذكر والأنثى</small>
                    </div>
                    <div class="col-sm-9 text-secondary">
                        <div class="mq-gender-bar" id="mqGenderSwitchBar">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="fw-bold small" style="color:#0f292e;">
                                    <i class="bx bx-transfer-alt text-warning fs-5 align-middle"></i>
                                    صيغة الدعاء:
                                </span>
                                <div class="mq-gender-switch-wrap" role="group" aria-label="تبديل صيغة النص بين الذكر والأنثى">
                                    <button type="button"
                                            class="mq-gender-side-btn {{ $initialGender === 'male' ? 'is-active-male' : '' }}"
                                            id="mqGenderBtnMale"
                                            data-pick-gender="male">
                                        <i class="bx bx-male-sign"></i> ذكر
                                    </button>
                                    <label class="mq-toggle-track" title="بدّل بين صيغة المذكر (ذكر) وصيغة المؤنث (أنثى)">
                                        <input type="checkbox"
                                               id="mqGenderSwitchInput"
                                               {{ $initialGender === 'female' ? 'checked' : '' }}
                                               aria-label="تبديل الصيغة بين ذكر وأنثى">
                                        <span class="mq-toggle-slider"></span>
                                    </label>
                                    <button type="button"
                                            class="mq-gender-side-btn {{ $initialGender === 'female' ? 'is-active-female' : '' }}"
                                            id="mqGenderBtnFemale"
                                            data-pick-gender="female">
                                        <i class="bx bx-female-sign"></i> أنثى
                                    </button>
                                </div>
                            </div>
                            <span class="mq-gender-status-pill {{ $initialGender === 'female' ? 'mode-female' : 'mode-male' }}" id="mqGenderStatusPill">
                                {{ $initialGender === 'female' ? 'الصيغة النشطة: للمؤنث (أنثى)' : 'الصيغة النشطة: للمذكر (ذكر)' }}
                            </span>
                        </div>
                        <textarea id="elm1" name="description">{{ old('description', $prefillDescription ?? '') }}</textarea>
                        @error('description') <span class="text-danger small">{{ $message }}</span> @enderror
                    </div>
                </div>

                {{-- 4. Target Recipients --}}
                <div class="row mb-4">
                    <div class="col-sm-3">
                        <h6 class="mb-0 fw-bold">إرسال الإشعار إلى</h6>
                    </div>
                    <div class="col-sm-9 text-secondary">
                        <select class="form-select" name="user_select[]" id="multiple-select-field" data-placeholder="اختر المستلمين" multiple>
                            <option value="all" {{ in_array('all', (array) $oldUsers) ? 'selected' : '' }}>الكل (جميع مستخدمي التطبيق المفعّلة إشعاراتهم — {{ count($users) }})</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}" {{ in_array((string) $user->id, array_map('strval', (array) $oldUsers), true) ? 'selected' : '' }}>
                                    {{ $user->Name }}
                                </option>
                            @endforeach
                        </select>
                        @error('user_select')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- 5. Delivery Mode: Immediate vs Scheduled --}}
                <div class="row mb-4">
                    <div class="col-sm-3">
                        <h6 class="mb-0 fw-bold">طريقة وموعد الإرسال</h6>
                        <small class="text-muted d-block mt-1">فوري أو مجدول تلقائياً</small>
                    </div>
                    <div class="col-sm-9">
                        <div class="mq-delivery-grid">
                            <div class="mq-delivery-option {{ $initialDeliveryMode === 'immediate' ? 'active' : '' }}"
                                 data-delivery-pick="immediate">
                                <div class="mq-delivery-icon">
                                    <i class="bx bx-send"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark">إرسال فوري الآن</div>
                                    <small class="text-muted">يصل التنبيه مباشرةً إلى هواتف المستلمين فور الضغط على إرسال</small>
                                </div>
                            </div>

                            <div class="mq-delivery-option {{ $initialDeliveryMode === 'scheduled' ? 'active' : '' }}"
                                 data-delivery-pick="scheduled">
                                <div class="mq-delivery-icon">
                                    <i class="bx bx-time-five"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark">جدولة الإرسال في وقت محدد</div>
                                    <small class="text-muted">حدّد اليوم والساعة ليتم إرسال الإشعار تلقائياً مع عداد تنازلي وتحكم كامل</small>
                                </div>
                            </div>
                        </div>

                        {{-- Schedule Picker Drawer --}}
                        <div class="mq-schedule-drawer {{ $initialDeliveryMode === 'scheduled' ? '' : 'd-none' }}" id="mqScheduleDrawer">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <label class="fw-bold mb-0" style="color:#0f292e;font-size:13.5px;" for="mqSchedDatetimeInput">
                                    <i class="bx bx-calendar-event text-warning fs-5 align-middle"></i>
                                    حدّد اليوم والساعة لإرسال الإشعار تلقائياً:
                                </label>
                                <span class="badge bg-dark-subtle text-dark" id="mqLocalTzBadge">حسب توقيت جهازك</span>
                            </div>

                            <div class="row g-2 align-items-center mb-3">
                                <div class="col-12 col-md-6">
                                    <input type="datetime-local"
                                           class="form-control fw-bold"
                                           id="mqSchedDatetimeInput"
                                           name="scheduled_at_local"
                                           dir="ltr"
                                           style="font-size:14.5px;border-color:#c89b3c;">
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="px-3 py-2 rounded-3 border bg-white d-flex align-items-center gap-2" style="min-height:40px;">
                                        <i class="bx bx-timer fs-4 text-success"></i>
                                        <div class="small fw-bold text-dark" id="mqSchedLivePreview">اختر موعد الإرسال لعرض الوقت المتبقي</div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="small text-muted fw-bold">اختيار سريع:</span>
                                @if(!empty($targetDateIso))
                                    <button type="button" class="mq-preset-pill" data-preset-anniv="{{ $targetDateIso }}T09:00">
                                        صباح يوم الذكرى (09:00 ص)
                                    </button>
                                    <button type="button" class="mq-preset-pill" data-preset-anniv="{{ $targetDateIso }}T13:00">
                                        ظهر يوم الذكرى (01:00 م)
                                    </button>
                                    <button type="button" class="mq-preset-pill" data-preset-anniv="{{ $targetDateIso }}T20:00">
                                        مساء يوم الذكرى (08:00 م)
                                    </button>
                                @endif
                                <button type="button" class="mq-preset-pill" data-preset-offset-min="60">بعد ساعة</button>
                                <button type="button" class="mq-preset-pill" data-preset-tomorrow="09:00">غداً 09:00 ص</button>
                                <button type="button" class="mq-preset-pill" data-preset-after-tomorrow="09:00">بعد غد 09:00 ص</button>
                            </div>
                        </div>
                    </div>
                </div>

                <hr class="my-4">

                <div class="row">
                    <div class="col-sm-3"></div>
                    <div class="col-sm-9 d-flex flex-wrap align-items-center gap-2">
                        <button type="submit" class="btn btn-primary px-4 py-2 fw-bold" id="mqSubmitNotifBtn" style="background:#0f292e;border-color:#0f292e;border-radius:10px;">
                            <i class="bx {{ $initialDeliveryMode === 'scheduled' ? 'bx-calendar-check' : 'bx-send' }}" id="mqSubmitNotifIcon"></i>
                            <span id="mqSubmitNotifText">
                                {{ $initialDeliveryMode === 'scheduled' ? 'اعتماد جدولة الإشعار للإرسال التلقائي' : 'إرسال الإشعار الآن' }}
                            </span>
                        </button>
                        <a href="{{ route('dashboard') }}" class="btn btn-light border px-3 py-2" style="border-radius:10px;">
                            العودة للرئيسية
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script type="text/javascript">
$(document).ready(function () {
    const $fileInput = $('#image');
    const $showImg = $('#showImage');
    const $existingInput = $('#existingPhotoUrlInput');
    const $previewBox = $('#mqPhotoPreviewBox');
    const $autoStatus = $('#mqAutoPhotoStatus');
    const $autoBadgeText = $('#mqAutoPhotoBadgeText');
    const $noStatus = $('#mqNoPhotoStatus');
    const $clearBtn = $('#mqClearPhotoBtn');
    const noImgSrc = $showImg.attr('data-no-image');

    // Handle broken auto-photo URL gracefully so a missing file never shows broken icon
    $showImg.on('error', function () {
        if ($showImg.attr('src') !== noImgSrc) {
            $showImg.attr('src', noImgSrc);
            $existingInput.val('');
            $previewBox.removeClass('has-auto');
            $autoStatus.addClass('d-none');
            $noStatus.removeClass('d-none');
            $clearBtn.addClass('d-none');
        }
    });

    // Switch between Portrait & Headstone auto-photos
    $('[data-photo-pick]').on('click', function () {
        const url = $(this).attr('data-photo-pick');
        const label = $(this).attr('data-photo-label') || 'صورة السجل';
        $fileInput.val('');
        $existingInput.val(url);
        $showImg.attr('src', url);
        $previewBox.addClass('has-auto');
        $autoBadgeText.text('تم إرفاق صورة المتوفى تلقائياً (' + label + ')');
        $autoStatus.removeClass('d-none');
        $noStatus.addClass('d-none');
        $clearBtn.removeClass('d-none');
        $('[data-photo-pick]').removeClass('active');
        $(this).addClass('active');
    });

    // Clear auto-attached photo
    $clearBtn.on('click', function () {
        $fileInput.val('');
        $existingInput.val('');
        $showImg.attr('src', noImgSrc);
        $previewBox.removeClass('has-auto');
        $autoStatus.addClass('d-none');
        $noStatus.removeClass('d-none');
        $clearBtn.addClass('d-none');
        $('[data-photo-pick]').removeClass('active');
    });

    // Custom file upload overrides auto-photo
    $fileInput.on('change', function (e) {
        const file = e.target.files && e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
            $showImg.attr('src', ev.target.result);
            $existingInput.val('');
            $previewBox.addClass('has-auto');
            $autoBadgeText.text('سيتم إرفاق الصورة المختارة من جهازك (' + file.name + ')');
            $autoStatus.removeClass('d-none');
            $noStatus.addClass('d-none');
            $clearBtn.removeClass('d-none');
            $('[data-photo-pick]').removeClass('active');
        };
        reader.readAsDataURL(file);
    });

    // Select2 Recipients
    const $select = $('#multiple-select-field');
    $select.select2({
        theme: 'bootstrap-5',
        placeholder: 'اختر المستخدمين'
    });

    $select.on('change', function () {
        const selected = $(this).val() || [];
        if (selected.includes('all') && selected.length > 1) {
            $(this).val(['all']).trigger('change');
        }
    });

    // ================= Male / Female Prayer Wording Switch =================
    const genderSwitchInput = document.getElementById('mqGenderSwitchInput');
    const genderHiddenInput = document.getElementById('mqMemorialGenderInput');
    const genderBtnMale = document.getElementById('mqGenderBtnMale');
    const genderBtnFemale = document.getElementById('mqGenderBtnFemale');
    const genderStatusPill = document.getElementById('mqGenderStatusPill');
    const prefillMaleHtml = @json($prefillDescriptionMale ?? '');
    const prefillFemaleHtml = @json($prefillDescriptionFemale ?? '');
    const isMemorialPrefillPage = Boolean(@json(!empty($isMemorialPrefill)));

    function getDescriptionEditorHtml() {
        const ed = (window.tinymce && typeof window.tinymce.get === 'function')
            ? window.tinymce.get('elm1')
            : null;
        if (ed && !ed.isHidden()) {
            return ed.getContent();
        }
        const ta = document.getElementById('elm1');
        return ta ? ta.value : '';
    }

    function setDescriptionEditorHtml(html) {
        const ta = document.getElementById('elm1');
        if (ta) {
            ta.value = html;
        }
        const ed = (window.tinymce && typeof window.tinymce.get === 'function')
            ? window.tinymce.get('elm1')
            : null;
        if (ed) {
            ed.setContent(html);
            ed.save();
        }
    }

    function convertMemorialWording(html, targetGender) {
        if (!html) return html;
        const SP = '(?:\\s|&nbsp;)+';

        const femaleToMale = [
            [new RegExp('فقيدة' + SP + 'العائلة', 'g'), 'فقيد العائلة'],
            [/الفقيدة/g, 'الفقيد'],
            [new RegExp('رحمها' + SP + 'الله', 'g'), 'رحمه الله'],
            [new RegExp('وأسكنها' + SP + 'فسيح', 'g'), 'وأسكنه فسيح'],
            [new RegExp('أسكنها' + SP + 'فسيح', 'g'), 'أسكنه فسيح'],
            [new RegExp('الدعاء' + SP + 'لها', 'g'), 'الدعاء له'],
            [new RegExp('على' + SP + 'روحها' + SP + 'الطاهرة', 'g'), 'على روحه الطاهرة'],
            [new RegExp('لروحها' + SP + 'الطاهرة', 'g'), 'لروحه الطاهرة'],
            [new RegExp('على' + SP + 'روحها', 'g'), 'على روحه'],
            [new RegExp('اغفر' + SP + 'لها', 'g'), 'اغفر له'],
            [/وارحمها/g, 'وارحمه'],
            [/ارحمها/g, 'ارحمه'],
            [/وعافها/g, 'وعافه'],
            [/عافها/g, 'عافه'],
            [new RegExp('واعف' + SP + 'عنها', 'g'), 'واعف عنه'],
            [new RegExp('اعف' + SP + 'عنها', 'g'), 'اعف عنه'],
            [new RegExp('وأكرم' + SP + 'نزلها', 'g'), 'وأكرم نزله'],
            [new RegExp('أكرم' + SP + 'نزلها', 'g'), 'أكرم نزله'],
            [new RegExp('ووسّع' + SP + 'مدخلها', 'g'), 'ووسّع مدخله'],
            [new RegExp('ووسع' + SP + 'مدخلها', 'g'), 'ووسع مدخله'],
            [new RegExp('وسّع' + SP + 'مدخلها', 'g'), 'وسّع مدخله'],
            [new RegExp('وسع' + SP + 'مدخلها', 'g'), 'وسع مدخله'],
            [new RegExp('واجعل' + SP + 'قبرها', 'g'), 'واجعل قبره'],
            [new RegExp('اجعل' + SP + 'قبرها', 'g'), 'اجعل قبره'],
            [new RegExp('توفّيت' + SP + 'المغفور' + SP + 'لها', 'g'), 'توفّي المغفور له'],
            [new RegExp('المغفور' + SP + 'لها', 'g'), 'المغفور له'],
            [new RegExp('انتقلت' + SP + 'إلى' + SP + 'رحمة' + SP + 'الله', 'g'), 'انتقل إلى رحمة الله']
        ];

        const maleToFemale = [
            [new RegExp('فقيد' + SP + 'العائلة', 'g'), 'فقيدة العائلة'],
            [/الفقيد(?!ة)/g, 'الفقيدة'],
            [new RegExp('رحمه' + SP + 'الله', 'g'), 'رحمها الله'],
            [new RegExp('وأسكنه' + SP + 'فسيح', 'g'), 'وأسكنها فسيح'],
            [new RegExp('أسكنه' + SP + 'فسيح', 'g'), 'أسكنها فسيح'],
            [new RegExp('الدعاء' + SP + 'له(?!ا)', 'g'), 'الدعاء لها'],
            [new RegExp('على' + SP + 'روحه' + SP + 'الطاهرة', 'g'), 'على روحها الطاهرة'],
            [new RegExp('لروحه' + SP + 'الطاهرة', 'g'), 'لروحها الطاهرة'],
            [new RegExp('على' + SP + 'روحه(?!ا)', 'g'), 'على روحها'],
            [new RegExp('اغفر' + SP + 'له(?!ا)', 'g'), 'اغفر لها'],
            [/وارحمه(?!ا)/g, 'وارحمها'],
            [/ارحمه(?!ا)/g, 'ارحمها'],
            [/وعافه(?!ا)/g, 'وعافها'],
            [/عافه(?!ا)/g, 'عافها'],
            [new RegExp('واعف' + SP + 'عنه(?!ا)', 'g'), 'واعف عنها'],
            [new RegExp('اعف' + SP + 'عنه(?!ا)', 'g'), 'اعف عنها'],
            [new RegExp('وأكرم' + SP + 'نزله(?!ا)', 'g'), 'وأكرم نزلها'],
            [new RegExp('أكرم' + SP + 'نزله(?!ا)', 'g'), 'أكرم نزلها'],
            [new RegExp('ووسّع' + SP + 'مدخله(?!ا)', 'g'), 'ووسّع مدخلها'],
            [new RegExp('ووسع' + SP + 'مدخله(?!ا)', 'g'), 'ووسع مدخلها'],
            [new RegExp('وسّع' + SP + 'مدخله(?!ا)', 'g'), 'وسّع مدخلها'],
            [new RegExp('وسع' + SP + 'مدخله(?!ا)', 'g'), 'وسع مدخلها'],
            [new RegExp('واجعل' + SP + 'قبره(?!ا)', 'g'), 'واجعل قبرها'],
            [new RegExp('اجعل' + SP + 'قبره(?!ا)', 'g'), 'اجعل قبرها'],
            [new RegExp('توفّي' + SP + 'المغفور' + SP + 'له(?!ا)', 'g'), 'توفّيت المغفور لها'],
            [new RegExp('المغفور' + SP + 'له(?!ا)', 'g'), 'المغفور لها'],
            [new RegExp('انتقل' + SP + 'إلى' + SP + 'رحمة' + SP + 'الله', 'g'), 'انتقلت إلى رحمة الله']
        ];

        const rules = targetGender === 'female' ? maleToFemale : femaleToMale;
        let out = html;
        for (let i = 0; i < rules.length; i++) {
            out = out.replace(rules[i][0], rules[i][1]);
        }
        return out;
    }

    function applyGenderSwitch(targetGender, updateText) {
        const isFemale = (targetGender === 'female');
        if (genderSwitchInput) genderSwitchInput.checked = isFemale;
        if (genderHiddenInput) genderHiddenInput.value = isFemale ? 'female' : 'male';

        if (genderBtnMale) genderBtnMale.classList.toggle('is-active-male', !isFemale);
        if (genderBtnFemale) genderBtnFemale.classList.toggle('is-active-female', isFemale);

        if (genderStatusPill) {
            genderStatusPill.classList.toggle('mode-female', isFemale);
            genderStatusPill.classList.toggle('mode-male', !isFemale);
            genderStatusPill.textContent = updateText
                ? (isFemale ? '✓ تم تحويل الصيغة إلى المؤنث (أنثى)' : '✓ تم تحويل الصيغة إلى المذكر (ذكر)')
                : (isFemale ? 'الصيغة النشطة: للمؤنث (أنثى)' : 'الصيغة النشطة: للمذكر (ذكر)');
        }

        if (!updateText) return;

        const currentHtml = getDescriptionEditorHtml();
        const plainTrimmed = currentHtml.replace(/<[^>]*>/g, '').replace(/&nbsp;/g, ' ').trim();

        if (plainTrimmed === '') {
            if (isMemorialPrefillPage) {
                const fallbackHtml = isFemale ? prefillFemaleHtml : prefillMaleHtml;
                if (fallbackHtml) setDescriptionEditorHtml(fallbackHtml);
            }
            return;
        }

        const converted = convertMemorialWording(currentHtml, isFemale ? 'female' : 'male');
        if (converted !== currentHtml) {
            setDescriptionEditorHtml(converted);
        }
    }

    if (genderSwitchInput) {
        genderSwitchInput.addEventListener('change', function () {
            applyGenderSwitch(this.checked ? 'female' : 'male', true);
        });
    }

    if (genderBtnMale) {
        genderBtnMale.addEventListener('click', function () {
            applyGenderSwitch('male', true);
        });
    }

    if (genderBtnFemale) {
        genderBtnFemale.addEventListener('click', function () {
            applyGenderSwitch('female', true);
        });
    }

    // Delivery Mode & Timezone-Accurate Scheduling
    const modeInput = document.getElementById('mqDeliveryModeInput');
    const drawerEl = document.getElementById('mqScheduleDrawer');
    const dtInput = document.getElementById('mqSchedDatetimeInput');
    const unixInput = document.getElementById('mqScheduledUnixInput');
    const tzOffsetInput = document.getElementById('mqTzOffsetInput');
    const tzLabelInput = document.getElementById('mqTimezoneLabelInput');
    const tzBadgeEl = document.getElementById('mqLocalTzBadge');
    const livePreviewEl = document.getElementById('mqSchedLivePreview');
    const submitTextEl = document.getElementById('mqSubmitNotifText');
    const submitIconEl = document.getElementById('mqSubmitNotifIcon');
    const targetAnnivDate = @json($targetDateIso);

    const detectedTz = (Intl && Intl.DateTimeFormat)
        ? (Intl.DateTimeFormat().resolvedOptions().timeZone || '')
        : '';
    if (tzLabelInput) tzLabelInput.value = detectedTz;
    if (tzOffsetInput) tzOffsetInput.value = String(new Date().getTimezoneOffset());
    if (tzBadgeEl && detectedTz) {
        tzBadgeEl.textContent = 'التوقيت المحلي: ' + detectedTz;
    }

    function pad2(n) {
        return String(n).padStart(2, '0');
    }

    function toLocalInputValue(dateObj) {
        return dateObj.getFullYear() + '-' +
            pad2(dateObj.getMonth() + 1) + '-' +
            pad2(dateObj.getDate()) + 'T' +
            pad2(dateObj.getHours()) + ':' +
            pad2(dateObj.getMinutes());
    }

    function setDefaultScheduleTime() {
        if (!dtInput) return;
        const now = new Date();
        dtInput.min = toLocalInputValue(new Date(now.getTime() + 60000));

        if (dtInput.value) return;

        if (targetAnnivDate && /^\d{4}-\d{2}-\d{2}$/.test(targetAnnivDate)) {
            const candidate = new Date(targetAnnivDate + 'T09:00');
            if (!isNaN(candidate.getTime()) && candidate.getTime() > now.getTime() + 120000) {
                dtInput.value = targetAnnivDate + 'T09:00';
                return;
            }
            const eveningCandidate = new Date(targetAnnivDate + 'T20:00');
            if (!isNaN(eveningCandidate.getTime()) && eveningCandidate.getTime() > now.getTime() + 120000) {
                dtInput.value = targetAnnivDate + 'T20:00';
                return;
            }
        }

        // Default to 1 hour from now (rounded cleanly)
        const nextHour = new Date(now.getTime() + 3600 * 1000);
        nextHour.setSeconds(0, 0);
        dtInput.value = toLocalInputValue(nextHour);
    }

    function syncUnixAndPreview() {
        if (!dtInput || !dtInput.value) {
            if (unixInput) unixInput.value = '';
            if (livePreviewEl) livePreviewEl.textContent = 'اختر موعد الإرسال لعرض الوقت المتبقي';
            return;
        }

        const chosen = new Date(dtInput.value);
        if (isNaN(chosen.getTime())) {
            if (unixInput) unixInput.value = '';
            return;
        }

        const epochSec = Math.floor(chosen.getTime() / 1000);
        if (unixInput) unixInput.value = String(epochSec);
        if (tzOffsetInput) tzOffsetInput.value = String(chosen.getTimezoneOffset());

        const diffSec = Math.floor((chosen.getTime() - Date.now()) / 1000);
        if (!livePreviewEl) return;

        if (diffSec <= 0) {
            livePreviewEl.innerHTML = '<span class="text-danger">الموعد المختار قد مضى — يرجى اختيار وقت مستقبلي</span>';
            return;
        }

        const days = Math.floor(diffSec / 86400);
        const hours = Math.floor((diffSec % 86400) / 3600);
        const mins = Math.floor((diffSec % 3600) / 60);
        const secs = diffSec % 60;

        livePreviewEl.innerHTML =
            'سيُرسل تلقائياً بعد: <span class="text-success">' +
            (days > 0 ? (days + ' يوم و ') : '') +
            pad2(hours) + ' ساعة : ' + pad2(mins) + ' دقيقة : ' + pad2(secs) + ' ثانية</span>';
    }

    function setDeliveryMode(mode) {
        modeInput.value = mode;
        document.querySelectorAll('[data-delivery-pick]').forEach(function (card) {
            card.classList.toggle('active', card.getAttribute('data-delivery-pick') === mode);
        });

        if (mode === 'scheduled') {
            drawerEl.classList.remove('d-none');
            setDefaultScheduleTime();
            syncUnixAndPreview();
            submitTextEl.textContent = 'اعتماد جدولة الإشعار للإرسال التلقائي';
            submitIconEl.className = 'bx bx-calendar-check';
        } else {
            drawerEl.classList.add('d-none');
            submitTextEl.textContent = 'إرسال الإشعار الآن';
            submitIconEl.className = 'bx bx-send';
        }
    }

    document.querySelectorAll('[data-delivery-pick]').forEach(function (card) {
        card.addEventListener('click', function () {
            setDeliveryMode(card.getAttribute('data-delivery-pick'));
        });
    });

    document.querySelectorAll('.mq-preset-pill').forEach(function (pill) {
        pill.addEventListener('click', function () {
            document.querySelectorAll('.mq-preset-pill').forEach(function (p) { p.classList.remove('active'); });
            pill.classList.add('active');

            const now = new Date();
            if (pill.hasAttribute('data-preset-anniv')) {
                dtInput.value = pill.getAttribute('data-preset-anniv');
            } else if (pill.hasAttribute('data-preset-offset-min')) {
                const mins = Number(pill.getAttribute('data-preset-offset-min') || 60);
                dtInput.value = toLocalInputValue(new Date(now.getTime() + mins * 60000));
            } else if (pill.hasAttribute('data-preset-tomorrow')) {
                const tmr = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1, 9, 0, 0);
                dtInput.value = toLocalInputValue(tmr);
            } else if (pill.hasAttribute('data-preset-after-tomorrow')) {
                const aft = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 2, 9, 0, 0);
                dtInput.value = toLocalInputValue(aft);
            }
            syncUnixAndPreview();
        });
    });

    if (dtInput) {
        dtInput.addEventListener('input', syncUnixAndPreview);
        dtInput.addEventListener('change', syncUnixAndPreview);
    }

    setDeliveryMode(modeInput.value || 'immediate');
    setInterval(function () {
        if (modeInput.value === 'scheduled') {
            syncUnixAndPreview();
        }
    }, 1000);

    document.getElementById('mqSendNotifForm').addEventListener('submit', function (e) {
        if (window.tinymce && typeof window.tinymce.triggerSave === 'function') {
            window.tinymce.triggerSave();
        }
        if (modeInput.value === 'scheduled') {
            syncUnixAndPreview();
            const chosen = dtInput.value ? new Date(dtInput.value) : null;
            if (!chosen || isNaN(chosen.getTime()) || chosen.getTime() <= Date.now() + 5000) {
                e.preventDefault();
                alert('يرجى تحديد تاريخ ووقت مستقبلي صالح لجدولة الإشعار.');
                dtInput.focus();
            }
        }
    });
});
</script>
@endsection
