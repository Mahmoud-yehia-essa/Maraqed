<?php

namespace App\Http\Controllers;

use App\Models\ScheduledNotification;
use App\Services\ScheduledNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ScheduledNotificationController extends Controller
{
    /**
     * Full management page for Scheduled Notifications.
     */
    public function index(Request $request)
    {
        ScheduledNotificationService::ensureSchema();
        ScheduledNotificationService::dispatchDueNotifications();

        $filter = $request->query('status', 'all');
        $query = ScheduledNotification::query();

        if (in_array($filter, ['pending', 'paused', 'sent', 'failed'], true)) {
            $query->where('status', $filter);
        }

        // Order active/upcoming soonest first, then sent/history newest first
        $scheduledNotifications = $query
            ->orderByRaw("CASE WHEN status IN ('pending', 'sending') THEN 0 WHEN status = 'paused' THEN 1 ELSE 2 END ASC")
            ->orderByRaw("CASE WHEN status IN ('pending', 'paused', 'sending') THEN scheduled_at END ASC")
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $counts = [
            'all' => ScheduledNotification::count(),
            'pending' => ScheduledNotification::where('status', 'pending')->count(),
            'paused' => ScheduledNotification::where('status', 'paused')->count(),
            'sent' => ScheduledNotification::where('status', 'sent')->count(),
        ];

        return view('admin.notification.scheduled_notifications', compact(
            'scheduledNotifications',
            'filter',
            'counts'
        ));
    }

    /**
     * Update scheduled delivery time (and optionally title) of a scheduled notification.
     */
    public function updateSchedule(Request $request, $id)
    {
        ScheduledNotificationService::ensureSchema();
        $item = ScheduledNotification::findOrFail($id);

        if ($item->status === 'sent' || $item->status === 'sending') {
            return $this->respond($request, false, 'لا يمكن تعديل إشعار تم إرساله بالفعل.', 422);
        }

        $unixTs = (int) $request->input('scheduled_unix_ts', 0);
        $rawLocal = trim((string) $request->input('scheduled_at_local', ''));

        if ($unixTs > 0) {
            $targetUtc = Carbon::createFromTimestampUTC($unixTs);
        } elseif ($rawLocal !== '') {
            $tzOffsetMin = (int) $request->input('tz_offset_minutes', -180); // JS getTimezoneOffset() (e.g. -180 for UTC+3)
            $targetUtc = Carbon::parse($rawLocal, 'UTC')->addMinutes($tzOffsetMin);
        } else {
            return $this->respond($request, false, 'يرجى تحديد تاريخ ووقت صحيحين للإرسال.', 422);
        }

        if ($targetUtc->lte(Carbon::now('UTC')->subSeconds(10))) {
            return $this->respond($request, false, 'يرجى اختيار وقت مستقبلي لجدولة الإشعار.', 422);
        }

        $updates = [
            'scheduled_at' => $targetUtc->format('Y-m-d H:i:s'),
            'timezone_label' => trim((string) $request->input('timezone_label', $item->timezone_label)) ?: $item->timezone_label,
        ];

        if ($request->filled('title')) {
            $updates['title'] = trim((string) $request->input('title'));
        }

        // If user explicitly asked to reactivate while updating time
        if ($request->boolean('resume_if_paused') && $item->status === 'paused') {
            $updates['status'] = 'pending';
        }

        $item->update($updates);
        $item->refresh();

        return $this->respond(
            $request,
            true,
            'تم تحديث موعد إرسال الإشعار المجدول بنجاح',
            200,
            ['item' => $this->serializeItem($item)]
        );
    }

    /**
     * Pause or resume a scheduled notification.
     */
    public function togglePause(Request $request, $id)
    {
        ScheduledNotificationService::ensureSchema();
        $item = ScheduledNotification::findOrFail($id);

        if ($item->status === 'sent' || $item->status === 'sending') {
            return $this->respond($request, false, 'تم إرسال هذا الإشعار بالفعل.', 422);
        }

        $newStatus = ($item->status === 'paused') ? 'pending' : 'paused';
        $item->update(['status' => $newStatus]);
        $item->refresh();

        $msg = $newStatus === 'paused'
            ? 'تم إيقاف الإشعار مؤقتاً — لن يتم إرساله حتى تعيد تفعيله'
            : 'تم استئناف جدولة الإشعار وسيُرسل تلقائياً في موعده';

        return $this->respond($request, true, $msg, 200, ['item' => $this->serializeItem($item)]);
    }

    /**
     * Immediately dispatch a scheduled notification right now without waiting for its timer.
     */
    public function sendNow(Request $request, $id)
    {
        ScheduledNotificationService::ensureSchema();
        $item = ScheduledNotification::findOrFail($id);

        if ($item->status === 'sent' || $item->status === 'sending') {
            return $this->respond($request, false, 'تم إرسال هذا الإشعار مسبقاً.', 422);
        }

        $ok = ScheduledNotificationService::dispatchScheduledItem($item, true);
        $item->refresh();

        if (!$ok) {
            return $this->respond($request, false, 'تعذّر إرسال الإشعار، يرجى التحقق من السجل.', 500);
        }

        return $this->respond(
            $request,
            true,
            'تم إرسال الإشعار فوراً بنجاح إلى (' . $item->recipients_count . ') جهاز',
            200,
            ['item' => $this->serializeItem($item)]
        );
    }

    /**
     * Delete/cancel a scheduled notification record.
     */
    public function destroy(Request $request, $id)
    {
        ScheduledNotificationService::ensureSchema();
        $item = ScheduledNotification::findOrFail($id);
        $item->delete();

        return $this->respond($request, true, 'تم إلغاء وحذف الإشعار المجدول بنجاح');
    }

    /**
     * AJAX endpoint called automatically when a live countdown reaches 00:00:00 on screen.
     */
    public function dispatchDueAjax()
    {
        ScheduledNotificationService::ensureSchema();
        $dispatchedCount = ScheduledNotificationService::dispatchDueNotifications();

        $recentItems = ScheduledNotification::orderByRaw("CASE WHEN status IN ('pending', 'sending') THEN 0 WHEN status = 'paused' THEN 1 ELSE 2 END ASC")
            ->orderByRaw("CASE WHEN status IN ('pending', 'paused', 'sending') THEN scheduled_at END ASC")
            ->orderByDesc('id')
            ->limit(15)
            ->get()
            ->map(fn (ScheduledNotification $i) => $this->serializeItem($i))
            ->values();

        return response()->json([
            'status' => true,
            'dispatched_count' => $dispatchedCount,
            'server_now_ms' => Carbon::now('UTC')->getTimestamp() * 1000,
            'items' => $recentItems,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    private function serializeItem(ScheduledNotification $item): array
    {
        return [
            'id' => (int) $item->id,
            'title' => (string) $item->title,
            'photo_url' => $item->photo_url,
            'target_type' => (string) $item->target_type,
            'target_count' => is_array($item->target_user_ids) ? count($item->target_user_ids) : 0,
            'memorial_name' => $item->memorial_name,
            'status' => (string) $item->status,
            'scheduled_epoch_ms' => $item->scheduledEpochMs(),
            'sent_epoch_ms' => $item->sentAtUtc() ? ($item->sentAtUtc()->getTimestamp() * 1000) : null,
            'recipients_count' => (int) $item->recipients_count,
        ];
    }

    private function respond(Request $request, bool $ok, string $message, int $httpCode = 200, array $extra = [])
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(array_merge([
                'status' => $ok,
                'message' => $message,
            ], $extra), $httpCode, [], JSON_UNESCAPED_UNICODE);
        }

        return redirect()->back()->with([
            'message' => $message,
            'alert-type' => $ok ? 'success' : 'error',
        ]);
    }
}
