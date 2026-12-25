@extends('admin.master_admin')
@section('admin')
@php
    $existingTitles = [];
    $treeFigures = [];

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('news')) {
            $existingTitles = \App\Models\News::query()
                ->whereNotNull('title')
                ->pluck('title')
                ->map(fn ($t) => trim((string) $t))
                ->filter()
                ->values()
                ->all();
        }
    } catch (\Throwable $e) {
        $existingTitles = [];
    }

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('family_tree_members')) {
            $members = \App\Models\FamilyTreeMember::query()
                ->select('id', 'full_name', 'birth_year', 'death_year', 'death_note', 'is_deceased')
                ->orderByDesc('is_deceased')
                ->orderBy('full_name')
                ->get();

            foreach ($members as $m) {
                $treeFigures[] = [
                    'id' => (int) $m->id,
                    'name' => trim((string) ($m->full_name ?? '')),
                    'birth_year' => $m->birth_year ? (int) $m->birth_year : null,
                    'death_year' => $m->death_year ? (int) $m->death_year : null,
                    'note' => trim((string) ($m->death_note ?? '')),
                    'is_deceased' => (bool) $m->is_deceased,
                ];
            }
        }
    } catch (\Throwable $e) {
        $treeFigures = [];
    }
@endphp

<style>
    .mq-addnews-hero {
        background: linear-gradient(135deg, #0f292e 0%, #19474c 65%, #235d61 100%);
        border-radius: 18px;
        padding: 18px 22px;
        color: #ffffff;
        border-bottom: 3px solid #d4af37;
        box-shadow: 0 10px 26px rgba(15, 41, 46, 0.12);
        margin-bottom: 20px;
    }

    .mq-addnews-hero h4 {
        color: #ffffff !important;
        margin: 0;
        font-weight: 800;
        font-size: 19px;
    }

    .mq-an-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2ecee;
        box-shadow: 0 6px 22px rgba(15, 41, 46, 0.05);
        overflow: hidden;
        margin-bottom: 18px;
    }

    .mq-an-card-header {
        padding: 14px 20px;
        background: #f8fbfb;
        border-bottom: 1px solid #e6eff0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }

    .mq-an-card-header h6 {
        margin: 0;
        font-weight: 800;
        font-size: 14.5px;
        color: #0f292e !important;
    }

    .mq-an-header-icon {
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

    .mq-an-card-body {
        padding: 20px 22px;
    }

    .mq-an-label {
        font-weight: 800;
        font-size: 13px;
        color: #1e293b;
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
    }

    .mq-an-req {
        color: #dc2626;
        font-weight: 800;
    }

    .mq-an-input-wrap {
        position: relative;
    }

    .mq-an-input-wrap .mq-an-icon {
        position: absolute;
        top: 50%;
        right: 12px;
        transform: translateY(-50%);
        color: #64748b;
        font-size: 18px;
        pointer-events: none;
        z-index: 2;
    }

    .mq-an-control {
        height: 44px;
        border-radius: 11px;
        border: 1.4px solid #cfdce0;
        font-size: 14px;
        font-weight: 600;
        color: #0f172a;
        padding-right: 38px;
        transition: all 0.16s ease;
    }

    .mq-an-control:focus,
    .mq-an-textarea:focus {
        border-color: #0f292e;
        box-shadow: 0 0 0 3.5px rgba(15, 41, 46, 0.1);
    }

    .mq-an-textarea {
        border-radius: 13px;
        border: 1.4px solid #cfdce0;
        font-size: 14.5px;
        line-height: 1.9;
        color: #0f172a;
        padding: 14px 16px;
        transition: all 0.16s ease;
        resize: vertical;
        min-height: 245px;
    }

    /* Quick Family Tree Picker */
    .mq-an-tree-bar {
        background: linear-gradient(135deg, #f5fbfb 0%, #fffdf5 100%);
        border: 1px dashed #9fc2c6;
        border-radius: 13px;
        padding: 12px 14px;
        margin-bottom: 18px;
        position: relative;
    }

    .mq-an-tree-dropdown {
        position: absolute;
        top: calc(100% - 4px);
        right: 14px;
        left: 14px;
        background: #ffffff;
        border: 1.5px solid #0f292e;
        border-radius: 12px;
        box-shadow: 0 12px 28px rgba(15, 41, 46, 0.18);
        max-height: 230px;
        overflow-y: auto;
        z-index: 40;
    }

    .mq-an-tree-item {
        padding: 9px 13px;
        border-bottom: 1px solid #eef3f4;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        transition: background 0.12s ease;
    }

    .mq-an-tree-item:last-child {
        border-bottom: none;
    }

    .mq-an-tree-item:hover {
        background: #eef6f6;
    }

    /* Biography Writing Prompts & Stats Toolbar */
    .mq-bio-prompts {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        margin-bottom: 10px;
    }

    .mq-prompt-chip {
        border: 1px solid #d5e1e4;
        background: #f8fafc;
        color: #1e293b;
        border-radius: 999px;
        padding: 4px 11px;
        font-size: 11.5px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.14s ease;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .mq-prompt-chip:hover {
        border-color: #0f292e;
        background: #0f292e;
        color: #ffe58f;
    }

    .mq-bio-footer-stats {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-top: 8px;
        padding: 7px 12px;
        border-radius: 10px;
        background: #f8fbfb;
        border: 1px solid #e6eff0;
        font-size: 12px;
    }

    /* Portrait Dropzone & Live App Figure Card */
    .mq-news-dropzone {
        border: 2px dashed #c8d7da;
        border-radius: 16px;
        padding: 20px 14px;
        text-align: center;
        background: linear-gradient(180deg, #fafdfd 0%, #f4f8f9 100%);
        cursor: pointer;
        transition: all 0.18s ease;
    }

    .mq-news-dropzone:hover,
    .mq-news-dropzone.is-dragover {
        border-color: #d4af37;
        background: #fffdf6;
        transform: translateY(-1px);
    }

    .mq-portrait-ring {
        width: 132px;
        height: 132px;
        margin: 0 auto 12px;
        border-radius: 22px;
        padding: 3.5px;
        background: linear-gradient(135deg, #0f292e 0%, #d4af37 100%);
        box-shadow: 0 8px 22px rgba(15, 41, 46, 0.15);
    }

    .mq-portrait-inner {
        width: 100%;
        height: 100%;
        border-radius: 18.5px;
        background: #eef5f6;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #64748b;
        font-size: 38px;
    }

    .mq-portrait-inner img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .mq-figure-live-card {
        background: linear-gradient(145deg, #0f292e 0%, #19474c 100%);
        border-radius: 15px;
        padding: 16px 18px;
        color: #ffffff;
        border: 1px solid rgba(212, 175, 55, 0.42);
    }

    .mq-figure-preview-excerpt {
        font-size: 12.5px;
        line-height: 1.7;
        color: rgba(255, 255, 255, 0.84);
        background: rgba(0, 0, 0, 0.16);
        border-radius: 10px;
        padding: 10px 12px;
        max-height: 112px;
        overflow-y: auto;
        white-space: pre-line;
    }

    .mq-an-checklist {
        list-style: none;
        padding: 10px 0 0;
        margin: 12px 0 0;
        border-top: 1px solid rgba(255, 255, 255, 0.14);
    }

    .mq-an-checklist li {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 12px;
        padding: 4px 0;
        color: rgba(255, 255, 255, 0.86);
    }

    .mq-submit-news-btn {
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

    .mq-submit-news-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 8px 20px rgba(15, 41, 46, 0.24);
        color: #ffffff !important;
    }
</style>

{{-- 1. Hero Header --}}
<div class="mq-addnews-hero d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3">
        <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
              style="width:48px;height:48px;background:rgba(212,175,55,0.2);color:#ffe58f;border:1.5px solid rgba(212,175,55,0.5);font-size:24px;">
            <i class="bx bx-award"></i>
        </span>
        <div>
            <h4>إضافة شخصية جديدة إلى سجل شخصيات العائلة</h4>
            <small style="color:rgba(255,255,255,0.86);font-size:12.5px;">
                توثيق سيرة ومسيرة أعلام العائلة مع معاينة حيّة لشكل البطاقة كما ستظهر في تطبيق مراقد
            </small>
        </div>
    </div>

    <div>
        <a href="{{ route('all.news') }}"
           class="btn btn-sm fw-bold px-3 py-2"
           style="background:rgba(255,255,255,0.14);color:#ffffff;border:1px solid rgba(255,255,255,0.3);border-radius:10px;">
            <i class="bx bx-arrow-back"></i> العودة لقائمة الشخصيات
        </a>
    </div>
</div>

{{-- Validation Summary Alert --}}
@if ($errors->any())
    <div class="alert alert-danger border-0 shadow-sm mb-3" style="border-radius:13px;border-right:4px solid #dc2626 !important;">
        <div class="d-flex align-items-center gap-2 fw-bold mb-1">
            <i class="bx bx-error-circle fs-5"></i>
            <span>يرجى استكمال الحقول التالية قبل حفظ الشخصية:</span>
        </div>
        <ul class="mb-0 ps-3 small fw-bold">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ route('add.news.store') }}" method="POST" enctype="multipart/form-data" id="mqAddNewsForm">
    @csrf

    <div class="row g-3">
        {{-- Right / Main Biography Studio Column --}}
        <div class="col-lg-8">
            <div class="mq-an-card">
                <div class="mq-an-card-header">
                    <div class="d-flex align-items-center gap-2">
                        <span class="mq-an-header-icon"><i class="bx bx-book-open"></i></span>
                        <div>
                            <h6>بيانات الشخصية والسيرة التفصيلية</h6>
                            <small class="text-muted" style="font-size:11.5px;">اسم الشخصية أو العنوان ونص السيرة الكاملة</small>
                        </div>
                    </div>

                    <button type="button" class="btn btn-sm btn-outline-secondary fw-bold" id="mqCleanTextBtn" style="border-radius:8px;font-size:11.5px;" title="تنظيف المسافات والأسطر الفارغة الزائدة">
                        <i class="bx bx-wand"></i> تنسيق المسافات
                    </button>
                </div>

                <div class="mq-an-card-body">
                    {{-- Optional Quick Autofill from Family Tree --}}
                    @if (!empty($treeFigures))
                        <div class="mq-an-tree-bar">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <span class="small fw-bold" style="color:#0f292e;">
                                    <i class="bx bx-git-branch text-warning-emphasis fs-6 align-middle"></i>
                                    جلب سريع اختياري لاسم الشخصية من شجرة العائلة
                                </span>
                                <small class="text-muted" style="font-size:11px;">أو اكتب الاسم مباشرة في الحقل أدناه</small>
                            </div>
                            <input type="text"
                                   id="mqFigureTreeSearch"
                                   class="form-control form-control-sm"
                                   style="border-radius:9px;height:36px;"
                                   placeholder="ابحث عن اسم الشخصية في شجرة العائلة لإدراجه بدقة..."
                                   autocomplete="off" />
                            <div class="mq-an-tree-dropdown d-none" id="mqFigureTreeDropdown"></div>
                        </div>
                    @endif

                    {{-- Title (اسم الشخصية / العنوان) --}}
                    <div class="mb-4">
                        <label class="mq-an-label" for="mqNewsTitleInput">
                            <span>اسم الشخصية / العنوان <span class="mq-an-req">*</span></span>
                        </label>
                        <div class="mq-an-input-wrap">
                            <i class="bx bx-user-pin mq-an-icon"></i>
                            <input name="title"
                                   id="mqNewsTitleInput"
                                   type="text"
                                   required
                                   class="form-control mq-an-control @error('title') is-invalid @enderror"
                                   value="{{ old('title') }}"
                                   placeholder="مثال: المرحوم الحاج محمد حسين معرفي" />
                        </div>
                        @error('title')
                            <div class="text-danger small fw-bold mt-1"><i class="bx bx-info-circle"></i> {{ $message }}</div>
                        @enderror
                        <div class="text-warning-emphasis small fw-bold mt-1 d-none" id="mqDupTitleWarning" style="font-size:11.5px;">
                            <i class="bx bx-error-circle"></i> تنبيه: توجد شخصية مسجّلة بنفس هذا الاسم في السجل حالياً.
                        </div>
                    </div>

                    {{-- Biography / Description (des) --}}
                    <div>
                        <label class="mq-an-label" for="input11">
                            <span>السيرة / الوصف <span class="mq-an-req">*</span></span>
                            <small class="text-muted fw-normal" style="font-size:11px;">أضف محاور السيرة بالضغط على الأزرار المساعدة أو اكتب بحرية</small>
                        </label>

                        {{-- Helpful Biography Section Starters --}}
                        <div class="mq-bio-prompts">
                            <span class="small text-muted fw-bold me-1" style="font-size:11.5px;">إدراج محور:</span>
                            <button type="button" class="mq-prompt-chip" data-bio-snippet="نشأته ومولده:&#10;وُلد ونشأ في كنف عائلة آل معرفي الكريمة، وعُرف منذ صباه بالحكمة وحسن السيرة.&#10;&#10;">
                                <i class="bx bx-plus"></i> النشأة والمولد
                            </button>
                            <button type="button" class="mq-prompt-chip" data-bio-snippet="مسيرته وأبرز أعماله:&#10;كان له دور بارز ومسيرة حافلة بالعطاء والعمل الدؤوب في خدمة مجتمعه ووطنه.&#10;&#10;">
                                <i class="bx bx-plus"></i> المسيرة والأعمال
                            </button>
                            <button type="button" class="mq-prompt-chip" data-bio-snippet="إسهاماته الخيرية والاجتماعية:&#10;عُرف بمبادراته الطيبة وصلة الرحم وإسهاماته المشهودة في أعمال الخير والبر.&#10;&#10;">
                                <i class="bx bx-plus"></i> الإسهامات الاجتماعية
                            </button>
                            <button type="button" class="mq-prompt-chip" data-bio-snippet="ذكراه العطرة:&#10;رحل تاركاً سيرة عطرة وأثراً طيباً في نفوس أهله ومحبيه، تغمّده الله بواسع رحمته وأسكنه فسيح جناته.">
                                <i class="bx bx-plus"></i> خاتمة ودعاء
                            </button>
                        </div>

                        <textarea name="des"
                                  id="input11"
                                  required
                                  rows="9"
                                  class="form-control mq-an-textarea @error('des') is-invalid @enderror"
                                  placeholder="اكتب السيرة التفصيلية للشخصية وأبرز محطات حياتها وإسهاماتها...">{{ old('des') }}</textarea>

                        @error('des')
                            <div class="text-danger small fw-bold mt-1"><i class="bx bx-info-circle"></i> {{ $message }}</div>
                        @enderror

                        <div class="mq-bio-footer-stats">
                            <div class="text-secondary fw-bold">
                                <span id="mqBioWordsCount">0</span> كلمة
                                <span class="mx-1 text-muted">•</span>
                                <span id="mqBioCharsCount">0</span> حرف
                            </div>
                            <div class="text-muted" id="mqBioReadTime">
                                زمن القراءة التقديري: أقل من دقيقة
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Left / Required Portrait Photo & Live App Card Preview --}}
        <div class="col-lg-4">
            {{-- Photo Dropzone Card --}}
            <div class="mq-an-card">
                <div class="mq-an-card-header">
                    <div class="d-flex align-items-center gap-2">
                        <span class="mq-an-header-icon"><i class="bx bx-camera"></i></span>
                        <div>
                            <h6>صورة الشخصية <span class="mq-an-req">*</span></h6>
                            <small class="text-muted" style="font-size:11.5px;">مطلوبة لعرض البطاقة في التطبيق</small>
                        </div>
                    </div>
                </div>

                <div class="mq-an-card-body">
                    {{-- Hidden Native File Input keeping exact name="photo" & id="image" --}}
                    <input name="photo"
                           type="file"
                           id="image"
                           class="d-none"
                           accept="image/jpeg,image/png,image/jpg,image/gif" />

                    <div class="mq-news-dropzone" id="mqNewsPhotoDropzone" tabindex="0">
                        <div class="mq-portrait-ring">
                            <div class="mq-portrait-inner">
                                <span id="mqNewsEmptyIcon"><i class="bx bx-user"></i></span>
                                <img id="showImage" src="" alt="Portrait Preview" class="d-none" />
                            </div>
                        </div>

                        <div class="fw-bold text-dark small mb-1" id="mqNewsPhotoFileName">
                            اضغط لاختيار صورة الشخصية أو اسحبها هنا
                        </div>
                        <small class="text-muted d-block" style="font-size:11px;">
                            الصيغ المدعومة: JPG, PNG, GIF (إلزامية)
                        </small>

                        <button type="button" class="btn btn-sm btn-outline-danger fw-bold mt-2 px-3 d-none" id="mqClearNewsPhotoBtn" style="border-radius:8px;font-size:11.5px;">
                            <i class="bx bx-trash"></i> إزالة الصورة المختارة
                        </button>
                    </div>

                    @error('photo')
                        <div class="text-danger small fw-bold mt-2"><i class="bx bx-info-circle"></i> {{ $message }}</div>
                    @enderror
                </div>
            </div>

            {{-- Live Mobile App Card Preview & Readiness --}}
            <div class="mq-an-card">
                <div class="mq-an-card-body">
                    <div class="mq-figure-live-card">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="small fw-bold" style="color:#ffe58f;">
                                <i class="bx bx-mobile-alt align-middle"></i> معاينة بطاقة الشخصية
                            </span>
                            <span class="badge rounded-pill px-2 py-1"
                                  style="background:rgba(212,175,55,0.22);color:#ffe58f;border:1px solid rgba(212,175,55,0.45);font-size:10.5px;">
                                شخصيات العائلة
                            </span>
                        </div>

                        <div class="fw-bold mb-2" style="font-size:15.5px;line-height:1.5;" id="mqPreviewNewsTitle">
                            اسم الشخصية سيظهر هنا...
                        </div>

                        <div class="mq-figure-preview-excerpt" id="mqPreviewNewsBio">
                            سيظهر هنا مقتطف حي من نص السيرة أثناء الكتابة...
                        </div>

                        <ul class="mq-an-checklist">
                            <li>
                                <span>اسم الشخصية / العنوان *</span>
                                <span id="mqCheckTitle" class="badge bg-warning text-dark">مطلوب</span>
                            </li>
                            <li>
                                <span>نص السيرة / الوصف *</span>
                                <span id="mqCheckBio" class="badge bg-warning text-dark">مطلوب</span>
                            </li>
                            <li>
                                <span>صورة الشخصية *</span>
                                <span id="mqCheckPhoto" class="badge bg-warning text-dark">مطلوبة</span>
                            </li>
                        </ul>
                    </div>

                    <div class="d-grid gap-2 mt-3">
                        <button type="submit" class="btn mq-submit-news-btn" id="mqSubmitNewsBtn">
                            <i class="bx bx-check-circle fs-5 align-middle me-1"></i>
                            إضافة شخصية جديدة
                        </button>
                        <a href="{{ route('all.news') }}" class="btn btn-light border fw-bold text-secondary py-2" style="border-radius:11px;font-size:13.5px;">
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
    const EXISTING_TITLES = @json($existingTitles);
    const TREE_FIGURES = @json($treeFigures);

    const formEl = document.getElementById('mqAddNewsForm');
    const titleInput = document.getElementById('mqNewsTitleInput');
    const desInput = document.getElementById('input11');
    const cleanTextBtn = document.getElementById('mqCleanTextBtn');
    const dupTitleWarning = document.getElementById('mqDupTitleWarning');

    const wordsCountEl = document.getElementById('mqBioWordsCount');
    const charsCountEl = document.getElementById('mqBioCharsCount');
    const readTimeEl = document.getElementById('mqBioReadTime');

    const photoInput = document.getElementById('image');
    const photoDropzone = document.getElementById('mqNewsPhotoDropzone');
    const showImage = document.getElementById('showImage');
    const emptyIcon = document.getElementById('mqNewsEmptyIcon');
    const photoFileName = document.getElementById('mqNewsPhotoFileName');
    const clearPhotoBtn = document.getElementById('mqClearNewsPhotoBtn');

    const previewTitleEl = document.getElementById('mqPreviewNewsTitle');
    const previewBioEl = document.getElementById('mqPreviewNewsBio');
    const checkTitleEl = document.getElementById('mqCheckTitle');
    const checkBioEl = document.getElementById('mqCheckBio');
    const checkPhotoEl = document.getElementById('mqCheckPhoto');
    const submitBtn = document.getElementById('mqSubmitNewsBtn');

    function normalizeArabic(str) {
        return String(str || '')
            .replace(/[أإآ]/g, 'ا')
            .replace(/ة/g, 'ه')
            .replace(/ى/g, 'ي')
            .replace(/ـ/g, '')
            .replace(/[\u064B-\u065F\u0670]/g, '')
            .toLowerCase()
            .trim();
    }

    const normalizedExistingSet = new Set(
        Array.isArray(EXISTING_TITLES) ? EXISTING_TITLES.map(normalizeArabic) : []
    );

    // ================= 1. Live Stats, Duplicate Check & Card Preview =================

    function syncLiveState() {
        const titleVal = (titleInput.value || '').trim();
        const bioVal = (desInput.value || '').trim();
        const hasPhoto = (photoInput.files && photoInput.files.length > 0) || !showImage.classList.contains('d-none');

        previewTitleEl.textContent = titleVal || 'اسم الشخصية سيظهر هنا...';
        previewBioEl.textContent = bioVal || 'سيظهر هنا مقتطف حي من نص السيرة أثناء الكتابة...';

        // Word & Character Counts
        const chars = bioVal.length;
        const words = bioVal ? bioVal.split(/\s+/).filter(Boolean).length : 0;
        wordsCountEl.textContent = String(words);
        charsCountEl.textContent = String(chars);

        const mins = Math.max(1, Math.ceil(words / 170));
        readTimeEl.textContent = words < 30
            ? 'زمن القراءة التقديري: أقل من دقيقة'
            : ('زمن القراءة التقديري: ~' + mins + ' دقيقة');

        // Duplicate Title Check
        if (titleVal && normalizedExistingSet.has(normalizeArabic(titleVal))) {
            dupTitleWarning.classList.remove('d-none');
        } else {
            dupTitleWarning.classList.add('d-none');
        }

        // Readiness Badges
        if (titleVal) {
            checkTitleEl.textContent = 'مكتمل ✓';
            checkTitleEl.className = 'badge bg-success';
        } else {
            checkTitleEl.textContent = 'مطلوب';
            checkTitleEl.className = 'badge bg-warning text-dark';
        }

        if (bioVal) {
            checkBioEl.textContent = 'مكتمل ✓';
            checkBioEl.className = 'badge bg-success';
        } else {
            checkBioEl.textContent = 'مطلوب';
            checkBioEl.className = 'badge bg-warning text-dark';
        }

        if (hasPhoto) {
            checkPhotoEl.textContent = 'مرفقة ✓';
            checkPhotoEl.className = 'badge bg-success';
        } else {
            checkPhotoEl.textContent = 'مطلوبة';
            checkPhotoEl.className = 'badge bg-warning text-dark';
        }
    }

    titleInput.addEventListener('input', syncLiveState);
    desInput.addEventListener('input', syncLiveState);

    // ================= 2. Biography Section Starters & Text Formatter =================

    document.querySelectorAll('[data-bio-snippet]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const snippet = btn.getAttribute('data-bio-snippet') || '';
            if (!snippet) return;
            const cur = desInput.value;
            const prefix = (cur && !cur.endsWith('\n')) ? '\n\n' : '';
            desInput.value = cur + prefix + snippet;
            desInput.focus();
            desInput.scrollTop = desInput.scrollHeight;
            syncLiveState();
        });
    });

    if (cleanTextBtn) {
        cleanTextBtn.addEventListener('click', function () {
            if (!desInput.value.trim()) return;
            desInput.value = desInput.value
                .replace(/[ \t]+/g, ' ')
                .replace(/\n{3,}/g, '\n\n')
                .split('\n')
                .map(function (line) { return line.trim(); })
                .join('\n')
                .trim();
            syncLiveState();
            if (window.toastr) window.toastr.info('تم تنسيق الفقرات وتنظيف المسافات الزائدة');
        });
    }

    // ================= 3. Optional Quick Autofill from Family Tree =================

    const treeSearchInput = document.getElementById('mqFigureTreeSearch');
    const treeDropdown = document.getElementById('mqFigureTreeDropdown');

    if (treeSearchInput && treeDropdown && Array.isArray(TREE_FIGURES) && TREE_FIGURES.length > 0) {
        treeSearchInput.addEventListener('input', function () {
            const q = normalizeArabic(treeSearchInput.value);
            if (q.length < 2) {
                treeDropdown.classList.add('d-none');
                treeDropdown.innerHTML = '';
                return;
            }
            const words = q.split(/\s+/).filter(Boolean);
            const matches = TREE_FIGURES.filter(function (m) {
                const nm = normalizeArabic(m.name);
                return words.every(function (w) { return nm.indexOf(w) !== -1; });
            }).slice(0, 12);

            if (matches.length === 0) {
                treeDropdown.innerHTML = '<div class="p-2 text-muted small text-center">لا يوجد اسم مطابق في الشجرة — يمكنك كتابة الاسم مباشرة</div>';
                treeDropdown.classList.remove('d-none');
                return;
            }

            let html = '';
            matches.forEach(function (m, idx) {
                const years = [];
                if (m.birth_year) years.push('ميلاد ' + m.birth_year);
                if (m.death_year) years.push('وفاة ' + m.death_year);
                const metaTag = years.length
                    ? '<span class="badge bg-light text-secondary border" style="font-size:10px;">' + years.join(' • ') + '</span>'
                    : '';

                html +=
                    '<div class="mq-an-tree-item" data-fig-idx="' + idx + '">' +
                        '<span class="fw-bold text-dark small">' + m.name.replace(/</g, '&lt;') + '</span>' +
                        metaTag +
                    '</div>';
            });
            treeDropdown.innerHTML = html;
            treeDropdown.classList.remove('d-none');

            treeDropdown.querySelectorAll('[data-fig-idx]').forEach(function (itemEl) {
                itemEl.addEventListener('click', function () {
                    const chosen = matches[Number(itemEl.getAttribute('data-fig-idx'))];
                    if (!chosen) return;
                    titleInput.value = chosen.is_deceased ? ('المرحوم ' + chosen.name) : chosen.name;

                    if (!desInput.value.trim()) {
                        const introParts = [chosen.name + ' من شخصيات عائلة آل معرفي الكريمة.'];
                        if (chosen.birth_year || chosen.death_year) {
                            const yLine = [];
                            if (chosen.birth_year) yLine.push('وُلد عام ' + chosen.birth_year + 'م');
                            if (chosen.death_year) yLine.push('وتُوفي عام ' + chosen.death_year + 'م رحمه الله');
                            introParts.push(yLine.join('، ') + '.');
                        }
                        if (chosen.note) {
                            introParts.push(chosen.note);
                        }
                        desInput.value = introParts.join('\n');
                    }

                    treeSearchInput.value = '';
                    treeDropdown.classList.add('d-none');
                    syncLiveState();
                    if (window.toastr) window.toastr.success('تم إدراج بيانات الشخصية من شجرة العائلة');
                });
            });
        });

        document.addEventListener('click', function (e) {
            if (!e.target.closest('.mq-an-tree-bar')) {
                treeDropdown.classList.add('d-none');
            }
        });
    }

    // ================= 4. Portrait Photo Dropzone =================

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
            syncLiveState();
        };
        reader.readAsDataURL(file);
    }

    photoDropzone.addEventListener('click', function (e) {
        if (e.target.closest('#mqClearNewsPhotoBtn')) return;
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
            photoFileName.textContent = 'اضغط لاختيار صورة الشخصية أو اسحبها هنا';
            clearPhotoBtn.classList.add('d-none');
            syncLiveState();
        });
    }

    // Validate Required Photo Before Submit so User Gets Friendly Alert Instead of Losing File Selection
    formEl.addEventListener('submit', function (e) {
        if (!photoInput.files || photoInput.files.length === 0) {
            e.preventDefault();
            photoDropzone.style.borderColor = '#dc2626';
            if (window.toastr) {
                window.toastr.warning('يرجى اختيار صورة للشخصية قبل الحفظ');
            } else {
                window.alert('يرجى اختيار صورة للشخصية قبل الحفظ');
            }
            return;
        }
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1 align-middle"></span> جاري الحفظ...';
        }
    });

    syncLiveState();
});
</script>
@endsection
