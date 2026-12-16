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
                                <th>الإجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($filteredMembers as $item)
                                @php
                                    $parentObj = $item->parent_id ? ($memberById[$item->parent_id] ?? null) : null;
                                    $directKidsCount = isset($childrenByParent[$item->id]) ? count($childrenByParent[$item->id]) : 0;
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
                                    <td>
                                        <div class="d-flex gap-1 flex-wrap">
                                            <a href="{{ route('add.family.member', ['parent_id' => $item->id]) }}"
                                               class="btn btn-sm btn-success"
                                               title="إضافة ابن تحت هذا الاسم">
                                                <i class="bx bx-plus"></i>
                                            </a>
                                            <a href="{{ route('edit.family.member', $item->id) }}"
                                               class="btn btn-sm btn-info text-white"
                                               title="تعديل">
                                                <i class="fa fa-pencil"></i>
                                            </a>
                                            @if($item->status === 'active')
                                                <a href="{{ route('inactive.family.member', $item->id) }}"
                                                   class="btn btn-sm btn-primary"
                                                   title="إخفاء">
                                                    <i class="fa-solid fa-eye"></i>
                                                </a>
                                            @else
                                                <a href="{{ route('active.family.member', $item->id) }}"
                                                   class="btn btn-sm btn-warning"
                                                   title="إظهار">
                                                    <i class="fa-solid fa-eye-slash"></i>
                                                </a>
                                            @endif
                                            <a href="{{ route('delete.family.member', $item->id) }}"
                                               class="btn btn-sm btn-danger"
                                               id="delete"
                                               title="حذف">
                                                <i class="fa fa-trash"></i>
                                            </a>
                                        </div>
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
</script>

@endsection
