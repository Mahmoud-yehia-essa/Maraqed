<?php

namespace App\Http\Controllers;

use App\Models\ScheduledNotification;
use App\Models\User;
use App\Services\RemembranceTickerService;
use App\Services\ScheduledNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RemembranceCalendarController extends Controller
{
    /**
     * Standalone Annual Remembrance Calendar & Bulk Prayer Scheduler page.
     */
    public function index(Request $request)
    {
        ScheduledNotificationService::ensureSchema();
        ScheduledNotificationService::dispatchDueNotifications();

        $today = Carbon::now()->startOfDay();
        $currentMonth = (int) $today->month;
        $currentYear = (int) $today->year;

        $selectedMonth = (int) $request->query('month', $currentMonth);
        if ($selectedMonth < 1 || $selectedMonth > 12) {
            $selectedMonth = $currentMonth;
        }

        $pool = RemembranceTickerService::buildUnifiedDeceasedPool();
        $activeSchedules = $this->loadActiveSchedulesMap();

        // Build complete 12-month structured calendar dataset
        $monthsData = [];
        $totalAnnualCount = 0;
        $totalScheduledActive = 0;

        for ($m = 1; $m <= 12; $m++) {
            $monthName = RemembranceTickerService::ARABIC_MONTHS[$m] ?? '';
            // Smart target year: months earlier than currentMonth automatically target next calendar year
            $targetYear = ($m < $currentMonth) ? ($currentYear + 1) : $currentYear;
            $isLeapTarget = Carbon::create($targetYear, 1, 1)->isLeapYear();
            $daysInMonth = Carbon::create($targetYear, $m, 1)->daysInMonth;

            // Day of week offset for Saturday-first Arabic calendar grid:
            // Carbon dayOfWeek: 0=Sun, 1=Mon, ..., 5=Fri, 6=Sat -> Saturday-first index: (dayOfWeek + 1) % 7
            $firstDayCarbon = Carbon::create($targetYear, $m, 1);
            $satFirstOffset = ($firstDayCarbon->dayOfWeek + 1) % 7;

            $monthsData[$m] = [
                'month' => $m,
                'name' => $monthName,
                'target_year' => $targetYear,
                'days_in_month' => $daysInMonth,
                'grid_offset' => $satFirstOffset,
                'is_current_month' => ($m === $currentMonth),
                'is_next_month' => ($m === (($currentMonth % 12) + 1)),
                'total_count' => 0,
                'scheduled_count' => 0,
                'schedulable_unscheduled_count' => 0,
                'entries' => [],
            ];
        }

        foreach ($pool as $rec) {
            $p = $rec['parsed'];
            $m = (int) $p['month'];
            if (!isset($monthsData[$m])) {
                continue;
            }

            $totalAnnualCount++;
            $targetYear = $monthsData[$m]['target_year'];
            $isLeap = Carbon::create($targetYear, 1, 1)->isLeapYear();
            $effDay = ($m === 2 && (int) $p['day'] === 29 && !$isLeap) ? 28 : (int) $p['day'];

            $occDate = Carbon::create($targetYear, $m, $effDay)->startOfDay();
            $isToday = $occDate->equalTo($today);
            $isPastThisYear = $occDate->lt($today);

            // If this day already passed earlier in the current month, its next future schedulable date is next year
            $nextFutureYear = $isPastThisYear ? ($targetYear + 1) : $targetYear;
            $nextFutureLeap = Carbon::create($nextFutureYear, 1, 1)->isLeapYear();
            $nextFutureDay = ($m === 2 && (int) $p['day'] === 29 && !$nextFutureLeap) ? 28 : (int) $p['day'];
            $nextFutureIso = sprintf('%04d-%02d-%02d', $nextFutureYear, $m, $nextFutureDay);

            $yearsAtTarget = max(0, $targetYear - (int) $p['year']);
            $yearsLabel = RemembranceTickerService::formatYearsElapsed($yearsAtTarget);
            $nextFutureYearsLabel = RemembranceTickerService::formatYearsElapsed(max(0, $nextFutureYear - (int) $p['year']));
            $formattedDeathDate = sprintf('%02d/%02d/%04d', $p['day'], $p['month'], $p['year']);
            $normKey = $rec['norm_key'];

            $matchedSched = $this->findScheduleForRecord($normKey, $rec['name'], $nextFutureIso, $activeSchedules);
            $isScheduled = ($matchedSched !== null);

            if ($isScheduled) {
                $monthsData[$m]['scheduled_count']++;
                $totalScheduledActive++;
            } elseif (!$isPastThisYear) {
                $monthsData[$m]['schedulable_unscheduled_count']++;
            }

            $baseParams = array_filter([
                'memorial_name' => $rec['name'],
                'memorial_date' => $formattedDeathDate,
                'memorial_years' => $yearsLabel,
                'memorial_block' => $rec['block'] !== '' ? $rec['block'] : null,
                'tomb_id' => $rec['tomb_id'] ?? null,
                'member_id' => $rec['member_id'] ?? null,
                'gender' => $rec['gender'] ?? null,
            ]);

            $scheduleParams = array_merge($baseParams, [
                'memorial_years' => $nextFutureYearsLabel,
                'schedule_mode' => 1,
                'target_date' => $nextFutureIso,
            ]);

            $monthsData[$m]['total_count']++;
            $monthsData[$m]['entries'][] = [
                'norm_key' => $normKey,
                'name' => $rec['name'],
                'short_name' => $this->compactArabicName($rec['name']),
                'gender' => $rec['gender'] ?? 'male',
                'source_label' => $rec['source_label'],
                'block' => $rec['block'],
                'photo_url' => $rec['photo_url'] ?? null,
                'day' => $effDay,
                'original_day' => (int) $p['day'],
                'month' => $m,
                'death_year' => (int) $p['year'],
                'formatted_death_date' => $formattedDeathDate,
                'years_label' => $yearsLabel,
                'occurrence_iso' => $occDate->format('Y-m-d'),
                'next_future_iso' => $nextFutureIso,
                'next_future_year' => $nextFutureYear,
                'is_today' => $isToday,
                'is_past_in_month' => $isPastThisYear,
                'is_scheduled' => $isScheduled,
                'scheduled_id' => $matchedSched ? (int) $matchedSched->id : null,
                'scheduled_status' => $matchedSched ? (string) $matchedSched->status : null,
                'scheduled_epoch_ms' => $matchedSched ? $matchedSched->scheduledEpochMs() : null,
                'edit_url' => $rec['edit_url'],
                'prayer_url' => route('send.notification', $baseParams),
                'schedule_url' => route('send.notification', $scheduleParams),
            ];
        }

        // Sort entries inside each month by day ascending, then death_year descending
        foreach ($monthsData as $mKey => &$mObj) {
            usort($mObj['entries'], function (array $a, array $b): int {
                return ($a['day'] <=> $b['day']) ?: ($b['death_year'] <=> $a['death_year']);
            });
        }
        unset($mObj);

        $recipientUsers = User::whereNotNull('token')
            ->where('token', '!=', '')
            ->orderBy('Name')
            ->get(['id', 'Name']);

        $totalActiveScheduledInDb = ScheduledNotification::whereIn('status', ['pending', 'paused'])->count();

        return view('admin.remembrance.calendar', [
            'monthsData' => array_values($monthsData),
            'selectedMonth' => $selectedMonth,
            'currentMonth' => $currentMonth,
            'currentDay' => (int) $today->day,
            'currentYear' => $currentYear,
            'totalAnnualCount' => $totalAnnualCount,
            'totalActiveScheduledInDb' => $totalActiveScheduledInDb,
            'recipientUsersCount' => $recipientUsers->count(),
            'recipientUsers' => $recipientUsers,
        ]);
    }

    /**
     * Bulk schedule prayer notifications for selected deceased records of a month.
     */
    public function bulkSchedule(Request $request)
    {
        ScheduledNotificationService::ensureSchema();

        $rawItems = $request->input('items', []);
        if (!is_array($rawItems) || empty($rawItems)) {
            return response()->json([
                'status' => false,
                'message' => 'لم يتم اختيار أي ذكرى وفاة للجدولة.',
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        $sameDayMode = $request->input('same_day_mode') === 'merged' ? 'merged' : 'staggered';
        $attachPhotos = $request->boolean('attach_photos', true);
        $staggerMinutes = max(0, min(120, (int) $request->input('stagger_minutes', 15)));
        $timezoneLabel = trim((string) $request->input('timezone_label', '')) ?: null;

        $selectedUsers = (array) $request->input('user_select', ['all']);
        $isAllUsers = in_array('all', $selectedUsers, true) || empty($selectedUsers);
        $cleanUserIds = $isAllUsers
            ? null
            : array_values(array_filter(array_map('intval', $selectedUsers), fn (int $v) => $v > 0));

        $pool = RemembranceTickerService::buildUnifiedDeceasedPool();
        $activeSchedules = $this->loadActiveSchedulesMap();
        $nowUtc = Carbon::now('UTC');

        // Validate and group requested items by target date ISO
        $validByDate = [];
        $skippedAlreadyScheduled = 0;

        foreach ($rawItems as $row) {
            if (!is_array($row)) {
                continue;
            }
            $normKey = trim((string) ($row['norm_key'] ?? ''));
            $unixTs = (int) ($row['scheduled_unix_ts'] ?? 0);
            $dateIso = trim((string) ($row['date_iso'] ?? ''));

            if ($normKey === '' || !isset($pool[$normKey]) || $unixTs <= 0) {
                continue;
            }

            $rec = $pool[$normKey];
            if ($this->findScheduleForRecord($normKey, $rec['name'], $dateIso, $activeSchedules) !== null) {
                $skippedAlreadyScheduled++;
                continue;
            }

            $targetUtc = Carbon::createFromTimestampUTC($unixTs);
            // If chosen time today already passed by a bit, nudge to 10 minutes from now so Today's reminder still sends cleanly
            if ($targetUtc->lte($nowUtc)) {
                $targetUtc = $nowUtc->copy()->addMinutes(10);
            }

            $groupKey = $dateIso !== '' ? $dateIso : $targetUtc->format('Y-m-d');
            $validByDate[$groupKey][] = [
                'rec' => $rec,
                'norm_key' => $normKey,
                'base_utc' => $targetUtc,
                'date_iso' => $groupKey,
            ];
        }

        if (empty($validByDate)) {
            $msg = $skippedAlreadyScheduled > 0
                ? 'جميع الذكريات المختارة مجدولة مسبقاً بالفعل.'
                : 'لا توجد مواعيد مستقبلية صالحة للجدولة.';
            return response()->json([
                'status' => false,
                'message' => $msg,
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        $createdCount = 0;
        $coveredCount = 0;

        foreach ($validByDate as $dateIso => $dayGroup) {
            if ($sameDayMode === 'merged' && count($dayGroup) > 1) {
                // Build one unified collective notification for all anniversaries on this day
                $first = $dayGroup[0];
                $pFirst = $first['rec']['parsed'];
                $mName = RemembranceTickerService::ARABIC_MONTHS[(int) $pFirst['month']] ?? '';
                $dayLabel = $pFirst['day'] . ' ' . $mName;

                $countOnDay = count($dayGroup);
                $title = $countOnDay === 2
                    ? "ذكرى وفاة فقيدي العائلة ({$dayLabel}) — دعاء وترحّم"
                    : "ذكرى وفاة من رحلوا في مثل هذا اليوم ({$dayLabel}) — دعاء وترحّم";

                $linesHtml = '<p><strong>إنا لله وإنا إليه راجعون</strong></p>'
                    . "<p>تمرّ علينا في ({$dayLabel}) ذكرى وفاة كوكبة من فقيدينا الكرام من عائلة آل معرفي:</p><ul>";

                $primaryPhoto = null;
                foreach ($dayGroup as $gItem) {
                    $r = $gItem['rec'];
                    $p = $r['parsed'];
                    $occYear = (int) substr($dateIso, 0, 4) ?: (int) date('Y');
                    $yrs = RemembranceTickerService::formatYearsElapsed(max(0, $occYear - (int) $p['year']));
                    $fDate = sprintf('%02d/%02d/%04d', $p['day'], $p['month'], $p['year']);
                    $mercy = ($r['gender'] ?? 'male') === 'female' ? 'رحمها الله' : 'رحمه الله';
                    $blk = $r['block'] !== '' ? (' • بلوك ' . e($r['block'])) : '';
                    $linesHtml .= '<li><strong>' . e($r['name']) . "</strong> ({$mercy} — تاريخ الوفاة: {$fDate} • {$yrs}{$blk})</li>";
                    if ($attachPhotos && $primaryPhoto === null && !empty($r['photo_url'])) {
                        $primaryPhoto = $r['photo_url'];
                    }
                }

                $linesHtml .= '</ul><p>نسألكم الدعاء لهم جميعاً وقراءة سورة الفاتحة على أرواحهم الطاهرة. اللهم اغفر لهم وارحمهم وعافهم واعف عنهم وأكرم نزلهم واجعل قبورهم روضة من رياض الجنة.</p>';

                ScheduledNotification::create([
                    'title' => $title,
                    'description' => $linesHtml,
                    'photo_url' => $primaryPhoto,
                    'target_type' => $isAllUsers ? 'all' : 'selected',
                    'target_user_ids' => $cleanUserIds,
                    'memorial_key' => 'merged_' . $dateIso,
                    'memorial_name' => 'ذكرى جماعية (' . $dayLabel . ')',
                    'scheduled_at' => $first['base_utc']->format('Y-m-d H:i:s'),
                    'timezone_label' => $timezoneLabel,
                    'status' => 'pending',
                    'created_by' => Auth::id(),
                ]);

                $createdCount++;
                $coveredCount += $countOnDay;
            } else {
                // Individual personalized notification per deceased person (staggered cleanly within the same daytime window)
                $countInDayGroup = count($dayGroup);
                $effectiveStagger = $staggerMinutes;
                if ($countInDayGroup > 1 && (($countInDayGroup - 1) * $staggerMinutes) > 480) {
                    $effectiveStagger = max(1, (int) floor(480 / ($countInDayGroup - 1)));
                }

                foreach ($dayGroup as $idxOnDay => $gItem) {
                    $r = $gItem['rec'];
                    $p = $r['parsed'];
                    $occYear = (int) substr($dateIso, 0, 4) ?: (int) date('Y');
                    $yrs = RemembranceTickerService::formatYearsElapsed(max(0, $occYear - (int) $p['year']));
                    $fDate = sprintf('%02d/%02d/%04d', $p['day'], $p['month'], $p['year']);
                    $isFemale = (($r['gender'] ?? 'male') === 'female');

                    $scheduledUtc = $gItem['base_utc']->copy()->addMinutes($idxOnDay * $effectiveStagger);

                    $title = "ذكرى وفاة {$r['name']} — دعاء وترحّم";
                    $description = $this->composeMemorialHtml($r['name'], $isFemale, $fDate, $yrs, $r['block']);

                    ScheduledNotification::create([
                        'title' => $title,
                        'description' => $description,
                        'photo_url' => $attachPhotos ? ($r['photo_url'] ?? null) : null,
                        'target_type' => $isAllUsers ? 'all' : 'selected',
                        'target_user_ids' => $cleanUserIds,
                        'memorial_key' => $gItem['norm_key'],
                        'memorial_name' => $r['name'],
                        'scheduled_at' => $scheduledUtc->format('Y-m-d H:i:s'),
                        'timezone_label' => $timezoneLabel,
                        'status' => 'pending',
                        'created_by' => Auth::id(),
                    ]);

                    $createdCount++;
                    $coveredCount++;
                }
            }
        }

        $msg = "تمت جدولة ({$createdCount}) إشعار دعاء بنجاح لعدد ({$coveredCount}) من الراحلين";
        if ($skippedAlreadyScheduled > 0) {
            $msg .= " (وتم تخطي {$skippedAlreadyScheduled} لكونها مجدولة مسبقاً)";
        }

        return response()->json([
            'status' => true,
            'created_count' => $createdCount,
            'covered_count' => $coveredCount,
            'skipped_count' => $skippedAlreadyScheduled,
            'message' => $msg,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Cancel/clear all pending/paused scheduled remembrance notifications for a specific month.
     */
    public function clearMonthSchedule(Request $request)
    {
        ScheduledNotificationService::ensureSchema();
        $month = (int) $request->input('month', 0);
        if ($month < 1 || $month > 12) {
            return response()->json([
                'status' => false,
                'message' => 'يرجى تحديد شهر صالح.',
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        $pool = RemembranceTickerService::buildUnifiedDeceasedPool();
        $monthKeys = [];
        foreach ($pool as $rec) {
            if ((int) $rec['parsed']['month'] === $month) {
                $monthKeys[] = $rec['norm_key'];
            }
        }

        $monthPad = sprintf('-%02d-', $month);

        $deleted = ScheduledNotification::whereIn('status', ['pending', 'paused'])
            ->where(function ($q) use ($monthKeys, $monthPad) {
                if (!empty($monthKeys)) {
                    $q->whereIn('memorial_key', $monthKeys);
                }
                $q->orWhere('memorial_key', 'like', 'merged_%' . $monthPad . '%');
            })
            ->delete();

        $monthName = RemembranceTickerService::ARABIC_MONTHS[$month] ?? '';

        return response()->json([
            'status' => true,
            'deleted_count' => $deleted,
            'message' => "تم إلغاء ({$deleted}) إشعار مجدول في شهر {$monthName}.",
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    private function composeMemorialHtml(string $name, bool $isFemale, string $formattedDate, string $yearsLabel, string $block): string
    {
        $safeName = e($name);
        $metaParts = ['تاريخ الوفاة: ' . e($formattedDate), e($yearsLabel)];
        if ($block !== '') {
            $metaParts[] = 'بلوك ' . e($block);
        }
        $metaLine = '<p>(' . implode(' • ', $metaParts) . ')</p>';

        if ($isFemale) {
            return '<p><strong>إنا لله وإنا إليه راجعون</strong></p>'
                . "<p>تمرّ علينا ذكرى وفاة فقيدة العائلة <strong>{$safeName}</strong> رحمها الله وأسكنها فسيح جناته.</p>"
                . $metaLine
                . '<p>نسألكم الدعاء لها وقراءة سورة الفاتحة على روحها الطاهرة. اللهم اغفر لها وارحمها وعافها واعف عنها وأكرم نزلها ووسّع مدخلها واجعل قبرها روضة من رياض الجنة.</p>';
        }

        return '<p><strong>إنا لله وإنا إليه راجعون</strong></p>'
            . "<p>تمرّ علينا ذكرى وفاة فقيد العائلة <strong>{$safeName}</strong> رحمه الله وأسكنه فسيح جناته.</p>"
            . $metaLine
            . '<p>نسألكم الدعاء له وقراءة سورة الفاتحة على روحه الطاهرة. اللهم اغفر له وارحمه وعافه واعف عنه وأكرم نزله ووسّع مدخله واجعل قبره روضة من رياض الجنة.</p>';
    }

    private function loadActiveSchedulesMap(): array
    {
        $byKey = [];
        $mergedList = [];

        $rows = ScheduledNotification::whereIn('status', ['pending', 'paused'])
            ->orderByDesc('id')
            ->get();

        foreach ($rows as $r) {
            $k = (string) ($r->memorial_key ?? '');
            if ($k === '') {
                continue;
            }
            if (str_starts_with($k, 'merged_')) {
                $mergedList[] = $r;
            } elseif (!isset($byKey[$k])) {
                $byKey[$k] = $r;
            }
        }

        return ['by_key' => $byKey, 'merged' => $mergedList];
    }

    private function findScheduleForRecord(string $normKey, string $fullName, string $dateIso, array $activeSchedules): ?ScheduledNotification
    {
        if (isset($activeSchedules['by_key'][$normKey])) {
            return $activeSchedules['by_key'][$normKey];
        }
        foreach ($activeSchedules['merged'] as $mRow) {
            if ($dateIso !== '' && $mRow->memorial_key === ('merged_' . $dateIso) && str_contains((string) $mRow->description, $fullName)) {
                return $mRow;
            }
        }
        return null;
    }

    private function compactArabicName(string $fullName): string
    {
        $clean = trim((string) preg_replace('/\(.*?\)/u', '', $fullName));
        $parts = array_values(array_filter(explode(' ', $clean), fn ($w) => $w !== ''));
        if (count($parts) <= 3) {
            return $clean ?: $fullName;
        }
        return $parts[0] . ' ' . $parts[1] . ' ' . end($parts);
    }
}
