@extends('admin.master_admin')
@section('admin')
@php
    $selectedType = (string) old('BlockType', '1');
    if (!in_array($selectedType, ['1', '2', '3', '4'], true)) {
        $selectedType = '1';
    }

    $existingBlocksForMap = [];
    $registeredNumbers = [];
    $nextSuggestedNumber = 1;

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('blocks')) {
            $rows = \App\Models\Block::query()
                ->select('id', 'Name', 'BlockNumber', 'BlockType', 'Latitude', 'Longitude')
                ->orderByRaw("TRIM(COALESCE(BlockNumber, '')) = '' ASC")
                ->orderByRaw("CAST(BlockNumber AS UNSIGNED) ASC")
                ->get();

            $maxNum = 0;
            foreach ($rows as $r) {
                $bNum = trim((string) ($r->BlockNumber ?? ''));
                if ($bNum !== '' && ctype_digit($bNum)) {
                    $intNum = (int) $bNum;
                    $registeredNumbers[] = $bNum;
                    if ($intNum > $maxNum) {
                        $maxNum = $intNum;
                    }
                }

                $lat = trim((string) ($r->Latitude ?? ''));
                $lng = trim((string) ($r->Longitude ?? ''));
                $hasCoords = is_numeric($lat) && is_numeric($lng) && abs((float) $lat) > 0.01 && abs((float) $lng) > 0.01;
                $fLat = $hasCoords ? (float) $lat : null;
                $fLng = $hasCoords ? (float) $lng : null;
                if ($hasCoords && $fLat >= 46.0 && $fLat <= 49.5 && $fLng >= 28.0 && $fLng <= 31.0) {
                    [$fLat, $fLng] = [$fLng, $fLat];
                }

                $existingBlocksForMap[] = [
                    'id' => (int) $r->id,
                    'name' => trim((string) ($r->Name ?? '')),
                    'number' => $bNum,
                    'type' => trim((string) ($r->BlockType ?? '1')),
                    'lat' => $fLat,
                    'lng' => $fLng,
                ];
            }

            $registeredNumbers = array_values(array_unique($registeredNumbers));
            $nextSuggestedNumber = $maxNum + 1;
        }
    } catch (\Throwable $e) {
        $existingBlocksForMap = [];
        $registeredNumbers = [];
        $nextSuggestedNumber = 1;
    }
@endphp

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<style>
    .mq-addblock-hero {
        background: linear-gradient(135deg, #0f292e 0%, #19474c 65%, #235d61 100%);
        border-radius: 18px;
        padding: 18px 22px;
        color: #ffffff;
        border-bottom: 3px solid #d4af37;
        box-shadow: 0 10px 26px rgba(15, 41, 46, 0.12);
        margin-bottom: 20px;
    }

    .mq-addblock-hero h4 {
        color: #ffffff !important;
        margin: 0;
        font-weight: 800;
        font-size: 19px;
    }

    .mq-ab-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2ecee;
        box-shadow: 0 6px 22px rgba(15, 41, 46, 0.05);
        overflow: hidden;
        margin-bottom: 18px;
    }

    .mq-ab-card-header {
        padding: 14px 20px;
        background: #f8fbfb;
        border-bottom: 1px solid #e6eff0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }

    .mq-ab-card-header h6 {
        margin: 0;
        font-weight: 800;
        font-size: 14.5px;
        color: #0f292e !important;
    }

    .mq-ab-header-icon {
        width: 35px;
        height: 35px;
        border-radius: 10px;
        background: #eef6f6;
        color: #0f292e;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 18.5px;
        flex-shrink: 0;
    }

    .mq-ab-card-body {
        padding: 20px 22px;
    }

    .mq-ab-label {
        font-weight: 800;
        font-size: 13px;
        color: #1e293b;
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
    }

    .mq-ab-req {
        color: #dc2626;
        font-weight: 800;
    }

    .mq-ab-input-wrap {
        position: relative;
    }

    .mq-ab-input-wrap .mq-ab-icon {
        position: absolute;
        top: 50%;
        right: 12px;
        transform: translateY(-50%);
        color: #64748b;
        font-size: 18px;
        pointer-events: none;
        z-index: 2;
    }

    .mq-ab-input-wrap.is-ltr .mq-ab-icon {
        right: auto;
        left: 12px;
    }

    .mq-ab-control {
        height: 43px;
        border-radius: 11px;
        border: 1.4px solid #cfdce0;
        font-size: 14px;
        font-weight: 600;
        color: #0f172a;
        padding-right: 38px;
        transition: all 0.16s ease;
    }

    .mq-ab-input-wrap.is-ltr .mq-ab-control {
        padding-right: 14px;
        padding-left: 38px;
        direction: ltr;
        text-align: left;
    }

    .mq-ab-control:focus {
        border-color: #0f292e;
        box-shadow: 0 0 0 3.5px rgba(15, 41, 46, 0.1);
    }

    .mq-ab-control.is-invalid {
        border-color: #dc2626;
        background-image: none;
    }

    /* 4-Card Interactive Type Selector */
    .mq-btype-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
    }

    @media (max-width: 767px) {
        .mq-btype-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    .mq-btype-card {
        position: relative;
        border: 1.6px solid #dce6e8;
        border-radius: 13px;
        padding: 12px 10px;
        text-align: center;
        cursor: pointer;
        background: #ffffff;
        transition: all 0.17s ease;
    }

    .mq-btype-card:hover {
        border-color: #8eb4b8;
        background: #fafdfd;
        transform: translateY(-1px);
    }

    .mq-btype-card.is-selected {
        border-color: #0f292e;
        background: linear-gradient(135deg, #f3fafa 0%, #fffdf5 100%);
        box-shadow: 0 5px 15px rgba(15, 41, 46, 0.09);
    }

    .mq-btype-card-icon {
        width: 40px;
        height: 40px;
        margin: 0 auto 7px;
        border-radius: 11px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 21px;
    }

    .mq-btype-check {
        position: absolute;
        top: 7px;
        left: 7px;
        width: 18px;
        height: 18px;
        border-radius: 50%;
        border: 1.4px solid #cbd5e1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        color: transparent;
    }

    .mq-btype-card.is-selected .mq-btype-check {
        background: #0f292e;
        border-color: #0f292e;
        color: #ffe58f;
    }

    /* Quick Suggestion Chips */
    .mq-ab-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 7px;
    }

    .mq-ab-chip {
        border: 1px solid #d5e1e4;
        background: #f8fafc;
        color: #334155;
        border-radius: 999px;
        padding: 3px 10px;
        font-size: 11.5px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.14s ease;
    }

    .mq-ab-chip:hover {
        border-color: #0f292e;
        background: #0f292e;
        color: #ffe58f;
    }

    /* Interactive Satellite Map */
    .mq-block-map-box {
        height: 335px;
        width: 100%;
        border-radius: 14px;
        border: 1.5px solid #cfdce0;
        overflow: hidden;
        position: relative;
        z-index: 1;
    }

    .mq-existing-blk-pin {
        background: rgba(15, 41, 46, 0.86);
        color: #ffffff;
        border: 1px solid rgba(212, 175, 55, 0.85);
        border-radius: 6px;
        padding: 1px 6px;
        font-size: 10.5px;
        font-weight: 800;
        white-space: nowrap;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.3);
    }

    .mq-smart-paste-bar {
        background: #f8fbfb;
        border: 1px solid #dce8ea;
        border-radius: 11px;
        padding: 9px 12px;
        margin-bottom: 12px;
    }

    /* Photo Dropzone & Live Card */
    .mq-block-dropzone {
        border: 2px dashed #c8d7da;
        border-radius: 15px;
        padding: 18px 14px;
        text-align: center;
        background: linear-gradient(180deg, #fafdfd 0%, #f4f8f9 100%);
        cursor: pointer;
        transition: all 0.18s ease;
    }

    .mq-block-dropzone:hover,
    .mq-block-dropzone.is-dragover {
        border-color: #d4af37;
        background: #fffdf6;
        transform: translateY(-1px);
    }

    .mq-block-preview-frame {
        width: 100%;
        max-width: 220px;
        height: 150px;
        margin: 0 auto 12px;
        border-radius: 13px;
        background: #eef5f6;
        border: 1.5px solid #d4e2e4;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 5px 14px rgba(15, 41, 46, 0.08);
    }

    .mq-block-preview-frame img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        background: #ffffff;
        display: block;
    }

    .mq-block-live-card {
        background: linear-gradient(145deg, #0f292e 0%, #19474c 100%);
        border-radius: 15px;
        padding: 16px 18px;
        color: #ffffff;
        border: 1px solid rgba(212, 175, 55, 0.4);
    }

    .mq-ab-checklist {
        list-style: none;
        padding: 10px 0 0;
        margin: 12px 0 0;
        border-top: 1px solid rgba(255, 255, 255, 0.14);
    }

    .mq-ab-checklist li {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 12px;
        padding: 4px 0;
        color: rgba(255, 255, 255, 0.85);
    }

    .mq-submit-block-btn {
        background: linear-gradient(135deg, #0f292e 0%, #1b4d52 100%);
        color: #ffe58f !important;
        border: 1.5px solid #d4af37;
        border-radius: 12px;
        padding: 11px 26px;
        font-weight: 800;
        font-size: 15px;
        box-shadow: 0 6px 16px rgba(15, 41, 46, 0.16);
        transition: all 0.18s ease;
    }

    .mq-submit-block-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 8px 20px rgba(15, 41, 46, 0.24);
        color: #ffffff !important;
    }
</style>

{{-- 1. Hero Header --}}
<div class="mq-addblock-hero d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3">
        <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
              style="width:48px;height:48px;background:rgba(212,175,55,0.2);color:#ffe58f;border:1.5px solid rgba(212,175,55,0.5);font-size:24px;">
            <i class="bx bx-grid-alt"></i>
        </span>
        <div>
            <h4>إضافة بلوك أو مرفق جديد للمقبرة</h4>
            <small style="color:rgba(255,255,255,0.86);font-size:12.5px;">
                توثيق القطع (البلوكات) والمرافق الخدمية مع تحديد موقعها على الخريطة الفضائية ورفع صورتها الإرشادية
            </small>
        </div>
    </div>

    <div>
        <a href="{{ route('all.block') }}"
           class="btn btn-sm fw-bold px-3 py-2"
           style="background:rgba(255,255,255,0.14);color:#ffffff;border:1px solid rgba(255,255,255,0.3);border-radius:10px;">
            <i class="bx bx-arrow-back"></i> العودة لقائمة البلوكات
        </a>
    </div>
</div>

{{-- Validation Summary Alert --}}
@if ($errors->any())
    <div class="alert alert-danger border-0 shadow-sm mb-3" style="border-radius:13px;border-right:4px solid #dc2626 !important;">
        <div class="d-flex align-items-center gap-2 fw-bold mb-1">
            <i class="bx bx-error-circle fs-5"></i>
            <span>يرجى مراجعة الحقول التالية قبل الحفظ:</span>
        </div>
        <ul class="mb-0 ps-3 small fw-bold">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ route('add.block.store') }}" method="POST" enctype="multipart/form-data" id="mqAddBlockForm">
    @csrf

    <div class="row g-3">
        {{-- Right / Main Form Column --}}
        <div class="col-lg-8">

            {{-- Section 1: Type, Name, Block Number & Range --}}
            <div class="mq-ab-card">
                <div class="mq-ab-card-header">
                    <div class="d-flex align-items-center gap-2">
                        <span class="mq-ab-header-icon"><i class="bx bx-layer"></i></span>
                        <div>
                            <h6>تصنيف وبيانات البلوك / المرفق</h6>
                            <small class="text-muted" style="font-size:11.5px;">اختر نوع السجل ثم حدد الاسم ورقم البلوك والنطاق</small>
                        </div>
                    </div>

                    @if ($nextSuggestedNumber > 0)
                        <button type="button"
                                class="btn btn-sm fw-bold px-3"
                                id="mqApplyNextNumBtn"
                                data-next-num="{{ $nextSuggestedNumber }}"
                                style="background:#fef9e7;color:#8a6508;border:1px solid #e5c158;border-radius:999px;font-size:11.5px;">
                            <i class="bx bx-bulb"></i> اقتراح الرقم التالي: بلوك {{ $nextSuggestedNumber }}
                        </button>
                    @endif
                </div>

                <div class="mq-ab-card-body">
                    {{-- BlockType Interactive 4-Card Selector (Synced with select[name="BlockType"]) --}}
                    <div class="mb-4">
                        <label class="mq-ab-label" for="mqBlockTypeSelect">
                            <span>اختر النوع</span>
                        </label>

                        <select name="BlockType" id="mqBlockTypeSelect" class="d-none" aria-hidden="true">
                            <option value="1" {{ $selectedType === '1' ? 'selected' : '' }}>بلوك</option>
                            <option value="2" {{ $selectedType === '2' ? 'selected' : '' }}>مسجد</option>
                            <option value="3" {{ $selectedType === '3' ? 'selected' : '' }}>صالة عزاء</option>
                            <option value="4" {{ $selectedType === '4' ? 'selected' : '' }}>مغسل</option>
                        </select>

                        <div class="mq-btype-grid" id="mqBlockTypeCards">
                            <div class="mq-btype-card {{ $selectedType === '1' ? 'is-selected' : '' }}" data-btype-val="1" tabindex="0">
                                <span class="mq-btype-check"><i class="bx bx-check"></i></span>
                                <span class="mq-btype-card-icon" style="background:#eef6f6;color:#0f292e;">
                                    <i class="bx bx-grid-alt"></i>
                                </span>
                                <div class="fw-bold text-dark" style="font-size:13.5px;">بلوك</div>
                                <small class="text-muted" style="font-size:11px;">قطعة قبور مرقّمة</small>
                            </div>

                            <div class="mq-btype-card {{ $selectedType === '2' ? 'is-selected' : '' }}" data-btype-val="2" tabindex="0">
                                <span class="mq-btype-check"><i class="bx bx-check"></i></span>
                                <span class="mq-btype-card-icon" style="background:#ecfdf5;color:#059669;">
                                    <i class="bx bx-building-house"></i>
                                </span>
                                <div class="fw-bold text-dark" style="font-size:13.5px;">مسجد</div>
                                <small class="text-muted" style="font-size:11px;">مصلى / مسجد المقبرة</small>
                            </div>

                            <div class="mq-btype-card {{ $selectedType === '3' ? 'is-selected' : '' }}" data-btype-val="3" tabindex="0">
                                <span class="mq-btype-check"><i class="bx bx-check"></i></span>
                                <span class="mq-btype-card-icon" style="background:#fef9e7;color:#b45309;">
                                    <i class="bx bx-group"></i>
                                </span>
                                <div class="fw-bold text-dark" style="font-size:13.5px;">صالة عزاء</div>
                                <small class="text-muted" style="font-size:11px;">قاعة استقبال وعزاء</small>
                            </div>

                            <div class="mq-btype-card {{ $selectedType === '4' ? 'is-selected' : '' }}" data-btype-val="4" tabindex="0">
                                <span class="mq-btype-check"><i class="bx bx-check"></i></span>
                                <span class="mq-btype-card-icon" style="background:#eff6ff;color:#0284c7;">
                                    <i class="bx bx-droplet"></i>
                                </span>
                                <div class="fw-bold text-dark" style="font-size:13.5px;">مغسل</div>
                                <small class="text-muted" style="font-size:11px;">مغسل تجهيز الموتى</small>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3">
                        {{-- BlockNumber --}}
                        <div class="col-md-4">
                            <label class="mq-ab-label" for="mqBlockNumInput">
                                <span>رقم البلوك</span>
                                <small class="text-muted fw-normal" style="font-size:11px;" id="mqBlockNumHint">للقطع المرقّمة</small>
                            </label>
                            <div class="mq-ab-input-wrap">
                                <i class="bx bx-hash mq-ab-icon"></i>
                                <input name="BlockNumber"
                                       id="mqBlockNumInput"
                                       type="number"
                                       class="form-control mq-ab-control @error('BlockNumber') is-invalid @enderror"
                                       value="{{ old('BlockNumber') }}"
                                       placeholder="مثال: {{ $nextSuggestedNumber }}" />
                            </div>
                            @error('BlockNumber')
                                <div class="text-danger small fw-bold mt-1"><i class="bx bx-info-circle"></i> {{ $message }}</div>
                            @enderror
                            <div class="text-warning-emphasis small fw-bold mt-1 d-none" id="mqDupBlockWarning" style="font-size:11.5px;">
                                <i class="bx bx-error-circle"></i> تنبيه: يوجد بلوك مسجّل بهذا الرقم مسبقاً.
                            </div>
                        </div>

                        {{-- Name --}}
                        <div class="col-md-8">
                            <label class="mq-ab-label" for="mqBlockNameInput">
                                <span>الاسم <span class="mq-ab-req">*</span></span>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-bold" id="mqAutoNameBtn" style="font-size:11px;color:#0f292e;">
                                    تسمية تلقائية
                                </button>
                            </label>
                            <div class="mq-ab-input-wrap">
                                <i class="bx bx-tag-alt mq-ab-icon"></i>
                                <input name="Name"
                                       id="mqBlockNameInput"
                                       type="text"
                                       required
                                       class="form-control mq-ab-control @error('Name') is-invalid @enderror"
                                       value="{{ old('Name') }}"
                                       placeholder="مثال: بلوك {{ $nextSuggestedNumber }}" />
                            </div>
                            @error('Name')
                                <div class="text-danger small fw-bold mt-1"><i class="bx bx-info-circle"></i> {{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Start (من) --}}
                        <div class="col-md-6">
                            <label class="mq-ab-label" for="mqStartInput">
                                <span>من (بداية النطاق / التاريخ)</span>
                                <small class="text-muted fw-normal" style="font-size:11px;">اختياري</small>
                            </label>
                            <div class="mq-ab-input-wrap">
                                <i class="bx bx-right-indent mq-ab-icon"></i>
                                <input name="Start"
                                       id="mqStartInput"
                                       type="text"
                                       class="form-control mq-ab-control @error('Start') is-invalid @enderror"
                                       value="{{ old('Start') }}"
                                       placeholder="بداية الترقيم أو تاريخ بداية الدفن..." />
                            </div>
                            @error('Start')
                                <div class="text-danger small fw-bold mt-1"><i class="bx bx-info-circle"></i> {{ $message }}</div>
                            @enderror
                        </div>

                        {{-- End (إلى) --}}
                        <div class="col-md-6">
                            <label class="mq-ab-label" for="mqEndInput">
                                <span>إلى (نهاية النطاق / التاريخ)</span>
                                <small class="text-muted fw-normal" style="font-size:11px;">اختياري</small>
                            </label>
                            <div class="mq-ab-input-wrap">
                                <i class="bx bx-left-indent mq-ab-icon"></i>
                                <input name="End"
                                       id="mqEndInput"
                                       type="text"
                                       class="form-control mq-ab-control @error('End') is-invalid @enderror"
                                       value="{{ old('End') }}"
                                       placeholder="نهاية الترقيم أو تاريخ نهاية الدفن..." />
                            </div>
                            @error('End')
                                <div class="text-danger small fw-bold mt-1"><i class="bx bx-info-circle"></i> {{ $message }}</div>
                            @enderror
                        </div>

                        @if (!empty($registeredNumbers))
                            <div class="col-12">
                                <div class="p-2 px-3 rounded-3 bg-light border small text-muted" style="font-size:11.5px;">
                                    <i class="bx bx-info-circle text-dark align-middle"></i>
                                    <strong>أرقام البلوكات المسجّلة حالياً ({{ count($registeredNumbers) }}):</strong>
                                    <span>{{ implode(' ، ', $registeredNumbers) }}</span>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Section 2: Interactive Satellite Map & GPS Coordinates --}}
            <div class="mq-ab-card">
                <div class="mq-ab-card-header">
                    <div class="d-flex align-items-center gap-2">
                        <span class="mq-ab-header-icon"><i class="bx bx-current-location"></i></span>
                        <div>
                            <h6>موقع البلوك على الخريطة الفضائية (GPS)</h6>
                            <small class="text-muted" style="font-size:11.5px;">اضغط على موقع البلوك في الخريطة (تظهر البلوكات الحالية كمرجع إرشادي)</small>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-1">
                        <button type="button" class="btn btn-sm btn-outline-dark fw-bold" id="mqFocusCemeteryBtn" style="border-radius:8px;font-size:11.5px;">
                            <i class="bx bx-compass"></i> مقبرة الصليبيخات
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-primary fw-bold" id="mqUseMyGpsBtn" style="border-radius:8px;font-size:11.5px;">
                            <i class="bx bx-target-lock"></i> موقعي الحالي
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger fw-bold d-none" id="mqClearCoordsBtn" style="border-radius:8px;font-size:11.5px;">
                            مسح الإحداثيات
                        </button>
                    </div>
                </div>

                <div class="mq-ab-card-body">
                    {{-- Smart Google Maps Link / Combined Lat,Lng Paste Helper --}}
                    <div class="mq-smart-paste-bar">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <div class="flex-grow-1">
                                <input type="text"
                                       id="mqSmartGpsPasteInput"
                                       class="form-control form-control-sm"
                                       style="border-radius:8px;direction:ltr;text-align:left;"
                                       placeholder="الصق هنا رابط Google Maps أو إحداثيات مدمجة مثل: 29.30385, 47.83192 ليتم استخراجها فوراً..." />
                            </div>
                            <button type="button" class="btn btn-sm btn-dark fw-bold px-3" id="mqExtractGpsBtn" style="background:#0f292e;border-radius:8px;">
                                استخراج وتحديد
                            </button>
                        </div>
                    </div>

                    {{-- Satellite Map --}}
                    <div id="mqAddBlockMap" class="mq-block-map-box mb-3"></div>

                    {{-- Latitude & Longitude Inputs --}}
                    <div class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label class="mq-ab-label" for="mqLatInput">
                                <span>خط العرض (Latitude)</span>
                            </label>
                            <div class="mq-ab-input-wrap is-ltr">
                                <i class="bx bx-map-pin mq-ab-icon"></i>
                                <input name="Latitude"
                                       id="mqLatInput"
                                       type="text"
                                       class="form-control mq-ab-control @error('Latitude') is-invalid @enderror"
                                       value="{{ old('Latitude') }}"
                                       placeholder="29.3035000" />
                            </div>
                            @error('Latitude')
                                <div class="text-danger small fw-bold mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-5">
                            <label class="mq-ab-label" for="mqLngInput">
                                <span>خط الطول (Longitude)</span>
                            </label>
                            <div class="mq-ab-input-wrap is-ltr">
                                <i class="bx bx-navigation mq-ab-icon"></i>
                                <input name="Longitude"
                                       id="mqLngInput"
                                       type="text"
                                       class="form-control mq-ab-control @error('Longitude') is-invalid @enderror"
                                       value="{{ old('Longitude') }}"
                                       placeholder="47.8315000" />
                            </div>
                            @error('Longitude')
                                <div class="text-danger small fw-bold mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-2 d-grid">
                            <a href="#" target="_blank" rel="noopener" id="mqOpenGoogleMapsBtn"
                               class="btn btn-outline-success fw-bold disabled"
                               style="height:43px;border-radius:11px;display:inline-flex;align-items:center;justify-content:center;font-size:12.5px;">
                                <i class="bx bx-link-external me-1"></i> معاينة
                            </a>
                        </div>
                    </div>

                    <div class="mt-2 small fw-bold" id="mqGpsGeoStatusText" style="color:#64748b;">
                        اضغط في أي نقطة على الخريطة الفضائية لتحديد مركز البلوك أو المرفق بدقة.
                    </div>
                </div>
            </div>
        </div>

        {{-- Left / Block Guide Photo & Live Summary Column --}}
        <div class="col-lg-4">
            {{-- Photo Dropzone Card --}}
            <div class="mq-ab-card">
                <div class="mq-ab-card-header">
                    <div class="d-flex align-items-center gap-2">
                        <span class="mq-ab-header-icon"><i class="bx bx-map"></i></span>
                        <div>
                            <h6>صورة / مخطط البلوك</h6>
                            <small class="text-muted" style="font-size:11.5px;">تظهر في دليل البلوكات داخل التطبيق</small>
                        </div>
                    </div>
                </div>

                <div class="mq-ab-card-body">
                    {{-- Hidden Native File Input keeping exact name="Photo" & id="image" --}}
                    <input name="Photo"
                           type="file"
                           id="image"
                           class="d-none"
                           accept="image/jpeg,image/png,image/jpg,image/gif" />

                    <div class="mq-block-dropzone" id="mqBlockPhotoDropzone" tabindex="0">
                        <div class="mq-block-preview-frame">
                            <span id="mqBlockEmptyIcon" class="text-secondary" style="font-size:40px;">
                                <i class="bx bx-image-add"></i>
                            </span>
                            <img id="showImage" src="" alt="Block Preview" class="d-none" />
                        </div>

                        <div class="fw-bold text-dark small mb-1" id="mqBlockPhotoFileName">
                            اضغط لاختيار صورة البلوك أو اسحبها هنا
                        </div>
                        <small class="text-muted d-block" style="font-size:11px;">
                            الصيغ المدعومة: JPG, PNG, GIF
                        </small>

                        <button type="button" class="btn btn-sm btn-outline-danger fw-bold mt-2 px-3 d-none" id="mqClearBlockPhotoBtn" style="border-radius:8px;font-size:11.5px;">
                            <i class="bx bx-trash"></i> إزالة الصورة المختارة
                        </button>
                    </div>

                    @error('Photo')
                        <div class="text-danger small fw-bold mt-2"><i class="bx bx-info-circle"></i> {{ $message }}</div>
                    @enderror
                </div>
            </div>

            {{-- Live Block Preview & Submit Actions --}}
            <div class="mq-ab-card">
                <div class="mq-ab-card-body">
                    <div class="mq-block-live-card">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="small fw-bold" style="color:#ffe58f;">
                                <i class="bx bx-compass align-middle"></i> معاينة بطاقة الدليل
                            </span>
                            <span class="badge rounded-pill px-2 py-1" id="mqPreviewTypeBadge"
                                  style="background:rgba(212,175,55,0.22);color:#ffe58f;border:1px solid rgba(212,175,55,0.45);font-size:11px;">
                                بلوك
                            </span>
                        </div>

                        <div class="fw-bold mb-1" style="font-size:16px;" id="mqPreviewBlockTitle">
                            الاسم سيظهر هنا...
                        </div>

                        <div class="small mb-1" style="color:rgba(255,255,255,0.85);" id="mqPreviewBlockNumLine">
                            رقم البلوك: —
                        </div>

                        <div class="small" style="color:rgba(255,255,255,0.78);" id="mqPreviewRangeLine">
                            النطاق: لم يحدد
                        </div>

                        <ul class="mq-ab-checklist">
                            <li>
                                <span>اسم البلوك / المرفق (إلزامي)</span>
                                <span id="mqCheckName" class="badge bg-warning text-dark">قيد الإدخال</span>
                            </li>
                            <li>
                                <span>رقم البلوك والنطاق</span>
                                <span id="mqCheckNum" class="badge bg-secondary">اختياري</span>
                            </li>
                            <li>
                                <span>إحداثيات الخريطة GPS</span>
                                <span id="mqCheckGps" class="badge bg-secondary">غير محددة</span>
                            </li>
                            <li>
                                <span>صورة / مخطط البلوك</span>
                                <span id="mqCheckPhoto" class="badge bg-secondary">غير مرفقة</span>
                            </li>
                        </ul>
                    </div>

                    <div class="d-grid gap-2 mt-3">
                        <button type="submit" class="btn mq-submit-block-btn" id="mqSubmitBlockBtn">
                            <i class="bx bx-check-circle fs-5 align-middle me-1"></i>
                            حفظ وإضافة البلوك
                        </button>
                        <a href="{{ route('all.block') }}" class="btn btn-light border fw-bold text-secondary py-2" style="border-radius:11px;font-size:13.5px;">
                            إلغاء والعودة
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const CEMETERY_CENTER = [29.3035, 47.8315];
    const EXISTING_BLOCKS = @json($existingBlocksForMap);
    const REGISTERED_NUMS = @json($registeredNumbers);

    const TYPE_LABELS = {
        '1': 'بلوك',
        '2': 'مسجد',
        '3': 'صالة عزاء',
        '4': 'مغسل'
    };

    const TYPE_DEFAULT_NAMES = {
        '2': 'مسجد المقبرة',
        '3': 'صالة عزاء المقبرة',
        '4': 'مغسل المقبرة'
    };

    const formEl = document.getElementById('mqAddBlockForm');
    const typeSelect = document.getElementById('mqBlockTypeSelect');
    const typeCards = document.querySelectorAll('.mq-btype-card[data-btype-val]');
    const blockNumInput = document.getElementById('mqBlockNumInput');
    const blockNameInput = document.getElementById('mqBlockNameInput');
    const startInput = document.getElementById('mqStartInput');
    const endInput = document.getElementById('mqEndInput');
    const applyNextNumBtn = document.getElementById('mqApplyNextNumBtn');
    const autoNameBtn = document.getElementById('mqAutoNameBtn');
    const dupBlockWarning = document.getElementById('mqDupBlockWarning');
    const blockNumHint = document.getElementById('mqBlockNumHint');

    const latInput = document.getElementById('mqLatInput');
    const lngInput = document.getElementById('mqLngInput');
    const smartPasteInput = document.getElementById('mqSmartGpsPasteInput');
    const extractGpsBtn = document.getElementById('mqExtractGpsBtn');
    const focusCemeteryBtn = document.getElementById('mqFocusCemeteryBtn');
    const useMyGpsBtn = document.getElementById('mqUseMyGpsBtn');
    const clearCoordsBtn = document.getElementById('mqClearCoordsBtn');
    const openGoogleMapsBtn = document.getElementById('mqOpenGoogleMapsBtn');
    const gpsGeoStatusText = document.getElementById('mqGpsGeoStatusText');

    const photoInput = document.getElementById('image');
    const photoDropzone = document.getElementById('mqBlockPhotoDropzone');
    const showImage = document.getElementById('showImage');
    const emptyIcon = document.getElementById('mqBlockEmptyIcon');
    const photoFileName = document.getElementById('mqBlockPhotoFileName');
    const clearPhotoBtn = document.getElementById('mqClearBlockPhotoBtn');

    const previewTypeBadge = document.getElementById('mqPreviewTypeBadge');
    const previewBlockTitle = document.getElementById('mqPreviewBlockTitle');
    const previewBlockNumLine = document.getElementById('mqPreviewBlockNumLine');
    const previewRangeLine = document.getElementById('mqPreviewRangeLine');
    const checkName = document.getElementById('mqCheckName');
    const checkNum = document.getElementById('mqCheckNum');
    const checkGps = document.getElementById('mqCheckGps');
    const checkPhoto = document.getElementById('mqCheckPhoto');
    const submitBlockBtn = document.getElementById('mqSubmitBlockBtn');

    function toWesternDigits(str) {
        return String(str || '').replace(/[٠-٩۰-۹]/g, function (d) {
            const code = d.charCodeAt(0);
            if (code >= 0x0660 && code <= 0x0669) return String(code - 0x0660);
            if (code >= 0x06F0 && code <= 0x06F9) return String(code - 0x06F0);
            return d;
        });
    }

    // ================= 1. Live Preview & Duplicate Number Check =================

    function syncLivePreview() {
        const bType = typeSelect.value || '1';
        const bName = (blockNameInput.value || '').trim();
        const bNum = (blockNumInput.value || '').trim();
        const sVal = (startInput.value || '').trim();
        const eVal = (endInput.value || '').trim();
        const lat = parseFloat(latInput.value);
        const lng = parseFloat(lngInput.value);
        const hasGps = !isNaN(lat) && !isNaN(lng) && (Math.abs(lat) > 0.001 || Math.abs(lng) > 0.001);

        previewTypeBadge.textContent = TYPE_LABELS[bType] || 'بلوك';
        previewBlockTitle.textContent = bName || 'الاسم سيظهر هنا...';
        previewBlockNumLine.textContent = bNum ? ('رقم البلوك: ' + bNum) : (bType === '1' ? 'رقم البلوك: —' : 'مرفق خدمي في المقبرة');

        if (sVal || eVal) {
            previewRangeLine.textContent = 'من: ' + (sVal || '—') + ' • إلى: ' + (eVal || '—');
        } else {
            previewRangeLine.textContent = 'النطاق: لم يحدد';
        }

        if (bNum && Array.isArray(REGISTERED_NUMS) && REGISTERED_NUMS.indexOf(bNum) !== -1) {
            dupBlockWarning.classList.remove('d-none');
        } else {
            dupBlockWarning.classList.add('d-none');
        }

        blockNumHint.textContent = (bType === '1') ? 'للقطع المرقّمة' : 'اختياري للمرافق';

        if (bName) {
            checkName.textContent = 'مكتمل ✓';
            checkName.className = 'badge bg-success';
        } else {
            checkName.textContent = 'قيد الإدخال';
            checkName.className = 'badge bg-warning text-dark';
        }

        if (bNum || sVal || eVal) {
            checkNum.textContent = 'محدد ✓';
            checkNum.className = 'badge bg-success';
        } else {
            checkNum.textContent = 'اختياري';
            checkNum.className = 'badge bg-secondary';
        }

        if (hasGps) {
            checkGps.textContent = 'محددة ✓';
            checkGps.className = 'badge bg-success';
        } else {
            checkGps.textContent = 'غير محددة';
            checkGps.className = 'badge bg-secondary';
        }

        const hasSelectedPhoto = photoInput.files && photoInput.files.length > 0;
        checkPhoto.textContent = hasSelectedPhoto ? 'مرفقة ✓' : 'غير مرفقة';
        checkPhoto.className = hasSelectedPhoto ? 'badge bg-success' : 'badge bg-secondary';
    }

    // Type Card Selection
    typeCards.forEach(function (card) {
        card.addEventListener('click', function () {
            const val = card.getAttribute('data-btype-val') || '1';
            typeSelect.value = val;
            typeCards.forEach(function (c) {
                c.classList.toggle('is-selected', c.getAttribute('data-btype-val') === val);
            });
            if (val !== '1' && !blockNameInput.value.trim() && TYPE_DEFAULT_NAMES[val]) {
                blockNameInput.value = TYPE_DEFAULT_NAMES[val];
            }
            syncLivePreview();
        });

        card.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                card.click();
            }
        });
    });

    if (applyNextNumBtn) {
        applyNextNumBtn.addEventListener('click', function () {
            const nextNum = applyNextNumBtn.getAttribute('data-next-num') || '';
            if (!nextNum) return;
            typeSelect.value = '1';
            typeCards.forEach(function (c) {
                c.classList.toggle('is-selected', c.getAttribute('data-btype-val') === '1');
            });
            blockNumInput.value = nextNum;
            const curName = blockNameInput.value.trim();
            if (!curName || /^بلوك\s*\d+$/u.test(curName)) {
                blockNameInput.value = 'بلوك ' + nextNum;
            }
            syncLivePreview();
        });
    }

    if (autoNameBtn) {
        autoNameBtn.addEventListener('click', function () {
            const bType = typeSelect.value || '1';
            const bNum = blockNumInput.value.trim();
            if (bType === '1') {
                blockNameInput.value = bNum ? ('بلوك ' + bNum) : 'بلوك جديد';
            } else {
                blockNameInput.value = TYPE_DEFAULT_NAMES[bType] || 'مرفق المقبرة';
            }
            syncLivePreview();
        });
    }

    blockNumInput.addEventListener('input', function () {
        const bType = typeSelect.value || '1';
        const bNum = blockNumInput.value.trim();
        const curName = blockNameInput.value.trim();
        if (bType === '1' && bNum && (!curName || /^بلوك\s*\d*$/u.test(curName))) {
            blockNameInput.value = 'بلوك ' + bNum;
        }
        syncLivePreview();
    });

    blockNameInput.addEventListener('input', syncLivePreview);
    startInput.addEventListener('input', syncLivePreview);
    endInput.addEventListener('input', syncLivePreview);

    // ================= 2. Interactive Satellite Map & Smart GPS =================

    let map = null;
    let blockMarker = null;

    const mapContainer = document.getElementById('mqAddBlockMap');
    if (mapContainer && window.L) {
        map = L.map('mqAddBlockMap').setView(CEMETERY_CENTER, 16);

        const esriSatellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 20,
            maxNativeZoom: 19,
            attribution: 'Esri Satellite'
        });

        const esriStreet = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 20,
            maxNativeZoom: 19,
            attribution: 'Esri Street'
        });

        esriSatellite.addTo(map);
        L.control.layers({ 'قمر صناعي': esriSatellite, 'خريطة شوارع': esriStreet }, null, { position: 'topright' }).addTo(map);

        // Plot Existing Blocks as Reference Orientation Markers
        if (Array.isArray(EXISTING_BLOCKS)) {
            EXISTING_BLOCKS.forEach(function (blk) {
                if (typeof blk.lat === 'number' && typeof blk.lng === 'number') {
                    const lbl = blk.number ? ('بلوك ' + blk.number) : (blk.name || 'مرفق');
                    const icon = L.divIcon({
                        className: '',
                        html: '<span class="mq-existing-blk-pin">' + lbl.replace(/</g, '&lt;') + '</span>',
                        iconSize: null
                    });
                    L.marker([blk.lat, blk.lng], { icon: icon, interactive: false }).addTo(map);
                }
            });
        }

        map.on('click', function (ev) {
            setBlockCoordinates(ev.latlng.lat, ev.latlng.lng, false);
        });
    }

    function evaluateGeoZone(lat, lng) {
        if (lat >= 29.285 && lat <= 29.320 && lng >= 47.810 && lng <= 47.850) {
            gpsGeoStatusText.textContent = '✓ الإحداثيات تقع بدقة داخل نطاق مقبرة الصليبيخات.';
            gpsGeoStatusText.style.color = '#059669';
        } else if (lat >= 28.5 && lat <= 30.2 && lng >= 46.5 && lng <= 48.6) {
            gpsGeoStatusText.textContent = '✓ الإحداثيات محددة داخل دولة الكويت.';
            gpsGeoStatusText.style.color = '#0284c7';
        } else {
            gpsGeoStatusText.textContent = 'تم تحديد الإحداثيات الجغرافية خارج الكويت.';
            gpsGeoStatusText.style.color = '#8a6508';
        }
    }

    function setBlockCoordinates(rawLat, rawLng, flyMap) {
        let lat = parseFloat(rawLat);
        let lng = parseFloat(rawLng);
        if (isNaN(lat) || isNaN(lng)) return;

        // Auto-correct swapped Kuwait coordinates
        if (lat >= 46.0 && lat <= 49.5 && lng >= 28.0 && lng <= 31.0) {
            const tmp = lat;
            lat = lng;
            lng = tmp;
        }

        const latFixed = lat.toFixed(7);
        const lngFixed = lng.toFixed(7);
        latInput.value = latFixed;
        lngInput.value = lngFixed;

        if (map && window.L) {
            if (!blockMarker) {
                blockMarker = L.marker([lat, lng], { draggable: true }).addTo(map);
                blockMarker.bindPopup('موقع البلوك الجديد (يمكنك سحب الدبوس للضبط الدقيق)').openPopup();
                blockMarker.on('dragend', function () {
                    const pos = blockMarker.getLatLng();
                    setBlockCoordinates(pos.lat, pos.lng, false);
                });
            } else {
                blockMarker.setLatLng([lat, lng]);
            }
            if (flyMap) {
                map.flyTo([lat, lng], 18, { duration: 0.65 });
            }
        }

        clearCoordsBtn.classList.remove('d-none');
        openGoogleMapsBtn.classList.remove('disabled');
        openGoogleMapsBtn.href = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(latFixed + ',' + lngFixed);
        evaluateGeoZone(lat, lng);
        syncLivePreview();
    }

    function syncMarkerFromTypedInputs() {
        const sLat = toWesternDigits(latInput.value).trim();
        const sLng = toWesternDigits(lngInput.value).trim();
        const lat = parseFloat(sLat);
        const lng = parseFloat(sLng);
        if (!isNaN(lat) && !isNaN(lng) && (Math.abs(lat) > 0.001 || Math.abs(lng) > 0.001)) {
            setBlockCoordinates(lat, lng, true);
        } else {
            openGoogleMapsBtn.classList.add('disabled');
            openGoogleMapsBtn.href = '#';
            clearCoordsBtn.classList.add('d-none');
            syncLivePreview();
        }
    }

    latInput.addEventListener('change', syncMarkerFromTypedInputs);
    lngInput.addEventListener('change', syncMarkerFromTypedInputs);

    if (latInput.value.trim() && lngInput.value.trim()) {
        syncMarkerFromTypedInputs();
    }

    function extractCoordsFromText(raw) {
        const cleaned = toWesternDigits(raw).replace(/،/g, ',').trim();
        if (!cleaned) return null;

        const patterns = [
            /@(-?\d{1,2}\.\d+)\s*,\s*(-?\d{1,3}\.\d+)/,
            /[?&](?:q|query|ll|destination)=(-?\d{1,2}\.\d+)\s*(?:,|%2C)\s*(-?\d{1,3}\.\d+)/i,
            /(-?\d{1,3}\.\d{3,})\s*[,\s]\s*(-?\d{1,3}\.\d{3,})/
        ];

        for (let i = 0; i < patterns.length; i++) {
            const m = cleaned.match(patterns[i]);
            if (m) {
                return [parseFloat(m[1]), parseFloat(m[2])];
            }
        }
        return null;
    }

    function runSmartExtract() {
        const coords = extractCoordsFromText(smartPasteInput.value);
        if (!coords) {
            if (window.toastr) window.toastr.warning('لم يتم العثور على إحداثيات صالحة في النص الملصق');
            return;
        }
        setBlockCoordinates(coords[0], coords[1], true);
        smartPasteInput.value = '';
        if (window.toastr) window.toastr.success('تم استخراج الإحداثيات وتوجيه الخريطة بنجاح');
    }

    if (extractGpsBtn) extractGpsBtn.addEventListener('click', runSmartExtract);
    if (smartPasteInput) {
        smartPasteInput.addEventListener('paste', function () {
            setTimeout(runSmartExtract, 80);
        });
    }

    if (focusCemeteryBtn) {
        focusCemeteryBtn.addEventListener('click', function () {
            if (map) map.flyTo(CEMETERY_CENTER, 16, { duration: 0.6 });
        });
    }

    if (useMyGpsBtn) {
        useMyGpsBtn.addEventListener('click', function () {
            if (!navigator.geolocation) {
                if (window.toastr) window.toastr.warning('المتصفح لا يدعم تحديد الموقع الجغرافي');
                return;
            }
            useMyGpsBtn.disabled = true;
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    useMyGpsBtn.disabled = false;
                    setBlockCoordinates(pos.coords.latitude, pos.coords.longitude, true);
                    if (window.toastr) window.toastr.success('تم التقاط موقعك الحالي بدقة');
                },
                function () {
                    useMyGpsBtn.disabled = false;
                    if (window.toastr) window.toastr.warning('تعذّر الوصول لموقعك الحالي — تأكد من السماح بصلاحية الموقع للمتصفح');
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        });
    }

    if (clearCoordsBtn) {
        clearCoordsBtn.addEventListener('click', function () {
            latInput.value = '';
            lngInput.value = '';
            if (map && blockMarker) {
                map.removeLayer(blockMarker);
                blockMarker = null;
            }
            clearCoordsBtn.classList.add('d-none');
            openGoogleMapsBtn.classList.add('disabled');
            openGoogleMapsBtn.href = '#';
            gpsGeoStatusText.textContent = 'اضغط في أي نقطة على الخريطة الفضائية لتحديد مركز البلوك أو المرفق بدقة.';
            gpsGeoStatusText.style.color = '#64748b';
            syncLivePreview();
        });
    }

    // ================= 3. Photo Dropzone =================

    function showSelectedPhoto(file) {
        if (!file) return;
        if (!file.type || file.type.indexOf('image/') !== 0) {
            if (window.toastr) window.toastr.warning('يرجى اختيار ملف صورة صالح (JPG, PNG, GIF)');
            return;
        }
        if (file.size > 6000 * 1024) {
            if (window.toastr) window.toastr.warning('حجم الصورة كبير جداً (الحد الأقصى 5.8 ميجابايت)');
            photoInput.value = '';
            return;
        }
        const reader = new FileReader();
        reader.onload = function (ev) {
            showImage.src = ev.target.result;
            showImage.classList.remove('d-none');
            emptyIcon.classList.add('d-none');
            photoFileName.textContent = file.name;
            clearPhotoBtn.classList.remove('d-none');
            syncLivePreview();
        };
        reader.readAsDataURL(file);
    }

    photoDropzone.addEventListener('click', function (e) {
        if (e.target.closest('#mqClearBlockPhotoBtn')) return;
        photoInput.click();
    });

    photoInput.addEventListener('change', function () {
        const f = (photoInput.files && photoInput.files[0]) ? photoInput.files[0] : null;
        if (f) showSelectedPhoto(f);
    });

    photoDropzone.addEventListener('dragover', function (e) {
        e.preventDefault();
        photoDropzone.classList.add('is-dragover');
    });

    photoDropzone.addEventListener('dragleave', function () {
        photoDropzone.classList.remove('is-dragover');
    });

    photoDropzone.addEventListener('drop', function (e) {
        e.preventDefault();
        photoDropzone.classList.remove('is-dragover');
        const files = e.dataTransfer ? e.dataTransfer.files : null;
        if (files && files.length > 0) {
            try {
                const dt = new DataTransfer();
                dt.items.add(files[0]);
                photoInput.files = dt.files;
            } catch (err) {}
            showSelectedPhoto(files[0]);
        }
    });

    if (clearPhotoBtn) {
        clearPhotoBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            photoInput.value = '';
            showImage.src = '';
            showImage.classList.add('d-none');
            emptyIcon.classList.remove('d-none');
            photoFileName.textContent = 'اضغط لاختيار صورة البلوك أو اسحبها هنا';
            clearPhotoBtn.classList.add('d-none');
            syncLivePreview();
        });
    }

    // Prevent Double Submission
    formEl.addEventListener('submit', function () {
        if (submitBlockBtn) {
            submitBlockBtn.disabled = true;
            submitBlockBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1 align-middle"></span> جاري الحفظ...';
        }
    });

    syncLivePreview();
});
</script>
@endsection
