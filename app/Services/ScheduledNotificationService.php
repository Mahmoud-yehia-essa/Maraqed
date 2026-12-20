<?php

namespace App\Services;

use App\Models\FamilyTreeMember;
use App\Models\Notification;
use App\Models\ScheduledNotification;
use App\Models\Tomb;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ScheduledNotificationService
{
    private static bool $schemaChecked = false;

    /**
     * Auto-ensure `scheduled_notifications` table exists without requiring manual CLI migrate on deployment.
     */
    public static function ensureSchema(): void
    {
        if (self::$schemaChecked) {
            return;
        }

        try {
            if (!Schema::hasTable('scheduled_notifications')) {
                Schema::create('scheduled_notifications', function (Blueprint $table) {
                    $table->id();
                    $table->string('title');
                    $table->longText('description');
                    $table->string('photo_url', 500)->nullable();
                    $table->string('target_type', 20)->default('all');
                    $table->json('target_user_ids')->nullable();
                    $table->string('memorial_key', 190)->nullable()->index();
                    $table->string('memorial_name')->nullable();
                    $table->dateTime('scheduled_at')->index();
                    $table->string('timezone_label', 80)->nullable();
                    $table->string('status', 24)->default('pending')->index();
                    $table->dateTime('sent_at')->nullable();
                    $table->unsignedInteger('recipients_count')->default(0);
                    $table->unsignedBigInteger('created_by')->nullable();
                    $table->text('error_message')->nullable();
                    $table->timestamps();
                });
            }
            self::$schemaChecked = true;
        } catch (\Throwable $e) {
            Log::warning('ScheduledNotificationService ensureSchema warning: ' . $e->getMessage());
        }
    }

    /**
     * Resolve verified deceased photos on disk (Family Tree photo -> Tomb Photo2 portrait -> Tomb DeathPhoto headstone).
     *
     * @return array{
     *   primary_url: ?string,
     *   primary_label: ?string,
     *   portrait_url: ?string,
     *   headstone_url: ?string
     * }
     */
    public static function resolveDeceasedPhotos($tomb = null, $familyMember = null): array
    {
        $treeUrl = null;
        $portraitUrl = null;
        $headstoneUrl = null;

        $isValidName = function (?string $filename): bool {
            if ($filename === null) {
                return false;
            }
            $f = strtolower(trim($filename));
            return $f !== '' && $f !== 'non' && $f !== 'non.jpg' && $f !== 'non.png' && $f !== 'no_image.jpg' && $f !== 'null';
        };

        if ($familyMember && $isValidName($familyMember->photo ?? null)) {
            $rel = 'family_tree_photos/' . trim((string) $familyMember->photo);
            if (is_file(public_path($rel))) {
                $treeUrl = url($rel);
            }
        }

        if ($tomb) {
            if ($isValidName($tomb->Photo2 ?? null)) {
                $relP2 = 'photos2/' . trim((string) $tomb->Photo2);
                if (is_file(public_path($relP2))) {
                    $portraitUrl = url($relP2);
                }
            }
            if ($isValidName($tomb->DeathPhoto ?? null)) {
                $relDp = 'death_photos/' . trim((string) $tomb->DeathPhoto);
                if (is_file(public_path($relDp))) {
                    $headstoneUrl = url($relDp);
                }
            }
        }

        $effectivePortrait = $treeUrl ?: $portraitUrl;

        if ($effectivePortrait) {
            return [
                'primary_url' => $effectivePortrait,
                'primary_label' => 'الصورة الشخصية',
                'portrait_url' => $effectivePortrait,
                'headstone_url' => $headstoneUrl,
            ];
        }

        if ($headstoneUrl) {
            return [
                'primary_url' => $headstoneUrl,
                'primary_label' => 'صورة الشاهد',
                'portrait_url' => null,
                'headstone_url' => $headstoneUrl,
            ];
        }

        return [
            'primary_url' => null,
            'primary_label' => null,
            'portrait_url' => null,
            'headstone_url' => null,
        ];
    }

    /**
     * Find a deceased person's photos by tomb_id, member_id, or Arabic name.
     */
    public static function lookupPhotosForMemorial(?int $tombId, ?int $memberId, string $memorialName = ''): array
    {
        $tomb = null;
        $member = null;

        if ($tombId && Schema::hasTable('tombs')) {
            $tomb = Tomb::select('id', 'Name', 'Photo2', 'DeathPhoto')->find($tombId);
        }
        if ($memberId && Schema::hasTable('family_tree_members')) {
            $member = FamilyTreeMember::select('id', 'full_name', 'photo', 'linked_tomb_id')->find($memberId);
            if (!$tomb && $member && $member->linked_tomb_id && Schema::hasTable('tombs')) {
                $tomb = Tomb::select('id', 'Name', 'Photo2', 'DeathPhoto')->find($member->linked_tomb_id);
            }
        }

        $normTarget = RemembranceTickerService::normalizeArabicKey($memorialName);

        if (!$tomb && $normTarget !== '' && Schema::hasTable('tombs')) {
            $candidates = Tomb::select('id', 'Name', 'Photo2', 'DeathPhoto')
                ->whereNotNull('Name')
                ->get();
            foreach ($candidates as $cand) {
                if (RemembranceTickerService::normalizeArabicKey((string) $cand->Name) === $normTarget) {
                    $tomb = $cand;
                    break;
                }
            }
        }

        if (!$member && $normTarget !== '' && Schema::hasTable('family_tree_members')) {
            $mCandidates = FamilyTreeMember::select('id', 'full_name', 'photo', 'linked_tomb_id')
                ->where('is_deceased', true)
                ->get();
            foreach ($mCandidates as $mc) {
                if (RemembranceTickerService::normalizeArabicKey((string) $mc->full_name) === $normTarget) {
                    $member = $mc;
                    break;
                }
            }
        }

        return self::resolveDeceasedPhotos($tomb, $member);
    }

    /**
     * Compose final notification HTML description with optional top image (100% compatible with Maraqed mobile app).
     */
    public static function composeDescriptionWithPhoto(string $description, ?string $photoUrl): string
    {
        $cleanPhoto = trim((string) $photoUrl);
        if ($cleanPhoto === '') {
            return $description;
        }

        // Avoid double-prepending if description already begins with this image
        if (str_contains($description, $cleanPhoto)) {
            return $description;
        }

        $safeUrl = htmlspecialchars($cleanPhoto, ENT_QUOTES, 'UTF-8');
        $imageHtml = '<img src="' . $safeUrl . '" alt="Notification Image" style="max-width: 100%; height: auto; display: block; margin-bottom: 10px;">';
        return $imageHtml . $description;
    }

    /**
     * Shared broadcast engine: inserts Notification rows + dispatches FCM HTTP v1 batches.
     *
     * @param  array<int|string>  $selectedUsers  ['all'] or array of user IDs
     * @return int Number of unique device tokens notified
     */
    public static function broadcastNow(string $title, string $description, ?string $photoUrl, array $selectedUsers): int
    {
        @set_time_limit(120);

        $modifiedDescription = self::composeDescriptionWithPhoto($description, $photoUrl);

        if (in_array('all', $selectedUsers, true) || empty($selectedUsers)) {
            $users = User::whereNotNull('token')
                ->where('token', '!=', '')
                ->get(['id', 'token']);
        } else {
            $ids = array_values(array_filter(array_map('intval', $selectedUsers), fn (int $v) => $v > 0));
            $users = User::whereIn('id', $ids)
                ->whereNotNull('token')
                ->where('token', '!=', '')
                ->get(['id', 'token']);
        }

        if ($users->isEmpty()) {
            return 0;
        }

        $now = now();
        $body = '';
        $postId = '123';
        $status = 'active';

        // 1. Fast bulk insert into `notifications`
        foreach ($users->chunk(500) as $userChunk) {
            $rows = [];
            foreach ($userChunk as $user) {
                $rows[] = [
                    'user_id' => $user->id,
                    'title' => $title,
                    'des' => $modifiedDescription,
                    'user_view' => 'no',
                    'created_at' => $now,
                ];
            }
            if (!empty($rows)) {
                Notification::insert($rows);
            }
        }

        // 2. Aggregated unread badge counts per user
        $unreadCounts = [];
        foreach ($users->pluck('id')->chunk(1000) as $idChunk) {
            $counts = Notification::whereIn('user_id', $idChunk)
                ->where('user_view', 'no')
                ->selectRaw('user_id, COUNT(*) as cnt')
                ->groupBy('user_id')
                ->pluck('cnt', 'user_id');

            foreach ($counts as $uid => $cnt) {
                $unreadCounts[$uid] = max(1, (int) $cnt);
            }
        }

        // 3. Deduplicated parallel FCM batches of 50
        $pushItems = [];
        $seenTokens = [];

        foreach ($users as $user) {
            $token = trim((string) $user->token);
            if ($token === '' || isset($seenTokens[$token])) {
                continue;
            }
            $seenTokens[$token] = true;
            $pushItems[] = [
                'token' => $token,
                'badge' => $unreadCounts[$user->id] ?? 1,
            ];
        }

        $firebaseService = new FirebaseNotificationService();
        foreach (array_chunk($pushItems, 50) as $batch) {
            $firebaseService->sendBatch($batch, $title, $body, $postId, $status);
        }

        return count($pushItems);
    }

    /**
     * Atomically claim and dispatch a single scheduled notification.
     */
    public static function dispatchScheduledItem(ScheduledNotification $item, bool $allowPausedOrFuture = false): bool
    {
        self::ensureSchema();

        $allowedStatuses = $allowPausedOrFuture ? ['pending', 'paused', 'failed'] : ['pending'];

        $claimed = ScheduledNotification::where('id', $item->id)
            ->whereIn('status', $allowedStatuses)
            ->update([
                'status' => 'sending',
                'updated_at' => Carbon::now('UTC')->format('Y-m-d H:i:s'),
            ]);

        if ($claimed !== 1) {
            return false;
        }

        try {
            $selected = ($item->target_type === 'selected' && is_array($item->target_user_ids) && !empty($item->target_user_ids))
                ? $item->target_user_ids
                : ['all'];

            $sentDevices = self::broadcastNow(
                (string) $item->title,
                (string) $item->description,
                $item->photo_url,
                $selected
            );

            ScheduledNotification::where('id', $item->id)->update([
                'status' => 'sent',
                'sent_at' => Carbon::now('UTC')->format('Y-m-d H:i:s'),
                'recipients_count' => $sentDevices,
                'error_message' => null,
                'updated_at' => Carbon::now('UTC')->format('Y-m-d H:i:s'),
            ]);

            return true;
        } catch (\Throwable $e) {
            Log::error('ScheduledNotification dispatch failed for #' . $item->id . ': ' . $e->getMessage());
            ScheduledNotification::where('id', $item->id)->update([
                'status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 500),
                'updated_at' => Carbon::now('UTC')->format('Y-m-d H:i:s'),
            ]);
            return false;
        }
    }

    /**
     * Dispatch all due pending notifications whose UTC `scheduled_at` has arrived.
     */
    public static function dispatchDueNotifications(): int
    {
        self::ensureSchema();
        if (!Schema::hasTable('scheduled_notifications')) {
            return 0;
        }

        $nowUtcStr = Carbon::now('UTC')->format('Y-m-d H:i:s');

        $dueItems = ScheduledNotification::where('status', 'pending')
            ->where('scheduled_at', '<=', $nowUtcStr)
            ->orderBy('scheduled_at')
            ->limit(20)
            ->get();

        $dispatched = 0;
        foreach ($dueItems as $item) {
            if (self::dispatchScheduledItem($item, false)) {
                $dispatched++;
            }
        }

        return $dispatched;
    }

    /**
     * Lightweight throttled background check (runs at most once every 30s after HTTP response is sent).
     */
    public static function opportunisticBackgroundTick(): void
    {
        try {
            $lastRun = (int) Cache::get('mq_sched_notif_tick_ts', 0);
            $nowTs = time();
            if (($nowTs - $lastRun) < 30) {
                return;
            }
            Cache::put('mq_sched_notif_tick_ts', $nowTs, 60);
            self::dispatchDueNotifications();
        } catch (\Throwable $e) {
            // Silent guard so background tick never impacts user traffic
        }
    }
}
