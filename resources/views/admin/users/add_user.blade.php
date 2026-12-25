@extends('admin.master_admin')
@section('admin')
@php
    $selectedRole = old('role', 'user');
@endphp

<style>
    .mq-adduser-hero {
        background: linear-gradient(135deg, #0f292e 0%, #19474c 65%, #235d61 100%);
        border-radius: 18px;
        padding: 18px 22px;
        color: #ffffff;
        border-bottom: 3px solid #d4af37;
        box-shadow: 0 10px 26px rgba(15, 41, 46, 0.12);
        margin-bottom: 20px;
    }

    .mq-adduser-hero h4 {
        color: #ffffff !important;
        margin: 0;
        font-weight: 800;
        font-size: 19px;
    }

    .mq-au-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2ecee;
        box-shadow: 0 6px 22px rgba(15, 41, 46, 0.05);
        overflow: hidden;
        margin-bottom: 18px;
    }

    .mq-au-card-header {
        padding: 14px 20px;
        background: #f8fbfb;
        border-bottom: 1px solid #e6eff0;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .mq-au-card-header h6 {
        margin: 0;
        font-weight: 800;
        font-size: 14.5px;
        color: #0f292e !important;
    }

    .mq-au-header-icon {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: #eef6f6;
        color: #0f292e;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }

    .mq-au-card-body {
        padding: 20px 22px;
    }

    .mq-au-label {
        font-weight: 800;
        font-size: 13px;
        color: #1e293b;
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .mq-au-req {
        color: #dc2626;
        font-weight: 800;
        margin-right: 3px;
    }

    .mq-au-input-wrap {
        position: relative;
    }

    .mq-au-input-wrap .mq-au-icon {
        position: absolute;
        top: 50%;
        right: 12px;
        transform: translateY(-50%);
        color: #64748b;
        font-size: 18px;
        pointer-events: none;
        z-index: 2;
    }

    .mq-au-input-wrap.is-ltr .mq-au-icon {
        right: auto;
        left: 12px;
    }

    .mq-au-control {
        height: 43px;
        border-radius: 11px;
        border: 1.4px solid #cfdce0;
        font-size: 14px;
        font-weight: 600;
        color: #0f172a;
        padding-right: 38px;
        transition: all 0.16s ease;
    }

    .mq-au-input-wrap.is-ltr .mq-au-control {
        padding-right: 14px;
        padding-left: 38px;
        direction: ltr;
        text-align: left;
    }

    .mq-au-control:focus {
        border-color: #0f292e;
        box-shadow: 0 0 0 3.5px rgba(15, 41, 46, 0.1);
    }

    .mq-au-control.is-invalid {
        border-color: #dc2626;
        background-image: none;
    }

    /* Interactive Role Cards */
    .mq-role-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    @media (max-width: 575px) {
        .mq-role-grid {
            grid-template-columns: 1fr;
        }
    }

    .mq-role-option {
        position: relative;
        border: 1.6px solid #dce6e8;
        border-radius: 13px;
        padding: 13px 14px;
        cursor: pointer;
        background: #ffffff;
        display: flex;
        align-items: flex-start;
        gap: 11px;
        transition: all 0.18s ease;
    }

    .mq-role-option:hover {
        border-color: #8eb4b8;
        background: #fafdfd;
    }

    .mq-role-option.is-selected[data-role-val="user"] {
        border-color: #0f292e;
        background: linear-gradient(135deg, #f3fafa 0%, #ffffff 100%);
        box-shadow: 0 5px 15px rgba(15, 41, 46, 0.08);
    }

    .mq-role-option.is-selected[data-role-val="admin"] {
        border-color: #d4af37;
        background: linear-gradient(135deg, #fffdf5 0%, #fef8e1 100%);
        box-shadow: 0 5px 15px rgba(212, 175, 55, 0.16);
    }

    .mq-role-badge-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }

    .mq-role-check {
        position: absolute;
        top: 10px;
        left: 10px;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        border: 1.5px solid #cbd5e1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        color: transparent;
        transition: all 0.15s ease;
    }

    .mq-role-option.is-selected .mq-role-check {
        background: #0f292e;
        border-color: #0f292e;
        color: #ffe58f;
    }

    /* Quick Country Code Pills */
    .mq-cc-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        margin-top: 7px;
    }

    .mq-cc-btn {
        border: 1px solid #d5e1e4;
        background: #f8fafc;
        color: #334155;
        border-radius: 999px;
        padding: 2px 9px;
        font-size: 11.5px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.14s ease;
    }

    .mq-cc-btn:hover {
        border-color: #0f292e;
        background: #eef6f6;
        color: #0f292e;
    }

    /* Password Tools */
    .mq-pw-actions {
        position: absolute;
        top: 50%;
        left: 8px;
        transform: translateY(-50%);
        display: inline-flex;
        align-items: center;
        gap: 4px;
        z-index: 3;
    }

    .mq-pw-btn {
        border: none;
        background: #f1f5f9;
        color: #475569;
        border-radius: 7px;
        height: 29px;
        padding: 0 8px;
        font-size: 12px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 3px;
        cursor: pointer;
        transition: all 0.14s ease;
    }

    .mq-pw-btn:hover {
        background: #0f292e;
        color: #ffe58f;
    }

    .mq-pw-meter {
        height: 4px;
        border-radius: 99px;
        background: #e2e8f0;
        overflow: hidden;
        margin-top: 7px;
    }

    .mq-pw-meter-bar {
        height: 100%;
        width: 0%;
        transition: width 0.2s ease, background-color 0.2s ease;
    }

    /* Photo Dropzone & Live Profile Preview */
    .mq-photo-dropzone {
        border: 2px dashed #c8d7da;
        border-radius: 16px;
        padding: 22px 16px;
        text-align: center;
        background: linear-gradient(180deg, #fafdfd 0%, #f4f8f9 100%);
        cursor: pointer;
        transition: all 0.18s ease;
        position: relative;
    }

    .mq-photo-dropzone:hover,
    .mq-photo-dropzone.is-dragover {
        border-color: #d4af37;
        background: #fffdf6;
        transform: translateY(-1px);
    }

    .mq-avatar-preview-ring {
        width: 118px;
        height: 118px;
        margin: 0 auto 12px;
        border-radius: 50%;
        padding: 4px;
        background: linear-gradient(135deg, #0f292e 0%, #d4af37 100%);
        box-shadow: 0 8px 20px rgba(15, 41, 46, 0.15);
        position: relative;
    }

    .mq-avatar-inner {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        background: #eef5f6;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #0f292e;
        font-weight: 800;
        font-size: 34px;
    }

    .mq-avatar-inner img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .mq-live-summary {
        background: linear-gradient(135deg, #0f292e 0%, #19474c 100%);
        border-radius: 14px;
        padding: 15px 16px;
        color: #ffffff;
        border: 1px solid rgba(212, 175, 55, 0.35);
    }

    .mq-submit-btn {
        background: linear-gradient(135deg, #0f292e 0%, #1b4d52 100%);
        color: #ffe58f !important;
        border: 1.5px solid #d4af37;
        border-radius: 12px;
        padding: 10px 26px;
        font-weight: 800;
        font-size: 14.5px;
        box-shadow: 0 6px 16px rgba(15, 41, 46, 0.16);
        transition: all 0.18s ease;
    }

    .mq-submit-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 8px 20px rgba(15, 41, 46, 0.24);
        color: #ffffff !important;
    }
</style>

{{-- 1. Hero Header --}}
<div class="mq-adduser-hero d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3">
        <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
              style="width:46px;height:46px;background:rgba(212,175,55,0.2);color:#ffe58f;border:1.5px solid rgba(212,175,55,0.5);font-size:23px;">
            <i class="bx bx-user-plus"></i>
        </span>
        <div>
            <h4>إضافة مستخدم جديد</h4>
            <small style="color:rgba(255,255,255,0.84);font-size:12.5px;">
                تسجيل عضو جديد في تطبيق مراقد أو مدير للوحة التحكم مع معاينة مباشرة للبطاقة
            </small>
        </div>
    </div>

    <div>
        <a href="{{ route('all.users') }}"
           class="btn btn-sm fw-bold px-3 py-2"
           style="background:rgba(255,255,255,0.14);color:#ffffff;border:1px solid rgba(255,255,255,0.3);border-radius:10px;">
            <i class="bx bx-arrow-back"></i> العودة لقائمة المستخدمين
        </a>
    </div>
</div>

{{-- Validation Summary Alert --}}
@if ($errors->any())
    <div class="alert alert-danger border-0 shadow-sm mb-3" style="border-radius:13px;border-right:4px solid #dc2626 !important;">
        <div class="d-flex align-items-center gap-2 fw-bold mb-1">
            <i class="bx bx-error-circle fs-5"></i>
            <span>يرجى مراجعة الحقول التالية قبل الحفظ:</span>
        </div>
        <ul class="mb-0 ps-3 small fw-bold">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ route('add.user.store') }}" method="POST" enctype="multipart/form-data" id="mqAddUserForm">
    @csrf

    <div class="row g-3">
        {{-- Right / Main Form Column --}}
        <div class="col-lg-8">
            {{-- Card 1: Identity & Role --}}
            <div class="mq-au-card">
                <div class="mq-au-card-header">
                    <span class="mq-au-header-icon"><i class="bx bx-id-card"></i></span>
                    <div>
                        <h6>البيانات الأساسية وصلاحية الحساب</h6>
                        <small class="text-muted" style="font-size:11.5px;">الاسم الكامل وتحديد نوع الحساب داخل المنظومة</small>
                    </div>
                </div>

                <div class="mq-au-card-body">
                    {{-- Full Name --}}
                    <div class="mb-4">
                        <label class="mq-au-label" for="mqInputName">
                            <span>الاسم الكامل <span class="mq-au-req">*</span></span>
                        </label>
                        <div class="mq-au-input-wrap">
                            <i class="bx bx-user mq-au-icon"></i>
                            <input name="Name"
                                   id="mqInputName"
                                   type="text"
                                   required
                                   class="form-control mq-au-control @error('Name') is-invalid @enderror"
                                   value="{{ old('Name') }}"
                                   placeholder="مثال: أحمد محمد جواد معرفي" />
                        </div>
                        @error('Name')
                            <div class="text-danger small fw-bold mt-1"><i class="bx bx-info-circle"></i> {{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Role Selector (Synced with native select[name="role"]) --}}
                    <div>
                        <label class="mq-au-label" for="mqRoleNativeSelect">
                            <span>نوع الحساب والصلاحية</span>
                        </label>

                        <select name="role" id="mqRoleNativeSelect" class="d-none" aria-hidden="true">
                            <option value="user" {{ $selectedRole !== 'admin' ? 'selected' : '' }}>مستخدم</option>
                            <option value="admin" {{ $selectedRole === 'admin' ? 'selected' : '' }}>مدير</option>
                        </select>

                        <div class="mq-role-grid" id="mqRoleCardsWrap">
                            <div class="mq-role-option {{ $selectedRole !== 'admin' ? 'is-selected' : '' }}" data-role-val="user" tabindex="0">
                                <span class="mq-role-check"><i class="bx bx-check"></i></span>
                                <span class="mq-role-badge-icon" style="background:#eef6f6;color:#0f292e;">
                                    <i class="bx bx-mobile-alt"></i>
                                </span>
                                <div>
                                    <div class="fw-bold text-dark" style="font-size:13.5px;">مستخدم التطبيق</div>
                                    <small class="text-muted d-block mt-1" style="font-size:11.5px;line-height:1.5;">
                                        عضو عادي يستخدم تطبيق مراقد عبر رمز التحقق (لا يشترط تعيين كلمة مرور).
                                    </small>
                                </div>
                            </div>

                            <div class="mq-role-option {{ $selectedRole === 'admin' ? 'is-selected' : '' }}" data-role-val="admin" tabindex="0">
                                <span class="mq-role-check"><i class="bx bx-check"></i></span>
                                <span class="mq-role-badge-icon" style="background:#fef3c7;color:#92400e;">
                                    <i class="bx bx-shield-quarter"></i>
                                </span>
                                <div>
                                    <div class="fw-bold text-dark" style="font-size:13.5px;">مدير النظام</div>
                                    <small class="text-muted d-block mt-1" style="font-size:11.5px;line-height:1.5;">
                                        يمتلك صلاحية الدخول الكاملة إلى لوحة التحكم وإدارة البيانات والإشعارات.
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Card 2: Contact & Credentials --}}
            <div class="mq-au-card">
                <div class="mq-au-card-header">
                    <span class="mq-au-header-icon"><i class="bx bx-phone-call"></i></span>
                    <div>
                        <h6>بيانات التواصل وتسجيل الدخول</h6>
                        <small class="text-muted" style="font-size:11.5px;">أرقام الهاتف والبريد الإلكتروني وكلمة المرور الاختيارية</small>
                    </div>
                </div>

                <div class="mq-au-card-body">
                    <div class="row g-3">
                        {{-- Primary Phone (Tel) --}}
                        <div class="col-md-6">
                            <label class="mq-au-label" for="mqInputTel">
                                <span>رقم الهاتف الأساسي <span class="mq-au-req">*</span></span>
                                <small class="text-muted fw-normal" style="font-size:11px;">للدخول والتحقق</small>
                            </label>
                            <div class="mq-au-input-wrap is-ltr">
                                <i class="bx bx-phone mq-au-icon"></i>
                                <input name="Tel"
                                       id="mqInputTel"
                                       type="text"
                                       required
                                       class="form-control mq-au-control @error('Tel') is-invalid @enderror"
                                       value="{{ old('Tel') }}"
                                       placeholder="+96599000000" />
                            </div>
                            @error('Tel')
                                <div class="text-danger small fw-bold mt-1"><i class="bx bx-info-circle"></i> {{ $message }}</div>
                            @enderror

                            <div class="mq-cc-pills" aria-label="مفاتيح الدول السريعة">
                                <button type="button" class="mq-cc-btn" data-cc="+965">🇰🇼 +965</button>
                                <button type="button" class="mq-cc-btn" data-cc="+966">🇸🇦 +966</button>
                                <button type="button" class="mq-cc-btn" data-cc="+973">🇧🇭 +973</button>
                                <button type="button" class="mq-cc-btn" data-cc="+971">🇦🇪 +971</button>
                                <button type="button" class="mq-cc-btn" data-cc="+974">🇶🇦 +974</button>
                                <button type="button" class="mq-cc-btn" data-cc="+968">🇴🇲 +968</button>
                            </div>
                        </div>

                        {{-- Secondary Phone (Tel2) --}}
                        <div class="col-md-6">
                            <label class="mq-au-label" for="mqInputTel2">
                                <span>رقم الهاتف الإضافي (الهاتف 2)</span>
                                <small class="text-muted fw-normal" style="font-size:11px;">اختياري</small>
                            </label>
                            <div class="mq-au-input-wrap is-ltr">
                                <i class="bx bx-mobile mq-au-icon"></i>
                                <input name="Tel2"
                                       id="mqInputTel2"
                                       type="text"
                                       class="form-control mq-au-control @error('Tel2') is-invalid @enderror"
                                       value="{{ old('Tel2') }}"
                                       placeholder="+965..." />
                            </div>
                            @error('Tel2')
                                <div class="text-danger small fw-bold mt-1"><i class="bx bx-info-circle"></i> {{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Email --}}
                        <div class="col-md-6">
                            <label class="mq-au-label" for="mqInputEmail">
                                <span>البريد الإلكتروني</span>
                                <small class="text-muted fw-normal" style="font-size:11px;" id="mqEmailHintTag">اختياري</small>
                            </label>
                            <div class="mq-au-input-wrap is-ltr">
                                <i class="bx bx-envelope mq-au-icon"></i>
                                <input name="email"
                                       id="mqInputEmail"
                                       type="email"
                                       class="form-control mq-au-control @error('email') is-invalid @enderror"
                                       value="{{ old('email') }}"
                                       placeholder="name@example.com" />
                            </div>
                            @error('email')
                                <div class="text-danger small fw-bold mt-1"><i class="bx bx-info-circle"></i> {{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Password --}}
                        <div class="col-md-6">
                            <label class="mq-au-label" for="mqInputPassword">
                                <span>كلمة المرور</span>
                                <small class="fw-bold" style="font-size:11px;color:#64748b;" id="mqPwRoleNote">
                                    اختيارية للعضو العادي
                                </small>
                            </label>
                            <div class="mq-au-input-wrap">
                                <i class="bx bx-lock-alt mq-au-icon"></i>
                                <input autocomplete="new-password"
                                       name="password"
                                       id="mqInputPassword"
                                       type="password"
                                       class="form-control mq-au-control @error('password') is-invalid @enderror"
                                       style="padding-left:118px;direction:ltr;text-align:left;"
                                       placeholder="••••••••" />
                                <div class="mq-pw-actions">
                                    <button type="button" class="mq-pw-btn" id="mqGeneratePwBtn" title="توليد كلمة مرور قوية تلقائياً">
                                        <i class="bx bx-key"></i> توليد
                                    </button>
                                    <button type="button" class="mq-pw-btn" id="mqTogglePwBtn" title="إظهار / إخفاء كلمة المرور">
                                        <i class="bx bx-hide" id="mqTogglePwIcon"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="mq-pw-meter d-none" id="mqPwMeterWrap">
                                <div class="mq-pw-meter-bar" id="mqPwMeterBar"></div>
                            </div>

                            <small class="text-muted d-block mt-1" style="font-size:11.5px;" id="mqPwHelperText">
                                اترك كلمة المرور فارغة إذا كان عضواً عادياً، أو عيّنها إذا كان مديراً للوحة التحكم.
                            </small>
                            @error('password')
                                <div class="text-danger small fw-bold mt-1"><i class="bx bx-info-circle"></i> {{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Left / Photo & Live Card Preview Column --}}
        <div class="col-lg-4">
            <div class="mq-au-card">
                <div class="mq-au-card-header">
                    <span class="mq-au-header-icon"><i class="bx bx-camera"></i></span>
                    <div>
                        <h6>الصورة الشخصية والمعاينة</h6>
                        <small class="text-muted" style="font-size:11.5px;">سحب وإفلات أو اختيار ملف صورة</small>
                    </div>
                </div>

                <div class="mq-au-card-body">
                    {{-- Hidden Native File Input keeping exact name="Photo" & id="image" --}}
                    <input name="Photo"
                           type="file"
                           id="image"
                           class="d-none"
                           accept="image/jpeg,image/png,image/jpg,image/gif" />

                    <div class="mq-photo-dropzone mb-3" id="mqPhotoDropzone" tabindex="0">
                        <div class="mq-avatar-preview-ring">
                            <div class="mq-avatar-inner" id="mqAvatarPreviewBox">
                                <span id="mqAvatarInitials"><i class="bx bx-user"></i></span>
                                <img id="showImage" src="" alt="Preview" class="d-none" />
                            </div>
                        </div>

                        <div class="fw-bold text-dark mb-1" style="font-size:13.5px;" id="mqPhotoStatusLabel">
                            اضغط لاختيار صورة أو اسحبها هنا
                        </div>
                        <small class="text-muted d-block" style="font-size:11.5px;">
                            الصيغ المدعومة: JPG, PNG, GIF
                        </small>

                        <div class="mt-2 d-none" id="mqClearPhotoWrap">
                            <button type="button" class="btn btn-sm btn-outline-danger fw-bold px-3" id="mqClearPhotoBtn" style="border-radius:8px;font-size:12px;">
                                <i class="bx bx-trash"></i> إزالة الصورة المختارة
                            </button>
                        </div>
                    </div>

                    @error('Photo')
                        <div class="text-danger small fw-bold mb-3"><i class="bx bx-info-circle"></i> {{ $message }}</div>
                    @enderror

                    {{-- Live Member Card Preview --}}
                    <div class="mq-live-summary">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="small fw-bold" style="color:#ffe58f;">
                                <i class="bx bx-id-card align-middle"></i> معاينة بطاقة الحساب
                            </span>
                            <span class="badge rounded-pill px-2 py-1" id="mqPreviewRoleBadge"
                                  style="background:rgba(255,255,255,0.16);color:#ffffff;font-size:11px;">
                                مستخدم
                            </span>
                        </div>

                        <div class="fw-bold text-truncate mb-1" style="font-size:15px;" id="mqPreviewName">
                            الاسم الكامل سيظهر هنا...
                        </div>

                        <div class="small d-flex align-items-center gap-2 mb-1" style="color:rgba(255,255,255,0.85);">
                            <i class="bx bx-phone" style="color:#ffe58f;"></i>
                            <span dir="ltr" id="mqPreviewTel">—</span>
                        </div>

                        <div class="small d-flex align-items-center gap-2 text-truncate" style="color:rgba(255,255,255,0.78);">
                            <i class="bx bx-envelope" style="color:#ffe58f;"></i>
                            <span dir="ltr" class="text-truncate" id="mqPreviewEmail">—</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Submit Actions Card --}}
            <div class="mq-au-card">
                <div class="mq-au-card-body d-grid gap-2">
                    <button type="submit" class="btn mq-submit-btn" id="mqSubmitUserBtn">
                        <i class="bx bx-check-circle fs-5 align-middle me-1"></i>
                        إضافة مستخدم جديد
                    </button>
                    <a href="{{ route('all.users') }}" class="btn btn-light border fw-bold text-secondary py-2" style="border-radius:11px;font-size:13.5px;">
                        إلغاء والعودة
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const formEl = document.getElementById('mqAddUserForm');
    const nameInput = document.getElementById('mqInputName');
    const telInput = document.getElementById('mqInputTel');
    const emailInput = document.getElementById('mqInputEmail');
    const pwInput = document.getElementById('mqInputPassword');
    const roleSelect = document.getElementById('mqRoleNativeSelect');
    const roleCards = document.querySelectorAll('.mq-role-option[data-role-val]');

    const pwRoleNote = document.getElementById('mqPwRoleNote');
    const pwHelperText = document.getElementById('mqPwHelperText');
    const emailHintTag = document.getElementById('mqEmailHintTag');
    const togglePwBtn = document.getElementById('mqTogglePwBtn');
    const togglePwIcon = document.getElementById('mqTogglePwIcon');
    const generatePwBtn = document.getElementById('mqGeneratePwBtn');
    const pwMeterWrap = document.getElementById('mqPwMeterWrap');
    const pwMeterBar = document.getElementById('mqPwMeterBar');

    const fileInput = document.getElementById('image');
    const dropzone = document.getElementById('mqPhotoDropzone');
    const showImage = document.getElementById('showImage');
    const avatarInitials = document.getElementById('mqAvatarInitials');
    const photoStatusLabel = document.getElementById('mqPhotoStatusLabel');
    const clearPhotoWrap = document.getElementById('mqClearPhotoWrap');
    const clearPhotoBtn = document.getElementById('mqClearPhotoBtn');

    const previewName = document.getElementById('mqPreviewName');
    const previewTel = document.getElementById('mqPreviewTel');
    const previewEmail = document.getElementById('mqPreviewEmail');
    const previewRoleBadge = document.getElementById('mqPreviewRoleBadge');
    const submitBtn = document.getElementById('mqSubmitUserBtn');

    function syncLivePreview() {
        const nameVal = (nameInput.value || '').trim();
        const telVal = (telInput.value || '').trim();
        const emailVal = (emailInput.value || '').trim();
        const roleVal = roleSelect.value;

        previewName.textContent = nameVal !== '' ? nameVal : 'الاسم الكامل سيظهر هنا...';
        previewTel.textContent = telVal !== '' ? telVal : '—';
        previewEmail.textContent = emailVal !== '' ? emailVal : '—';

        if (nameVal !== '') {
            const parts = nameVal.split(/\s+/);
            const firstChar = parts[0] ? parts[0].charAt(0) : '';
            avatarInitials.textContent = firstChar;
        } else {
            avatarInitials.innerHTML = '<i class="bx bx-user"></i>';
        }

        if (roleVal === 'admin') {
            previewRoleBadge.textContent = 'مدير النظام';
            previewRoleBadge.style.background = '#d4af37';
            previewRoleBadge.style.color = '#091c20';
            pwRoleNote.textContent = 'موصى بها بشدة للمدير';
            pwRoleNote.style.color = '#b45309';
            emailHintTag.textContent = 'مطلوب لدخول لوحة التحكم';
            emailHintTag.className = 'fw-bold text-warning-emphasis';
            pwHelperText.textContent = 'عيّن كلمة المرور والبريد الإلكتروني ليتمكن المدير من تسجيل الدخول إلى لوحة التحكم.';
        } else {
            previewRoleBadge.textContent = 'مستخدم';
            previewRoleBadge.style.background = 'rgba(255,255,255,0.16)';
            previewRoleBadge.style.color = '#ffffff';
            pwRoleNote.textContent = 'اختيارية للعضو العادي';
            pwRoleNote.style.color = '#64748b';
            emailHintTag.textContent = 'اختياري';
            emailHintTag.className = 'text-muted fw-normal';
            pwHelperText.textContent = 'اترك كلمة المرور فارغة إذا كان عضواً عادياً يدخل برقم الهاتف.';
        }
    }

    // Role Card Selection
    roleCards.forEach(function (card) {
        card.addEventListener('click', function () {
            const val = card.getAttribute('data-role-val') || 'user';
            roleSelect.value = val;
            roleCards.forEach(function (c) {
                c.classList.toggle('is-selected', c.getAttribute('data-role-val') === val);
            });
            syncLivePreview();
        });

        card.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                card.click();
            }
        });
    });

    // Quick Country Code Prefix Buttons
    document.querySelectorAll('.mq-cc-btn[data-cc]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const cc = btn.getAttribute('data-cc') || '+965';
            let cur = (telInput.value || '').trim();
            cur = cur.replace(/^\+\d{1,3}/, '').replace(/^00\d{1,3}/, '').trim();
            telInput.value = cc + cur;
            telInput.focus();
            syncLivePreview();
        });
    });

    // Show / Hide Password
    if (togglePwBtn) {
        togglePwBtn.addEventListener('click', function () {
            const isHidden = pwInput.type === 'password';
            pwInput.type = isHidden ? 'text' : 'password';
            togglePwIcon.className = isHidden ? 'bx bx-show' : 'bx bx-hide';
        });
    }

    // Update Password Strength Bar
    function updatePasswordMeter() {
        const val = pwInput.value || '';
        if (!val) {
            pwMeterWrap.classList.add('d-none');
            return;
        }
        pwMeterWrap.classList.remove('d-none');
        let score = 0;
        if (val.length >= 6) score += 30;
        if (val.length >= 10) score += 25;
        if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score += 25;
        if (/\d/.test(val) || /[^A-Za-z0-9]/.test(val)) score += 20;

        pwMeterBar.style.width = Math.min(100, score) + '%';
        if (score < 45) pwMeterBar.style.backgroundColor = '#ef4444';
        else if (score < 75) pwMeterBar.style.backgroundColor = '#f59e0b';
        else pwMeterBar.style.backgroundColor = '#10b981';
    }

    // Generate Strong Password
    if (generatePwBtn) {
        generatePwBtn.addEventListener('click', function () {
            const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789@#$!';
            let generated = '';
            for (let i = 0; i < 12; i++) {
                generated += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            pwInput.value = generated;
            pwInput.type = 'text';
            togglePwIcon.className = 'bx bx-show';
            updatePasswordMeter();

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(generated).then(function () {
                    if (window.toastr) window.toastr.info('تم توليد ونسخ كلمة المرور إلى الحافظة');
                }).catch(function () {});
            }
        });
    }

    pwInput.addEventListener('input', updatePasswordMeter);
    nameInput.addEventListener('input', syncLivePreview);
    telInput.addEventListener('input', syncLivePreview);
    emailInput.addEventListener('input', syncLivePreview);

    // Photo Preview & Drag-and-Drop
    function previewSelectedFile(file) {
        if (!file) return;
        if (!file.type || file.type.indexOf('image/') !== 0) {
            if (window.toastr) window.toastr.warning('يرجى اختيار ملف صورة صالح');
            return;
        }
        const reader = new FileReader();
        reader.onload = function (ev) {
            showImage.src = ev.target.result;
            showImage.classList.remove('d-none');
            avatarInitials.classList.add('d-none');
            photoStatusLabel.textContent = file.name;
            clearPhotoWrap.classList.remove('d-none');
        };
        reader.readAsDataURL(file);
    }

    dropzone.addEventListener('click', function (e) {
        if (e.target.closest('#mqClearPhotoBtn')) return;
        fileInput.click();
    });

    fileInput.addEventListener('change', function () {
        const file = (fileInput.files && fileInput.files[0]) ? fileInput.files[0] : null;
        if (file) previewSelectedFile(file);
    });

    dropzone.addEventListener('dragover', function (e) {
        e.preventDefault();
        dropzone.classList.add('is-dragover');
    });

    dropzone.addEventListener('dragleave', function () {
        dropzone.classList.remove('is-dragover');
    });

    dropzone.addEventListener('drop', function (e) {
        e.preventDefault();
        dropzone.classList.remove('is-dragover');
        const files = e.dataTransfer ? e.dataTransfer.files : null;
        if (files && files.length > 0) {
            try {
                const dt = new DataTransfer();
                dt.items.add(files[0]);
                fileInput.files = dt.files;
            } catch (err) {}
            previewSelectedFile(files[0]);
        }
    });

    if (clearPhotoBtn) {
        clearPhotoBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            fileInput.value = '';
            showImage.src = '';
            showImage.classList.add('d-none');
            avatarInitials.classList.remove('d-none');
            photoStatusLabel.textContent = 'اضغط لاختيار صورة أو اسحبها هنا';
            clearPhotoWrap.classList.add('d-none');
        });
    }

    // Prevent Double Submission
    formEl.addEventListener('submit', function () {
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1 align-middle"></span> جاري الحفظ...';
        }
    });

    syncLivePreview();
});
</script>
@endsection
