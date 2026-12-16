@extends('admin.master_admin')
@section('admin')

<div class="page-breadcrumb d-flex align-items-center justify-content-between mb-3">
    <div class="breadcrumb-title pe-3">إضافة فرد جديد إلى شجرة العائلة</div>
    <a href="{{ route('all.family.tree') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bx bx-arrow-back"></i> العودة لشجرة العائلة
    </a>
</div>

<div class="container">
    <div class="main-body">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <form action="{{ route('store.family.member') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="card">
                        <div class="card-body p-4">

                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <h6 class="mb-0">الأب / الأصل في الشجرة</h6>
                                </div>
                                <div class="col-sm-9 text-secondary">
                                    <select name="parent_id" id="parentSelect" class="form-select single-select">
                                        <option value="">— بدون أب (جذر رئيسي مستقل) —</option>
                                        @foreach($members as $m)
                                            <option value="{{ $m->id }}"
                                                    data-color="{{ $m->branch_color ?: '#2B6466' }}"
                                                    {{ (old('parent_id', optional($selectedParent)->id) == $m->id) ? 'selected' : '' }}>
                                                #{{ $m->id }} — {{ $m->full_name }}
                                                @if($m->birth_year) (م {{ $m->birth_year }}) @endif
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted">اختر الأب (أو الزوجة في حال إضافة زوج) ليتفرع هذا الاسم تحته في الشجرة.</small>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <h6 class="mb-0">الاسم الكامل <span class="text-danger">*</span></h6>
                                </div>
                                <div class="col-sm-9 text-secondary">
                                    <input name="full_name" type="text" class="form-control" required
                                           placeholder="مثال: محمد حسن علي حسين معرفي"
                                           value="{{ old('full_name') }}" />
                                    @error('full_name') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <h6 class="mb-0">الاسم المختصر (اختياري)</h6>
                                </div>
                                <div class="col-sm-9 text-secondary">
                                    <input name="short_name" type="text" class="form-control"
                                           placeholder="يُستخرج تلقائياً إذا تُرك فارغاً (مثال: محمد حسن)"
                                           value="{{ old('short_name') }}" />
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <h6 class="mb-0">الجنس ونوع الارتباط</h6>
                                </div>
                                <div class="col-sm-5 text-secondary mb-2 mb-sm-0">
                                    <select name="gender" class="form-select">
                                        <option value="male" {{ old('gender') === 'female' ? '' : 'selected' }}>ذكر</option>
                                        <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>أنثى</option>
                                    </select>
                                </div>
                                <div class="col-sm-4 text-secondary">
                                    <select name="relation_type" class="form-select">
                                        <option value="child" selected>ابن / ابنة (تفرع نسبي)</option>
                                        <option value="spouse">زوج / زوجة</option>
                                        <option value="root">جذر رئيسي</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <h6 class="mb-0">تاريخ الميلاد</h6>
                                </div>
                                <div class="col-sm-9 text-secondary">
                                    <input name="birth_date" type="text" class="form-control"
                                           placeholder="مثال: 1985-05-14 أو سنة فقط مثل: 1985"
                                           value="{{ old('birth_date') }}" />
                                    <small class="text-muted">يقبل تاريخاً كاملاً (YYYY-MM-DD) أو سنة الميلاد فقط.</small>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <h6 class="mb-0">حالة الحياة / الوفاة</h6>
                                </div>
                                <div class="col-sm-9">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="is_deceased" value="1"
                                               id="isDeceasedSwitch" onchange="toggleDeceasedFields(this.checked)"
                                               {{ old('is_deceased') ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold" for="isDeceasedSwitch">
                                            متوفى (رحمه الله)
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div id="deceasedFieldsWrap" style="display: {{ old('is_deceased') ? 'block' : 'none' }};">
                                <div class="row mb-3">
                                    <div class="col-sm-3">
                                        <h6 class="mb-0">تاريخ الوفاة</h6>
                                    </div>
                                    <div class="col-sm-9 text-secondary">
                                        <input name="death_date" type="text" class="form-control"
                                               placeholder="مثال: 2021-03-18 أو سنة فقط مثل: 1952 (أو اتركه فارغاً إن لم يُعرف التاريخ)"
                                               value="{{ old('death_date') }}" />
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-sm-3">
                                        <h6 class="mb-0">ملاحظة / لقب / نبذة</h6>
                                    </div>
                                    <div class="col-sm-9 text-secondary">
                                        <textarea name="death_note" rows="2" class="form-control"
                                                  placeholder="مثال: شهيد الوطن، أو نبذة مختصرة تظهر في بطاقة التفاصيل...">{{ old('death_note') }}</textarea>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-sm-3">
                                        <h6 class="mb-0">ربط بمرقد مسجّل (اختياري)</h6>
                                    </div>
                                    <div class="col-sm-9 text-secondary">
                                        <select name="linked_tomb_id" class="form-select single-select">
                                            <option value="">— مطابقة تلقائية ذكية بالاسم أو بدون ربط يدوي —</option>
                                            @foreach($tombs as $t)
                                                <option value="{{ $t->id }}" {{ old('linked_tomb_id') == $t->id ? 'selected' : '' }}>
                                                    #{{ $t->id }} — {{ $t->Name }} @if($t->BlockNumber) (قطعة {{ $t->BlockNumber }}) @endif
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <h6 class="mb-0">لون الفرع في الشجرة</h6>
                                </div>
                                <div class="col-sm-9">
                                    <div class="d-flex align-items-center gap-3 flex-wrap">
                                        <input type="color" name="branch_color" id="branchColorPicker"
                                               class="form-control form-control-color"
                                               value="{{ old('branch_color', optional($selectedParent)->branch_color ?? '#2B6466') }}">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="inherit_parent_color"
                                                   value="1" id="inheritColorCheck" checked>
                                            <label class="form-check-label" for="inheritColorCheck">
                                                وراثة لون فرع الأب تلقائياً
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <h6 class="mb-0">الوسام الفخري (اختياري)</h6>
                                </div>
                                <div class="col-sm-9 text-secondary">
                                    <input name="honor_badge" list="honorBadgePresets" type="text" class="form-control"
                                           placeholder="اختر وساماً جاهزاً أو اكتب وساماً مخصصاً (مثال: شهيد الوطن)"
                                           value="{{ old('honor_badge') }}" />
                                    <datalist id="honorBadgePresets">
                                        <option value="شهيد الوطن"></option>
                                        <option value="من رجالات الرعيل الأول"></option>
                                        <option value="عميد فرع"></option>
                                        <option value="شخصية بارزة"></option>
                                    </datalist>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <h6 class="mb-0">اللقب أو المهنة (اختياري)</h6>
                                </div>
                                <div class="col-sm-9 text-secondary">
                                    <input name="occupation_or_title" type="text" class="form-control"
                                           placeholder="مثال: نوخذة وتاجر، دكتور، مهندس، باحث..."
                                           value="{{ old('occupation_or_title') }}" />
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <h6 class="mb-0">السيرة العطرة والنبذة التاريخية</h6>
                                </div>
                                <div class="col-sm-9 text-secondary">
                                    <textarea name="biography" rows="3" class="form-control"
                                              placeholder="اكتب سيرة مختصرة أو مآثر ومحطات تاريخية عن الفرد لتظهر في بطاقته...">{{ old('biography') }}</textarea>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <h6 class="mb-0">صورة شخصية (اختياري)</h6>
                                </div>
                                <div class="col-sm-9 text-secondary">
                                    <input name="photo" type="file" class="form-control" accept="image/*" />
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <h6 class="mb-0">معرض الصور والوثائق التاريخية</h6>
                                </div>
                                <div class="col-sm-9 text-secondary">
                                    <input name="gallery_files[]" type="file" class="form-control" accept="image/*" multiple />
                                    <small class="text-muted">يمكنك اختيار عدة صور أو وثائق تاريخية معاً لعرضها في ألبوم الفرد داخل التطبيق.</small>
                                </div>
                            </div>

                            <div class="row mb-4">
                                <div class="col-sm-3">
                                    <h6 class="mb-0">الترتيب والحالة</h6>
                                </div>
                                <div class="col-sm-4">
                                    <input name="sort_order" type="number" class="form-control"
                                           placeholder="ترتيب الظهور بين الإخوة"
                                           value="{{ old('sort_order') }}" />
                                </div>
                                <div class="col-sm-5">
                                    <select name="status" class="form-select">
                                        <option value="active" selected>ظاهر في التطبيق (Active)</option>
                                        <option value="inactive">مخفي مؤقتاً (Inactive)</option>
                                    </select>
                                </div>
                            </div>

                            <div class="text-end">
                                <button type="submit" class="btn btn-primary px-5">
                                    <i class="bx bx-check"></i> حفظ وإضافة إلى الشجرة
                                </button>
                            </div>

                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function toggleDeceasedFields(show) {
    document.getElementById('deceasedFieldsWrap').style.display = show ? 'block' : 'none';
}

document.addEventListener('DOMContentLoaded', function () {
    if (window.jQuery && jQuery.fn.select2) {
        jQuery('.single-select').select2({
            theme: 'bootstrap-5',
            dir: 'rtl',
            width: '100%'
        });
    }
});
</script>

@endsection
