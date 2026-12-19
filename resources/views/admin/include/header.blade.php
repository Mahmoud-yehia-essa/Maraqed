@php
    $bellData = $adminBell ?? \App\Http\Controllers\AdminBellController::buildBellPayload();
    $unreadCount = (int) ($bellData['unread_count'] ?? 0);
    $totalPending = (int) ($bellData['total_pending'] ?? 0);
    $totalTreePending = (int) ($bellData['total_tree_pending'] ?? 0);
    $newBabyCount = (int) ($bellData['new_baby_count'] ?? 0);
    $inactiveUsersCount = (int) ($bellData['inactive_users_count'] ?? 0);
    $bellItems = $bellData['items'] ?? [];
    $authUser = Auth()->user();
    $adminDisplayName = $authUser ? ($authUser->Name ?: ($authUser->fname ?: 'مدير النظام')) : 'مدير النظام';
    $adminEmail = $authUser ? ($authUser->email ?: '') : '';
    $adminPhotoUrl = ($authUser && !empty($authUser->Photo) && $authUser->Photo !== 'non')
        ? url('users/' . $authUser->Photo)
        : url('no_image.jpg');
@endphp

<style>
    /* Maraqed Executive Admin Notification Bell */
    .mq-bell-nav-item {
        position: relative;
        display: flex;
        align-items: center;
    }

    .mq-bell-trigger {
        position: relative;
        width: 44px !important;
        height: 44px !important;
        border-radius: 12px !important;
        background: #f4f7f7;
        border: 1px solid #e2e8ea;
        color: #0f292e !important;
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        transition: all 0.22s ease;
        padding: 0 !important;
    }

    .mq-bell-trigger:hover,
    .mq-bell-trigger:focus,
    .mq-bell-trigger[aria-expanded="true"] {
        background: #0f292e !important;
        border-color: #0f292e !important;
        color: #d4af37 !important;
        box-shadow: 0 4px 12px rgba(15, 41, 46, 0.16);
    }

    .mq-bell-trigger i {
        font-size: 22px;
        line-height: 1;
    }

    .mq-bell-trigger.has-unread i {
        animation: mqBellSwing 2.8s ease-in-out infinite;
        transform-origin: top center;
    }

    .mq-bell-trigger.ring-now i {
        animation: mqBellRingBurst 0.85s ease-in-out 2;
        transform-origin: top center;
    }

    @keyframes mqBellSwing {
        0%, 82%, 100% { transform: rotate(0deg); }
        86% { transform: rotate(13deg); }
        90% { transform: rotate(-11deg); }
        94% { transform: rotate(7deg); }
        97% { transform: rotate(-4deg); }
    }

    @keyframes mqBellRingBurst {
        0%, 100% { transform: rotate(0deg); }
        20% { transform: rotate(18deg); }
        40% { transform: rotate(-16deg); }
        60% { transform: rotate(12deg); }
        80% { transform: rotate(-8deg); }
    }

    .mq-bell-badge {
        position: absolute;
        top: -5px;
        right: -5px;
        min-width: 21px;
        height: 21px;
        padding: 0 5px;
        border-radius: 999px;
        background: linear-gradient(135deg, #ef4444, #dc2626);
        color: #ffffff;
        font-size: 11px;
        font-weight: 800;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 2px solid #ffffff;
        box-shadow: 0 2px 6px rgba(220, 38, 38, 0.4);
        pointer-events: none;
    }

    .mq-bell-pending-dot {
        position: absolute;
        top: -2px;
        right: -2px;
        width: 11px;
        height: 11px;
        border-radius: 50%;
        background: #d4af37;
        border: 2px solid #ffffff;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.2);
        pointer-events: none;
    }

    .mq-bell-dropdown-menu {
        width: 410px;
        max-width: calc(100vw - 20px);
        border: 1px solid rgba(15, 41, 46, 0.12) !important;
        border-radius: 16px !important;
        padding: 0 !important;
        overflow: hidden;
        box-shadow: 0 18px 42px rgba(15, 41, 46, 0.2) !important;
        background: #ffffff;
        margin-top: 10px !important;
        direction: rtl;
        text-align: right;
    }

    .topbar .navbar .mq-bell-dropdown-menu::after {
        display: none !important;
    }

    .mq-bell-head {
        background: linear-gradient(135deg, #0f292e 0%, #1b4d52 100%);
        color: #ffffff;
        padding: 14px 16px 12px;
        border-bottom: 2px solid rgba(212, 175, 55, 0.45);
    }

    .mq-bell-head-title {
        font-size: 15px;
        font-weight: 800;
        color: #ffffff;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 7px;
    }

    .mq-bell-head-title i {
        color: #d4af37;
        font-size: 18px;
    }

    .mq-bell-head-sub {
        font-size: 11.5px;
        color: rgba(255, 255, 255, 0.8);
        margin-top: 3px;
    }

    .mq-bell-mark-btn {
        background: rgba(212, 175, 55, 0.16);
        border: 1px solid rgba(212, 175, 55, 0.45);
        color: #f6e08d;
        font-size: 11px;
        font-weight: 700;
        padding: 4px 9px;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.18s ease;
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        gap: 3px;
    }

    .mq-bell-mark-btn:hover:not(:disabled) {
        background: #d4af37;
        color: #0f292e;
    }

    .mq-bell-mark-btn:disabled {
        opacity: 0.42;
        cursor: default;
    }

    .mq-bell-clear-btn {
        background: rgba(239, 68, 68, 0.16);
        border: 1px solid rgba(248, 113, 113, 0.45);
        color: #fecaca;
        font-size: 11px;
        font-weight: 700;
        padding: 4px 9px;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.18s ease;
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        gap: 3px;
    }

    .mq-bell-clear-btn:hover:not(:disabled) {
        background: #dc2626;
        border-color: #dc2626;
        color: #ffffff;
    }

    .mq-bell-clear-btn:disabled {
        opacity: 0.42;
        cursor: default;
    }

    .mq-bell-tabs {
        display: flex;
        align-items: center;
        gap: 5px;
        padding: 9px 12px;
        background: #f8fafb;
        border-bottom: 1px solid #e9eef0;
    }

    .mq-bell-tab {
        flex: 1 1 auto;
        border: 1px solid #dce4e7;
        background: #ffffff;
        color: #334155;
        font-size: 11.5px;
        font-weight: 700;
        padding: 5px 8px;
        border-radius: 9px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        transition: all 0.16s ease;
    }

    .mq-bell-tab:hover {
        border-color: #1b4d52;
        color: #0f292e;
    }

    .mq-bell-tab.active {
        background: #0f292e;
        border-color: #0f292e;
        color: #ffffff;
    }

    .mq-bell-tab-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 18px;
        height: 18px;
        padding: 0 5px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 800;
        background: #eef2f4;
        color: #0f292e;
    }

    .mq-bell-tab.active .mq-bell-tab-count {
        background: #d4af37;
        color: #0f292e;
    }

    .mq-bell-list {
        max-height: 375px;
        overflow-y: auto;
        overscroll-behavior: contain;
        background: #ffffff;
    }

    .mq-bell-list::-webkit-scrollbar {
        width: 6px;
    }

    .mq-bell-list::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 999px;
    }

    .mq-bell-item {
        padding: 12px 14px;
        border-bottom: 1px solid #eef2f4;
        display: flex;
        align-items: flex-start;
        gap: 11px;
        transition: background 0.18s ease, opacity 0.2s ease, transform 0.2s ease;
        position: relative;
    }

    .mq-bell-item.is-removing {
        opacity: 0;
        transform: translateX(-24px);
        pointer-events: none;
    }

    .mq-bell-item:last-child {
        border-bottom: none;
    }

    .mq-bell-item:hover {
        background: #f8fafc;
    }

    .mq-bell-item.is-unread {
        background: #fffdf6;
        box-shadow: inset -3px 0 0 #d4af37;
    }

    .mq-bell-item.is-unread:hover {
        background: #fef9e7;
    }

    .mq-bell-avatar {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        overflow: hidden;
        border: 1px solid rgba(0, 0, 0, 0.06);
    }

    .mq-bell-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .mq-bell-avatar.type-baby {
        background: linear-gradient(135deg, #fef3c7, #fde68a);
        color: #92400e;
        border-color: #f59e0b;
    }

    .mq-bell-avatar.type-tree {
        background: #e6f4f1;
        color: #0f5132;
        border-color: #a7f3d0;
    }

    .mq-bell-avatar.type-user {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }

    .mq-bell-body {
        flex: 1 1 auto;
        min-width: 0;
    }

    .mq-bell-top-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 3px;
    }

    .mq-bell-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 10.5px;
        font-weight: 800;
        padding: 2px 8px;
        border-radius: 999px;
    }

    .mq-bell-pill.pill-baby {
        background: #fef3c7;
        color: #92400e;
        border: 1px solid #fcd34d;
    }

    .mq-bell-pill.pill-tree {
        background: #dcfce7;
        color: #166534;
    }

    .mq-bell-pill.pill-user {
        background: #dbeafe;
        color: #1e40af;
    }

    .mq-bell-time {
        font-size: 11px;
        color: #64748b;
        white-space: nowrap;
    }

    .mq-bell-dismiss-btn {
        width: 24px;
        height: 24px;
        border-radius: 6px;
        border: 1px solid transparent;
        background: transparent;
        color: #94a3b8;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        padding: 0;
        cursor: pointer;
        transition: all 0.16s ease;
        flex-shrink: 0;
    }

    .mq-bell-dismiss-btn:hover:not(:disabled) {
        background: #fef2f2;
        border-color: #fecaca;
        color: #dc2626;
    }

    .mq-bell-dismiss-btn:disabled {
        opacity: 0.4;
        cursor: wait;
    }

    .mq-bell-title {
        font-size: 13.5px;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 2px;
        line-height: 1.35;
        word-break: break-word;
    }

    .mq-bell-sub {
        font-size: 12px;
        color: #475569;
        margin: 0;
        line-height: 1.4;
        word-break: break-word;
    }

    .mq-bell-meta {
        font-size: 11.5px;
        color: #64748b;
        margin-top: 2px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }

    .mq-bell-phone {
        direction: ltr;
        unicode-bidi: embed;
        font-family: "Roboto", sans-serif;
        font-weight: 600;
        color: #0f292e;
        background: #f1f5f9;
        padding: 1px 6px;
        border-radius: 5px;
        font-size: 11px;
    }

    .mq-bell-actions {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-top: 8px;
    }

    .mq-bell-btn-quick {
        border: none;
        border-radius: 7px;
        padding: 4px 10px;
        font-size: 11.5px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        transition: all 0.16s ease;
    }

    .mq-bell-btn-quick.btn-approve {
        background: #0f766e;
        color: #ffffff;
    }

    .mq-bell-btn-quick.btn-approve:hover:not(:disabled) {
        background: #115e59;
    }

    .mq-bell-btn-quick.btn-activate {
        background: #1d4ed8;
        color: #ffffff;
    }

    .mq-bell-btn-quick.btn-activate:hover:not(:disabled) {
        background: #1e40af;
    }

    .mq-bell-btn-quick:disabled {
        opacity: 0.6;
        cursor: wait;
    }

    .mq-bell-btn-view {
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        text-decoration: none !important;
        border-radius: 7px;
        padding: 3px 10px;
        font-size: 11.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        transition: all 0.16s ease;
    }

    .mq-bell-btn-view:hover {
        border-color: #0f292e;
        color: #0f292e;
        background: #f8fafc;
    }

    .mq-bell-empty {
        padding: 32px 18px;
        text-align: center;
        color: #64748b;
    }

    .mq-bell-empty i {
        font-size: 38px;
        color: #10b981;
        display: block;
        margin-bottom: 8px;
    }

    .mq-bell-footer {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 12px;
        background: #f8fafb;
        border-top: 1px solid #e9eef0;
    }

    .mq-bell-footer a {
        flex: 1 1 50%;
        text-align: center;
        text-decoration: none !important;
        font-size: 11.5px;
        font-weight: 700;
        padding: 7px 8px;
        border-radius: 9px;
        transition: all 0.16s ease;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
    }

    .mq-bell-footer .footer-tree-link {
        background: #0f292e;
        color: #f8fafc;
    }

    .mq-bell-footer .footer-tree-link:hover {
        background: #1b4d52;
        color: #ffffff;
    }

    .mq-bell-footer .footer-users-link {
        background: #ffffff;
        color: #0f292e;
        border: 1px solid #cbd5e1;
    }

    .mq-bell-footer .footer-users-link:hover {
        border-color: #0f292e;
        background: #f1f5f9;
    }

    @media (max-width: 575.98px) {
        .mq-bell-dropdown-menu {
            position: fixed !important;
            top: 64px !important;
            left: 10px !important;
            right: 10px !important;
            width: auto !important;
            max-width: none !important;
            transform: none !important;
        }
    }
</style>

<header>
    {{-- Hidden placeholders required by legacy Rocker app.js PerfectScrollbar initializers --}}
    <div class="d-none" aria-hidden="true">
        <div class="app-container"></div>
        <div class="header-message-list"></div>
        <div class="header-notifications-list"></div>
    </div>

    <div class="topbar d-flex align-items-center">
        <nav class="navbar navbar-expand gap-3">
            <div class="mobile-toggle-menu"><i class='bx bx-menu'></i></div>

            <div class="top-menu ms-auto">
                <ul class="navbar-nav align-items-center gap-2">
                    {{-- Admin Notification Bell (New Users & New Baby / Family Tree Requests) --}}
                    <li class="nav-item dropdown mq-bell-nav-item" id="mqAdminBellWrap">
                        <a class="nav-link dropdown-toggle dropdown-toggle-nocaret mq-bell-trigger {{ $unreadCount > 0 ? 'has-unread' : '' }}"
                           href="javascript:;"
                           id="mqAdminBellBtn"
                           role="button"
                           data-bs-toggle="dropdown"
                           data-bs-auto-close="outside"
                           aria-expanded="false"
                           title="تنبيهات تسجيل الأعضاء وطلبات المواليد">
                            <i class='bx {{ $unreadCount > 0 ? "bxs-bell-ring" : "bx-bell" }}' id="mqBellIcon"></i>
                            <span class="mq-bell-badge {{ $unreadCount > 0 ? '' : 'd-none' }}" id="mqBellBadge">
                                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                            </span>
                            <span class="mq-bell-pending-dot {{ ($unreadCount === 0 && $totalPending > 0) ? '' : 'd-none' }}"
                                  id="mqBellPendingDot"
                                  title="يوجد {{ $totalPending }} طلب بانتظار الإجراء"></span>
                        </a>

                        <div class="dropdown-menu dropdown-menu-end mq-bell-dropdown-menu" aria-labelledby="mqAdminBellBtn" id="mqAdminBellMenu">
                            {{-- Bell Header --}}
                            <div class="mq-bell-head">
                                <div class="d-flex align-items-center justify-content-between gap-2">
                                    <h6 class="mq-bell-head-title">
                                        <i class='bx bxs-bell-ring'></i>
                                        <span>جرس التنبيهات الإدارية</span>
                                    </h6>
                                    <div class="d-flex align-items-center gap-1">
                                        <button type="button"
                                                class="mq-bell-mark-btn"
                                                id="mqBellMarkReadBtn"
                                                title="تحديد التنبيهات الحالية كمقروءة"
                                                {{ $unreadCount === 0 ? 'disabled' : '' }}>
                                            <i class="bx bx-check-double"></i><span>كمقروء</span>
                                        </button>
                                        <button type="button"
                                                class="mq-bell-clear-btn"
                                                id="mqBellClearAllBtn"
                                                title="حذف جميع الإشعارات من القائمة دفعة واحدة"
                                                {{ $totalPending === 0 ? 'disabled' : '' }}>
                                            <i class="bx bx-trash"></i><span>حذف الكل</span>
                                        </button>
                                    </div>
                                </div>
                                <div class="mq-bell-head-sub" id="mqBellSummaryText">
                                    طلبات المواليد والشجرة: <strong id="mqSumTree">{{ $totalTreePending }}</strong>
                                    &bull;
                                    أعضاء جدد بانتظار التفعيل: <strong id="mqSumUsers">{{ $inactiveUsersCount }}</strong>
                                </div>
                            </div>

                            {{-- Filter Tabs --}}
                            <div class="mq-bell-tabs" role="tablist">
                                <button type="button" class="mq-bell-tab active" data-bell-filter="all">
                                    <span>الكل</span>
                                    <span class="mq-bell-tab-count" id="mqTabCountAll">{{ $totalPending }}</span>
                                </button>
                                <button type="button" class="mq-bell-tab" data-bell-filter="tree">
                                    <i class="bx bx-child"></i>
                                    <span>المواليد والشجرة</span>
                                    <span class="mq-bell-tab-count" id="mqTabCountTree">{{ $totalTreePending }}</span>
                                </button>
                                <button type="button" class="mq-bell-tab" data-bell-filter="user">
                                    <i class="bx bx-user-plus"></i>
                                    <span>أعضاء جدد</span>
                                    <span class="mq-bell-tab-count" id="mqTabCountUser">{{ $inactiveUsersCount }}</span>
                                </button>
                            </div>

                            {{-- Items List --}}
                            <div class="mq-bell-list" id="mqBellItemsList">
                                @if(empty($bellItems))
                                    <div class="mq-bell-empty">
                                        <i class="bx bx-check-shield"></i>
                                        <div class="fw-bold text-dark mb-1">لا توجد طلبات معلّقة حالياً</div>
                                        <div class="small">ستظهر هنا فوراً طلبات المواليد الجدد وتسجيلات الأعضاء من التطبيق</div>
                                    </div>
                                @else
                                    @foreach($bellItems as $item)
                                        @php
                                            $isBaby = !empty($item['is_new_baby']);
                                            $isTree = ($item['type'] ?? '') === 'tree';
                                            $avatarClass = $isBaby ? 'type-baby' : ($isTree ? 'type-tree' : 'type-user');
                                            $pillClass = $isBaby ? 'pill-baby' : ($isTree ? 'pill-tree' : 'pill-user');
                                            $iconClass = $isBaby ? 'bx-child' : ($isTree ? 'bx-git-branch' : 'bx-user-plus');
                                        @endphp
                                        <div class="mq-bell-item {{ !empty($item['is_unread']) ? 'is-unread' : '' }}"
                                             data-item-uid="{{ $item['uid'] }}"
                                             data-item-type="{{ $item['type'] }}">
                                            <div class="mq-bell-avatar {{ $avatarClass }}">
                                                @if(!empty($item['photo_url']))
                                                    <img src="{{ $item['photo_url'] }}" alt="avatar" onerror="this.remove();">
                                                @else
                                                    <i class="bx {{ $iconClass }}"></i>
                                                @endif
                                            </div>
                                            <div class="mq-bell-body">
                                                <div class="mq-bell-top-row">
                                                    <span class="mq-bell-pill {{ $pillClass }}">{{ $item['badge_label'] }}</span>
                                                    <div class="d-inline-flex align-items-center gap-1">
                                                        <span class="mq-bell-time">{{ $item['time_ago'] }}</span>
                                                        <button type="button"
                                                                class="mq-bell-dismiss-btn"
                                                                data-dismiss-uid="{{ $item['uid'] }}"
                                                                title="حذف هذا الإشعار">
                                                            <i class="bx bx-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                                <p class="mq-bell-title">{{ $item['title'] }}</p>
                                                @if(!empty($item['subtitle']))
                                                    <p class="mq-bell-sub">{{ $item['subtitle'] }}</p>
                                                @endif
                                                @if(!empty($item['meta']) || !empty($item['phone_ltr']))
                                                    <div class="mq-bell-meta">
                                                        @if(!empty($item['meta']))
                                                            <span>{{ $item['meta'] }}</span>
                                                        @endif
                                                        @if(!empty($item['phone_ltr']))
                                                            <span class="mq-bell-phone">{{ $item['phone_ltr'] }}</span>
                                                        @endif
                                                    </div>
                                                @endif
                                                <div class="mq-bell-actions">
                                                    <button type="button"
                                                            class="mq-bell-btn-quick {{ $isTree ? 'btn-approve' : 'btn-activate' }}"
                                                            data-quick-url="{{ $item['quick_action_url'] }}"
                                                            data-quick-type="{{ $item['type'] }}"
                                                            data-quick-title="{{ $item['title'] }}">
                                                        <i class="bx bx-check"></i>
                                                        <span>{{ $item['quick_action_label'] }}</span>
                                                    </button>
                                                    <a href="{{ $item['primary_url'] }}" class="mq-bell-btn-view">
                                                        <span>{{ $isTree ? 'مراجعة التفاصيل' : 'ملف العضو' }}</span>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                @endif
                            </div>

                            {{-- Footer Shortcuts --}}
                            <div class="mq-bell-footer">
                                <a href="{{ route('requests.family.tree', ['status' => 'pending']) }}" class="footer-tree-link">
                                    <i class="bx bx-git-branch"></i>
                                    <span>طلبات المواليد والشجرة</span>
                                </a>
                                <a href="{{ route('all.users', ['filter' => 'inactive']) }}" class="footer-users-link">
                                    <i class="bx bx-group"></i>
                                    <span>الأعضاء بانتظار التفعيل</span>
                                </a>
                            </div>
                        </div>
                    </li>
                </ul>
            </div>

            <div class="user-box dropdown px-3">
                <a class="d-flex align-items-center nav-link dropdown-toggle gap-3 dropdown-toggle-nocaret" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <img src="{{ $adminPhotoUrl }}" class="user-img" alt="user avatar" onerror="this.onerror=null;this.src='{{ url('no_image.jpg') }}';">
                    <div class="user-info">
                        <p class="user-name mb-0">{{ $adminDisplayName }}</p>
                        <p class="designattion mb-0">{{ $adminEmail }}</p>
                    </div>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    @if($authUser)
                        <li>
                            <a class="dropdown-item d-flex align-items-center" href="{{ route('edit.user', $authUser->id) }}">
                                <i class="bx bx-user fs-5"></i><span>الملف الشخصي</span>
                            </a>
                        </li>
                    @endif
                    <li>
                        <a class="dropdown-item d-flex align-items-center" href="{{ route('admin.change.password') }}">
                            <i class="bx bx-cog fs-5"></i><span>تعديل كلمة المرور</span>
                        </a>
                    </li>
                    <li>
                        <div class="dropdown-divider mb-0"></div>
                    </li>
                    <li>
                        <a href="{{ route('admin.logout') }}" class="dropdown-item d-flex align-items-center">
                            <i class="bx bx-log-out-circle fs-5"></i><span>تسجيل الخروج</span>
                        </a>
                    </li>
                </ul>
            </div>
        </nav>
    </div>
</header>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const bellConfig = {
        pollUrl: @json(route('admin.bell.poll')),
        markReadUrl: @json(route('admin.bell.mark.read')),
        dismissOneUrl: @json(route('admin.bell.dismiss.one')),
        dismissAllUrl: @json(route('admin.bell.dismiss.all')),
        csrfToken: @json(csrf_token()),
        fallbackIconHtml: '<i class="bx bx-user-plus"></i>',
    };

    let bellState = @json($bellData);
    let activeFilter = 'all';
    let isPolling = false;

    const bellBtn = document.getElementById('mqAdminBellBtn');
    const bellIcon = document.getElementById('mqBellIcon');
    const bellBadge = document.getElementById('mqBellBadge');
    const pendingDot = document.getElementById('mqBellPendingDot');
    const markReadBtn = document.getElementById('mqBellMarkReadBtn');
    const clearAllBtn = document.getElementById('mqBellClearAllBtn');
    const itemsListEl = document.getElementById('mqBellItemsList');
    const sumTreeEl = document.getElementById('mqSumTree');
    const sumUsersEl = document.getElementById('mqSumUsers');
    const tabCountAllEl = document.getElementById('mqTabCountAll');
    const tabCountTreeEl = document.getElementById('mqTabCountTree');
    const tabCountUserEl = document.getElementById('mqTabCountUser');
    const tabBtns = document.querySelectorAll('[data-bell-filter]');

    if (!bellBtn || !itemsListEl) return;

    function escHtml(val) {
        return String(val == null ? '' : val)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function notifyToast(type, msg) {
        if (window.toastr && typeof window.toastr[type] === 'function') {
            window.toastr.options = {
                closeButton: true,
                progressBar: true,
                positionClass: 'toast-top-left',
                timeOut: 6000,
                rtl: true
            };
            window.toastr[type](msg);
        }
    }

    function triggerBellRing() {
        bellBtn.classList.remove('ring-now');
        void bellBtn.offsetWidth;
        bellBtn.classList.add('ring-now');
    }

    function renderBellUI(newState, announceNew) {
        const prevMaxTree = Number(bellState.max_tree_id || 0);
        const prevMaxUser = Number(bellState.max_user_id || 0);

        bellState = newState || bellState;

        const unread = Number(bellState.unread_count || 0);
        const totalPending = Number(bellState.total_pending || 0);
        const treePending = Number(bellState.total_tree_pending || 0);
        const usersPending = Number(bellState.inactive_users_count || 0);
        const nextMaxTree = Number(bellState.max_tree_id || 0);
        const nextMaxUser = Number(bellState.max_user_id || 0);

        // Update badge & icon
        if (unread > 0) {
            bellBadge.textContent = unread > 99 ? '99+' : String(unread);
            bellBadge.classList.remove('d-none');
            pendingDot.classList.add('d-none');
            bellBtn.classList.add('has-unread');
            bellIcon.className = 'bx bxs-bell-ring';
            if (markReadBtn) markReadBtn.disabled = false;
        } else {
            bellBadge.classList.add('d-none');
            bellBtn.classList.remove('has-unread');
            bellIcon.className = 'bx bx-bell';
            if (markReadBtn) markReadBtn.disabled = true;
            if (totalPending > 0) {
                pendingDot.classList.remove('d-none');
                pendingDot.title = 'يوجد ' + totalPending + ' طلب بانتظار الإجراء';
            } else {
                pendingDot.classList.add('d-none');
            }
        }

        if (clearAllBtn) {
            clearAllBtn.disabled = (totalPending === 0);
        }

        if (sumTreeEl) sumTreeEl.textContent = String(treePending);
        if (sumUsersEl) sumUsersEl.textContent = String(usersPending);
        if (tabCountAllEl) tabCountAllEl.textContent = String(totalPending);
        if (tabCountTreeEl) tabCountTreeEl.textContent = String(treePending);
        if (tabCountUserEl) tabCountUserEl.textContent = String(usersPending);

        // Announce live incoming notifications while admin is working
        if (announceNew) {
            if (nextMaxTree > prevMaxTree) {
                triggerBellRing();
                const latestTree = (bellState.items || []).find(function (i) { return i.type === 'tree' && Number(i.id) === nextMaxTree; });
                const label = latestTree ? (latestTree.badge_label + ': ' + latestTree.title) : 'وصل طلب مولود / تحديث جديد في شجرة العائلة';
                notifyToast('info', label);
            }
            if (nextMaxUser > prevMaxUser) {
                triggerBellRing();
                const latestUser = (bellState.items || []).find(function (i) { return i.type === 'user' && Number(i.id) === nextMaxUser; });
                const uLabel = latestUser ? ('تسجيل عضو جديد بانتظار التفعيل: ' + latestUser.title) : 'تم تسجيل عضو جديد بانتظار التفعيل';
                notifyToast('info', uLabel);
            }
        }

        renderBellItems();
    }

    function renderBellItems() {
        const allItems = Array.isArray(bellState.items) ? bellState.items : [];
        const filtered = allItems.filter(function (item) {
            if (activeFilter === 'all') return true;
            return item.type === activeFilter;
        });

        if (filtered.length === 0) {
            let emptyTitle = 'لا توجد طلبات معلّقة حالياً';
            let emptySub = 'ستظهر هنا فوراً طلبات المواليد الجدد وتسجيلات الأعضاء من التطبيق';
            if (activeFilter === 'tree') {
                emptyTitle = 'لا توجد طلبات مواليد أو تحديثات للشجرة حالياً';
                emptySub = 'جميع طلبات شجرة العائلة تمت مراجعتها';
            } else if (activeFilter === 'user') {
                emptyTitle = 'لا يوجد أعضاء جدد بانتظار التفعيل';
                emptySub = 'جميع حسابات الأعضاء المسجلين مفعّلة';
            }

            itemsListEl.innerHTML =
                '<div class="mq-bell-empty">' +
                    '<i class="bx bx-check-shield"></i>' +
                    '<div class="fw-bold text-dark mb-1">' + escHtml(emptyTitle) + '</div>' +
                    '<div class="small">' + escHtml(emptySub) + '</div>' +
                '</div>';
            return;
        }

        let html = '';
        filtered.forEach(function (item) {
            const isBaby = Boolean(item.is_new_baby);
            const isTree = item.type === 'tree';
            const avatarClass = isBaby ? 'type-baby' : (isTree ? 'type-tree' : 'type-user');
            const pillClass = isBaby ? 'pill-baby' : (isTree ? 'pill-tree' : 'pill-user');
            const iconClass = isBaby ? 'bx-child' : (isTree ? 'bx-git-branch' : 'bx-user-plus');
            const btnClass = isTree ? 'btn-approve' : 'btn-activate';
            const viewLabel = isTree ? 'مراجعة التفاصيل' : 'ملف العضو';

            let avatarInner = '<i class="bx ' + iconClass + '"></i>';
            if (item.photo_url) {
                avatarInner = '<img src="' + escHtml(item.photo_url) + '" alt="avatar" data-fallback-icon="' + iconClass + '">';
            }

            let metaHtml = '';
            if (item.meta || item.phone_ltr) {
                metaHtml = '<div class="mq-bell-meta">' +
                    (item.meta ? '<span>' + escHtml(item.meta) + '</span>' : '') +
                    (item.phone_ltr ? '<span class="mq-bell-phone">' + escHtml(item.phone_ltr) + '</span>' : '') +
                '</div>';
            }

            html +=
                '<div class="mq-bell-item ' + (item.is_unread ? 'is-unread' : '') + '" data-item-uid="' + escHtml(item.uid) + '" data-item-type="' + escHtml(item.type) + '">' +
                    '<div class="mq-bell-avatar ' + avatarClass + '">' + avatarInner + '</div>' +
                    '<div class="mq-bell-body">' +
                        '<div class="mq-bell-top-row">' +
                            '<span class="mq-bell-pill ' + pillClass + '">' + escHtml(item.badge_label) + '</span>' +
                            '<div class="d-inline-flex align-items-center gap-1">' +
                                '<span class="mq-bell-time">' + escHtml(item.time_ago) + '</span>' +
                                '<button type="button" class="mq-bell-dismiss-btn" data-dismiss-uid="' + escHtml(item.uid) + '" title="حذف هذا الإشعار">' +
                                    '<i class="bx bx-trash"></i>' +
                                '</button>' +
                            '</div>' +
                        '</div>' +
                        '<p class="mq-bell-title">' + escHtml(item.title) + '</p>' +
                        (item.subtitle ? '<p class="mq-bell-sub">' + escHtml(item.subtitle) + '</p>' : '') +
                        metaHtml +
                        '<div class="mq-bell-actions">' +
                            '<button type="button" class="mq-bell-btn-quick ' + btnClass + '" ' +
                                'data-quick-url="' + escHtml(item.quick_action_url) + '" ' +
                                'data-quick-type="' + escHtml(item.type) + '" ' +
                                'data-quick-title="' + escHtml(item.title) + '">' +
                                '<i class="bx bx-check"></i>' +
                                '<span>' + escHtml(item.quick_action_label) + '</span>' +
                            '</button>' +
                            '<a href="' + escHtml(item.primary_url) + '" class="mq-bell-btn-view">' +
                                '<span>' + escHtml(viewLabel) + '</span>' +
                            '</a>' +
                        '</div>' +
                    '</div>' +
                '</div>';
        });

        itemsListEl.innerHTML = html;

        // Safe image fallback listener
        itemsListEl.querySelectorAll('img[data-fallback-icon]').forEach(function (img) {
            img.addEventListener('error', function () {
                const ic = img.getAttribute('data-fallback-icon') || 'bx-user-plus';
                const parent = img.parentElement;
                if (parent) {
                    parent.innerHTML = '<i class="bx ' + escHtml(ic) + '"></i>';
                }
            }, { once: true });
        });
    }

    // Filter tab switching inside bell dropdown
    tabBtns.forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            activeFilter = btn.getAttribute('data-bell-filter') || 'all';
            tabBtns.forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            renderBellItems();
        });
    });

    // Mark all current notifications as read
    if (markReadBtn) {
        markReadBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (markReadBtn.disabled) return;
            markReadBtn.disabled = true;

            fetch(bellConfig.markReadUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': bellConfig.csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data && data.status && data.bell) {
                    renderBellUI(data.bell, false);
                    notifyToast('success', data.message || 'تم تحديد التنبيهات كمقروءة');
                }
            })
            .catch(function () {
                markReadBtn.disabled = false;
            });
        });
    }

    // Delete all notifications from the bell at once
    if (clearAllBtn) {
        clearAllBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (clearAllBtn.disabled) return;

            const ok = window.confirm('هل تريد حذف جميع الإشعارات الحالية من جرس التنبيهات؟');
            if (!ok) return;

            clearAllBtn.disabled = true;

            fetch(bellConfig.dismissAllUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': bellConfig.csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ scope: 'all' }),
                credentials: 'same-origin'
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data && data.status && data.bell) {
                    renderBellUI(data.bell, false);
                    notifyToast('info', data.message || 'تم حذف جميع الإشعارات');
                } else {
                    clearAllBtn.disabled = false;
                }
            })
            .catch(function () {
                clearAllBtn.disabled = false;
            });
        });
    }

    // Delegate single-item delete & 1-click quick actions (Activate User / Approve Baby Request)
    itemsListEl.addEventListener('click', function (e) {
        // 1. Individual notification delete button
        const dismissBtn = e.target.closest('[data-dismiss-uid]');
        if (dismissBtn) {
            e.preventDefault();
            e.stopPropagation();
            if (dismissBtn.disabled) return;

            const uid = dismissBtn.getAttribute('data-dismiss-uid');
            if (!uid) return;

            dismissBtn.disabled = true;
            const rowEl = dismissBtn.closest('.mq-bell-item');
            if (rowEl) {
                rowEl.classList.add('is-removing');
            }

            fetch(bellConfig.dismissOneUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': bellConfig.csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ uid: uid }),
                credentials: 'same-origin'
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data && data.status && data.bell) {
                    setTimeout(function () {
                        renderBellUI(data.bell, false);
                    }, 160);
                } else {
                    dismissBtn.disabled = false;
                    if (rowEl) rowEl.classList.remove('is-removing');
                }
            })
            .catch(function () {
                dismissBtn.disabled = false;
                if (rowEl) rowEl.classList.remove('is-removing');
                notifyToast('error', 'تعذّر حذف الإشعار، حاول مرة أخرى');
            });
            return;
        }

        // 2. Quick action (Activate User / Approve Baby Request)
        const quickBtn = e.target.closest('[data-quick-url]');
        if (!quickBtn) return;

        e.preventDefault();
        e.stopPropagation();

        const url = quickBtn.getAttribute('data-quick-url');
        const type = quickBtn.getAttribute('data-quick-type');
        const title = quickBtn.getAttribute('data-quick-title') || '';

        if (!url || quickBtn.disabled) return;

        if (type === 'tree') {
            const ok = window.confirm('هل تريد اعتماد «' + title + '» وإضافته مباشرةً في شجرة العائلة؟');
            if (!ok) return;
        }

        quickBtn.disabled = true;
        const originalHtml = quickBtn.innerHTML;
        quickBtn.innerHTML = '<span>جاري التنفيذ...</span>';

        fetch(url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': bellConfig.csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (data && data.status) {
                if (data.bell) {
                    renderBellUI(data.bell, false);
                }
                notifyToast('success', data.message || 'تم تنفيذ الإجراء بنجاح');
            } else {
                quickBtn.disabled = false;
                quickBtn.innerHTML = originalHtml;
                notifyToast('warning', (data && data.message) ? data.message : 'يرجى مراجعة الطلب من صفحة التفاصيل');
            }
        })
        .catch(function () {
            quickBtn.disabled = false;
            quickBtn.innerHTML = originalHtml;
            notifyToast('error', 'تعذّر الاتصال بالخادم، حاول مرة أخرى');
        });
    });

    // Live background polling (every 20s while tab is visible + instant check on window focus)
    function pollBellUpdates() {
        if (isPolling || document.visibilityState !== 'visible') return;
        isPolling = true;

        fetch(bellConfig.pollUrl, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        })
        .then(function (res) {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        })
        .then(function (data) {
            if (data && data.status && data.bell) {
                renderBellUI(data.bell, true);
            }
        })
        .catch(function () {
            // Silent ignore on transient network hiccup
        })
        .finally(function () {
            isPolling = false;
        });
    }

    setInterval(pollBellUpdates, 20000);
    window.addEventListener('focus', pollBellUpdates);
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') {
            pollBellUpdates();
        }
    });
});
</script>
