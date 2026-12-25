@extends('admin.master_admin')
@section('admin')
@php
    $existingPlaces = [];
    $cemeteryBlocks = [];
    $treeSuggestions = [];

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('tombs')) {
            $existingPlaces = \App\Models\Tomb::query()
                ->whereNotNull('TombPlace')
                ->whereRaw("TRIM(TombPlace) != ''")
                ->select('TombPlace')
                ->distinct()
                ->orderBy('TombPlace')
                ->limit(50)
                ->pluck('TombPlace')
                ->values()
                ->all();
        }
    } catch (\Throwable $e) {
        $existingPlaces = [];
    }

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('blocks')) {
            $rawBlocks = \App\Models\Block::query()
                ->select('id', 'Name', 'BlockNumber', 'BlockType', 'Latitude', 'Longitude')
                ->orderByRaw("TRIM(COALESCE(BlockNumber, '')) = '' ASC")
                ->orderByRaw("CAST(BlockNumber AS UNSIGNED) ASC")
                ->get();

            foreach ($rawBlocks as $b) {
                $lat = trim((string) ($b->Latitude ?? ''));
                $lng = trim((string) ($b->Longitude ?? ''));
                $hasCoords = is_numeric($lat) && is_numeric($lng) && abs((float) $lat) > 0.01 && abs((float) $lng) > 0.01;
                $fLat = $hasCoords ? (float) $lat : null;
                $fLng = $hasCoords ? (float) $lng : null;
                if ($hasCoords && $fLat >= 46.0 && $fLat <= 49.5 && $fLng >= 28.0 && $fLng <= 31.0) {
                    [$fLat, $fLng] = [$fLng, $fLat];
                }

                $cemeteryBlocks[] = [
                    'id' => (int) $b->id,
                    'name' => trim((string) ($b->Name ?? '')),
                    'number' => trim((string) ($b->BlockNumber ?? '')),
                    'type' => trim((string) ($b->BlockType ?? '1')),
                    'lat' => $fLat,
                    'lng' => $fLng,
                ];
            }
        }
    } catch (\Throwable $e) {
        $cemeteryBlocks = [];
    }

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('family_tree_members')) {
            $rawMembers = \App\Models\FamilyTreeMember::query()
                ->select('id', 'full_name', 'birth_date', 'death_date', 'is_deceased', 'linked_tomb_id')
                ->orderByDesc('is_deceased')
                ->orderBy('full_name')
                ->get();

            foreach ($rawMembers as $m) {
                $treeSuggestions[] = [
                    'id' => (int) $m->id,
                    'name' => trim((string) ($m->full_name ?? '')),
                    'birth_date' => trim((string) ($m->birth_date ?? '')),
                    'death_date' => trim((string) ($m->death_date ?? '')),
                    'is_deceased' => (bool) $m->is_deceased,
                    'has_tomb' => !empty($m->linked_tomb_id),
                ];
            }
        }
    } catch (\Throwable $e) {
        $treeSuggestions = [];
    }
@endphp

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<style>
    .mq-addtomb-hero {
        background: linear-gradient(135deg, #0f292e 0%, #19474c 65%, #235d61 100%);
        border-radius: 18px;
        padding: 18px 22px;
        color: #ffffff;
        border-bottom: 3px solid #d4af37;
        box-shadow: 0 10px 26px rgba(15, 41, 46, 0.12);
        margin-bottom: 20px;
    }

    .mq-addtomb-hero h4 {
        color: #ffffff !important;
        margin: 0;
        font-weight: 800;
        font-size: 19px;
    }

    .mq-at-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2ecee;
        box-shadow: 0 6px 22px rgba(15, 41, 46, 0.05);
        overflow: hidden;
        margin-bottom: 18px;
    }

    .mq-at-card-header {
        padding: 14px 20px;
        background: #f8fbfb;
        border-bottom: 1px solid #e6eff0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }

    .mq-at-card-header h6 {
        margin: 0;
        font-weight: 800;
        font-size: 14.5px;
        color: #0f292e !important;
    }

    .mq-at-header-icon {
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

    .mq-at-card-body {
        padding: 20px 22px;
    }

    .mq-at-label {
        font-weight: 800;
        font-size: 13px;
        color: #1e293b;
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
    }

    .mq-at-req {
        color: #dc2626;
        font-weight: 800;
    }

    .mq-at-input-wrap {
        position: relative;
    }

    .mq-at-input-wrap .mq-at-icon {
        position: absolute;
        top: 50%;
        right: 12px;
        transform: translateY(-50%);
        color: #64748b;
        font-size: 18px;
        pointer-events: none;
        z-index: 2;
    }

    .mq-at-input-wrap.is-ltr .mq-at-icon {
        right: auto;
        left: 12px;
    }

    .mq-at-control {
        height: 43px;
        border-radius: 11px;
        border: 1.4px solid #cfdce0;
        font-size: 14px;
        font-weight: 600;
        color: #0f172a;
        padding-right: 38px;
        transition: all 0.16s ease;
    }

    .mq-at-input-wrap.is-ltr .mq-at-control {
        padding-right: 14px;
        padding-left: 38px;
        direction: ltr;
        text-align: left;
    }

    .mq-at-control:focus {
        border-color: #0f292e;
        box-shadow: 0 0 0 3.5px rgba(15, 41, 46, 0.1);
    }

    .mq-at-control.is-invalid {
        border-color: #dc2626;
        background-image: none;
    }

    /* Quick Family Tree Autofill Bar */
    .mq-tree-import-bar {
        background: linear-gradient(135deg, #f5fbfb 0%, #fffdf5 100%);
        border: 1px dashed #9fc2c6;
        border-radius: 13px;
        padding: 12px 14px;
        margin-bottom: 18px;
        position: relative;
    }

    .mq-tree-dropdown {
        position: absolute;
        top: calc(100% - 4px);
        right: 14px;
        left: 14px;
        background: #ffffff;
        border: 1.5px solid #0f292e;
        border-radius: 12px;
        box-shadow: 0 12px 28px rgba(15, 41, 46, 0.18);
        max-height: 240px;
        overflow-y: auto;
        z-index: 40;
    }

    .mq-tree-item {
        padding: 9px 13px;
        border-bottom: 1px solid #eef3f4;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        transition: background 0.12s ease;
    }

    .mq-tree-item:last-child {
        border-bottom: none;
    }

    .mq-tree-item:hover {
        background: #eef6f6;
    }

    /* Quick Chips (Places & Blocks) */
    .mq-chip-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 7px;
    }

    .mq-qchip {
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

    .mq-qchip:hover,
    .mq-qchip.is-active {
        border-color: #0f292e;
        background: #0f292e;
        color: #ffe58f;
    }

    /* Interactive Satellite Map */
    .mq-tomb-map-box {
        height: 340px;
        width: 100%;
        border-radius: 14px;
        border: 1.5px solid #cfdce0;
        overflow: hidden;
        position: relative;
        z-index: 1;
    }

    .mq-block-map-label {
        background: rgba(15, 41, 46, 0.88);
        color: #ffe58f;
        border: 1px solid #d4af37;
        border-radius: 6px;
        padding: 1px 6px;
        font-size: 10.5px;
        font-weight: 800;
        white-space: nowrap;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.3);
    }

    .mq-smart-paste-box {
        background: #f8fbfb;
        border: 1px solid #dce8ea;
        border-radius: 11px;
        padding: 9px 12px;
        margin-bottom: 12px;
    }

    /* Dual Photo Dropzones */
    .mq-dual-dropzone {
        border: 2px dashed #c8d7da;
        border-radius: 14px;
        padding: 16px 12px;
        text-align: center;
        background: linear-gradient(180deg, #fafdfd 0%, #f4f8f9 100%);
        cursor: pointer;
        transition: all 0.18s ease;
        height: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }

    .mq-dual-dropzone:hover,
    .mq-dual-dropzone.is-dragover {
        border-color: #d4af37;
        background: #fffdf6;
        transform: translateY(-1px);
    }

    .mq-drop-preview-frame {
        width: 104px;
        height: 104px;
        border-radius: 14px;
        background: #eef5f6;
        border: 1.5px solid #d4e2e4;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 10px;
        box-shadow: 0 5px 14px rgba(15, 41, 46, 0.08);
    }

    .mq-drop-preview-frame img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    /* Live Grave Card Preview & Checklist */
    .mq-grave-live-card {
        background: linear-gradient(145deg, #0f292e 0%, #19474c 100%);
        border-radius: 15px;
        padding: 16px 18px;
        color: #ffffff;
        border: 1px solid rgba(212, 175, 55, 0.4);
    }

    .mq-readiness-list {
        list-style: none;
        padding: 0;
        margin: 12px 0 0;
        border-top: 1px solid rgba(255, 255, 255, 0.14);
        padding-top: 10px;
    }

    .mq-readiness-list li {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 12px;
        padding: 4px 0;
        color: rgba(255, 255, 255, 0.85);
    }

    .mq-submit-tomb-btn {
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

    .mq-submit-tomb-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 8px 20px rgba(15, 41, 46, 0.24);
        color: #ffffff !important;
    }
</style>

{{-- 1. Hero Header --}}
<div class="mq-addtomb-hero d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3">
        <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
              style="width:48px;height:48px;background:rgba(212,175,55,0.2);color:#ffe58f;border:1.5px solid rgba(212,175,55,0.5);font-size:24px;">
            <i class="bx bx-map-pin"></i>
        </span>
        <div>
            <h4>إضافة مرقد جديد إلى منظومة مراقد</h4>
            <small style="color:rgba(255,255,255,0.86);font-size:12.5px;">
                توثيق بيانات المرحوم وموقع الدفن والقطعة وتحديد الإحداثيات الدقيقة على الخريطة الفضائية مع صور الشاهد والمرحوم
            </small>
        </div>
    </div>

    <div>
        <a href="{{ route('all.tomb') }}"
           class="btn btn-sm fw-bold px-3 py-2"
           style="background:rgba(255,255,255,0.14);color:#ffffff;border:1px solid rgba(255,255,255,0.3);border-radius:10px;">
            <i class="bx bx-arrow-back"></i> العودة لقائمة المقابر
        </a>
    </div>
</div>

{{-- Validation Summary Alert --}}
@if ($errors->any())
    <div class="alert alert-danger border-0 shadow-sm mb-3" style="border-radius:13px;border-right:4px solid #dc2626 !important;">
        <div class="d-flex align-items-center gap-2 fw-bold mb-1">
            <i class="bx bx-error-circle fs-5"></i>
            <span>يرجى استكمال أو مراجعة الحقول التالية قبل حفظ المرقد:</span>
        </div>
        <ul class="mb-0 ps-3 small fw-bold">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ route('add.tomb.store') }}" method="POST" enctype="multipart/form-data" id="mqAddTombForm">
    @csrf

    <div class="row g-3">
        {{-- Right / Main Form Column --}}
        <div class="col-lg-8">

            {{-- Section 1: Deceased Identity, Dates & Smart Age Calculator --}}
            <div class="mq-at-card">
                <div class="mq-at-card-header">
                    <div class="d-flex align-items-center gap-2">
                        <span class="mq-at-header-icon"><i class="bx bx-user-check"></i></span>
                        <div>
                            <h6>بيانات المرحوم والتواريخ</h6>
                            <small class="text-muted" style="font-size:11.5px;">الاسم الكامل وتاريخ الميلاد والوفاة وحساب العمر التلقائي</small>
                        </div>
                    </div>
                    <span class="badge rounded-pill px-3 py-1 d-none" id="mqAutoAgeBadge"
                          style="background:#ecfdf5;color:#059669;border:1px solid #a7f3d0;font-size:11.5px;">
                        <i class="bx bx-calculator"></i> تم حساب العمر تلقائياً
                    </span>
                </div>

                <div class="mq-at-card-body">
                    {{-- Optional Smart Autofill from Family Tree --}}
                    @if (!empty($treeSuggestions))
                        <div class="mq-tree-import-bar">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <span class="small fw-bold" style="color:#0f292e;">
                                    <i class="bx bx-git-branch text-warning-emphasis fs-6 align-middle"></i>
                                    جلب سريع اختياري من شجرة العائلة (لمطابقة الاسم والتواريخ تلقائياً)
                                </span>
                                <small class="text-muted" style="font-size:11px;">أو اكتب الاسم يدوياً في الحقل أدناه</small>
                            </div>
                            <div class="position-relative">
                                <input type="text"
                                       id="mqTreeLookupInput"
                                       class="form-control form-control-sm"
                                       style="border-radius:9px;height:36px;"
                                       placeholder="ابحث هنا عن اسم فرد في شجرة العائلة لتعبئة بياناته تلقائياً..."
                                       autocomplete="off" />
                            </div>
                            <div class="mq-tree-dropdown d-none" id="mqTreeDropdown"></div>
                        </div>
                    @endif

                    <div class="row g-3">
                        {{-- Deceased Full Name --}}
                        <div class="col-12">
                            <label class="mq-at-label" for="mqTombNameInput">
                                <span>اسم المرحوم الكامل <span class="mq-at-req">*</span></span>
                            </label>
                            <div class="mq-at-input-wrap">
                                <i class="bx bx-user mq-at-icon"></i>
                                <input name="Name"
                                       id="mqTombNameInput"
                                       type="text"
                                       required
                                       class="form-control mq-at-control @error('Name') is-invalid @enderror"
                                       value="{{ old('Name') }}"
                                       placeholder="أدخل الاسم الكامل للمرحوم..." />
                            </div>
                            @error('Name')
                                <div class="text-danger small fw-bold mt-1"><i class="bx bx-info-circle"></i> {{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Birth Date (birthDateFull) --}}
                        <div class="col-md-4">
                            <label class="mq-at-label" for="mqBirthDateInput">
                                <span>تاريخ الميلاد</span>
                                <small class="text-muted fw-normal" style="font-size:11px;">اختياري</small>
                            </label>
                            <div class="mq-at-input-wrap">
                                <i class="bx bx-calendar mq-at-icon"></i>
                                <input name="birthDateFull"
                                       id="mqBirthDateInput"
                                       type="date"
                                       class="form-control mq-at-control @error('birthDateFull') is-invalid @enderror"
                                       value="{{ old('birthDateFull') }}" />
                            </div>
                            @error('birthDateFull')
                                <div class="text-danger small fw-bold mt-1"><i class="bx bx-info-circle"></i> {{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Death Date (DeathDate) --}}
                        <div class="col-md-4">
                            <label class="mq-at-label" for="mqDeathDateInput">
                                <span>تاريخ الوفاة <span class="mq-at-req">*</span></span>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-bold" id="mqSetTodayDeathBtn" style="font-size:11px;color:#0f292e;">
                                    تاريخ اليوم
                                </button>
                            </label>
                            <div class="mq-at-input-wrap">
                                <i class="bx bx-calendar-event mq-at-icon"></i>
                                <input name="DeathDate"
                                       id="mqDeathDateInput"
                                       type="date"
                                       required
                                       class="form-control mq-at-control @error('DeathDate') is-invalid @enderror"
                                       value="{{ old('DeathDate') }}" />
                            </div>
                            @error('DeathDate')
                                <div class="text-danger small fw-bold mt-1"><i class="bx bx-info-circle"></i> {{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Age (BirtDate) --}}
                        <div class="col-md-4">
                            <label class="mq-at-label" for="mqAgeInput">
                                <span>العمر (بالسنوات) <span class="mq-at-req">*</span></span>
                                <small class="text-muted fw-normal" style="font-size:11px;" id="mqAgeHintLabel">يُحسب تلقائياً أو يدوياً</small>
                            </label>
                            <div class="mq-at-input-wrap">
                                <i class="bx bx-time-five mq-at-icon"></i>
                                <input name="BirtDate"
                                       id="mqAgeInput"
                                       type="number"
                                       min="0"
                                       max="160"
                                       required
                                       class="form-control mq-at-control @error('BirtDate') is-invalid @enderror"
                                       value="{{ old('BirtDate') }}"
                                       placeholder="مثال: 72" />
                            </div>
                            @error('BirtDate')
                                <div class="text-danger small fw-bold mt-1"><i class="bx bx-info-circle"></i> {{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="alert alert-warning py-2 px-3 mt-3 mb-0 small fw-bold d-none" id="mqDateOrderWarning" style="border-radius:10px;">
                        <i class="bx bx-error"></i> تنبيه: تاريخ الوفاة المدخل أقدم من تاريخ الميلاد، يرجى مراجعة التاريخين.
                    </div>
                </div>
            </div>

            {{-- Section 2: Cemetery Location, Block, Line & Tomb Number --}}
            <div class="mq-at-card">
                <div class="mq-at-card-header">
                    <div class="d-flex align-items-center gap-2">
                        <span class="mq-at-header-icon"><i class="bx bx-grid-alt"></i></span>
                        <div>
                            <h6>عنوان الدفن والقطعة ورقم المرقد</h6>
                            <small class="text-muted" style="font-size:11.5px;">اختيار المقبرة ورقم القطعة (البلوك) واللاين ورقم المرقد</small>
                        </div>
                    </div>
                </div>

                <div class="mq-at-card-body">
                    <div class="row g-3">
                        {{-- TombPlace --}}
                        <div class="col-12">
                            <label class="mq-at-label" for="mqTombPlaceInput">
                                <span>مكان الدفن (اسم المقبرة)</span>
                            </label>
                            <div class="mq-at-input-wrap">
                                <i class="bx bx-buildings mq-at-icon"></i>
                                <input name="TombPlace"
                                       id="mqTombPlaceInput"
                                       type="text"
                                       list="mqTombPlacesDatalist"
                                       class="form-control mq-at-control @error('TombPlace') is-invalid @enderror"
                                       value="{{ old('TombPlace') }}"
                                       placeholder="مثال: مقبرة الصليبيخات الجعفرية" />
                            </div>
                            @error('TombPlace')
                                <div class="text-danger small fw-bold mt-1"><i class="bx bx-info-circle"></i> {{ $message }}</div>
                            @enderror

                            <datalist id="mqTombPlacesDatalist">
                                @foreach ($existingPlaces as $pl)
                                    <option value="{{ $pl }}"></option>
                                @endforeach
                            </datalist>

                            @php
                                $quickPlaces = !empty($existingPlaces)
                                    ? array_slice($existingPlaces, 0, 5)
                                    : ['مقبرة الصليبيخات الجعفرية', 'النجف الأشرف', 'كربلاء المقدسة'];
                            @endphp
                            <div class="mq-chip-bar">
                                @foreach ($quickPlaces as $qp)
                                    <button type="button" class="mq-qchip" data-quick-place="{{ $qp }}">
                                        <i class="bx bx-map-pin"></i> {{ $qp }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        {{-- BlockNumber --}}
                        <div class="col-md-4">
                            <label class="mq-at-label" for="mqBlockNumberInput">
                                <span>القطعة (رقم البلوك)</span>
                            </label>
                            <div class="mq-at-input-wrap">
                                <i class="bx bx-map-alt mq-at-icon"></i>
                                <input name="BlockNumber"
                                       id="mqBlockNumberInput"
                                       type="number"
                                       class="form-control mq-at-control @error('BlockNumber') is-invalid @enderror"
                                       value="{{ old('BlockNumber') }}"
                                       placeholder="مثال: 13" />
                            </div>
                            @error('BlockNumber')
                                <div class="text-danger small fw-bold mt-1"><i class="bx bx-info-circle"></i> {{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Vertical (Line) --}}
                        <div class="col-md-4">
                            <label class="mq-at-label" for="mqVerticalInput">
                                <span>لاين (الخط العمودي)</span>
                            </label>
                            <div class="mq-at-input-wrap">
                                <i class="bx bx-transfer-alt mq-at-icon"></i>
                                <input name="Vertical"
                                       id="mqVerticalInput"
                                       type="number"
                                       class="form-control mq-at-control @error('Vertical') is-invalid @enderror"
                                       value="{{ old('Vertical') }}"
                                       placeholder="رقم اللاين" />
                            </div>
                            @error('Vertical')
                                <div class="text-danger small fw-bold mt-1"><i class="bx bx-info-circle"></i> {{ $message }}</div>
                            @enderror
                        </div>

                        {{-- TombNumber --}}
                        <div class="col-md-4">
                            <label class="mq-at-label" for="mqTombNumberInput">
                                <span>رقم المرقد (القبر)</span>
                            </label>
                            <div class="mq-at-input-wrap">
                                <i class="bx bx-hash mq-at-icon"></i>
                                <input name="TombNumber"
                                       id="mqTombNumberInput"
                                       type="number"
                                       class="form-control mq-at-control @error('TombNumber') is-invalid @enderror"
                                       value="{{ old('TombNumber') }}"
                                       placeholder="رقم المرقد" />
                            </div>
                            @error('TombNumber')
                                <div class="text-danger small fw-bold mt-1"><i class="bx bx-info-circle"></i> {{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Quick Block Jump Chips --}}
                        @php
                            $numberedBlocks = array_values(array_filter($cemeteryBlocks, fn ($b) => $b['number'] !== '' && $b['type'] === '1'));
                        @endphp
                        @if (!empty($numberedBlocks))
                            <div class="col-12">
                                <small class="text-muted fw-bold d-block mb-1" style="font-size:11.5px;">
                                    اختيار سريع للقطعة (يوجه الخريطة الفضائية تلقائياً إلى موقع البلوك):
                                </small>
                                <div class="mq-chip-bar" id="mqQuickBlocksBar">
                                    @foreach ($numberedBlocks as $nb)
                                        <button type="button"
                                                class="mq-qchip"
                                                data-quick-block="{{ $nb['number'] }}"
                                                data-blat="{{ $nb['lat'] ?? '' }}"
                                                data-blng="{{ $nb['lng'] ?? '' }}">
                                            قطعة {{ $nb['number'] }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Section 3: Interactive Satellite Map & GPS Coordinates --}}
            <div class="mq-at-card">
                <div class="mq-at-card-header">
                    <div class="d-flex align-items-center gap-2">
                        <span class="mq-at-header-icon"><i class="bx bx-current-location"></i></span>
                        <div>
                            <h6>الموقع الجغرافي والإحداثيات الدقيقة (GPS)</h6>
                            <small class="text-muted" style="font-size:11.5px;">اضغط على الخريطة الفضائية لوضع دبوس المرقد أو الصق رابط خرائط Google</small>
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

                <div class="mq-at-card-body">
                    {{-- Smart Google Maps Link / Combined Lat,Lng Paste Helper --}}
                    <div class="mq-smart-paste-box">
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
                    <div id="mqAddTombMap" class="mq-tomb-map-box mb-3"></div>

                    {{-- Latitude & Longitude Inputs --}}
                    <div class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label class="mq-at-label" for="mqLatInput">
                                <span>خط العرض (Latitude)</span>
                            </label>
                            <div class="mq-at-input-wrap is-ltr">
                                <i class="bx bx-map-pin mq-at-icon"></i>
                                <input name="Latitude"
                                       id="mqLatInput"
                                       type="text"
                                       class="form-control mq-at-control @error('Latitude') is-invalid @enderror"
                                       value="{{ old('Latitude') }}"
                                       placeholder="29.3035000" />
                            </div>
                            @error('Latitude')
                                <div class="text-danger small fw-bold mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-5">
                            <label class="mq-at-label" for="mqLngInput">
                                <span>خط الطول (Longitude)</span>
                            </label>
                            <div class="mq-at-input-wrap is-ltr">
                                <i class="bx bx-navigation mq-at-icon"></i>
                                <input name="Longitude"
                                       id="mqLngInput"
                                       type="text"
                                       class="form-control mq-at-control @error('Longitude') is-invalid @enderror"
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
                        اضغط في أي نقطة على الخريطة الفضائية لتسجيل إحداثيات المرقد بدقة.
                    </div>
                </div>
            </div>
        </div>

        {{-- Left / Dual Photo Studio & Live Grave Summary Column --}}
        <div class="col-lg-4">
            {{-- Dual Photo Upload Card --}}
            <div class="mq-at-card">
                <div class="mq-at-card-header">
                    <div class="d-flex align-items-center gap-2">
                        <span class="mq-at-header-icon"><i class="bx bx-images"></i></span>
                        <div>
                            <h6>صور الشاهد والمرحوم</h6>
                            <small class="text-muted" style="font-size:11.5px;">سحب وإفلات أو ضغط لاختيار الصور</small>
                        </div>
                    </div>
                </div>

                <div class="mq-at-card-body">
                    {{-- 1. Headstone Photo (DeathPhoto) --}}
                    <input name="DeathPhoto"
                           type="file"
                           id="DeathPhoto"
                           class="d-none"
                           accept="image/jpeg,image/png,image/jpg,image/gif" />

                    <div class="mb-3">
                        <label class="mq-at-label">
                            <span>1. صورة الشاهد (القبر)</span>
                            <small class="text-muted fw-normal" style="font-size:11px;">JPG / PNG</small>
                        </label>
                        <div class="mq-dual-dropzone" id="mqHeadstoneDropzone">
                            <div class="mq-drop-preview-frame">
                                <span id="mqHeadstoneEmptyIcon" class="text-secondary" style="font-size:32px;">
                                    <i class="bx bx-image-add"></i>
                                </span>
                                <img id="showImageDeathPhoto" src="" alt="Headstone Preview" class="d-none" />
                            </div>
                            <div class="fw-bold text-dark small mb-1" id="mqHeadstoneFileName">
                                اضغط أو اسحب صورة الشاهد هنا
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-danger fw-bold mt-1 px-3 d-none" id="mqClearHeadstoneBtn" style="border-radius:8px;font-size:11.5px;">
                                <i class="bx bx-trash"></i> إزالة صورة الشاهد
                            </button>
                        </div>
                        @error('DeathPhoto')
                            <div class="text-danger small fw-bold mt-1"><i class="bx bx-info-circle"></i> {{ $message }}</div>
                        @enderror
                    </div>

                    {{-- 2. Personal Portrait Photo (Photo2) --}}
                    <input name="Photo2"
                           type="file"
                           id="image"
                           class="d-none"
                           accept="image/jpeg,image/png,image/jpg,image/gif" />

                    <div>
                        <label class="mq-at-label">
                            <span>2. الصورة الشخصية للمرحوم</span>
                            <small class="text-muted fw-normal" style="font-size:11px;">اختيارية</small>
                        </label>
                        <div class="mq-dual-dropzone" id="mqPortraitDropzone">
                            <div class="mq-drop-preview-frame" style="border-radius:50%;">
                                <span id="mqPortraitEmptyIcon" class="text-secondary" style="font-size:32px;">
                                    <i class="bx bx-user-circle"></i>
                                </span>
                                <img id="showImage" src="" alt="Portrait Preview" class="d-none" />
                            </div>
                            <div class="fw-bold text-dark small mb-1" id="mqPortraitFileName">
                                اضغط أو اسحب الصورة الشخصية هنا
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-danger fw-bold mt-1 px-3 d-none" id="mqClearPortraitBtn" style="border-radius:8px;font-size:11.5px;">
                                <i class="bx bx-trash"></i> إزالة الصورة الشخصية
                            </button>
                        </div>
                        @error('Photo2')
                            <div class="text-danger small fw-bold mt-1"><i class="bx bx-info-circle"></i> {{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- Live Grave Summary & Readiness Checklist --}}
            <div class="mq-at-card">
                <div class="mq-at-card-body">
                    <div class="mq-grave-live-card">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="small fw-bold" style="color:#ffe58f;">
                                <i class="bx bx-bookmark-heart align-middle"></i> بطاقة معاينة المرقد
                            </span>
                            <span class="badge rounded-pill px-2 py-1" id="mqPreviewBlockBadge"
                                  style="background:rgba(212,175,55,0.22);color:#ffe58f;border:1px solid rgba(212,175,55,0.45);font-size:11px;">
                                القطعة: —
                            </span>
                        </div>

                        <div class="fw-bold mb-1" style="font-size:15.5px;line-height:1.5;" id="mqPreviewTombName">
                            اسم المرحوم سيظهر هنا...
                        </div>

                        <div class="small mb-1" style="color:rgba(255,255,255,0.85);" id="mqPreviewDatesLine">
                            الوفاة: — • العمر: —
                        </div>

                        <div class="small text-truncate" style="color:rgba(255,255,255,0.78);" id="mqPreviewPlaceLine">
                            المقبرة: —
                        </div>

                        <ul class="mq-readiness-list">
                            <li>
                                <span>الاسم والوفاة والعمر (إلزامي)</span>
                                <span id="mqCheckRequired" class="badge bg-warning text-dark">قيد الإدخال</span>
                            </li>
                            <li>
                                <span>مكان الدفن والقطعة</span>
                                <span id="mqCheckBlock" class="badge bg-secondary">اختياري</span>
                            </li>
                            <li>
                                <span>إحداثيات الخريطة GPS</span>
                                <span id="mqCheckGps" class="badge bg-secondary">غير محددة</span>
                            </li>
                            <li>
                                <span>صور الشاهد / المرحوم</span>
                                <span id="mqCheckPhotos" class="badge bg-secondary">0 / 2</span>
                            </li>
                        </ul>
                    </div>

                    <div class="d-grid gap-2 mt-3">
                        <button type="submit" class="btn mq-submit-tomb-btn" id="mqSubmitTombBtn">
                            <i class="bx bx-check-shield fs-5 align-middle me-1"></i>
                            حفظ وإضافة المرقد
                        </button>
                        <a href="{{ route('all.tomb') }}" class="btn btn-light border fw-bold text-secondary py-2" style="border-radius:11px;font-size:13.5px;">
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
    const CEMETERY_BLOCKS = @json($cemeteryBlocks);
    const TREE_MEMBERS = @json($treeSuggestions);

    const formEl = document.getElementById('mqAddTombForm');
    const nameInput = document.getElementById('mqTombNameInput');
    const birthInput = document.getElementById('mqBirthDateInput');
    const deathInput = document.getElementById('mqDeathDateInput');
    const ageInput = document.getElementById('mqAgeInput');
    const setTodayDeathBtn = document.getElementById('mqSetTodayDeathBtn');
    const autoAgeBadge = document.getElementById('mqAutoAgeBadge');
    const dateOrderWarning = document.getElementById('mqDateOrderWarning');

    const placeInput = document.getElementById('mqTombPlaceInput');
    const blockInput = document.getElementById('mqBlockNumberInput');
    const verticalInput = document.getElementById('mqVerticalInput');
    const tombNumInput = document.getElementById('mqTombNumberInput');

    const latInput = document.getElementById('mqLatInput');
    const lngInput = document.getElementById('mqLngInput');
    const smartPasteInput = document.getElementById('mqSmartGpsPasteInput');
    const extractGpsBtn = document.getElementById('mqExtractGpsBtn');
    const focusCemeteryBtn = document.getElementById('mqFocusCemeteryBtn');
    const useMyGpsBtn = document.getElementById('mqUseMyGpsBtn');
    const clearCoordsBtn = document.getElementById('mqClearCoordsBtn');
    const openGoogleMapsBtn = document.getElementById('mqOpenGoogleMapsBtn');
    const gpsGeoStatusText = document.getElementById('mqGpsGeoStatusText');

    const headstoneInput = document.getElementById('DeathPhoto');
    const headstoneDropzone = document.getElementById('mqHeadstoneDropzone');
    const headstonePreviewImg = document.getElementById('showImageDeathPhoto');
    const headstoneEmptyIcon = document.getElementById('mqHeadstoneEmptyIcon');
    const headstoneFileName = document.getElementById('mqHeadstoneFileName');
    const clearHeadstoneBtn = document.getElementById('mqClearHeadstoneBtn');

    const portraitInput = document.getElementById('image');
    const portraitDropzone = document.getElementById('mqPortraitDropzone');
    const portraitPreviewImg = document.getElementById('showImage');
    const portraitEmptyIcon = document.getElementById('mqPortraitEmptyIcon');
    const portraitFileName = document.getElementById('mqPortraitFileName');
    const clearPortraitBtn = document.getElementById('mqClearPortraitBtn');

    const previewTombName = document.getElementById('mqPreviewTombName');
    const previewBlockBadge = document.getElementById('mqPreviewBlockBadge');
    const previewDatesLine = document.getElementById('mqPreviewDatesLine');
    const previewPlaceLine = document.getElementById('mqPreviewPlaceLine');
    const checkRequired = document.getElementById('mqCheckRequired');
    const checkBlock = document.getElementById('mqCheckBlock');
    const checkGps = document.getElementById('mqCheckGps');
    const checkPhotos = document.getElementById('mqCheckPhotos');
    const submitTombBtn = document.getElementById('mqSubmitTombBtn');

    function toWesternDigits(str) {
        return String(str || '').replace(/[٠-٩۰-۹]/g, function (d) {
            const code = d.charCodeAt(0);
            if (code >= 0x0660 && code <= 0x0669) return String(code - 0x0660);
            if (code >= 0x06F0 && code <= 0x06F9) return String(code - 0x06F0);
            return d;
        });
    }

    function normalizeArabic(str) {
        return toWesternDigits(str)
            .replace(/[أإآ]/g, 'ا')
            .replace(/ة/g, 'ه')
            .replace(/ى/g, 'ي')
            .replace(/ـ/g, '')
            .replace(/[\u064B-\u065F\u0670]/g, '')
            .toLowerCase()
            .trim();
    }

    function parseFlexibleToIsoDate(raw) {
        const s = toWesternDigits(raw).trim();
        if (!s) return '';
        let m = s.match(/^(\d{4})-(\d{1,2})-(\d{1,2})/);
        if (m) {
            return m[1] + '-' + m[2].padStart(2, '0') + '-' + m[3].padStart(2, '0');
        }
        m = s.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/);
        if (m) {
            const d = parseInt(m[1], 10);
            const mo = parseInt(m[2], 10);
            if (mo >= 1 && mo <= 12 && d >= 1 && d <= 31) {
                return m[3] + '-' + String(mo).padStart(2, '0') + '-' + String(d).padStart(2, '0');
            }
        }
        if (/^\d{4}$/.test(s)) {
            return s + '-01-01';
        }
        return '';
    }

    // ================= 1. Live Preview & Readiness Sync =================

    function syncLiveCard() {
        const nm = (nameInput.value || '').trim();
        const dt = (deathInput.value || '').trim();
        const ag = (ageInput.value || '').trim();
        const pl = (placeInput.value || '').trim();
        const bl = (blockInput.value || '').trim();
        const ln = (verticalInput.value || '').trim();
        const tn = (tombNumInput.value || '').trim();
        const lat = parseFloat(latInput.value);
        const lng = parseFloat(lngInput.value);
        const hasGps = !isNaN(lat) && !isNaN(lng) && (Math.abs(lat) > 0.001 || Math.abs(lng) > 0.001);

        previewTombName.textContent = nm || 'اسم المرحوم سيظهر هنا...';

        const locParts = [];
        if (bl) locParts.push('قطعة ' + bl);
        if (ln) locParts.push('لاين ' + ln);
        if (tn) locParts.push('مرقد ' + tn);
        previewBlockBadge.textContent = locParts.length ? locParts.join(' • ') : 'القطعة: —';

        previewDatesLine.textContent = 'الوفاة: ' + (dt || '—') + ' • العمر: ' + (ag ? (ag + ' عاماً') : '—');
        previewPlaceLine.textContent = 'المقبرة: ' + (pl || '—');

        if (nm && dt && ag !== '') {
            checkRequired.textContent = 'مكتمل ✓';
            checkRequired.className = 'badge bg-success';
        } else {
            checkRequired.textContent = 'قيد الإدخال';
            checkRequired.className = 'badge bg-warning text-dark';
        }

        if (pl || bl) {
            checkBlock.textContent = 'محدد ✓';
            checkBlock.className = 'badge bg-success';
        } else {
            checkBlock.textContent = 'اختياري';
            checkBlock.className = 'badge bg-secondary';
        }

        if (hasGps) {
            checkGps.textContent = 'محددة ✓';
            checkGps.className = 'badge bg-success';
        } else {
            checkGps.textContent = 'غير محددة';
            checkGps.className = 'badge bg-secondary';
        }

        let pCount = 0;
        if (headstoneInput.files && headstoneInput.files.length > 0) pCount++;
        if (portraitInput.files && portraitInput.files.length > 0) pCount++;
        checkPhotos.textContent = pCount + ' / 2';
        checkPhotos.className = pCount > 0 ? 'badge bg-success' : 'badge bg-secondary';

        document.querySelectorAll('[data-quick-block]').forEach(function (chip) {
            chip.classList.toggle('is-active', chip.getAttribute('data-quick-block') === bl);
        });
        document.querySelectorAll('[data-quick-place]').forEach(function (chip) {
            chip.classList.toggle('is-active', chip.getAttribute('data-quick-place') === pl);
        });
    }

    // ================= 2. Smart Age Calculator =================

    function recalculateAgeFromDates() {
        const bVal = birthInput.value;
        const dVal = deathInput.value;
        dateOrderWarning.classList.add('d-none');

        if (bVal && dVal) {
            const bDate = new Date(bVal + 'T00:00:00');
            const dDate = new Date(dVal + 'T00:00:00');
            if (!isNaN(bDate.getTime()) && !isNaN(dDate.getTime())) {
                if (dDate < bDate) {
                    dateOrderWarning.classList.remove('d-none');
                    autoAgeBadge.classList.add('d-none');
                    syncLiveCard();
                    return;
                }
                let years = dDate.getFullYear() - bDate.getFullYear();
                const mDiff = dDate.getMonth() - bDate.getMonth();
                if (mDiff < 0 || (mDiff === 0 && dDate.getDate() < bDate.getDate())) {
                    years--;
                }
                if (years >= 0 && years <= 160) {
                    ageInput.value = String(years);
                    autoAgeBadge.classList.remove('d-none');
                }
            }
        }
        syncLiveCard();
    }

    birthInput.addEventListener('change', recalculateAgeFromDates);
    deathInput.addEventListener('change', recalculateAgeFromDates);
    ageInput.addEventListener('input', function () {
        autoAgeBadge.classList.add('d-none');
        syncLiveCard();
    });

    if (setTodayDeathBtn) {
        setTodayDeathBtn.addEventListener('click', function () {
            const now = new Date();
            const iso = now.getFullYear() + '-' +
                String(now.getMonth() + 1).padStart(2, '0') + '-' +
                String(now.getDate()).padStart(2, '0');
            deathInput.value = iso;
            recalculateAgeFromDates();
        });
    }

    // ================= 3. Optional Quick Autofill from Family Tree =================

    const treeLookupInput = document.getElementById('mqTreeLookupInput');
    const treeDropdown = document.getElementById('mqTreeDropdown');

    if (treeLookupInput && treeDropdown && Array.isArray(TREE_MEMBERS) && TREE_MEMBERS.length > 0) {
        treeLookupInput.addEventListener('input', function () {
            const q = normalizeArabic(treeLookupInput.value);
            if (q.length < 2) {
                treeDropdown.classList.add('d-none');
                treeDropdown.innerHTML = '';
                return;
            }
            const words = q.split(/\s+/).filter(Boolean);
            const matches = TREE_MEMBERS.filter(function (m) {
                const nm = normalizeArabic(m.name);
                return words.every(function (w) { return nm.indexOf(w) !== -1; });
            }).slice(0, 12);

            if (matches.length === 0) {
                treeDropdown.innerHTML = '<div class="p-2 text-muted small text-center">لا يوجد اسم مطابق في الشجرة — يمكنك كتابة الاسم مباشرة في الحقل أدناه</div>';
                treeDropdown.classList.remove('d-none');
                return;
            }

            let html = '';
            matches.forEach(function (m, idx) {
                const stateBadge = m.is_deceased
                    ? '<span class="badge bg-secondary-subtle text-dark border" style="font-size:10px;">متوفى' + (m.death_date ? ' • ' + m.death_date : '') + '</span>'
                    : '<span class="badge bg-success-subtle text-success border" style="font-size:10px;">في الشجرة</span>';

                html +=
                    '<div class="mq-tree-item" data-tree-idx="' + idx + '">' +
                        '<span class="fw-bold text-dark small">' + m.name.replace(/</g, '&lt;') + '</span>' +
                        stateBadge +
                    '</div>';
            });
            treeDropdown.innerHTML = html;
            treeDropdown.classList.remove('d-none');

            treeDropdown.querySelectorAll('[data-tree-idx]').forEach(function (rowEl) {
                rowEl.addEventListener('click', function () {
                    const chosen = matches[Number(rowEl.getAttribute('data-tree-idx'))];
                    if (!chosen) return;
                    nameInput.value = chosen.name;
                    const isoBirth = parseFlexibleToIsoDate(chosen.birth_date);
                    const isoDeath = parseFlexibleToIsoDate(chosen.death_date);
                    if (isoBirth) birthInput.value = isoBirth;
                    if (isoDeath) deathInput.value = isoDeath;
                    treeLookupInput.value = '';
                    treeDropdown.classList.add('d-none');
                    recalculateAgeFromDates();
                    if (window.toastr) window.toastr.success('تم استيراد بيانات الاسم والتواريخ من شجرة العائلة');
                });
            });
        });

        document.addEventListener('click', function (e) {
            if (!e.target.closest('.mq-tree-import-bar')) {
                treeDropdown.classList.add('d-none');
            }
        });
    }

    // ================= 4. Interactive Satellite Map & Smart GPS Pinpointer =================

    let map = null;
    let tombMarker = null;

    const mapContainer = document.getElementById('mqAddTombMap');
    if (mapContainer && window.L) {
        map = L.map('mqAddTombMap').setView(CEMETERY_CENTER, 16);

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

        // Plot Cemetery Blocks as Helpful Orientation Labels
        if (Array.isArray(CEMETERY_BLOCKS)) {
            CEMETERY_BLOCKS.forEach(function (blk) {
                if (typeof blk.lat === 'number' && typeof blk.lng === 'number') {
                    const labelTxt = blk.number ? ('قطعة ' + blk.number) : (blk.name || 'مرفق');
                    const icon = L.divIcon({
                        className: '',
                        html: '<span class="mq-block-map-label">' + labelTxt.replace(/</g, '&lt;') + '</span>',
                        iconSize: null
                    });
                    const bm = L.marker([blk.lat, blk.lng], { icon: icon, interactive: true }).addTo(map);
                    bm.on('click', function () {
                        if (blk.number) {
                            blockInput.value = blk.number;
                            if (!placeInput.value.trim()) {
                                placeInput.value = 'مقبرة الصليبيخات الجعفرية';
                            }
                            syncLiveCard();
                        }
                        map.flyTo([blk.lat, blk.lng], 18, { duration: 0.6 });
                    });
                }
            });
        }

        map.on('click', function (ev) {
            setTombCoordinates(ev.latlng.lat, ev.latlng.lng, false);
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
            gpsGeoStatusText.textContent = 'تم تحديد الإحداثيات الجغرافية خارج الكويت (مثل النجف أو كربلاء أو الخارج).';
            gpsGeoStatusText.style.color = '#8a6508';
        }
    }

    function setTombCoordinates(rawLat, rawLng, flyMap) {
        let lat = parseFloat(rawLat);
        let lng = parseFloat(rawLng);
        if (isNaN(lat) || isNaN(lng)) return;

        // Auto-correct swapped Kuwait coordinates (e.g. 47.83, 29.30)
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
            if (!tombMarker) {
                tombMarker = L.marker([lat, lng], { draggable: true }).addTo(map);
                tombMarker.bindPopup('موقع المرقد الجديد (يمكنك سحب الدبوس للضبط الدقيق)');
                tombMarker.on('dragend', function () {
                    const pos = tombMarker.getLatLng();
                    setTombCoordinates(pos.lat, pos.lng, false);
                });
            } else {
                tombMarker.setLatLng([lat, lng]);
            }
            if (flyMap) {
                map.flyTo([lat, lng], 18, { duration: 0.65 });
            }
        }

        clearCoordsBtn.classList.remove('d-none');
        openGoogleMapsBtn.classList.remove('disabled');
        openGoogleMapsBtn.href = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(latFixed + ',' + lngFixed);
        evaluateGeoZone(lat, lng);
        syncLiveCard();
    }

    function syncMarkerFromTypedInputs() {
        const sLat = toWesternDigits(latInput.value).trim();
        const sLng = toWesternDigits(lngInput.value).trim();
        const lat = parseFloat(sLat);
        const lng = parseFloat(sLng);
        if (!isNaN(lat) && !isNaN(lng) && (Math.abs(lat) > 0.001 || Math.abs(lng) > 0.001)) {
            setTombCoordinates(lat, lng, true);
        } else {
            openGoogleMapsBtn.classList.add('disabled');
            openGoogleMapsBtn.href = '#';
            clearCoordsBtn.classList.add('d-none');
            syncLiveCard();
        }
    }

    latInput.addEventListener('change', syncMarkerFromTypedInputs);
    lngInput.addEventListener('change', syncMarkerFromTypedInputs);

    // Initialize marker if old('Latitude') / old('Longitude') existed
    if (latInput.value.trim() && lngInput.value.trim()) {
        syncMarkerFromTypedInputs();
    }

    // Smart Google Maps URL / Combined Lat,Lng Extractor
    function extractCoordsFromText(raw) {
        const cleaned = toWesternDigits(raw).replace(/،/g, ',').trim();
        if (!cleaned) return null;

        // Match @lat,lng or q=lat,lng or plain lat, lng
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
        setTombCoordinates(coords[0], coords[1], true);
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
                    setTombCoordinates(pos.coords.latitude, pos.coords.longitude, true);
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
            if (map && tombMarker) {
                map.removeLayer(tombMarker);
                tombMarker = null;
            }
            clearCoordsBtn.classList.add('d-none');
            openGoogleMapsBtn.classList.add('disabled');
            openGoogleMapsBtn.href = '#';
            gpsGeoStatusText.textContent = 'اضغط في أي نقطة على الخريطة الفضائية لتسجيل إحداثيات المرقد بدقة.';
            gpsGeoStatusText.style.color = '#64748b';
            syncLiveCard();
        });
    }

    // ================= 5. Quick Place & Block Chips =================

    document.querySelectorAll('[data-quick-place]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            placeInput.value = btn.getAttribute('data-quick-place') || '';
            syncLiveCard();
        });
    });

    document.querySelectorAll('[data-quick-block]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const bNum = btn.getAttribute('data-quick-block') || '';
            const bLat = parseFloat(btn.getAttribute('data-blat'));
            const bLng = parseFloat(btn.getAttribute('data-blng'));
            blockInput.value = bNum;
            if (!placeInput.value.trim()) {
                placeInput.value = 'مقبرة الصليبيخات الجعفرية';
            }
            if (map && !isNaN(bLat) && !isNaN(bLng)) {
                map.flyTo([bLat, bLng], 18, { duration: 0.6 });
            }
            syncLiveCard();
        });
    });

    blockInput.addEventListener('input', function () {
        const typedBlock = blockInput.value.trim();
        if (map && typedBlock && Array.isArray(CEMETERY_BLOCKS)) {
            const found = CEMETERY_BLOCKS.find(function (b) { return b.number === typedBlock && typeof b.lat === 'number'; });
            if (found) {
                map.flyTo([found.lat, found.lng], 18, { duration: 0.55 });
            }
        }
        syncLiveCard();
    });

    nameInput.addEventListener('input', syncLiveCard);
    placeInput.addEventListener('input', syncLiveCard);
    verticalInput.addEventListener('input', syncLiveCard);
    tombNumInput.addEventListener('input', syncLiveCard);

    // ================= 6. Dual Photo Dropzones (Headstone & Portrait) =================

    function bindPhotoDropzone(cfg) {
        function showFile(file) {
            if (!file) return;
            if (!file.type || file.type.indexOf('image/') !== 0) {
                if (window.toastr) window.toastr.warning('يرجى اختيار ملف صورة صالح (JPG, PNG, GIF)');
                return;
            }
            if (file.size > 6000 * 1024) {
                if (window.toastr) window.toastr.warning('حجم الصورة كبير جداً (الحد الأقصى 5.8 ميجابايت)');
                cfg.input.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = function (ev) {
                cfg.previewImg.src = ev.target.result;
                cfg.previewImg.classList.remove('d-none');
                cfg.emptyIcon.classList.add('d-none');
                cfg.label.textContent = file.name;
                cfg.clearBtn.classList.remove('d-none');
                syncLiveCard();
            };
            reader.readAsDataURL(file);
        }

        cfg.dropzone.addEventListener('click', function (e) {
            if (e.target.closest('button')) return;
            cfg.input.click();
        });

        cfg.input.addEventListener('change', function () {
            const f = (cfg.input.files && cfg.input.files[0]) ? cfg.input.files[0] : null;
            if (f) showFile(f);
        });

        cfg.dropzone.addEventListener('dragover', function (e) {
            e.preventDefault();
            cfg.dropzone.classList.add('is-dragover');
        });

        cfg.dropzone.addEventListener('dragleave', function () {
            cfg.dropzone.classList.remove('is-dragover');
        });

        cfg.dropzone.addEventListener('drop', function (e) {
            e.preventDefault();
            cfg.dropzone.classList.remove('is-dragover');
            const files = e.dataTransfer ? e.dataTransfer.files : null;
            if (files && files.length > 0) {
                try {
                    const dt = new DataTransfer();
                    dt.items.add(files[0]);
                    cfg.input.files = dt.files;
                } catch (err) {}
                showFile(files[0]);
            }
        });

        cfg.clearBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            cfg.input.value = '';
            cfg.previewImg.src = '';
            cfg.previewImg.classList.add('d-none');
            cfg.emptyIcon.classList.remove('d-none');
            cfg.label.textContent = cfg.defaultText;
            cfg.clearBtn.classList.add('d-none');
            syncLiveCard();
        });
    }

    bindPhotoDropzone({
        input: headstoneInput,
        dropzone: headstoneDropzone,
        previewImg: headstonePreviewImg,
        emptyIcon: headstoneEmptyIcon,
        label: headstoneFileName,
        clearBtn: clearHeadstoneBtn,
        defaultText: 'اضغط أو اسحب صورة الشاهد هنا'
    });

    bindPhotoDropzone({
        input: portraitInput,
        dropzone: portraitDropzone,
        previewImg: portraitPreviewImg,
        emptyIcon: portraitEmptyIcon,
        label: portraitFileName,
        clearBtn: clearPortraitBtn,
        defaultText: 'اضغط أو اسحب الصورة الشخصية هنا'
    });

    // Prevent Double Submit
    formEl.addEventListener('submit', function () {
        if (submitTombBtn) {
            submitTombBtn.disabled = true;
            submitTombBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1 align-middle"></span> جاري حفظ المرقد...';
        }
    });

    syncLiveCard();
});
</script>
@endsection
