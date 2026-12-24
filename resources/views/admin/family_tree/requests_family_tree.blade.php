@extends('admin.master_admin')
@section('admin')

<div class="page-breadcrumb d-flex flex-wrap align-items-center justify-content-between mb-3 gap-2">
    <div>
        <h4 class="mb-0 fw-bold">طلبات تحديث الشجرة وإضافة المواليد</h4>
        <small class="text-muted">مراجعة واعتماد الاقتراحات المرسلة من أفراد العائلة عبر التطبيق</small>
    </div>
    <a href="{{ route('all.family.tree') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bx bx-arrow-back"></i> العودة لشجرة العائلة
    </a>
</div>

<div class="card">
    <div class="card-body">
        <div class="d-flex flex-wrap gap-2 mb-4">
            <a href="{{ route('requests.family.tree', ['status' => 'pending']) }}"
               class="btn {{ $statusFilter === 'pending' ? 'btn-warning' : 'btn-outline-warning' }}">
                قيد المراجعة ({{ $counts['pending'] }})
            </a>
            <a href="{{ route('requests.family.tree', ['status' => 'approved']) }}"
               class="btn {{ $statusFilter === 'approved' ? 'btn-success' : 'btn-outline-success' }}">
                تم اعتمادها ({{ $counts['approved'] }})
            </a>
            <a href="{{ route('requests.family.tree', ['status' => 'rejected']) }}"
               class="btn {{ $statusFilter === 'rejected' ? 'btn-danger' : 'btn-outline-danger' }}">
                مرفوضة ({{ $counts['rejected'] }})
            </a>
        </div>

        @if($requests->isEmpty())
            <div class="alert alert-light border text-center py-4 mb-0">
                <i class="bx bx-check-shield fs-2 text-success d-block mb-2"></i>
                لا توجد طلبات في هذا القسم حالياً.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>نوع الطلب</th>
                            <th>الأصل / الفرد المرتبط</th>
                            <th>البيانات المقترحة</th>
                            <th>مقدّم الطلب</th>
                            <th>التاريخ</th>
                            <th>الإجراء</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $highlightId = (int) request('highlight', 0); @endphp
                        @foreach($requests as $req)
                            <tr id="tree-req-{{ $req->id }}" style="{{ $highlightId === (int) $req->id ? 'background-color: #fffbeb; box-shadow: inset 4px 0 0 #d4af37;' : '' }}">
                                <td>{{ $req->id }}</td>
                                <td>
                                    @if($req->request_type === 'new_child')
                                        <span class="badge bg-primary">إضافة مولود / فرع جديد</span>
                                    @else
                                        <span class="badge bg-info text-dark">تحديث بيانات / سيرة</span>
                                    @endif
                                </td>
                                <td>
                                    @if($req->targetMember)
                                        <strong>#{{ $req->targetMember->id }} — {{ $req->targetMember->full_name }}</strong>
                                    @else
                                        <span class="text-muted">— غير محدد —</span>
                                    @endif
                                </td>
                                <td>
                                    @if($req->proposed_full_name)
                                        <div><strong>الاسم:</strong> {{ $req->proposed_full_name }}</div>
                                    @endif
                                    @if($req->proposed_birth_date)
                                        <div class="small"><strong>الميلاد:</strong> {{ $req->proposed_birth_date }}</div>
                                    @endif
                                    @if($req->proposed_is_deceased || $req->proposed_death_date)
                                        <div class="small text-warning"><strong>الوفاة:</strong> {{ $req->proposed_death_date ?: 'متوفى' }}</div>
                                    @endif
                                    @if($req->proposed_honor_badge)
                                        <div class="small"><span class="badge bg-warning text-dark">وسام: {{ $req->proposed_honor_badge }}</span></div>
                                    @endif
                                    @if($req->proposed_occupation)
                                        <div class="small"><strong>اللقب/المهنة:</strong> {{ $req->proposed_occupation }}</div>
                                    @endif
                                    @if($req->proposed_biography)
                                        <div class="small text-muted mt-1">{{ $req->proposed_biography }}</div>
                                    @endif
                                    @if($req->proposed_photo)
                                        @php
                                            $attUrl = url('family_tree_photos/' . $req->proposed_photo);
                                            $attExt = strtolower(pathinfo($req->proposed_photo, PATHINFO_EXTENSION));
                                            $isImgAtt = in_array($attExt, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'heic', 'heif'], true);
                                        @endphp
                                        <div class="mt-2">
                                            @if($isImgAtt)
                                                <a href="{{ $attUrl }}" target="_blank" class="d-inline-flex align-items-center gap-2 text-decoration-none">
                                                    <img src="{{ $attUrl }}"
                                                         alt="proposed" class="rounded border"
                                                         style="width:56px;height:56px;object-fit:cover;">
                                                    <span class="badge bg-light text-dark border">
                                                        <i class="bx bx-show"></i> معاينة الصورة
                                                    </span>
                                                </a>
                                            @else
                                                <a href="{{ $attUrl }}" target="_blank" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
                                                    <i class="bx {{ $attExt === 'pdf' ? 'bxs-file-pdf text-danger' : 'bxs-file-doc text-primary' }} fs-5"></i>
                                                    <span>معاينة الوثيقة المرفقة ({{ strtoupper($attExt ?: 'DOC') }})</span>
                                                </a>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-bold">{{ $req->requester_name }}</div>
                                    @if($req->requester_phone)
                                        <div class="small text-muted" dir="ltr">{{ $req->requester_phone }}</div>
                                    @endif
                                    @if($req->requester_note)
                                        <div class="small text-secondary mt-1">{{ $req->requester_note }}</div>
                                    @endif
                                </td>
                                <td class="small text-muted">
                                    {{ optional($req->created_at)->format('Y-m-d H:i') }}
                                </td>
                                <td>
                                    <div class="d-flex flex-column gap-1">
                                        @if($req->status === 'pending')
                                            <form action="{{ route('approve.family.tree.request', $req->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="btn btn-success btn-sm w-100">
                                                    <i class="bx bx-check"></i> اعتماد وإضافة فوراً
                                                </button>
                                            </form>
                                            <form action="{{ route('reject.family.tree.request', $req->id) }}" method="POST"
                                                  onsubmit="return confirm('هل تريد رفض هذا الطلب؟');">
                                                @csrf
                                                <button type="submit" class="btn btn-outline-warning text-dark btn-sm w-100">
                                                    <i class="bx bx-x"></i> رفض
                                                </button>
                                            </form>
                                        @elseif($req->status === 'approved')
                                            <span class="badge bg-success py-2">معتمد</span>
                                        @else
                                            <span class="badge bg-danger py-2">مرفوض</span>
                                        @endif

                                        <form action="{{ route('delete.family.tree.request', $req->id) }}"
                                              method="POST"
                                              class="mq-delete-req-form"
                                              data-req-id="{{ $req->id }}"
                                              data-req-status="{{ $req->status }}"
                                              data-req-name="{{ $req->proposed_full_name ?: ($req->targetMember->full_name ?? $req->requester_name) }}">
                                            @csrf
                                            <button type="button"
                                                    class="btn btn-outline-danger btn-sm w-100 mq-delete-req-btn"
                                                    title="حذف الطلب نهائياً">
                                                <i class="bx bx-trash"></i> حذف
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.mq-delete-req-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const form = btn.closest('.mq-delete-req-form');
            if (!form) return;

            const reqId = form.getAttribute('data-req-id') || '';
            const reqName = form.getAttribute('data-req-name') || '';
            const reqStatus = form.getAttribute('data-req-status') || '';

            const approvedNote = reqStatus === 'approved'
                ? '<div style="margin-top:8px;font-size:12.5px;color:#475569;">ملاحظة: حذف سجل الطلب لن يؤثر على بيانات الفرد المعتمدة مسبقاً في شجرة العائلة.</div>'
                : '';

            if (window.Swal && typeof window.Swal.fire === 'function') {
                window.Swal.fire({
                    title: 'تأكيد الحذف النهائي',
                    html:
                        '<div style="direction:rtl;font-size:14.5px;line-height:1.7;">' +
                            '<div style="color:#b91c1c;font-weight:700;">تنبيه: سيتم حذف هذا الطلب نهائياً ولا يمكن التراجع عنه أو استرجاعه لاحقاً!</div>' +
                            (reqName ? '<div style="margin-top:6px;color:#1e293b;">الطلب #' + reqId + ' — <strong>' + reqName.replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</strong></div>' : '') +
                            approvedNote +
                        '</div>',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'نعم، احذف نهائياً',
                    cancelButtonText: 'إلغاء',
                    focusCancel: true
                }).then(function (result) {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            } else {
                if (window.confirm('تنبيه: سيتم حذف الطلب #' + reqId + ' نهائياً ولا يمكن استرجاعه. هل أنت متأكد من المتابعة؟')) {
                    form.submit();
                }
            }
        });
    });
});
</script>

@endsection
