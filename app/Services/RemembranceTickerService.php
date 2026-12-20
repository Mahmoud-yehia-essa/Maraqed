<?php

namespace App\Services;

use App\Models\FamilyTreeMember;
use App\Models\Tomb;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class RemembranceTickerService
{
    public const ARABIC_MONTHS = [
        1 => 'يناير',
        2 => 'فبراير',
        3 => 'مارس',
        4 => 'أبريل',
        5 => 'مايو',
        6 => 'يونيو',
        7 => 'يوليو',
        8 => 'أغسطس',
        9 => 'سبتمبر',
        10 => 'أكتوبر',
        11 => 'نوفمبر',
        12 => 'ديسمبر',
    ];

    /**
     * Known female first names that do not end in Taa Marbuta (ة).
     */
    private const FEMALE_EXACT_FIRST_NAMES = [
        'احلام', 'اختر', 'اسماء', 'اكرام', 'اناس', 'ايناس', 'اسيه', 'آسيه',
        'امل', 'امال', 'ايمان', 'انوار', 'ابتسام', 'انتصار', 'ازهار', 'افراح',
        'بتول', 'بكم', 'بيبي', 'بلقيس', 'بشاير', 'بدور', 'تهاني', 'تسنيم',
        'جواهر', 'جميله', 'حنان', 'حياه', 'حصه', 'خانم', 'خلود', 'خوله',
        'دنيا', 'دلال', 'رباب', 'رجاء', 'ريم', 'رغد', 'روان', 'رحاب',
        'زعفران', 'زمزم', 'زهراء', 'زينب', 'زهره', 'ساره', 'سعاد', 'سحر',
        'سلمى', 'سلوى', 'سهام', 'سوسن', 'شهد', 'شوق', 'شيماء', 'شيرين',
        'صغرى', 'صباح', 'صفاء', 'ضحى', 'طيبه', 'عبير', 'عصمت', 'عنايات',
        'عائشه', 'عنود', 'العنود', 'غدير', 'غاده', 'فاتن', 'فرح', 'فردوس',
        'فاطمه', 'قدم', 'قمر', 'كوثر', 'كبرى', 'ليلى', 'لمى', 'لبنى', 'لولوه',
        'مريم', 'منال', 'منى', 'منيره', 'مها', 'مهري', 'مي', 'مينو', 'ملاك',
        'نرجس', 'نوال', 'نور', 'نوره', 'نهى', 'ندى', 'نجود', 'نسرين',
        'هاجر', 'هدى', 'هند', 'هناء', 'هيا', 'هياء', 'وداد', 'وفاء', 'وسميه',
        'ياسمين', 'يسرى', 'يمنى',
    ];

    /**
     * Known male first names ending in Taa Marbuta (ة) so they are never misclassified as female.
     */
    private const MALE_TAA_EXCEPTIONS = [
        'حمزه', 'اسامه', 'طلحه', 'عبيده', 'معاويه', 'قتيبه', 'حذيفه',
        'عطيه', 'خليفه', 'عقبه', 'شيبه', 'قتاده', 'عكرمه', 'شعبه', 'ربيعه',
    ];

    /**
     * Single unified deduplicated pool of deceased records across ALL months from Tombs + Family Tree.
     * Used by BOTH the Top Broadcast Ticker and the Lower Dashboard Remembrance Card so counts ALWAYS match 100%.
     */
    public static function buildUnifiedDeceasedPool($tombs = null, $familyMembers = null): array
    {
        $pool = [];

        if ($familyMembers === null) {
            $familyMembers = Schema::hasTable('family_tree_members')
                ? FamilyTreeMember::where('is_deceased', true)
                    ->select('id', 'full_name', 'gender', 'is_deceased', 'death_date', 'linked_tomb_id')
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get()
                : collect();
        }

        if ($tombs === null) {
            $tCols = ['id', 'Name', 'BlockNumber', 'DeathDate'];
            if (Schema::hasTable('tombs')) {
                if (Schema::hasColumn('tombs', 'Photo2')) {
                    $tCols[] = 'Photo2';
                }
                if (Schema::hasColumn('tombs', 'DeathPhoto')) {
                    $tCols[] = 'DeathPhoto';
                }
                $tombs = Tomb::whereNotNull('DeathDate')
                    ->where('DeathDate', '!=', '')
                    ->select($tCols)
                    ->orderByDesc('id')
                    ->get();
            } else {
                $tombs = collect();
            }
        }

        $genderByNormName = [];
        $memberByNormName = [];
        foreach ($familyMembers as $fm) {
            if (isset($fm->is_deceased) && !$fm->is_deceased) {
                continue;
            }
            $norm = self::normalizeArabicKey((string) ($fm->full_name ?? ''));
            if ($norm !== '') {
                $memberByNormName[$norm] = $fm;
                if (in_array($fm->gender ?? null, ['male', 'female'], true)) {
                    $genderByNormName[$norm] = $fm->gender;
                }
            }
        }

        // 1. Index all dated Tombs across all months first (Tombs are primary grave records)
        foreach ($tombs as $t) {
            $name = trim((string) ($t->Name ?? ''));
            if ($name === '') {
                continue;
            }

            $parsed = self::parseFlexibleDeathDate($t->DeathDate ?? null);
            if ($parsed === null) {
                continue;
            }

            // Skip year-only imports stored as YYYY-01-01
            if ($parsed['month'] === 1 && $parsed['day'] === 1) {
                continue;
            }

            $key = self::normalizeArabicKey($name);
            if ($key === '') {
                continue;
            }

            $matchedMember = $memberByNormName[$key] ?? null;
            $photos = ScheduledNotificationService::resolveDeceasedPhotos($t, $matchedMember);

            $pool[$key] = [
                'norm_key' => $key,
                'name' => $name,
                'gender' => $genderByNormName[$key] ?? self::detectArabicGender($name),
                'source' => 'tomb',
                'source_label' => 'المراقد',
                'tomb_id' => (int) $t->id,
                'member_id' => $matchedMember ? (int) $matchedMember->id : null,
                'block' => trim((string) ($t->BlockNumber ?? '')),
                'parsed' => $parsed,
                'photo_url' => $photos['primary_url'],
                'photo_label' => $photos['primary_label'],
                'portrait_url' => $photos['portrait_url'],
                'headstone_url' => $photos['headstone_url'],
                'edit_url' => route('edit.tomb', $t->id),
            ];
        }

        // 2. Merge Family Tree deceased members (deduplicating against the full Tombs pool across all months)
        foreach ($familyMembers as $m) {
            if ((isset($m->is_deceased) && !$m->is_deceased) || empty($m->death_date)) {
                continue;
            }

            $name = trim((string) ($m->full_name ?? ''));
            if ($name === '') {
                continue;
            }

            $parsed = self::parseFlexibleDeathDate((string) $m->death_date);
            if ($parsed === null) {
                continue;
            }

            if ($parsed['month'] === 1 && $parsed['day'] === 1) {
                continue;
            }

            $key = self::normalizeArabicKey($name);
            if ($key === '') {
                continue;
            }

            $explicitGender = in_array($m->gender ?? null, ['male', 'female'], true)
                ? $m->gender
                : self::detectArabicGender($name);

            if (isset($pool[$key])) {
                $pool[$key]['source'] = 'both';
                $pool[$key]['source_label'] = 'المراقد والشجرة';
                $pool[$key]['member_id'] = (int) $m->id;
                if (in_array($m->gender ?? null, ['male', 'female'], true)) {
                    $pool[$key]['gender'] = $m->gender;
                }
            } else {
                $photos = ScheduledNotificationService::resolveDeceasedPhotos(null, $m);
                $pool[$key] = [
                    'norm_key' => $key,
                    'name' => $name,
                    'gender' => $explicitGender,
                    'source' => 'family_tree',
                    'source_label' => 'شجرة العائلة',
                    'tomb_id' => null,
                    'member_id' => (int) $m->id,
                    'block' => '',
                    'parsed' => $parsed,
                    'photo_url' => $photos['primary_url'],
                    'photo_label' => $photos['primary_label'],
                    'portrait_url' => $photos['portrait_url'],
                    'headstone_url' => $photos['headstone_url'],
                    'edit_url' => route('edit.family.member', $m->id),
                ];
            }
        }

        return $pool;
    }

    /**
     * Build the remembrance ticker payload for today & current month across Tombs + Family Tree.
     * Note: `month_items` & `month_count` include ALL anniversaries of the current month
     * (matching the lower Remembrance Card's month tab 100%), ordered with other days first
     * so transitioning from the "Today" chapter into the "Month" chapter never repeats the same name back-to-back.
     */
    public static function buildTickerPayload($tombs = null, $familyMembers = null): array
    {
        $now = Carbon::now();
        $today = $now->copy()->startOfDay();
        $currentMonth = (int) $today->month;
        $currentDay = (int) $today->day;
        $monthName = self::ARABIC_MONTHS[$currentMonth] ?? '';

        $emptyPayload = [
            'today_date_label' => $currentDay . ' ' . $monthName . ' ' . $today->year . 'م',
            'month_name' => $monthName,
            'today_count' => 0,
            'month_count' => 0,
            'total_count' => 0,
            'today_items' => [],
            'month_items' => [],
            'items' => [],
        ];

        try {
            $pool = self::buildUnifiedDeceasedPool($tombs, $familyMembers);

            $todayChapterItems = [];
            $monthOtherDaysItems = [];
            $monthTodayAsMonthItems = [];

            foreach ($pool as $rec) {
                $p = $rec['parsed'];
                if ($p['month'] !== $currentMonth) {
                    continue;
                }

                $isFemale = ($rec['gender'] === 'female');
                $isToday = ($p['day'] === $currentDay && $p['month'] === $currentMonth);

                if (!$isToday && $currentMonth === 2 && $currentDay === 28 && !$today->isLeapYear() && $p['month'] === 2 && $p['day'] === 29) {
                    $isToday = true;
                }

                $yearsElapsed = max(0, (int) $today->year - $p['year']);
                $yearsLabel = self::formatYearsElapsed($yearsElapsed);
                $dayMonthLabel = $p['day'] . ' ' . $monthName;
                $fullDateArabic = $p['day'] . ' ' . $monthName . ' ' . $p['year'] . 'م';
                $formattedNumericDate = sprintf('%02d/%02d/%04d', $p['day'], $p['month'], $p['year']);

                $prayerUrl = route('send.notification', array_filter([
                    'memorial_name' => $rec['name'],
                    'memorial_date' => $formattedNumericDate,
                    'memorial_years' => $yearsLabel,
                    'memorial_block' => $rec['block'] !== '' ? $rec['block'] : null,
                    'tomb_id' => $rec['tomb_id'] ?? null,
                    'member_id' => $rec['member_id'] ?? null,
                    'gender' => $rec['gender'] ?? null,
                ]));

                $monthFormattedEntry = [
                    'scope' => 'month',
                    'is_today' => $isToday,
                    'gender' => $rec['gender'],
                    'badge' => 'في مثل هذا الشهر • ' . $dayMonthLabel . ($isToday ? ' (اليوم)' : ''),
                    'lead_phrase' => $isFemale
                        ? 'توفّيت المغفور لها بإذن الله'
                        : 'توفّي المغفور له بإذن الله',
                    'name' => $rec['name'],
                    'date_phrase' => '(' . $fullDateArabic . ' • ' . $yearsLabel . ')',
                    'prayer_phrase' => $isFemale
                        ? 'رحمها الله وأسكنها فسيح جناته • الفاتحة والدعاء لها'
                        : 'رحمه الله وأسكنه فسيح جناته • الفاتحة والدعاء له',
                    'day_of_month' => (int) $p['day'],
                    'year' => (int) $p['year'],
                    'edit_url' => $rec['edit_url'],
                    'prayer_url' => $prayerUrl,
                ];

                if ($isToday) {
                    $todayChapterItems[] = [
                        'scope' => 'today',
                        'is_today' => true,
                        'gender' => $rec['gender'],
                        'badge' => 'في مثل هذا اليوم',
                        'lead_phrase' => $isFemale
                            ? 'انتقلت إلى رحمة الله تعالى المغفور لها بإذن الله'
                            : 'انتقل إلى رحمة الله تعالى المغفور له بإذن الله',
                        'name' => $rec['name'],
                        'date_phrase' => '(' . $fullDateArabic . ' • ' . $yearsLabel . ')',
                        'prayer_phrase' => $isFemale
                            ? 'نسألكم قراءة الفاتحة والدعاء لروحها الطاهرة بالرحمة والمغفرة'
                            : 'نسألكم قراءة الفاتحة والدعاء لروحه الطاهرة بالرحمة والمغفرة',
                        'day_of_month' => (int) $p['day'],
                        'year' => (int) $p['year'],
                        'edit_url' => $rec['edit_url'],
                        'prayer_url' => $prayerUrl,
                    ];

                    $monthTodayAsMonthItems[] = $monthFormattedEntry;
                } else {
                    $monthOtherDaysItems[] = $monthFormattedEntry;
                }
            }

            usort($todayChapterItems, fn (array $a, array $b) => ($b['year'] <=> $a['year']) ?: strcmp($a['name'], $b['name']));
            usort($monthTodayAsMonthItems, fn (array $a, array $b) => ($b['year'] <=> $a['year']) ?: strcmp($a['name'], $b['name']));

            // Sort other days of the month: upcoming days ascending, then recent past days descending
            usort($monthOtherDaysItems, function (array $a, array $b) use ($currentDay): int {
                $aUpcoming = $a['day_of_month'] > $currentDay;
                $bUpcoming = $b['day_of_month'] > $currentDay;
                if ($aUpcoming !== $bUpcoming) {
                    return $aUpcoming ? -1 : 1;
                }
                if ($aUpcoming) {
                    return ($a['day_of_month'] <=> $b['day_of_month']) ?: ($b['year'] <=> $a['year']);
                }
                return ($b['day_of_month'] <=> $a['day_of_month']) ?: ($b['year'] <=> $a['year']);
            });

            // All anniversaries of the current month (other days first so transition from Today doesn't repeat immediately, then Today's items)
            $allMonthChapterItems = array_merge($monthOtherDaysItems, $monthTodayAsMonthItems);

            return [
                'today_date_label' => $currentDay . ' ' . $monthName . ' ' . $today->year . 'م',
                'month_name' => $monthName,
                'today_count' => count($todayChapterItems),
                'month_count' => count($allMonthChapterItems),
                'total_count' => count($allMonthChapterItems),
                'today_items' => $todayChapterItems,
                'month_items' => $allMonthChapterItems,
                'items' => array_merge($todayChapterItems, $monthOtherDaysItems),
            ];
        } catch (\Throwable $e) {
            return $emptyPayload;
        }
    }

    /**
     * Normalize Arabic name for deduplication across Tombs and Family Tree.
     */
    public static function normalizeArabicKey(string $name): string
    {
        $core = trim((string) preg_replace('/\(.*?\)/u', '', $name));
        if ($core === '') {
            $core = $name;
        }
        $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}ـ]/u', '', mb_strtolower(trim($core)));
        $s = str_replace(['أ', 'إ', 'آ'], 'ا', (string) $s);
        $s = str_replace(['ة', 'ى'], ['ه', 'ي'], $s);
        return preg_replace('/\s+/u', ' ', trim($s)) ?: '';
    }

    /**
     * Accurately detect male vs female from Arabic full name + parenthetical kinship clues.
     */
    public static function detectArabicGender(string $fullName): string
    {
        if (preg_match('/\(\s*(زوجة|زوجه|حرم|والدة|والده|أم|ام|ابنة|ابنه|بنت|أخت|اخت|عمة|عمه|خالة|خاله)\b/u', $fullName)) {
            return 'female';
        }
        if (preg_match('/\(\s*(زوج|والد|ابن|أخ|اخ|عم|خال)\b/u', $fullName)) {
            return 'male';
        }

        $clean = trim((string) preg_replace('/\(.*?\)/u', '', $fullName));
        $clean = (string) preg_replace('/[\x{064B}-\x{065F}\x{0670}ـ]/u', '', $clean);

        if (preg_match('/^(الحاجة|الحاجه|المرحومة|المرحومه|السيدة|السيده|الشيخة|الشيخه|أم|ام)\s+/u', $clean)) {
            return 'female';
        }
        if (preg_match('/^(الحاج|المرحوم|السيد|سيد|الشيخ|شيخ|الملا|ملا|أبو|ابو)\s+/u', $clean)) {
            return 'male';
        }

        $firstToken = explode(' ', trim($clean))[0] ?? '';
        if ($firstToken === '') {
            return 'male';
        }

        $normFirst = str_replace(['أ', 'إ', 'آ'], 'ا', $firstToken);
        $normFirstH = str_replace('ة', 'ه', $normFirst);

        if (mb_strpos($normFirst, 'اسيه') === 0 || mb_strpos($normFirst, 'اسية') === 0) {
            return 'female';
        }

        if (in_array($normFirstH, self::MALE_TAA_EXCEPTIONS, true)) {
            return 'male';
        }

        if (in_array($normFirstH, self::FEMALE_EXACT_FIRST_NAMES, true) || in_array($normFirst, self::FEMALE_EXACT_FIRST_NAMES, true)) {
            return 'female';
        }

        if (mb_substr($firstToken, -1) === 'ة') {
            return 'female';
        }

        return 'male';
    }

    /**
     * Format elapsed years in grammatically accurate Arabic.
     */
    public static function formatYearsElapsed(int $years): string
    {
        if ($years <= 0) {
            return 'هذا العام';
        }
        if ($years === 1) {
            return 'منذ عام واحد';
        }
        if ($years === 2) {
            return 'منذ عامين';
        }
        if ($years <= 10) {
            return "منذ {$years} أعوام";
        }
        return "منذ {$years} عاماً";
    }

    /**
     * Parse flexible Western/Arabic death date strings into [year, month, day].
     *
     * @return array{year: int, month: int, day: int}|null
     */
    public static function parseFlexibleDeathDate(?string $raw): ?array
    {
        if ($raw === null) {
            return null;
        }
        $cleaned = str_replace(
            ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            trim($raw)
        );
        if ($cleaned === '' || strtolower($cleaned) === 'null' || $cleaned === '0000-00-00') {
            return null;
        }

        $datePart = explode(' ', $cleaned)[0];
        $parts = array_values(array_filter(preg_split('/[\/\-\.]+/', $datePart) ?: [], fn ($p) => $p !== ''));
        if (count($parts) !== 3 || !ctype_digit($parts[0]) || !ctype_digit($parts[1]) || !ctype_digit($parts[2])) {
            return null;
        }

        $p0 = (int) $parts[0];
        $p1 = (int) $parts[1];
        $p2 = (int) $parts[2];

        $year = null;
        $month = null;
        $day = null;

        if ($p0 >= 1650 && $p0 <= 2100) {
            $year = $p0;
            if ($p1 >= 1 && $p1 <= 12 && $p2 >= 1 && $p2 <= 31) {
                $month = $p1;
                $day = $p2;
            } elseif ($p2 >= 1 && $p2 <= 12 && $p1 >= 1 && $p1 <= 31) {
                $month = $p2;
                $day = $p1;
            }
        } elseif ($p2 >= 1650 && $p2 <= 2100) {
            $year = $p2;
            if ($p1 >= 1 && $p1 <= 12 && $p0 >= 1 && $p0 <= 31) {
                $day = $p0;
                $month = $p1;
            } elseif ($p0 >= 1 && $p0 <= 12 && $p1 >= 1 && $p1 <= 31) {
                $month = $p0;
                $day = $p1;
            }
        }

        if ($year === null || $month === null || $day === null) {
            return null;
        }
        if (!checkdate($month, $day, $year)) {
            return null;
        }

        return ['year' => $year, 'month' => $month, 'day' => $day];
    }
}
