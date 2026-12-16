@extends('admin.master_admin')
@section('admin')

<div class="page-breadcrumb d-flex flex-wrap align-items-center justify-content-between mb-3 gap-2">
    <div>
        <h4 class="mb-0 fw-bold">أداة المطابقة التلقائية الذكية بين «شجرة العائلة» و«المراقد»</h4>
        <small class="text-muted">فحص الـ {{ $deceasedCount }} متوفى في الشجرة مقابل {{ $totalTombsCount }} مرقد مسجّل في قاعدة البيانات ({{ $alreadyLinkedCount }} مربوط مسبقاً)</small>
    </div>
    <a href="{{ route('all.family.tree') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bx bx-arrow-back"></i> العودة لشجرة العائلة
    </a>
</div>

<div class="card">
    <div class="card-body">
        @if(empty($suggestions))
            <div class="alert alert-info mb-0">
                لا توجد مطابقات مقترحة إضافية حالياً في جدول المقابر، أو لم يتم تسجيل مقابر مطابقة بعد. يمكنك دائماً الربط اليدوي من صفحة تعديل أي فرد.
            </div>
        @else
            <form action="{{ route('apply.tomb.matching.family.tree') }}" method="POST">
                @csrf
                <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 gap-2">
                    <p class="mb-0 text-secondary">
                        تم العثور على <strong>{{ count($suggestions) }}</strong> مطابقة مرشحة بناءً على الاسم الرباعي وسنة الوفاة. حدّد السجلات المطلوبة واضغط «اعتماد الربط المحدد».
                    </p>
                    <button type="submit" class="btn btn-success">
                        <i class="bx bx-link"></i> اعتماد الربط المحدد بنقرة واحدة
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width:44px;">ربط</th>
                                <th>الفرد المتوفى في الشجرة</th>
                                <th>سنة الوفاة بالشجرة</th>
                                <th>المرقد المطابق في الدليل</th>
                                <th>تفاصيل المرقد</th>
                                <th>درجة الثقة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($suggestions as $item)
                                @php
                                    $m = $item['member'];
                                    $t = $item['tomb'];
                                @endphp
                                <tr class="{{ $item['already_same'] ? 'table-success' : '' }}">
                                    <td class="text-center">
                                        <input type="checkbox"
                                               class="form-check-input"
                                               name="matches[{{ $m->id }}]"
                                               value="{{ $t->id }}"
                                               {{ $item['already_same'] ? '' : 'checked' }}>
                                    </td>
                                    <td>
                                        <strong>#{{ $m->id }} — {{ $m->full_name }}</strong>
                                        @if($item['already_same'])
                                            <span class="badge bg-success ms-1">مربوط حالياً</span>
                                        @endif
                                    </td>
                                    <td>{{ $m->death_date ?: ($m->death_year ?: '—') }}</td>
                                    <td><strong>#{{ $t->id }} — {{ $t->Name }}</strong></td>
                                    <td class="small">
                                        {{ $t->TombPlace ?: '—' }}
                                        @if($t->BlockNumber) • قطعة {{ $t->BlockNumber }} @endif
                                        @if($t->TombNumber) • مرقد {{ $t->TombNumber }} @endif
                                        @if($t->DeathDate) • ({{ $t->DeathDate }}) @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $item['confidence'] >= 85 ? 'bg-success' : 'bg-primary' }}">
                                            {{ $item['confidence'] }}%
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </form>
        @endif
    </div>
</div>

@endsection
