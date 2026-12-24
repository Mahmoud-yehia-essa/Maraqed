<?php

namespace App\Http\Controllers;

use App\Models\FamilyTreeRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class AdminBellController extends Controller
{
    private const STATE_CACHE_PREFIX = 'admin_bell_state_v2_';

    /**
     * Load persistent per-admin bell state (read watermarks + dismissed items)
     * from private JSON storage (survives cache:clear) with Cache fallback.
     */
    private static function getAdminState(int $adminId): array
    {
        $defaults = [
            'ack_user_id' => 0,
            'ack_tree_id' => 0,
            'cleared_user_id' => 0,
            'cleared_tree_id' => 0,
            'dismissed_users' => [],
            'dismissed_trees' => [],
        ];

        if ($adminId <= 0) {
            return $defaults;
        }

        $fromFile = null;
        $filePath = storage_path('app/private/admin_bell_state.json');
        if (is_file($filePath) && is_readable($filePath)) {
            $decoded = json_decode((string) @file_get_contents($filePath), true);
            if (is_array($decoded) && isset($decoded[(string) $adminId]) && is_array($decoded[(string) $adminId])) {
                $fromFile = $decoded[(string) $adminId];
            }
        }

        $cached = Cache::get(self::STATE_CACHE_PREFIX . $adminId);
        // Migrate v1 ack cache if present
        if (!$fromFile && !is_array($cached)) {
            $legacy = Cache::get('admin_bell_ack_v1_' . $adminId);
            if (is_array($legacy)) {
                $cached = [
                    'ack_user_id' => (int) ($legacy['user_id'] ?? 0),
                    'ack_tree_id' => (int) ($legacy['tree_id'] ?? 0),
                ];
            }
        }

        $raw = is_array($fromFile) ? $fromFile : (is_array($cached) ? $cached : []);

        return [
            'ack_user_id' => (int) ($raw['ack_user_id'] ?? 0),
            'ack_tree_id' => (int) ($raw['ack_tree_id'] ?? 0),
            'cleared_user_id' => (int) ($raw['cleared_user_id'] ?? 0),
            'cleared_tree_id' => (int) ($raw['cleared_tree_id'] ?? 0),
            'dismissed_users' => array_values(array_unique(array_map('intval', (array) ($raw['dismissed_users'] ?? [])))),
            'dismissed_trees' => array_values(array_unique(array_map('intval', (array) ($raw['dismissed_trees'] ?? [])))),
        ];
    }

    /**
     * Save persistent per-admin bell state to private JSON file + Cache.
     */
    private static function saveAdminState(int $adminId, array $state): void
    {
        if ($adminId <= 0) {
            return;
        }

        // Keep dismissed ID lists bounded (only IDs > cleared watermark matter)
        $clearedUser = (int) ($state['cleared_user_id'] ?? 0);
        $clearedTree = (int) ($state['cleared_tree_id'] ?? 0);

        $cleanState = [
            'ack_user_id' => max((int) ($state['ack_user_id'] ?? 0), $clearedUser),
            'ack_tree_id' => max((int) ($state['ack_tree_id'] ?? 0), $clearedTree),
            'cleared_user_id' => $clearedUser,
            'cleared_tree_id' => $clearedTree,
            'dismissed_users' => array_values(array_filter(
                array_unique(array_map('intval', (array) ($state['dismissed_users'] ?? []))),
                fn (int $id) => $id > $clearedUser
            )),
            'dismissed_trees' => array_values(array_filter(
                array_unique(array_map('intval', (array) ($state['dismissed_trees'] ?? []))),
                fn (int $id) => $id > $clearedTree
            )),
            'updated_at' => now()->toDateTimeString(),
        ];

        Cache::forever(self::STATE_CACHE_PREFIX . $adminId, $cleanState);

        try {
            $dir = storage_path('app/private');
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $filePath = $dir . '/admin_bell_state.json';
            $allStates = [];
            if (is_file($filePath) && is_readable($filePath)) {
                $decoded = json_decode((string) @file_get_contents($filePath), true);
                if (is_array($decoded)) {
                    $allStates = $decoded;
                }
            }
            $allStates[(string) $adminId] = $cleanState;
            @file_put_contents($filePath, json_encode($allStates, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
        } catch (\Throwable $e) {
            // Cache::forever already holds the state if filesystem write is restricted
        }
    }

    /**
     * Build the complete notification bell payload for the logged-in admin.
     */
    public static function buildBellPayload(?int $adminId = null): array
    {
        $default = [
            'unread_count' => 0,
            'unread_baby_tree_count' => 0,
            'unread_users_count' => 0,
            'total_pending' => 0,
            'new_baby_count' => 0,
            'tree_update_count' => 0,
            'total_tree_pending' => 0,
            'inactive_users_count' => 0,
            'max_user_id' => 0,
            'max_tree_id' => 0,
            'items' => [],
        ];

        try {
            $adminId = $adminId ?: (Auth::check() ? (int) Auth::id() : 0);
            $state = self::getAdminState($adminId);

            $ackUserId = $state['ack_user_id'];
            $ackTreeId = $state['ack_tree_id'];
            $clearedUserId = $state['cleared_user_id'];
            $clearedTreeId = $state['cleared_tree_id'];
            $dismissedUsers = $state['dismissed_users'];
            $dismissedTrees = $state['dismissed_trees'];

            $items = [];
            $newBabyCount = 0;
            $treeUpdateCount = 0;
            $unreadTreeCount = 0;
            $maxTreeId = 0;

            // 1. Pending Family Tree & New Baby Requests (excluding dismissed notifications)
            if (Schema::hasTable('family_tree_requests')) {
                $withTarget = Schema::hasTable('family_tree_members');
                $treeQuery = FamilyTreeRequest::where('status', 'pending')
                    ->where('id', '>', $clearedTreeId)
                    ->orderByDesc('id');

                if (!empty($dismissedTrees)) {
                    $treeQuery->whereNotIn('id', $dismissedTrees);
                }
                if ($withTarget) {
                    $treeQuery->with(['targetMember:id,full_name,short_name']);
                }

                $pendingRequests = $treeQuery->get();

                foreach ($pendingRequests as $req) {
                    $reqId = (int) $req->id;
                    if ($reqId > $maxTreeId) {
                        $maxTreeId = $reqId;
                    }

                    $isNewChild = ($req->request_type === 'new_child');
                    $isSpouse = ($isNewChild && $req->proposed_relation_type === 'spouse');

                    if ($isNewChild) {
                        $newBabyCount++;
                    } else {
                        $treeUpdateCount++;
                    }

                    $isUnread = ($reqId > $ackTreeId);
                    if ($isUnread) {
                        $unreadTreeCount++;
                    }

                    $targetName = $withTarget && $req->targetMember
                        ? $req->targetMember->full_name
                        : null;

                    if ($isNewChild) {
                        $genderLabel = ($req->proposed_gender === 'female') ? 'أنثى' : 'ذكر';
                        $badgeLabel = $isSpouse ? 'طلب إضافة زوج/زوجة' : 'طلب مولود جديد';
                        $childName = trim((string) $req->proposed_full_name) ?: 'مولود جديد';
                        $title = $childName . ' (' . $genderLabel . ')';
                        $subtitle = $targetName
                            ? (($isSpouse ? 'مرتبط بـ: ' : 'الوالد: ') . $targetName)
                            : 'إضافة فرع جديد في الشجرة';
                        if (!empty($req->proposed_birth_date)) {
                            $subtitle .= ' • الميلاد: ' . $req->proposed_birth_date;
                        }
                    } else {
                        $badgeLabel = 'تحديث بيانات بالشجرة';
                        $title = $targetName ?: (trim((string) $req->proposed_full_name) ?: 'فرد في شجرة العائلة');
                        $subtitle = 'طلب تعديل أو استكمال بيانات الفرد';
                    }

                    $meta = 'مقدّم الطلب: ' . ($req->requester_name ?: 'غير محدد');

                    $items[] = [
                        'uid' => 'tree_' . $reqId,
                        'id' => $reqId,
                        'type' => 'tree',
                        'subtype' => $isNewChild ? 'new_child' : 'update_member',
                        'is_new_baby' => $isNewChild && !$isSpouse,
                        'badge_label' => $badgeLabel,
                        'title' => $title,
                        'subtitle' => $subtitle,
                        'meta' => $meta,
                        'phone_ltr' => (string) ($req->requester_phone ?? ''),
                        'photo_url' => !empty($req->proposed_photo)
                            ? url('family_tree_photos/' . $req->proposed_photo)
                            : null,
                        'time_ago' => $req->created_at
                            ? $req->created_at->locale('ar')->diffForHumans()
                            : 'منذ قليل',
                        'sort_ts' => $req->created_at
                            ? (int) $req->created_at->timestamp
                            : (1750000000 + $reqId),
                        'is_unread' => $isUnread,
                        'primary_url' => route('requests.family.tree', [
                            'status' => 'pending',
                            'highlight' => $reqId,
                        ]),
                        'quick_action_url' => route('admin.bell.approve.tree', $reqId),
                        'quick_action_label' => $isNewChild ? 'اعتماد وإضافة' : 'اعتماد التحديث',
                    ];
                }
            }

            // 2. Pending / Inactive New User Registrations (excluding dismissed notifications)
            $inactiveUsersCount = 0;
            $unreadUsersCount = 0;
            $maxUserId = 0;

            if (Schema::hasTable('users')) {
                $baseUsersQuery = User::where(function ($q) {
                    $q->whereNull('role')->orWhere('role', '!=', 'admin');
                })->where(function ($q) {
                    $q->where('status', 'inactive')->orWhereNull('status')->orWhere('status', '');
                })->where('id', '>', $clearedUserId);

                if (!empty($dismissedUsers)) {
                    $baseUsersQuery->whereNotIn('id', $dismissedUsers);
                }

                $inactiveUsersCount = (clone $baseUsersQuery)->count();
                $maxUserId = (int) ((clone $baseUsersQuery)->max('id') ?? 0);
                $unreadUsersCount = (clone $baseUsersQuery)->where('id', '>', $ackUserId)->count();

                $recentInactiveUsers = (clone $baseUsersQuery)
                    ->orderByDesc('id')
                    ->limit(25)
                    ->get(['id', 'Name', 'Tel', 'email', 'Photo', 'status', 'created_at']);

                foreach ($recentInactiveUsers as $u) {
                    $uid = (int) $u->id;
                    $isUnread = ($uid > $ackUserId);
                    $hasPhoto = !empty($u->Photo) && $u->Photo !== 'non';

                    $items[] = [
                        'uid' => 'user_' . $uid,
                        'id' => $uid,
                        'type' => 'user',
                        'subtype' => 'new_user',
                        'is_new_baby' => false,
                        'badge_label' => 'تسجيل عضو جديد',
                        'title' => trim((string) $u->Name) ?: 'عضو جديد',
                        'subtitle' => !empty($u->email) ? $u->email : 'حساب جديد بانتظار التفعيل',
                        'meta' => '',
                        'phone_ltr' => trim((string) ($u->Tel ?? '')),
                        'photo_url' => $hasPhoto ? url('users/' . $u->Photo) : null,
                        'time_ago' => $u->created_at
                            ? $u->created_at->locale('ar')->diffForHumans()
                            : 'بانتظار التفعيل',
                        'sort_ts' => $u->created_at
                            ? (int) $u->created_at->timestamp
                            : (1600000000 + $uid),
                        'is_unread' => $isUnread,
                        'primary_url' => route('edit.user', $uid),
                        'quick_action_url' => route('admin.bell.activate.user', $uid),
                        'quick_action_label' => 'تفعيل الحساب',
                    ];
                }
            }

            // Sort: unread first, then newest timestamp, tie-breaking baby/tree requests ahead of user IDs
            usort($items, function (array $a, array $b): int {
                if ($a['is_unread'] !== $b['is_unread']) {
                    return $a['is_unread'] ? -1 : 1;
                }
                if ($a['sort_ts'] !== $b['sort_ts']) {
                    return $b['sort_ts'] <=> $a['sort_ts'];
                }
                if ($a['type'] !== $b['type']) {
                    return $a['type'] === 'tree' ? -1 : 1;
                }
                return $b['id'] <=> $a['id'];
            });

            $totalTreePending = $newBabyCount + $treeUpdateCount;
            $totalPending = $totalTreePending + $inactiveUsersCount;
            $unreadCount = $unreadTreeCount + $unreadUsersCount;

            return [
                'unread_count' => $unreadCount,
                'unread_baby_tree_count' => $unreadTreeCount,
                'unread_users_count' => $unreadUsersCount,
                'total_pending' => $totalPending,
                'new_baby_count' => $newBabyCount,
                'tree_update_count' => $treeUpdateCount,
                'total_tree_pending' => $totalTreePending,
                'inactive_users_count' => $inactiveUsersCount,
                'max_user_id' => $maxUserId,
                'max_tree_id' => $maxTreeId,
                'items' => array_slice($items, 0, 30),
            ];
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /**
     * Live JSON polling endpoint for the admin header notification bell.
     */
    public function poll()
    {
        return response()->json([
            'status' => true,
            'bell' => self::buildBellPayload((int) Auth::id()),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Mark all current pending notifications as seen/read (keeps them visible in the list).
     */
    public function markAllRead()
    {
        $adminId = (int) Auth::id();
        if ($adminId > 0) {
            $state = self::getAdminState($adminId);
            $maxUserInTable = Schema::hasTable('users') ? (int) (User::max('id') ?? 0) : 0;
            $maxTreeInTable = Schema::hasTable('family_tree_requests') ? (int) (FamilyTreeRequest::max('id') ?? 0) : 0;

            $state['ack_user_id'] = max($state['ack_user_id'], $maxUserInTable);
            $state['ack_tree_id'] = max($state['ack_tree_id'], $maxTreeInTable);
            self::saveAdminState($adminId, $state);
        }

        return response()->json([
            'status' => true,
            'message' => 'تم تحديد جميع التنبيهات الحالية كمقروءة',
            'bell' => self::buildBellPayload($adminId),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Delete/dismiss a single notification from the bell feed (keeps underlying DB record safe).
     */
    public function dismissOne(Request $request)
    {
        $adminId = (int) Auth::id();
        $uid = trim((string) $request->input('uid', ''));

        if ($adminId <= 0 || !preg_match('/^(user|tree)_(\d+)$/', $uid, $m)) {
            return response()->json([
                'status' => false,
                'message' => 'معرّف الإشعار غير صالح',
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        $type = $m[1];
        $targetId = (int) $m[2];
        $state = self::getAdminState($adminId);

        if ($type === 'user') {
            $state['dismissed_users'][] = $targetId;
        } else {
            $state['dismissed_trees'][] = $targetId;
        }

        self::saveAdminState($adminId, $state);

        return response()->json([
            'status' => true,
            'message' => 'تم حذف الإشعار من القائمة',
            'bell' => self::buildBellPayload($adminId),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Delete/clear all notifications from the bell feed at once (keeps underlying DB records safe).
     */
    public function dismissAll(Request $request)
    {
        $adminId = (int) Auth::id();
        $scope = trim((string) $request->input('scope', 'all'));

        if ($adminId > 0) {
            $state = self::getAdminState($adminId);
            $maxUserInTable = Schema::hasTable('users') ? (int) (User::max('id') ?? 0) : 0;
            $maxTreeInTable = Schema::hasTable('family_tree_requests') ? (int) (FamilyTreeRequest::max('id') ?? 0) : 0;

            if ($scope === 'user') {
                $state['cleared_user_id'] = max($state['cleared_user_id'], $maxUserInTable);
                $state['ack_user_id'] = max($state['ack_user_id'], $maxUserInTable);
                $state['dismissed_users'] = [];
            } elseif ($scope === 'tree') {
                $state['cleared_tree_id'] = max($state['cleared_tree_id'], $maxTreeInTable);
                $state['ack_tree_id'] = max($state['ack_tree_id'], $maxTreeInTable);
                $state['dismissed_trees'] = [];
            } else {
                $state['cleared_user_id'] = max($state['cleared_user_id'], $maxUserInTable);
                $state['cleared_tree_id'] = max($state['cleared_tree_id'], $maxTreeInTable);
                $state['ack_user_id'] = max($state['ack_user_id'], $maxUserInTable);
                $state['ack_tree_id'] = max($state['ack_tree_id'], $maxTreeInTable);
                $state['dismissed_users'] = [];
                $state['dismissed_trees'] = [];
            }

            self::saveAdminState($adminId, $state);
        }

        return response()->json([
            'status' => true,
            'message' => 'تم حذف جميع الإشعارات من القائمة بنجاح',
            'bell' => self::buildBellPayload($adminId),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Quick 1-click AJAX activation of a newly registered user directly from the bell dropdown.
     */
    public function quickActivateUser($id)
    {
        $user = User::findOrFail($id);
        $wasActive = strtolower((string) ($user->status ?? '')) === 'active';
        $user->update(['status' => 'active']);
        $user->refresh();

        $pushResult = ['pushed' => false, 'has_token' => false];
        if (!$wasActive) {
            $pushResult = UserController::notifyUserAccountActivated($user);
        }

        $name = $user->Name ?: ('#' . $user->id);
        $message = $pushResult['pushed']
            ? "تم تفعيل حساب العضو «{$name}» وإرسال إشعار Push له بنجاح"
            : "تم تفعيل حساب العضو «{$name}» وحفظ إشعار التفعيل في التطبيق";

        return response()->json([
            'status' => true,
            'message' => $message,
            'push_sent' => $pushResult['pushed'],
            'bell' => self::buildBellPayload((int) Auth::id()),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Quick 1-click AJAX approval of a pending new baby / family tree request directly from the bell dropdown.
     */
    public function quickApproveTreeRequest(Request $request, $id, FamilyTreeController $treeController)
    {
        $reqItem = FamilyTreeRequest::findOrFail($id);
        if ($reqItem->status !== 'pending') {
            return response()->json([
                'status' => true,
                'message' => 'تمت معالجة هذا الطلب مسبقاً',
                'bell' => self::buildBellPayload((int) Auth::id()),
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        $treeController->approveFamilyTreeRequest($request, $id);

        $freshReq = FamilyTreeRequest::find($id);
        if (!$freshReq || $freshReq->status !== 'approved') {
            return response()->json([
                'status' => false,
                'message' => 'تعذّر الاعتماد التلقائي، يرجى مراجعة تفاصيل الطلب من صفحة الطلبات.',
                'bell' => self::buildBellPayload((int) Auth::id()),
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        $label = $freshReq->proposed_full_name ?: ('طلب #' . $freshReq->id);
        return response()->json([
            'status' => true,
            'message' => 'تم اعتماد «' . $label . '» وإضافته في شجرة العائلة بنجاح',
            'bell' => self::buildBellPayload((int) Auth::id()),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }
}
