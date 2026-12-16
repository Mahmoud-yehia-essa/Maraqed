@extends('admin.master_admin')
@section('admin')

<div class="page-breadcrumb d-flex align-items-center justify-content-between mb-3">
    <div class="breadcrumb-title pe-3">إعدادات قسم شجرة العائلة في التطبيق</div>
    <a href="{{ route('all.family.tree') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bx bx-arrow-back"></i> العودة لشجرة العائلة
    </a>
</div>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <form action="{{ route('update.settings.family.tree') }}" method="POST">
                @csrf
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h5 class="mb-3 fw-bold">العناوين وطريقة العرض في تطبيق الجوال</h5>

                        <div class="mb-3">
                            <label class="form-label fw-bold">عنوان قسم الشجرة الرئيسي</label>
                            <input type="text" name="tree_title" class="form-control" required
                                   value="{{ old('tree_title', $setting->tree_title) }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">العنوان الفرعي أسفل العنوان الرئيسي</label>
                            <input type="text" name="tree_subtitle" class="form-control"
                                   value="{{ old('tree_subtitle', $setting->tree_subtitle) }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">نبذة تعريفية عن الشجرة</label>
                            <textarea name="root_description" rows="3" class="form-control">{{ old('root_description', $setting->root_description) }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">وضع العرض الافتراضي عند فتح الشجرة</label>
                            <select name="default_display_mode" class="form-select">
                                <option value="normal" {{ $setting->default_display_mode === 'normal' ? 'selected' : '' }}>العرض العادي التفاعلي</option>
                                <option value="ar" {{ $setting->default_display_mode === 'ar' ? 'selected' : '' }}>وضع الواقع المعزز AR</option>
                            </select>
                        </div>

                        <hr>

                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="show_dates_on_nodes" value="1"
                                   id="swDates" {{ $setting->show_dates_on_nodes ? 'checked' : '' }}>
                            <label class="form-check-label" for="swDates">
                                إظهار سنوات الميلاد والوفاة على بطاقات الأسماء داخل الشجرة
                            </label>
                        </div>

                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="show_deceased_badge" value="1"
                                   id="swDeceased" {{ $setting->show_deceased_badge ? 'checked' : '' }}>
                            <label class="form-check-label" for="swDeceased">
                                إظهار تمييز المتوفين (رحمه الله) والأحياء وإتاحة فلتر المواليد والوفيات
                            </label>
                        </div>

                        <div class="form-check form-switch mb-4">
                            <input class="form-check-input" type="checkbox" name="show_death_notes" value="1"
                                   id="swNotes" {{ $setting->show_death_notes ? 'checked' : '' }}>
                            <label class="form-check-label" for="swNotes">
                                إظهار الملاحظات التفصيلية / الألقاب داخل نافذة تفاصيل الفرد في التطبيق
                            </label>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary px-5">
                                <i class="bx bx-save"></i> حفظ الإعدادات
                            </button>
                        </div>
                    </div>
                </div>
            </form>

            <div class="card border-success mb-4">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-2"><i class="bx bx-spreadsheet text-success"></i> تصدير واستيراد شجرة العائلة عبر Excel (CSV)</h6>
                    <p class="text-muted small mb-3">
                        يمكنك تصدير كامل بيانات الشجرة ({{ $totalCount }} فرد) كملف متوافق مع Microsoft Excel باللغة العربية للتعديل الجماعي السريع، ثم إعادة رفعه لتحديث السجلات أو إضافة أسماء جديدة دفعةً واحدة.
                    </p>
                    <div class="mb-3">
                        <a href="{{ route('export.family.tree.excel') }}" class="btn btn-success btn-sm">
                            <i class="bx bx-download"></i> تصدير ملف Excel (CSV) الحالي
                        </a>
                        <a href="{{ route('tomb.matching.family.tree') }}" class="btn btn-outline-primary btn-sm ms-1">
                            <i class="bx bx-link"></i> أداة المطابقة التلقائية مع المراقد
                        </a>
                    </div>
                    <form action="{{ route('import.family.tree.excel') }}" method="POST" enctype="multipart/form-data" class="row g-2 align-items-center">
                        @csrf
                        <div class="col-sm-8">
                            <input type="file" name="csv_file" accept=".csv,.txt" required class="form-control form-control-sm">
                        </div>
                        <div class="col-sm-4">
                            <button type="submit" class="btn btn-outline-success btn-sm w-100">
                                <i class="bx bx-upload"></i> استيراد وتحديث من Excel
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card border-warning">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-2">النسخ الاحتياطي واستعادة البيانات الموثقة ({{ $totalCount }} فرد حالياً)</h6>
                    <p class="text-muted small mb-3">
                        يمكنك تحميل نسخة احتياطية كاملة بصيغة JSON في أي وقت، أو استعادة بيانات ملف شجرة العائلة الأصلي المرفق (801 اسم).
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('export.family.tree.json') }}" class="btn btn-outline-success btn-sm">
                            <i class="bx bx-download"></i> تحميل نسخة احتياطية JSON
                        </a>
                        <a href="{{ route('restore.family.tree.seed') }}"
                           onclick="return confirm('هل أنت متأكد من استعادة النسخة الأصلية الموثقة (801 اسم)؟ سيتم استبدال التعديلات اليدوية الحالية.');"
                           class="btn btn-outline-danger btn-sm">
                            <i class="bx bx-reset"></i> استعادة النسخة الأصلية (801 اسم)
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
