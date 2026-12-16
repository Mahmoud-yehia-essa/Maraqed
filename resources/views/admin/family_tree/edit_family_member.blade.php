@extends('admin.master_admin')
@section('admin')

<div class="page-breadcrumb d-flex flex-wrap align-items-center justify-content-between mb-3 gap-2">
    <div class="breadcrumb-title pe-3">تعديل بيانات الفرد: {{ $member->full_name }}</div>
    <div class="d-flex gap-2">
        <a href="{{ route('add.family.member', ['parent_id' => $member->id]) }}" class="btn btn-success btn-sm">
            <i class="bx bx-plus"></i> إضافة ابن تحت هذا الاسم
        </a>
        <a href="{{ route('all.family.tree') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bx bx-arrow-back"></i> العودة لشجرة العائلة
        </a>
    </div>
</div>

<div class="container">
    <div class="main-body">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <form action="{{ route('update.family.member') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="id" value="{{ $member->id }}">

                    <div class="card">
                        <div class="card-body p-4">

                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <h6 class="mb-0">الأب / الأصل في الشجرة</h6>
                                </div>
                                <div class="col-sm-9 text-secondary">
                                    <select name="parent_id" class="form-select single-select">
                                        <option value="">— بدون أب (الجذر الرئيسي للشجرة) —</option>
                                        @foreach($members as $m)
                                            <option value="{{ $m->id }}" {{ $member->parent_id == $m->id ? 'selected' : '' }}>
                                                #{{ $m->id }} — {{ $m->full_name }}
                                                @if($m->birth_year) (م {{ $m->birth_year }}) @endif
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <h6 class="mb-0">الاسم الكامل <span class="text-danger">*</span></h6>
                                </div>
                                <div class="col-sm-9 text-secondary">
                                    <input name="full_name" type="text" class="form-control" required
                                           value="{{ old('full_name', $member->full_name) }}" />
                                    @error('full_name') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <h6 class="mb-0">الاسم المختصر</h6>
                                </div>
                                <div class="col-sm-9 text-secondary">
                                    <input name="short_name" type="text" class="form-control"
                                           value="{{ old('short_name', $member->short_name) }}" />
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <h6 class="mb-0">الجنس ونوع الارتباط</h6>
                                </div>
                                <div class="col-sm-5 text-secondary mb-2 mb-sm-0">
                                    <select name="gender" class="form-select">
                                        <option value="male" {{ $member->gender === 'male' ? 'selected' : '' }}>ذكر</option>
                                        <option value="female" {{ $member->gender === 'female' ? 'selected' : '' }}>أنثى</option>
                                    </select>
                                </div>
                                <div class="col-sm-4 text-secondary">
                                    <select name="relation_type" class="form-select">
                                        <option value="child" {{ $member->relation_type === 'child' ? 'selected' : '' }}>ابن / ابنة (تفرع نسبي)</option>
                                        <option value="spouse" {{ $member->relation_type === 'spouse' ? 'selected' : '' }}>زوج / زوجة</option>
                                        <option value="root" {{ $member->relation_type === 'root' ? 'selected' : '' }}>جذر رئيسي</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <h6 class="mb-0">تاريخ الميلاد</h6>
                                </div>
                                <div class="col-sm-9 text-secondary">
                                    <input name="birth_date" type="text" class="form-control"
                                           placeholder="مثال: 1962-06-08 أو 1962"
                                           value="{{ old('birth_date', $member->birth_date) }}" />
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
                                               {{ $member->is_deceased ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold" for="isDeceasedSwitch">
                                            متوفى (رحمه الله)
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div id="deceasedFieldsWrap" style="display: {{ $member->is_deceased ? 'block' : 'none' }};">
                                <div class="row mb-3">
                                    <div class="col-sm-3">
                                        <h6 class="mb-0">تاريخ الوفاة</h6>
                                    </div>
                                    <div class="col-sm-9 text-secondary">
                                        <input name="death_date" type="text" class="form-control"
                                               placeholder="مثال: 2020-10-18 أو 1932"
                                               value="{{ old('death_date', $member->death_date) }}" />
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-sm-3">
                                        <h6 class="mb-0">ملاحظة / لقب / نبذة</h6>
                                    </div>
                                    <div class="col-sm-9 text-secondary">
                                        <textarea name="death_note" rows="2" class="form-control">{{ old('death_note', $member->death_note) }}</textarea>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-sm-3">
                                        <h6 class="mb-0">ربط بمرقد مسجّل</h6>
                                    </div>
                                    <div class="col-sm-9 text-secondary">
                                        <select name="linked_tomb_id" class="form-select single-select">
                                            <option value="">— مطابقة تلقائية ذكية بالاسم أو بدون ربط يدوي —</option>
                                            @foreach($tombs as $t)
                                                <option value="{{ $t->id }}" {{ $member->linked_tomb_id == $t->id ? 'selected' : '' }}>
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
                                        <input type="color" name="branch_color"
                                               class="form-control form-control-color"
                                               value="{{ old('branch_color', $member->branch_color ?: '#2B6466') }}">
                                        @if($childrenCount > 0)
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox"
                                                       name="apply_color_to_descendants" value="1" id="applySubtreeColor">
                                                <label class="form-check-label" for="applySubtreeColor">
                                                    تطبيق هذا اللون على جميع الأبناء والأحفاد المتفرعين منه
                                                </label>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <h6 class="mb-0">الوسام الفخري (اختياري)</h6>
                                </div>
                                <div class="col-sm-9 text-secondary">
                                    <input name="honor_badge" list="honorBadgePresets" type="text" class="form-control"
                                           placeholder="مثال: شهيد الوطن، من رجالات الرعيل الأول..."
                                           value="{{ old('honor_badge', $member->honor_badge) }}" />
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
                                           placeholder="مثال: نوخذة وتاجر، دكتور، مهندس..."
                                           value="{{ old('occupation_or_title', $member->occupation_or_title) }}" />
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <h6 class="mb-0">السيرة العطرة والنبذة التاريخية</h6>
                                </div>
                                <div class="col-sm-9 text-secondary">
                                    <textarea name="biography" rows="3" class="form-control"
                                              placeholder="سيرة مختصرة أو محطات تاريخية تظهر في بطاقة الفرد بالتطبيق...">{{ old('biography', $member->biography) }}</textarea>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <h6 class="mb-0">الصورة الشخصية</h6>
                                </div>
                                <div class="col-sm-9 text-secondary">
                                    @if($member->photo)
                                        <div class="mb-2">
                                            <img src="{{ url('family_tree_photos/' . $member->photo) }}"
                                                 alt="photo" class="rounded-circle border"
                                                 style="width: 64px; height: 64px; object-fit: cover;">
                                        </div>
                                    @endif
                                    <input name="photo" type="file" class="form-control" accept="image/*" />
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-sm-3">
                                    <h6 class="mb-0">معرض الصور والوثائق التاريخية</h6>
                                </div>
                                <div class="col-sm-9 text-secondary">
                                    @if(is_array($member->gallery_images) && count($member->gallery_images) > 0)
                                        <div class="d-flex flex-wrap gap-3 mb-2">
                                            @foreach($member->gallery_images as $gImg)
                                                <div class="text-center border rounded p-1">
                                                    <img src="{{ url('family_tree_photos/' . $gImg) }}"
                                                         alt="gallery" class="rounded d-block mb-1"
                                                         style="width:72px;height:72px;object-fit:cover;">
                                                    <label class="small text-danger" style="cursor:pointer;">
                                                        <input type="checkbox" name="remove_gallery[]" value="{{ $gImg }}"> حذف
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                    <input name="gallery_files[]" type="file" class="form-control" accept="image/*" multiple />
                                    <small class="text-muted">اختر صورة أو أكثر لإضافتها إلى ألبوم الصور والوثائق التاريخية لهذا الفرد.</small>
                                </div>
                            </div>

                            <div class="row mb-4">
                                <div class="col-sm-3">
                                    <h6 class="mb-0">الترتيب والحالة</h6>
                                </div>
                                <div class="col-sm-4">
                                    <input name="sort_order" type="number" class="form-control"
                                           value="{{ old('sort_order', $member->sort_order) }}" />
                                </div>
                                <div class="col-sm-5">
                                    <select name="status" class="form-select">
                                        <option value="active" {{ $member->status === 'active' ? 'selected' : '' }}>ظاهر في التطبيق (Active)</option>
                                        <option value="inactive" {{ $member->status === 'inactive' ? 'selected' : '' }}>مخفي مؤقتاً (Inactive)</option>
                                    </select>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                @if($childrenCount > 0)
                                    <span class="text-muted small">
                                        <i class="bx bx-info-circle"></i> يتفرع تحت هذا الاسم ({{ $childrenCount }}) من الأبناء المباشرين.
                                    </span>
                                @else
                                    <span></span>
                                @endif
                                <button type="submit" class="btn btn-primary px-5">
                                    <i class="bx bx-save"></i> حفظ التعديلات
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
