@extends('admin.master_admin')
@section('admin')
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>

<div class="col-lg-12">
    <div class="card border-0 shadow-sm" style="border-radius: 16px;">
        <div class="card-body p-4">

            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 pb-3 border-bottom">
                <div>
                    <h5 class="mb-1 fw-bold" style="color: #11212B;">
                        <i class="bx bx-mobile-alt text-warning me-1"></i>
                        إدارة إصدارات التطبيق وإعدادات التحديث (iOS & Android)
                    </h5>
                    <p class="text-muted small mb-0">
                        يتعرّف السيرفر تلقائياً على نوع جهاز المستخدم، فيُرسل <strong>إصدار الآيفون</strong> لأجهزة iPhone/iPad ويُرسل <strong>إصدار الأندرويد</strong> لأجهزة Android بشكل مستقل دون أي تعارض بين المتجرين.
                    </p>
                </div>
            </div>

            {{-- Display Success Message --}}
            @if(session('success') || session('message'))
                <div class="alert alert-success d-flex align-items-center gap-2">
                    <i class="bx bx-check-circle fs-5"></i>
                    <span>{{ session('success') ?? session('message') }}</span>
                </div>
            @endif

            {{-- Display Validation Errors --}}
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('update.versions.store') }}">
                @csrf

                <div class="row g-3 mb-4">
                    {{-- iOS Version Card --}}
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 h-100" style="background: #F8FAFB; border: 1px solid #DCE5E7;">
                            <label class="form-label fw-bold d-flex align-items-center gap-2 mb-2" style="color: #11212B;">
                                <i class="bx bxl-apple fs-4"></i>
                                <span>إصدار الآيفون الحالي (iOS - App Store)</span>
                            </label>
                            <input type="text"
                                   dir="ltr"
                                   class="form-control text-start @error('ios_version') is-invalid @enderror"
                                   name="ios_version"
                                   placeholder="2.0"
                                   value="{{ old('ios_version', $appVersion->ios_version ?? $appVersion->version) }}">
                            <small class="text-muted d-block mt-1">
                                مثال: <code dir="ltr">2.0</code> — يطابق رقم الإصدار المرفوع على App Store Connect.
                            </small>
                            @error('ios_version')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    {{-- Android Version Card --}}
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 h-100" style="background: #F6FBF8; border: 1px solid #CBE4D6;">
                            <label class="form-label fw-bold d-flex align-items-center gap-2 mb-2" style="color: #14442E;">
                                <i class="bx bxl-android fs-4 text-success"></i>
                                <span>إصدار الأندرويد الحالي (Android - Google Play)</span>
                            </label>
                            <input type="text"
                                   dir="ltr"
                                   class="form-control text-start @error('android_version') is-invalid @enderror"
                                   name="android_version"
                                   placeholder="2.0.0"
                                   value="{{ old('android_version', $appVersion->android_version ?? $appVersion->version) }}">
                            <small class="text-muted d-block mt-1">
                                مثال: <code dir="ltr">2.0.0</code> — يُرسل لأجهزة الأندرويد فقط (كما يتعامل تطبيق الأندرويد مع <code dir="ltr">2.0</code> و <code dir="ltr">2.0.0</code> كإصدار واحد).
                            </small>
                            @error('android_version')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-sm-3">
                        <h6 class="mb-0">رابط التطبيق على App Store</h6>
                    </div>
                    <div class="col-sm-9 text-secondary">
                        <input type="text" dir="ltr" class="form-control text-start @error('ios') is-invalid @enderror"
                               name="ios" value="{{ old('ios', $appVersion->ios) }}">
                        @error('ios')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-sm-3">
                        <h6 class="mb-0">رابط التطبيق على Google Play</h6>
                    </div>
                    <div class="col-sm-9 text-secondary">
                        <input type="text" dir="ltr" class="form-control text-start @error('android') is-invalid @enderror"
                               name="android" value="{{ old('android', $appVersion->android) }}">
                        @error('android')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-sm-3">
                        <h6 class="mb-0">رسالة / وصف التحديث</h6>
                    </div>
                    <div class="col-sm-9 text-secondary">
                        <textarea name="des" class="form-control @error('des') is-invalid @enderror"
                                  id="input11" placeholder="اكتب نص رسالة التنبيه عند توفر تحديث جديد..." rows="3">{{ old('des', $appVersion->des) }}</textarea>
                        @error('des')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-sm-3">
                        <h6 class="mb-0">التحديث في التطبيق إلزامي؟</h6>
                    </div>
                    <div class="col-sm-9 text-secondary">
                        <select name="update_required" class="form-select" aria-label="التحديث إلزامي">
                            <option value="yes" {{ old('update_required', $appVersion->update_required) == 'yes' ? 'selected' : '' }}>نعم</option>
                            <option value="no" {{ old('update_required', $appVersion->update_required) == 'no' ? 'selected' : '' }}>لا</option>
                        </select>
                        @error('update_required') <span class="text-danger small">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-sm-3">
                        <h6 class="mb-0">هل تسجيل الدخول إلزامي؟</h6>
                    </div>
                    <div class="col-sm-9 text-secondary">
                        <select name="app_type" class="form-select" aria-label="تسجيل الدخول إلزامي">
                            <option value="yes" {{ old('app_type', $appVersion->app_type) == 'yes' ? 'selected' : '' }}>نعم</option>
                            <option value="no" {{ old('app_type', $appVersion->app_type) == 'no' ? 'selected' : '' }}>لا</option>
                        </select>
                        @error('app_type') <span class="text-danger small">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-3"></div>
                    <div class="col-sm-9 text-secondary">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bx bx-save me-1"></i> حفظ وتحديث الإصدارات
                        </button>
                    </div>
                </div>

            </form>
        </div>
    </div>
</div>
@endsection
