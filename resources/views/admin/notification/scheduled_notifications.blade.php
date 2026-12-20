@extends('admin.master_admin')
@section('admin')

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h4 class="mb-0 fw-bold" style="color:#0f292e;">إدارة الإشعارات المجدولة</h4>
        <small class="text-muted">جدولة التنبيهات وإشعارات الدعاء للإرسال التلقائي مع تحكم كامل بالوقت والإيقاف</small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bx bx-home-alt"></i> الرئيسية
        </a>
        <a href="{{ route('all.notification') }}" class="btn btn-outline-dark btn-sm">
            <i class="bx bx-list-ul"></i> سجل الإشعارات المرسلة
        </a>
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('scheduled.notifications', ['status' => 'all']) }}"
       class="btn btn-sm {{ ($filter ?? 'all') === 'all' ? 'btn-dark' : 'btn-outline-secondary' }}">
        الكل ({{ $counts['all'] ?? 0 }})
    </a>
    <a href="{{ route('scheduled.notifications', ['status' => 'pending']) }}"
       class="btn btn-sm {{ ($filter ?? '') === 'pending' ? 'btn-success' : 'btn-outline-success' }}">
        مجدولة نشطة ({{ $counts['pending'] ?? 0 }})
    </a>
    <a href="{{ route('scheduled.notifications', ['status' => 'paused']) }}"
       class="btn btn-sm {{ ($filter ?? '') === 'paused' ? 'btn-warning text-dark fw-bold' : 'btn-outline-warning text-dark' }}">
        متوقفة مؤقتاً ({{ $counts['paused'] ?? 0 }})
    </a>
    <a href="{{ route('scheduled.notifications', ['status' => 'sent']) }}"
       class="btn btn-sm {{ ($filter ?? '') === 'sent' ? 'btn-secondary' : 'btn-outline-secondary' }}">
        تم إرسالها تلقائياً ({{ $counts['sent'] ?? 0 }})
    </a>
</div>

@include('admin.notification.partials.scheduled_panel', [
    'scheduledNotifications' => $scheduledNotifications,
    'isDashboardWidget' => false,
])

@endsection
