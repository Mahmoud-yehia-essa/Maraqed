@extends('admin.master_admin')
@section('admin')

<style>
.ft-li { margin-bottom: 7px; list-style: none; }
.ft-row { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; padding:7px 10px; border-radius:8px; border:1px solid #e2e8f0; border-right-width:5px; background:#fff; gap:6px; }
.ft-inactive { background:#f8fafc; opacity:0.72; }
.ft-info { display:flex; align-items:center; gap:7px; flex-wrap:wrap; font-size:13.5px; }
.ft-actions { display:flex; align-items:center; gap:4px; }
.ft-dot-spacer { display:inline-block; width:26px; text-align:center; color:#94a3b8; }
.ft-swatch { display:inline-block; width:11px; height:11px; border-radius:50%; }
.ft-female { background:#d63384; color:#fff; }
.ft-alive { background:#e8f7ee; color:#198754; border:1px solid #b7ebcd; }
.ft-children-ul { list-style:none; padding-right:20px; margin-top:7px; margin-right:12px; border-right:2px dashed #cbd5e1; }

/* Inline Family Tree Photo Cell & Instant Editor */
.ft-photo-td {
    width: 78px;
    text-align: center;
    vertical-align: middle;
}

.ft-photo-widget {
    position: relative;
    width: 56px;
    height: 56px;
    margin: 0 auto;
    border-radius: 11px;
    transition: all 0.18s ease;
}

.ft-photo-widget.has-photo {
    border: 1.5px solid #c9d8da;
    background: #ffffff;
    box-shadow: 0 3px 9px rgba(15, 41, 46, 0.1);
}

.ft-photo-widget.has-photo:hover {
    border-color: #d4af37;
    transform: translateY(-1px);
    box-shadow: 0 6px 14px rgba(15, 41, 46, 0.16);
}

.ft-photo-thumb {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 9.5px;
    cursor: pointer;
    display: block;
}

.ft-photo-cam-btn {
    position: absolute;
    bottom: -5px;
    left: -5px;
    width: 23px;
    height: 23px;
    border-radius: 50%;
    background: #0f292e;
    color: #ffe58f;
    border: 1.5px solid #ffffff;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.22);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    padding: 0;
    cursor: pointer;
    transition: transform 0.15s ease, background 0.15s ease;
    z-index: 2;
}

.ft-photo-cam-btn:hover {
    background: #d4af37;
    color: #091a1e;
    transform: scale(1.1);
}

.ft-photo-widget.no-photo {
    border: 1.5px dashed #cbd5e1;
    background: #f8fafc;
    color: #64748b;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 1px;
    cursor: pointer;
}

.ft-photo-widget.no-photo:hover {
    border-color: #17464a;
    border-style: solid;
    background: #eef6f6;
    color: #0f292e;
}

.ft-photo-widget.no-photo i {
    font-size: 19px;
    line-height: 1;
}

.ft-photo-widget.no-photo span {
    font-size: 9.5px;
    font-weight: 700;
}

.ft-photo-widget.is-dragover {
    border: 2px solid #d4af37 !important;
    background: #fef9e7 !important;
    transform: scale(1.06);
}

.ft-photo-widget.is-uploading::after {
    content: '';
    position: absolute;
    inset: 0;
    border-radius: 10px;
    background: rgba(15, 41, 46, 0.68);
    z-index: 3;
}

.ft-photo-spinner {
    position: absolute;
    inset: 0;
    display: none;
    align-items: center;
    justify-content: center;
    color: #ffe58f;
    font-size: 20px;
    z-index: 4;
}

.ft-photo-widget.is-uploading .ft-photo-spinner {
    display: flex;
}

.ft-photo-saved-flash {
    animation: ftPhotoSavedPulse 1.1s ease;
}

@keyframes ftPhotoSavedPulse {
    0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.65); }
    70% { box-shadow: 0 0 0 9px rgba(16, 185, 129, 0); }
    100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
}

#ftQuickPhotoModal .modal-title {
    color: #ffffff !important;
}

/* Unified Fixed Equal-Size Action Dock in Table */
.ft-action-td {
    width: 158px;
    min-width: 158px;
    text-align: center;
    vertical-align: middle;
    white-space: nowrap;
}

.ft-action-dock {
    display: inline-grid;
    grid-template-columns: repeat(4, 32px);
    gap: 5px;
    padding: 4px 5px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 11px;
    align-items: center;
    justify-content: center;
    vertical-align: middle;
}

.ft-act-btn {
    position: relative;
    width: 32px;
    height: 32px;
    min-width: 32px;
    max-width: 32px;
    padding: 0;
    margin: 0;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 16.5px;
    line-height: 1;
    text-decoration: none !important;
    border: 1px solid transparent;
    box-sizing: border-box;
    transition: transform 0.15s ease, background-color 0.15s ease, color 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
}

.ft-act-btn i {
    line-height: 1;
    display: block;
}

.ft-act-btn.ft-act-add {
    background: #ecfdf5;
    color: #059669;
    border-color: #a7f3d0;
}
.ft-act-btn.ft-act-add:hover {
    background: #059669;
    color: #ffffff;
    border-color: #059669;
    transform: translateY(-1px);
    box-shadow: 0 3px 8px rgba(5, 150, 105, 0.26);
}

.ft-act-btn.ft-act-edit {
    background: #eff6ff;
    color: #0284c7;
    border-color: #bae6fd;
}
.ft-act-btn.ft-act-edit:hover {
    background: #0284c7;
    color: #ffffff;
    border-color: #0284c7;
    transform: translateY(-1px);
    box-shadow: 0 3px 8px rgba(2, 132, 199, 0.26);
}

.ft-act-btn.ft-act-vis {
    background: #eef2ff;
    color: #4f46e5;
    border-color: #c7d2fe;
}
.ft-act-btn.ft-act-vis:hover {
    background: #4f46e5;
    color: #ffffff;
    border-color: #4f46e5;
    transform: translateY(-1px);
    box-shadow: 0 3px 8px rgba(79, 70, 229, 0.26);
}

.ft-act-btn.ft-act-vis-off {
    background: #fffbeb;
    color: #d97706;
    border-color: #fde68a;
}
.ft-act-btn.ft-act-vis-off:hover {
    background: #d97706;
    color: #ffffff;
    border-color: #d97706;
    transform: translateY(-1px);
    box-shadow: 0 3px 8px rgba(217, 119, 6, 0.26);
}

.ft-act-btn.ft-act-del {
    background: #fff1f2;
    color: #e11d48;
    border-color: #fecdd3;
}
.ft-act-btn.ft-act-del:hover {
    background: #e11d48;
    color: #ffffff;
    border-color: #e11d48;
    transform: translateY(-1px);
    box-shadow: 0 3px 8px rgba(225, 29, 72, 0.26);
}

.ft-act-btn[data-ft-tip]::after {
    content: attr(data-ft-tip);
    position: absolute;
    bottom: calc(100% + 6px);
    left: 50%;
    transform: translateX(-50%) translateY(3px);
    background: #0f292e;
    color: #ffe58f;
    font-size: 10.5px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 6px;
    white-space: nowrap;
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
    box-shadow: 0 4px 10px rgba(15, 41, 46, 0.22);
    transition: opacity 0.14s ease, transform 0.14s ease, visibility 0.14s ease;
    z-index: 25;
}

.ft-act-btn[data-ft-tip]:hover::after {
    opacity: 1;
    visibility: visible;
    transform: translateX(-50%) translateY(0);
}
</style>

<!--breadcrumb-->
<div class="page-breadcrumb d-flex flex-wrap align-items-center justify-content-between mb-3 gap-2">
    <div>
        <h4 class="mb-0 fw-bold">{{ $setting->tree_title }}</h4>
        <small class="text-muted">{{ $setting->tree_subtitle }}</small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('add.family.member') }}" class="btn btn-primary">
            <i class="bx bx-user-plus"></i> إضافة فرد جديد
        </a>
        <a href="{{ route('requests.family.tree') }}" class="btn btn-warning">
            <i class="bx bx-bell"></i> طلبات التحديث
            @if(!empty($stats['pending_requests']))
                <span class="badge bg-danger ms-1">{{ $stats['pending_requests'] }}</span>
            @endif
        </a>
        <a href="{{ route('tomb.matching.family.tree') }}" class="btn btn-outline-primary">
            <i class="bx bx-link"></i> مطابقة المراقد تلقائياً
        </a>
        <a href="{{ route('export.family.tree.excel') }}" class="btn btn-outline-success">
            <i class="bx bx-spreadsheet"></i> تصدير Excel
        </a>
        <a href="{{ route('settings.family.tree') }}" class="btn btn-outline-dark">
            <i class="bx bx-cog"></i> الإعدادات واستيراد Excel
        </a>
    </div>
</div>
<!--end breadcrumb-->

<!-- Stats Row -->
<div class="row row-cols-1 row-cols-md-4 g-3 mb-4">
    <div class="col">
        <div class="card radius-10 border-start border-0 border-4 border-primary mb-0">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <p class="mb-1 text-secondary">إجمالي أفراد الشجرة</p>
                    <h4 class="my-1 text-primary fw-bold">{{ $stats['total'] }}</h4>
                </div>
                <div class="widgets-icons-2 rounded-circle bg-gradient-scooter text-white">
                    <i class="bx bx-git-branch"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card radius-10 border-start border-0 border-4 border-success mb-0">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <p class="mb-1 text-secondary">الأحياء (حفظهم الله)</p>
                    <h4 class="my-1 text-success fw-bold">{{ $stats['living'] }}</h4>
                </div>
                <div class="widgets-icons-2 rounded-circle bg-gradient-ohhappiness text-white">
                    <i class="bx bx-user-check"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card radius-10 border-start border-0 border-4 border-warning mb-0">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <p class="mb-1 text-secondary">المتوفون (رحمهم الله)</p>
                    <h4 class="my-1 text-warning fw-bold">{{ $stats['deceased'] }}</h4>
                </div>
                <div class="widgets-icons-2 rounded-circle bg-gradient-blooker text-white">
                    <i class="bx bx-book-heart"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card radius-10 border-start border-0 border-4 border-info mb-0">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <p class="mb-1 text-secondary">عمق الأجيال المتفرعة</p>
                    <h4 class="my-1 text-info fw-bold">{{ $stats['generations'] }} أجيال</h4>
                </div>
                <div class="widgets-icons-2 rounded-circle bg-gradient-blues text-white">
                    <i class="bx bx-sitemap"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <ul class="nav nav-tabs nav-primary mb-3" role="tablist">
            <li class="nav-item" role="presentation">
                <a class="nav-link {{ $filter === 'all' ? 'active' : '' }}" data-bs-toggle="tab" href="#treeExplorerTab" role="tab">
                    <div class="d-flex align-items-center gap-1">
                        <i class="bx bx-git-branch font-18"></i>
                        <span>العرض الشجري التفاعلي</span>
                    </div>
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link {{ $filter !== 'all' ? 'active' : '' }}" data-bs-toggle="tab" href="#tableExplorerTab" role="tab">
                    <div class="d-flex align-items-center gap-1">
                        <i class="bx bx-table font-18"></i>
                        <span>جدول البحث الشامل ({{ $filteredMembers->count() }})</span>
                    </div>
                </a>
            </li>
        </ul>

        <div class="tab-content py-2">
            <!-- TAB 1: Interactive Collapsible Tree -->
            <div class="tab-pane fade {{ $filter === 'all' ? 'show active' : '' }}" id="treeExplorerTab" role="tabpanel">
                <div class="row g-2 align-items-center mb-3">
                    <div class="col-md-6">
                        <input type="text"
                               id="ftTreeSearchInput"
                               class="form-control"
                               placeholder="ابحث بالاسم داخل الشجرة التفاعلية لفتح فرعه مباشرة..."
                               oninput="filterInteractiveTree(this.value)">
                    </div>
                    <div class="col-md-6 d-flex gap-2 justify-content-md-end">
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="expandAllFtBranches(true)">
                            <i class="bx bx-expand"></i> توسيع كل الفروع
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="expandAllFtBranches(false)">
                            <i class="bx bx-collapse"></i> طي الفروع
                        </button>
                    </div>
                </div>

                <ul class="list-unstyled pe-0" id="ftRootList">
                    @foreach($roots as $rootNode)
                        @include('admin.family_tree.partials.tree_node_item', [
                            'node' => $rootNode,
                            'childrenByParent' => $childrenByParent,
                            'depth' => 0,
                        ])
                    @endforeach
                </ul>
            </div>

            <!-- TAB 2: Full Searchable DataTable -->
            <div class="tab-pane fade {{ $filter !== 'all' ? 'show active' : '' }}" id="tableExplorerTab" role="tabpanel">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <a href="{{ route('all.family.tree', ['filter' => 'all']) }}"
                       class="btn btn-sm {{ $filter === 'all' ? 'btn-dark' : 'btn-outline-dark' }}">
                        الكل ({{ $stats['total'] }})
                    </a>
                    <a href="{{ route('all.family.tree', ['filter' => 'living']) }}"
                       class="btn btn-sm {{ $filter === 'living' ? 'btn-success' : 'btn-outline-success' }}">
                        الأحياء ({{ $stats['living'] }})
                    </a>
                    <a href="{{ route('all.family.tree', ['filter' => 'deceased']) }}"
                       class="btn btn-sm {{ $filter === 'deceased' ? 'btn-warning' : 'btn-outline-warning' }}">
                        المتوفون ({{ $stats['deceased'] }})
                    </a>
                    <a href="{{ route('all.family.tree', ['filter' => 'inactive']) }}"
                       class="btn btn-sm {{ $filter === 'inactive' ? 'btn-danger' : 'btn-outline-danger' }}">
                        المخفيون
                    </a>
                </div>

                <div class="table-responsive">
                    <table id="example" class="table table-striped table-bordered align-middle" style="width:100%">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>الاسم الكامل</th>
                                <th>الأب / الأصل في الشجرة</th>
                                <th>تاريخ الميلاد</th>
                                <th>الحالة / تاريخ الوفاة</th>
                                <th>اللون</th>
                                <th>الأبناء</th>
                                <th class="text-center" style="width:158px;">الإجراء</th>
                                <th class="text-center">الصورة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($filteredMembers as $item)
                                @php
                                    $parentObj = $item->parent_id ? ($memberById[$item->parent_id] ?? null) : null;
                                    $directKidsCount = isset($childrenByParent[$item->id]) ? count($childrenByParent[$item->id]) : 0;
                                    $hasMemberPhoto = !empty($item->photo) && is_file(public_path('family_tree_photos/' . $item->photo));
                                    $memberPhotoUrl = $hasMemberPhoto ? url('family_tree_photos/' . $item->photo) : '';
                                @endphp
                                <tr>
                                    <td>{{ $item->id }}</td>
                                    <td>
                                        <strong>{{ $item->full_name }}</strong>
                                        @if($item->relation_type === 'spouse')
                                            <span class="badge bg-warning text-dark ms-1">زوج</span>
                                        @endif
                                        @if($item->death_note)
                                            <br><small class="text-muted">{{ $item->death_note }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        @if($parentObj)
                                            {{ $parentObj->full_name }}
                                        @else
                                            <span class="badge bg-dark">الجذر الرئيسي للشجرة</span>
                                        @endif
                                    </td>
                                    <td>{{ $item->birth_date ?: '—' }}</td>
                                    <td>
                                        @if($item->is_deceased)
                                            <span class="badge bg-secondary">
                                                {{ $item->death_date ? 'متوفى: ' . $item->death_date : 'متوفى (رحمه الله)' }}
                                            </span>
                                        @else
                                            <span class="badge bg-success">حي</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="d-inline-block rounded-circle border"
                                              style="width: 22px; height: 22px; background-color: {{ $item->branch_color ?: '#2B6466' }};"
                                              title="{{ $item->branch_color }}"></span>
                                    </td>
                                    <td>{{ $directKidsCount }}</td>
                                    <td class="ft-action-td">
                                        <div class="ft-action-dock">
                                            <a href="{{ route('add.family.member', ['parent_id' => $item->id]) }}"
                                               class="ft-act-btn ft-act-add"
                                               data-ft-tip="إضافة ابن"
                                               aria-label="إضافة ابن تحت هذا الاسم">
                                                <i class="bx bx-plus"></i>
                                            </a>
                                            <a href="{{ route('edit.family.member', $item->id) }}"
                                               class="ft-act-btn ft-act-edit"
                                               data-ft-tip="تعديل"
                                               aria-label="تعديل">
                                                <i class="bx bx-edit-alt"></i>
                                            </a>
                                            @if($item->status === 'active')
                                                <a href="{{ route('inactive.family.member', $item->id) }}"
                                                   class="ft-act-btn ft-act-vis"
                                                   data-ft-tip="إخفاء"
                                                   aria-label="إخفاء">
                                                    <i class="bx bx-show"></i>
                                                </a>
                                            @else
                                                <a href="{{ route('active.family.member', $item->id) }}"
                                                   class="ft-act-btn ft-act-vis-off"
                                                   data-ft-tip="إظهار"
                                                   aria-label="إظهار">
                                                    <i class="bx bx-hide"></i>
                                                </a>
                                            @endif
                                            <a href="{{ route('delete.family.member', $item->id) }}"
                                               class="ft-act-btn ft-act-del"
                                               id="delete"
                                               data-ft-tip="حذف"
                                               aria-label="حذف">
                                                <i class="bx bx-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                    <td class="ft-photo-td"
                                        data-ft-photo-td="{{ $item->id }}"
                                        data-member-name="{{ $item->full_name }}"
                                        data-photo-url="{{ $memberPhotoUrl }}"
                                        data-order="{{ $hasMemberPhoto ? 1 : 0 }}">
                                        @if($hasMemberPhoto)
                                            <div class="ft-photo-widget has-photo" data-ft-drop-zone="{{ $item->id }}">
                                                <img src="{{ $memberPhotoUrl }}"
                                                     alt="{{ $item->full_name }}"
                                                     class="ft-photo-thumb"
                                                     loading="lazy"
                                                     data-ft-open-modal="{{ $item->id }}"
                                                     title="اضغط لمعاينة أو تعديل صورة {{ $item->full_name }}">
                                                <button type="button"
                                                        class="ft-photo-cam-btn"
                                                        data-ft-pick-photo="{{ $item->id }}"
                                                        title="تغيير الصورة مباشرة">
                                                    <i class="bx bx-camera"></i>
                                                </button>
                                                <span class="ft-photo-spinner"><i class="bx bx-loader-alt bx-spin"></i></span>
                                            </div>
                                        @else
                                            <div class="ft-photo-widget no-photo"
                                                 data-ft-pick-photo="{{ $item->id }}"
                                                 data-ft-drop-zone="{{ $item->id }}"
                                                 title="اضغط لرفع صورة لـ {{ $item->full_name }} (أو اسحب الصورة هنا)">
                                                <i class="bx bx-image-add"></i>
                                                <span>صورة</span>
                                                <span class="ft-photo-spinner"><i class="bx bx-loader-alt bx-spin"></i></span>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Hidden Shared File Input for 1-Click Inline Photo Upload --}}
<input type="file" id="ftSharedPhotoInput" class="d-none" accept="image/jpeg,image/png,image/webp,image/gif">

{{-- In-Page Photo Preview & Quick Replace/Remove Modal --}}
<div class="modal fade" id="ftQuickPhotoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:430px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius:18px;overflow:hidden;">
            <div class="modal-header text-white" style="background:linear-gradient(135deg,#0d262b 0%,#1b5155 100%);border-bottom:2.5px solid #d4af37;">
                <div class="min-w-0">
                    <h6 class="modal-title fw-bold mb-0 text-truncate" id="ftModalMemberName" style="color:#ffffff !important;font-size:15.5px;">
                        الصورة الشخصية
                    </h6>
                    <small style="color:rgba(255,255,255,0.84);font-size:11.5px;">معاينة وتعديل الصورة مباشرة في نفس الصفحة</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-4 border bg-light overflow-hidden"
                     style="width:220px;height:220px;box-shadow:0 8px 22px rgba(15,41,46,0.12);">
                    <img id="ftModalPreviewImg" src="" alt="preview" style="width:100%;height:100%;object-fit:cover;">
                </div>

                <div class="d-flex justify-content-center gap-2">
                    <button type="button"
                            class="btn btn-sm fw-bold px-3 py-2"
                            id="ftModalChangeBtn"
                            style="background:#0f292e;color:#ffe58f;border-radius:10px;">
                        <i class="bx bx-camera"></i> تغيير الصورة
                    </button>
                    <button type="button"
                            class="btn btn-sm btn-outline-danger fw-bold px-3 py-2"
                            id="ftModalDeleteBtn"
                            style="border-radius:10px;">
                        <i class="bx bx-trash"></i> حذف الصورة
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleFtBranch(btn) {
    const li = btn.closest('.ft-li');
    const ul = li ? li.querySelector(':scope > .ft-children-ul') : null;
    if (!ul) return;
    const icon = btn.querySelector('i');
    const isHidden = ul.style.display === 'none';
    ul.style.display = isHidden ? 'block' : 'none';
    if (icon) {
        icon.className = isHidden ? 'bx bx-minus' : 'bx bx-plus';
    }
}

function expandAllFtBranches(expand) {
    document.querySelectorAll('#ftRootList .ft-children-ul').forEach(ul => {
        ul.style.display = expand ? 'block' : 'none';
    });
    document.querySelectorAll('#ftRootList .ft-toggle-btn i').forEach(icon => {
        icon.className = expand ? 'bx bx-minus' : 'bx bx-plus';
    });
}

function filterInteractiveTree(query) {
    const q = (query || '').trim().toLowerCase();
    const items = document.querySelectorAll('#ftRootList .ft-li');
    if (!q) {
        items.forEach(li => {
            li.style.display = '';
        });
        return;
    }

    items.forEach(li => {
        const name = li.getAttribute('data-name') || '';
        const hasMatchingDescendant = Array.from(li.querySelectorAll('.ft-li'))
            .some(sub => (sub.getAttribute('data-name') || '').includes(q));
        if (name.includes(q) || hasMatchingDescendant) {
            li.style.display = '';
            const ul = li.querySelector(':scope > .ft-children-ul');
            if (ul && hasMatchingDescendant) {
                ul.style.display = 'block';
                const btnIcon = li.querySelector(':scope > div .ft-toggle-btn i');
                if (btnIcon) btnIcon.className = 'bx bx-minus';
            }
        } else {
            li.style.display = 'none';
        }
    });
}

document.addEventListener('DOMContentLoaded', function () {
    const CSRF_TOKEN = @json(csrf_token());
    const BASE_MEMBER_URL = @json(url('/family-member'));
    const tableEl = document.getElementById('example');
    const fileInputEl = document.getElementById('ftSharedPhotoInput');
    const modalEl = document.getElementById('ftQuickPhotoModal');
    const modalNameEl = document.getElementById('ftModalMemberName');
    const modalImgEl = document.getElementById('ftModalPreviewImg');
    const modalChangeBtn = document.getElementById('ftModalChangeBtn');
    const modalDeleteBtn = document.getElementById('ftModalDeleteBtn');

    if (!tableEl || !fileInputEl) return;

    let activeMemberId = null;
    let activeTdEl = null;

    function getPhotoModal() {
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

    function notify(type, msg) {
        if (window.toastr && typeof window.toastr[type] === 'function') {
            window.toastr.options = { closeButton: true, progressBar: true, positionClass: 'toast-top-left', rtl: true };
            window.toastr[type](msg);
        } else {
            alert(msg);
        }
    }

    function buildPhotoCellInnerHtml(memberId, memberName, photoUrl) {
        if (photoUrl) {
            return (
                '<div class="ft-photo-widget has-photo ft-photo-saved-flash" data-ft-drop-zone="' + memberId + '">' +
                    '<img src="' + esc(photoUrl) + '" alt="' + esc(memberName) + '" class="ft-photo-thumb" ' +
                         'data-ft-open-modal="' + memberId + '" title="اضغط لمعاينة أو تعديل صورة ' + esc(memberName) + '">' +
                    '<button type="button" class="ft-photo-cam-btn" data-ft-pick-photo="' + memberId + '" title="تغيير الصورة مباشرة">' +
                        '<i class="bx bx-camera"></i>' +
                    '</button>' +
                    '<span class="ft-photo-spinner"><i class="bx bx-loader-alt bx-spin"></i></span>' +
                '</div>'
            );
        }
        return (
            '<div class="ft-photo-widget no-photo" data-ft-pick-photo="' + memberId + '" data-ft-drop-zone="' + memberId + '" ' +
                 'title="اضغط لرفع صورة لـ ' + esc(memberName) + ' (أو اسحب الصورة هنا)">' +
                '<i class="bx bx-image-add"></i>' +
                '<span>صورة</span>' +
                '<span class="ft-photo-spinner"><i class="bx bx-loader-alt bx-spin"></i></span>' +
            '</div>'
        );
    }

    function updateTablePhotoCell(td, memberId, photoUrl) {
        if (!td) return;
        const memberName = td.getAttribute('data-member-name') || '';
        td.setAttribute('data-photo-url', photoUrl || '');
        td.setAttribute('data-order', photoUrl ? '1' : '0');
        td.innerHTML = buildPhotoCellInnerHtml(memberId, memberName, photoUrl);

        // Keep DataTables internal cell cache synchronized across pagination & search
        try {
            if (window.jQuery && window.jQuery.fn.DataTable && window.jQuery.fn.DataTable.isDataTable('#example')) {
                window.jQuery('#example').DataTable().cell(td).invalidate();
            }
        } catch (e) {}
    }

    function uploadPhotoFile(memberId, td, file) {
        if (!file || !memberId) return;
        if (!file.type || file.type.indexOf('image/') !== 0) {
            notify('warning', 'يرجى اختيار ملف صورة صالح (JPG, PNG, WEBP).');
            return;
        }
        if (file.size > 6 * 1024 * 1024) {
            notify('warning', 'حجم الصورة يجب ألا يتجاوز 6 ميجابايت.');
            return;
        }

        const widget = td ? td.querySelector('.ft-photo-widget') : null;
        if (widget) widget.classList.add('is-uploading');
        if (modalChangeBtn) modalChangeBtn.disabled = true;

        const formData = new FormData();
        formData.append('photo', file);

        fetch(BASE_MEMBER_URL + '/' + memberId + '/quick-photo', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData,
            credentials: 'same-origin'
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (widget) widget.classList.remove('is-uploading');
            if (modalChangeBtn) modalChangeBtn.disabled = false;

            if (data && data.status) {
                updateTablePhotoCell(td, memberId, data.photo_url);
                if (modalImgEl && String(activeMemberId) === String(memberId)) {
                    modalImgEl.src = data.photo_url;
                }
                notify('success', data.message || 'تم تحديث الصورة بنجاح');
            } else {
                notify('error', (data && data.message) ? data.message : 'تعذّر رفع الصورة');
            }
        })
        .catch(function () {
            if (widget) widget.classList.remove('is-uploading');
            if (modalChangeBtn) modalChangeBtn.disabled = false;
            notify('error', 'تعذّر الاتصال بالخادم أثناء رفع الصورة');
        });
    }

    // Event Delegation on #example so every DataTable page & search filter works seamlessly
    tableEl.addEventListener('click', function (e) {
        const pickTrigger = e.target.closest('[data-ft-pick-photo]');
        if (pickTrigger) {
            e.preventDefault();
            e.stopPropagation();
            activeMemberId = pickTrigger.getAttribute('data-ft-pick-photo');
            activeTdEl = pickTrigger.closest('[data-ft-photo-td]');
            fileInputEl.value = '';
            fileInputEl.click();
            return;
        }

        const previewTrigger = e.target.closest('[data-ft-open-modal]');
        if (previewTrigger) {
            e.preventDefault();
            const td = previewTrigger.closest('[data-ft-photo-td]');
            if (!td) return;
            activeMemberId = previewTrigger.getAttribute('data-ft-open-modal');
            activeTdEl = td;
            const photoUrl = td.getAttribute('data-photo-url') || previewTrigger.getAttribute('src') || '';
            const memberName = td.getAttribute('data-member-name') || 'الصورة الشخصية';

            if (modalNameEl) modalNameEl.textContent = memberName;
            if (modalImgEl) modalImgEl.src = photoUrl;
            const bsModal = getPhotoModal();
            if (bsModal) bsModal.show();
        }
    });

    // Direct Drag & Drop onto any row's photo box
    tableEl.addEventListener('dragover', function (e) {
        const zone = e.target.closest('[data-ft-drop-zone]');
        if (!zone) return;
        e.preventDefault();
        zone.classList.add('is-dragover');
    });

    tableEl.addEventListener('dragleave', function (e) {
        const zone = e.target.closest('[data-ft-drop-zone]');
        if (zone) zone.classList.remove('is-dragover');
    });

    tableEl.addEventListener('drop', function (e) {
        const zone = e.target.closest('[data-ft-drop-zone]');
        if (!zone) return;
        e.preventDefault();
        zone.classList.remove('is-dragover');
        const file = (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) ? e.dataTransfer.files[0] : null;
        if (!file) return;
        const memberId = zone.getAttribute('data-ft-drop-zone');
        const td = zone.closest('[data-ft-photo-td]');
        activeMemberId = memberId;
        activeTdEl = td;
        uploadPhotoFile(memberId, td, file);
    });

    fileInputEl.addEventListener('change', function () {
        const file = (fileInputEl.files && fileInputEl.files[0]) ? fileInputEl.files[0] : null;
        if (!file || !activeMemberId) return;
        uploadPhotoFile(activeMemberId, activeTdEl, file);
    });

    if (modalChangeBtn) {
        modalChangeBtn.addEventListener('click', function () {
            if (!activeMemberId) return;
            fileInputEl.value = '';
            fileInputEl.click();
        });
    }

    if (modalDeleteBtn) {
        modalDeleteBtn.addEventListener('click', function () {
            if (!activeMemberId) return;
            const memberName = activeTdEl ? (activeTdEl.getAttribute('data-member-name') || '') : '';
            if (!window.confirm('هل تريد حذف الصورة الشخصية لـ «' + memberName + '»؟')) {
                return;
            }
            modalDeleteBtn.disabled = true;

            fetch(BASE_MEMBER_URL + '/' + activeMemberId + '/delete-photo', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                modalDeleteBtn.disabled = false;
                if (data && data.status) {
                    updateTablePhotoCell(activeTdEl, activeMemberId, '');
                    const bsModal = getPhotoModal();
                    if (bsModal) bsModal.hide();
                    notify('info', data.message || 'تم حذف الصورة');
                } else {
                    notify('error', (data && data.message) ? data.message : 'تعذّر حذف الصورة');
                }
            })
            .catch(function () {
                modalDeleteBtn.disabled = false;
                notify('error', 'تعذّر الاتصال بالخادم');
            });
        });
    }
});
</script>

@endsection
