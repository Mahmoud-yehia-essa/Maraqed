<?php

namespace App\Http\Controllers;

use App\Models\Block;
use App\Models\FamilyTreeMember;
use App\Models\FamilyTreeRequest;
use App\Models\FamilyTreeSetting;
use App\Models\News;
use App\Models\Notification;
use App\Models\Tomb;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class DashboardController extends Controller
{
    public function showDashboard()
    {
        $hasUsersTable = Schema::hasTable('users');
        $hasTombsTable = Schema::hasTable('tombs');
        $hasBlocksTable = Schema::hasTable('blocks');
        $hasNewsTable = Schema::hasTable('news');
        $hasNotificationsTable = Schema::hasTable('notifications');

        // Core KPI counts
        $usersCount = $hasUsersTable ? User::where('role', '!=', 'admin')->count() : 0;
        $usersWithTokenCount = ($hasUsersTable && Schema::hasColumn('users', 'token'))
            ? User::where('role', '!=', 'admin')->whereNotNull('token')->where('token', '!=', '')->count()
            : 0;
        $inactiveUsersCount = ($hasUsersTable && Schema::hasColumn('users', 'status'))
            ? User::where('role', '!=', 'admin')->where('status', 'inactive')->count()
            : 0;

        $tombsCount = $hasTombsTable ? Tomb::count() : 0;
        $blocksCount = $hasBlocksTable ? Block::count() : 0;
        $newsCount = $hasNewsTable ? News::count() : 0;

        // Ensure Family Tree schema & default seed safely
        $familySetting = null;
        try {
            $familySetting = FamilyTreeController::ensureSchemaAndSeed();
        } catch (Throwable) {
            if (Schema::hasTable('family_tree_settings')) {
                $familySetting = FamilyTreeSetting::first();
            }
        }

        if (!$familySetting) {
            $familySetting = (object) [
                'tree_title' => 'شجرة عائلة آل معرفي',
                'tree_subtitle' => 'ذرية حيدر عبدالله الرئيس آل معرفي',
            ];
        }

        // Load Family Tree members cleanly (lightweight columns for fast dashboard load)
        $familyMembers = collect();
        if (Schema::hasTable('family_tree_members')) {
            $hasHonorBadge = Schema::hasColumn('family_tree_members', 'honor_badge');
            $hasOccupation = Schema::hasColumn('family_tree_members', 'occupation_or_title');
            $hasBiography = Schema::hasColumn('family_tree_members', 'biography');

            $selectCols = [
                'id',
                'parent_id',
                'full_name',
                'short_name',
                'gender',
                'relation_type',
                'birth_date',
                'birth_year',
                'is_deceased',
                'death_date',
                'death_year',
                'death_note',
                'branch_color',
                'pastel_color',
                'photo',
                'linked_tomb_id',
                'sort_order',
                'status',
            ];
            if ($hasHonorBadge) {
                $selectCols[] = 'honor_badge';
            }
            if ($hasOccupation) {
                $selectCols[] = 'occupation_or_title';
            }
            if ($hasBiography) {
                $selectCols[] = DB::raw("CASE WHEN biography IS NOT NULL AND biography != '' THEN 1 ELSE 0 END as has_bio");
            }

            $familyMembers = FamilyTreeMember::select($selectCols)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        }

        // Index tombs referenced by family members (single fast query)
        $linkedTombIds = $familyMembers->pluck('linked_tomb_id')->filter()->unique()->values();
        $tombsById = ($hasTombsTable && $linkedTombIds->isNotEmpty())
            ? Tomb::whereIn('id', $linkedTombIds)->get(['id', 'Name', 'BlockNumber', 'DeathDate'])->keyBy('id')
            : collect();

        // Build parent -> children map, generation depths, subtree sizes
        $memberById = $familyMembers->keyBy('id');
        $childrenByParent = [];
        $roots = [];

        foreach ($familyMembers as $m) {
            if ($m->parent_id && isset($memberById[$m->parent_id])) {
                $childrenByParent[$m->parent_id][] = $m;
            } else {
                $roots[] = $m;
            }
        }

        $generationById = [];
        $subtreeCountById = [];
        $subtreeLivingById = [];
        $subtreeDeceasedById = [];
        $maxDepth = 0;

        $walkTree = function ($node, int $depth) use (
            &$walkTree,
            &$childrenByParent,
            &$generationById,
            &$subtreeCountById,
            &$subtreeLivingById,
            &$subtreeDeceasedById,
            &$maxDepth
        ) {
            if (isset($generationById[$node->id])) {
                return [
                    'total' => $subtreeCountById[$node->id] ?? 1,
                    'living' => $subtreeLivingById[$node->id] ?? 0,
                    'deceased' => $subtreeDeceasedById[$node->id] ?? 0,
                ];
            }

            $generationById[$node->id] = $depth;
            if ($depth > $maxDepth) {
                $maxDepth = $depth;
            }

            $total = 1;
            $living = $node->is_deceased ? 0 : 1;
            $deceased = $node->is_deceased ? 1 : 0;

            if (!empty($childrenByParent[$node->id])) {
                foreach ($childrenByParent[$node->id] as $child) {
                    $nextDepth = ($child->relation_type === 'spouse') ? $depth : ($depth + 1);
                    $sub = $walkTree($child, $nextDepth);
                    $total += $sub['total'];
                    $living += $sub['living'];
                    $deceased += $sub['deceased'];
                }
            }

            $subtreeCountById[$node->id] = $total;
            $subtreeLivingById[$node->id] = $living;
            $subtreeDeceasedById[$node->id] = $deceased;

            return ['total' => $total, 'living' => $living, 'deceased' => $deceased];
        };

        foreach ($roots as $rootNode) {
            $walkTree($rootNode, 1);
        }

        // Generation breakdown for Chart.js
        $generationDistribution = [];
        for ($g = 1; $g <= $maxDepth; $g++) {
            $generationDistribution[$g] = [
                'generation' => $g,
                'label' => 'الجيل ' . $g,
                'total' => 0,
                'living' => 0,
                'deceased' => 0,
            ];
        }

        foreach ($familyMembers as $m) {
            $g = $generationById[$m->id] ?? 1;
            if (!isset($generationDistribution[$g])) {
                $generationDistribution[$g] = [
                    'generation' => $g,
                    'label' => 'الجيل ' . $g,
                    'total' => 0,
                    'living' => 0,
                    'deceased' => 0,
                ];
            }
            $generationDistribution[$g]['total']++;
            if ($m->is_deceased) {
                $generationDistribution[$g]['deceased']++;
            } else {
                $generationDistribution[$g]['living']++;
            }
        }
        $generationDistribution = array_values($generationDistribution);

        // Identify Major Branches (Gen 2 pillars and prominent Gen 3 sub-branches)
        $totalMembers = $familyMembers->count();
        $majorBranches = [];
        foreach ($roots as $rootNode) {
            foreach ($childrenByParent[$rootNode->id] ?? [] as $gen2) {
                $subTotal = $subtreeCountById[$gen2->id] ?? 1;
                $majorBranches[] = [
                    'id' => (int) $gen2->id,
                    'name' => $gen2->full_name,
                    'short_name' => $gen2->short_name ?: $gen2->full_name,
                    'color' => $gen2->branch_color ?: '#1D5658',
                    'total' => $subTotal,
                    'living' => $subtreeLivingById[$gen2->id] ?? 0,
                    'deceased' => $subtreeDeceasedById[$gen2->id] ?? 0,
                    'percent' => $totalMembers > 0 ? round(($subTotal / $totalMembers) * 100, 1) : 0,
                    'direct_children' => count($childrenByParent[$gen2->id] ?? []),
                ];
            }
        }
        usort($majorBranches, fn ($a, $b) => $b['total'] <=> $a['total']);

        // Pending Family Tree requests
        $hasRequestsTable = Schema::hasTable('family_tree_requests');
        $pendingRequestsCount = $hasRequestsTable
            ? FamilyTreeRequest::where('status', 'pending')->count()
            : 0;
        $pendingRequests = $hasRequestsTable
            ? FamilyTreeRequest::with('targetMember:id,full_name')
                ->where('status', 'pending')
                ->latest()
                ->limit(5)
                ->get()
            : collect();

        $familyStats = [
            'total' => $totalMembers,
            'active' => $familyMembers->where('status', 'active')->count(),
            'living' => $familyMembers->where('is_deceased', false)->count(),
            'deceased' => $familyMembers->where('is_deceased', true)->count(),
            'linked_tombs' => $familyMembers->whereNotNull('linked_tomb_id')->count(),
            'generations' => $maxDepth,
            'pending_requests' => $pendingRequestsCount,
            'with_photos' => $familyMembers->filter(fn ($m) => !empty($m->photo))->count(),
            'with_bio' => $familyMembers->filter(fn ($m) => !empty($m->has_bio))->count(),
            'honor_count' => $familyMembers->filter(fn ($m) => !empty($m->honor_badge))->count(),
        ];

        // Compact payload for the interactive visual SVG Family Tree canvas (omits null/redundant URLs for fast loading)
        $treeNodesPayload = $familyMembers->map(function ($m) use (
            $generationById,
            $subtreeCountById,
            $childrenByParent,
            $tombsById
        ) {
            $tomb = ($m->linked_tomb_id && isset($tombsById[$m->linked_tomb_id]))
                ? $tombsById[$m->linked_tomb_id]
                : null;

            $item = [
                'id' => (int) $m->id,
                'parent_id' => $m->parent_id ? (int) $m->parent_id : null,
                'full_name' => (string) $m->full_name,
                'short_name' => (string) ($m->short_name ?: $m->full_name),
                'gender' => (string) ($m->gender ?: 'male'),
                'relation_type' => (string) ($m->relation_type ?: 'child'),
                'is_deceased' => (bool) $m->is_deceased,
                'color' => $m->branch_color ?: '#2B6466',
                'generation' => (int) ($generationById[$m->id] ?? 1),
                'direct_children' => count($childrenByParent[$m->id] ?? []),
                'subtree_count' => (int) ($subtreeCountById[$m->id] ?? 1),
            ];

            if ($m->birth_date || $m->birth_year) {
                $item['birth_date'] = $m->birth_date ?: (string) $m->birth_year;
            }
            if ($m->death_date || $m->death_year) {
                $item['death_date'] = $m->death_date ?: (string) $m->death_year;
            }
            if (!empty($m->death_note)) {
                $item['death_note'] = $m->death_note;
            }
            if (!empty($m->honor_badge)) {
                $item['honor_badge'] = $m->honor_badge;
            }
            if (!empty($m->occupation_or_title)) {
                $item['occupation'] = $m->occupation_or_title;
            }
            if (!empty($m->photo)) {
                $item['photo'] = $m->photo;
            }
            if ($m->linked_tomb_id) {
                $item['linked_tomb_id'] = (int) $m->linked_tomb_id;
                if ($tomb) {
                    $item['tomb_name'] = $tomb->Name;
                    $item['tomb_block'] = $tomb->BlockNumber;
                }
            }

            return $item;
        })->values();

        // Recent operational activity feeds
        $recentTombs = $hasTombsTable
            ? Tomb::select('id', 'Name', 'BlockNumber', 'DeathDate', 'TombNumber', 'status', 'created_at')
                ->latest('id')
                ->limit(5)
                ->get()
            : collect();

        $recentUsers = $hasUsersTable
            ? User::where('role', '!=', 'admin')
                ->select('id', 'Name', 'Tel', 'status', 'created_at')
                ->latest('id')
                ->limit(5)
                ->get()
            : collect();

        // Group latest notifications into distinct broadcast campaigns (DB-agnostic for MySQL + SQLite)
        $recentNotificationCampaigns = [];
        if ($hasNotificationsTable) {
            $rawNotifs = Notification::select('id', 'title', 'user_view', 'created_at')
                ->latest('id')
                ->limit(250)
                ->get();

            $grouped = [];
            foreach ($rawNotifs as $n) {
                $minuteKey = $n->created_at
                    ? Carbon::parse($n->created_at)->format('Y-m-d H:i')
                    : 'unknown';
                $key = md5(($n->title ?? '') . '|' . $minuteKey);

                if (!isset($grouped[$key])) {
                    $grouped[$key] = [
                        'title' => $n->title ?: 'إشعار بدون عنوان',
                        'recipients' => 0,
                        'read_count' => 0,
                        'created_at' => $n->created_at,
                        'time_ago' => $n->created_at
                            ? Carbon::parse($n->created_at)->locale('ar')->diffForHumans()
                            : '—',
                    ];
                }
                $grouped[$key]['recipients']++;
                if ($n->user_view === 'yes') {
                    $grouped[$key]['read_count']++;
                }
            }
            $recentNotificationCampaigns = array_slice(array_values($grouped), 0, 5);
        }

        // ===== Live Cemetery Map Data (Blocks + Facilities + Tombs GPS + Missing/Suspect GPS Audit) =====
        $allBlocksForMap = $hasBlocksTable
            ? Block::select('id', 'Name', 'BlockNumber', 'BlockType', 'Latitude', 'Longitude')->orderBy('id')->get()
            : collect();

        $tombMapCols = ['id', 'Name', 'BlockNumber', 'TombNumber', 'DeathDate', 'Latitude', 'Longitude', 'status'];
        if ($hasTombsTable && Schema::hasColumn('tombs', 'InsideKuwait')) {
            $tombMapCols[] = 'InsideKuwait';
        }
        if ($hasTombsTable && Schema::hasColumn('tombs', 'TombPlace')) {
            $tombMapCols[] = 'TombPlace';
        }
        if ($hasTombsTable && Schema::hasColumn('tombs', 'Photo2')) {
            $tombMapCols[] = 'Photo2';
        }
        if ($hasTombsTable && Schema::hasColumn('tombs', 'DeathPhoto')) {
            $tombMapCols[] = 'DeathPhoto';
        }

        $allTombsForMap = $hasTombsTable
            ? Tomb::select($tombMapCols)
                ->orderByDesc('id')
                ->get()
            : collect();

        $totalTombsByBlock = [];
        $mappedTombsByBlock = [];
        $mapTombs = [];
        $missingGpsTombs = [];
        $suspectGpsTombs = [];
        $kuwaitTombsCount = 0;
        $cemeteryTombsCount = 0;
        $abroadTombsCount = 0;
        $zeroGpsCount = 0;
        $emptyGpsCount = 0;

        foreach ($allTombsForMap as $t) {
            $bNorm = $this->normalizeBlockNumber($t->BlockNumber ?? null);
            $place = trim((string) ($t->TombPlace ?? ''));
            $insideFlag = trim((string) ($t->InsideKuwait ?? ''));

            if ($bNorm !== '') {
                $totalTombsByBlock[$bNorm] = ($totalTombsByBlock[$bNorm] ?? 0) + 1;
            }

            $coords = $this->parseValidLatLng($t->Latitude ?? null, $t->Longitude ?? null);
            if ($coords !== null) {
                [$lat, $lng] = $coords;
                $inKuwait = $this->isInKuwait($lat, $lng);
                $inCemetery = $this->isInMainCemetery($lat, $lng);
                $suspectReason = $this->detectSuspectGps($lat, $lng, $insideFlag, $place);

                if ($bNorm !== '') {
                    $mappedTombsByBlock[$bNorm] = ($mappedTombsByBlock[$bNorm] ?? 0) + 1;
                }

                if ($inKuwait) {
                    $kuwaitTombsCount++;
                    if ($inCemetery) {
                        $cemeteryTombsCount++;
                    }
                } else {
                    $abroadTombsCount++;
                }

                $entry = [
                    'id' => (int) $t->id,
                    'name' => (string) ($t->Name ?: 'بدون اسم'),
                    'block' => $bNorm,
                    'tomb_no' => trim((string) ($t->TombNumber ?? '')),
                    'death_date' => trim((string) ($t->DeathDate ?? '')),
                    'place' => $place !== '' ? $place : ($inKuwait ? 'الكويت' : ''),
                    'scope' => $inKuwait ? 'kuwait' : 'abroad',
                    'in_cemetery' => $inCemetery,
                    'suspect_reason' => $suspectReason,
                    'lat' => $lat,
                    'lng' => $lng,
                    'edit_url' => route('edit.tomb', $t->id),
                ];

                $mapTombs[] = $entry;
                if ($suspectReason !== null) {
                    $suspectGpsTombs[] = $entry;
                }
            } else {
                $rawLatStr = trim((string) ($t->Latitude ?? ''));
                $rawLngStr = trim((string) ($t->Longitude ?? ''));
                $isZero = ($rawLatStr !== '' && is_numeric($rawLatStr) && abs((float) $rawLatStr) < 0.001)
                    || ($rawLngStr !== '' && is_numeric($rawLngStr) && abs((float) $rawLngStr) < 0.001);
                if ($isZero) {
                    $zeroGpsCount++;
                } else {
                    $emptyGpsCount++;
                }

                $missingGpsTombs[] = [
                    'id' => (int) $t->id,
                    'name' => (string) ($t->Name ?: 'بدون اسم'),
                    'block' => $bNorm,
                    'tomb_no' => trim((string) ($t->TombNumber ?? '')),
                    'death_date' => trim((string) ($t->DeathDate ?? '')),
                    'place' => $place,
                    'reason' => $isZero ? 'إحداثيات صفرية (0,0)' : 'بدون إحداثيات',
                    'edit_url' => route('edit.tomb', $t->id),
                ];
            }
        }

        $blockTypeNames = [
            '1' => 'بلوك قبور',
            '2' => 'مسجد',
            '3' => 'صالة عزاء',
            '4' => 'مغيسل',
        ];

        $mapBlocks = [];
        $registeredBlockNumbers = [];
        $mappedNumberedBlocksCount = 0;
        $mappedFacilitiesCount = 0;

        foreach ($allBlocksForMap as $b) {
            $bNorm = $this->normalizeBlockNumber($b->BlockNumber ?? null);
            $bType = trim((string) ($b->BlockType ?? ''));
            $coords = $this->parseValidLatLng($b->Latitude ?? null, $b->Longitude ?? null);
            if ($coords === null) {
                continue;
            }

            $isFacility = ($bNorm === '' || in_array($bType, ['2', '3', '4'], true));
            $fullName = trim((string) ($b->Name ?: ($bNorm !== '' ? ('بلوك ' . $bNorm) : 'مرفق')));

            if ($isFacility) {
                $mappedFacilitiesCount++;
                $typeLabel = $blockTypeNames[$bType] ?? 'مرفق';
                $shortLabel = $typeLabel;
                if (mb_strpos($fullName, 'الرجال') !== false) {
                    $shortLabel = $typeLabel . ' الرجال';
                } elseif (mb_strpos($fullName, 'النساء') !== false) {
                    $shortLabel = $typeLabel . ' النساء';
                }
                $totalInBlock = 0;
                $mappedInBlock = 0;
            } else {
                $mappedNumberedBlocksCount++;
                $registeredBlockNumbers[$bNorm] = true;
                $typeLabel = $blockTypeNames[$bType] ?? 'بلوك قبور';
                $shortLabel = 'بلوك ' . $bNorm;
                $totalInBlock = $totalTombsByBlock[$bNorm] ?? 0;
                $mappedInBlock = $mappedTombsByBlock[$bNorm] ?? 0;
            }

            $mapBlocks[] = [
                'id' => (int) $b->id,
                'name' => $fullName,
                'short_label' => $shortLabel,
                'block_number' => $bNorm,
                'block_type' => $bType,
                'type_label' => $typeLabel,
                'is_facility' => $isFacility,
                'tombs_count' => $totalInBlock,
                'mapped_tombs_count' => $mappedInBlock,
                'missing_tombs_count' => max(0, $totalInBlock - $mappedInBlock),
                'lat' => $coords[0],
                'lng' => $coords[1],
                'edit_url' => route('edit.block', $b->id),
            ];
        }

        // Sort: numbered blocks numerically (1, 2, ..., 17), then cemetery facilities
        usort($mapBlocks, function ($a, $b) {
            if ($a['is_facility'] !== $b['is_facility']) {
                return $a['is_facility'] ? 1 : -1;
            }
            if (!$a['is_facility']) {
                return strnatcmp($a['block_number'], $b['block_number']);
            }
            return $a['id'] <=> $b['id'];
        });

        // Additional block numbers found on mapped tombs that are not yet registered in `blocks` (e.g. Block 18, 19)
        $extraTombBlocks = [];
        foreach ($mappedTombsByBlock as $bNormKey => $mCount) {
            $bNorm = (string) $bNormKey;
            if ($bNorm !== '' && !isset($registeredBlockNumbers[$bNorm])) {
                $tCount = $totalTombsByBlock[$bNorm] ?? $mCount;
                $extraTombBlocks[] = [
                    'block_number' => $bNorm,
                    'label' => 'بلوك ' . $bNorm,
                    'mapped_tombs_count' => $mCount,
                    'tombs_count' => $tCount,
                ];
            }
        }
        usort($extraTombBlocks, fn ($a, $b) => strnatcmp($a['block_number'], $b['block_number']));

        $mappedTombsCount = count($mapTombs);
        $missingGpsCount = count($missingGpsTombs);
        $suspectGpsCount = count($suspectGpsTombs);
        $mapStats = [
            'total_tombs' => $allTombsForMap->count(),
            'mapped_tombs' => $mappedTombsCount,
            'kuwait_tombs' => $kuwaitTombsCount,
            'cemetery_tombs' => $cemeteryTombsCount,
            'abroad_tombs' => $abroadTombsCount,
            'suspect_gps_tombs' => $suspectGpsCount,
            'missing_gps_tombs' => $missingGpsCount,
            'zero_gps_tombs' => $zeroGpsCount,
            'empty_gps_tombs' => $emptyGpsCount,
            'gps_percent' => $allTombsForMap->count() > 0
                ? round(($mappedTombsCount / $allTombsForMap->count()) * 100)
                : 0,
            'total_blocks' => $allBlocksForMap->count(),
            'mapped_blocks' => $mappedNumberedBlocksCount,
            'mapped_facilities' => $mappedFacilitiesCount,
            'total_landmarks' => count($mapBlocks),
        ];

        // ===== Scheduled Notifications & Auto-Dispatch Due Items =====
        \App\Services\ScheduledNotificationService::ensureSchema();
        \App\Services\ScheduledNotificationService::dispatchDueNotifications();

        $scheduledNotifications = Schema::hasTable('scheduled_notifications')
            ? \App\Models\ScheduledNotification::orderByRaw("CASE WHEN status IN ('pending', 'sending') THEN 0 WHEN status = 'paused' THEN 1 ELSE 2 END ASC")
                ->orderByRaw("CASE WHEN status IN ('pending', 'paused', 'sending') THEN scheduled_at END ASC")
                ->orderByDesc('id')
                ->limit(12)
                ->get()
            : collect();

        $scheduledByMemorialKey = [];
        foreach ($scheduledNotifications as $sn) {
            if (!empty($sn->memorial_key) && in_array($sn->status, ['pending', 'paused'], true)) {
                $scheduledByMemorialKey[$sn->memorial_key] = $sn;
            }
        }

        // ===== Remembrance Digest, 48h Proactive Alerts & Top Ticker (Single Unified Pool) =====
        $remembranceDigest = $this->buildRemembranceDigest($allTombsForMap, $familyMembers, $scheduledByMemorialKey);
        $upcoming48hAlerts = $remembranceDigest['upcoming_48h'] ?? [];
        $remembranceTicker = \App\Services\RemembranceTickerService::buildTickerPayload($allTombsForMap, $familyMembers);

        // ===== Live Online Mobile Users & Screen Presence Snapshot =====
        $livePresence = \App\Services\DeviceSessionService::getLivePresenceSnapshot();

        // Preserve legacy variable names in case any partial inspects them
        $users = $recentUsers;
        $tombs = $recentTombs;
        $blocks = $allBlocksForMap->take(6);

        return view('admin.index', compact(
            'usersCount',
            'usersWithTokenCount',
            'inactiveUsersCount',
            'tombsCount',
            'blocksCount',
            'newsCount',
            'familySetting',
            'familyStats',
            'generationDistribution',
            'majorBranches',
            'treeNodesPayload',
            'pendingRequests',
            'recentTombs',
            'recentUsers',
            'recentNotificationCampaigns',
            'mapStats',
            'mapBlocks',
            'extraTombBlocks',
            'mapTombs',
            'missingGpsTombs',
            'suspectGpsTombs',
            'remembranceDigest',
            'upcoming48hAlerts',
            'scheduledNotifications',
            'remembranceTicker',
            'livePresence',
            'users',
            'tombs',
            'blocks'
        ));
    }

    /**
     * GET /admin/live-presence
     * Lightweight JSON polling endpoint (every 15s) for real-time mobile users & current screens.
     */
    public function livePresenceAjax()
    {
        return response()->json([
            'status' => true,
            'presence' => \App\Services\DeviceSessionService::getLivePresenceSnapshot(),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Normalizes block numbers so zero-padded blocks ("01", "05") match unpadded tomb blocks ("1", "5").
     */
    private function normalizeBlockNumber(?string $raw): string
    {
        if ($raw === null) {
            return '';
        }
        $s = str_replace(
            ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            trim($raw)
        );
        if ($s === '' || strtolower($s) === 'null') {
            return '';
        }
        $stripped = ltrim($s, '0');
        return $stripped === '' ? '' : $stripped;
    }

    private function isInKuwait(float $lat, float $lng): bool
    {
        return $lat >= 28.5 && $lat <= 30.2 && $lng >= 46.5 && $lng <= 48.6;
    }

    private function isInMainCemetery(float $lat, float $lng): bool
    {
        return $lat >= 29.285 && $lat <= 29.320 && $lng >= 47.810 && $lng <= 47.850;
    }

    private function detectSuspectGps(float $lat, float $lng, string $insideKuwait, string $place): ?string
    {
        if (abs($lat - $lng) < 0.001) {
            return 'خط العرض مطابق لخط الطول (إدخال مكرر)';
        }
        $inKw = $this->isInKuwait($lat, $lng);
        if (($insideKuwait === '1' || ($place !== '' && mb_strpos($place, 'كويت') !== false)) && !$inKw) {
            return 'مسجّل داخل الكويت لكن الإحداثيات تقع خارج الكويت';
        }
        if ($place !== '' && (mb_strpos($place, 'نجف') !== false || mb_strpos($place, 'كربلاء') !== false || mb_strpos($place, 'عراق') !== false)) {
            $inIraq = ($lat >= 29.0 && $lat <= 37.5 && $lng >= 38.5 && $lng <= 48.8);
            if (!$inIraq) {
                return 'مسجّل في النجف/العراق لكن الإحداثيات تقع خارج العراق';
            }
        }
        return null;
    }

    /**
     * Parses & sanitizes GPS coordinates (mirrors Maraqed Flutter CemeteryMapUtilities),
     * rejecting Null Island (0,0) and auto-correcting swapped Kuwait lat/lng pairs.
     *
     * @return array{0: float, 1: float}|null
     */
    private function parseValidLatLng(?string $rawLat, ?string $rawLng): ?array
    {
        $clean = function (?string $v): string {
            if ($v === null) {
                return '';
            }
            $s = str_replace(
                ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٫', ','],
                ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '.', '.'],
                trim($v)
            );
            return $s;
        };

        $sLat = $clean($rawLat);
        $sLng = $clean($rawLng);
        if ($sLat === '' || $sLng === '' || strtolower($sLat) === 'null' || strtolower($sLng) === 'null') {
            return null;
        }
        if (!is_numeric($sLat) || !is_numeric($sLng)) {
            return null;
        }

        $lat = (float) $sLat;
        $lng = (float) $sLng;

        if (!is_finite($lat) || !is_finite($lng)) {
            return null;
        }
        if (abs($lat) < 0.001 && abs($lng) < 0.001) {
            return null;
        }

        // Auto-correct accidentally swapped Kuwait coordinates (lat ~28-31, lng ~46-49.5)
        if ($lat >= 46.0 && $lat <= 49.5 && $lng >= 28.0 && $lng <= 31.0) {
            [$lat, $lng] = [$lng, $lat];
        }

        if ($lat < -90.0 || $lat > 90.0 || $lng < -180.0 || $lng > 180.0) {
            return null;
        }

        return [round($lat, 7), round($lng, 7)];
    }

    /**
     * Parses flexible Arabic/Western death date strings into [year, month, day].
     *
     * @return array{year: int, month: int, day: int}|null
     */
    private function parseFlexibleDeathDate(?string $raw): ?array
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

    /**
     * Builds «ذكرى الوفاء» (Today / This Week / This Month) from both Tombs & Family Tree,
     * deduplicated cleanly by normalized Arabic name.
     */
    private function buildRemembranceDigest($tombs, $familyMembers, array $scheduledByMemorialKey = []): array
    {
        $arabicMonths = \App\Services\RemembranceTickerService::ARABIC_MONTHS;

        $now = Carbon::now();
        $today = $now->copy()->startOfDay();

        // Shared single source-of-truth pool across Tombs & Family Tree
        $pool = \App\Services\RemembranceTickerService::buildUnifiedDeceasedPool($tombs, $familyMembers);

        $todayItems = [];
        $upcoming48hItems = [];
        $weekItems = [];
        $monthItems = [];

        foreach ($pool as $rec) {
            $p = $rec['parsed'];
            $mDay = ($p['month'] === 2 && $p['day'] === 29 && !$today->isLeapYear()) ? 28 : $p['day'];
            $annivThisYear = Carbon::create($today->year, $p['month'], $mDay)->startOfDay();
            $annivNext = $annivThisYear->lt($today)
                ? Carbon::create($today->year + 1, $p['month'], ($p['month'] === 2 && $p['day'] === 29 && !Carbon::create($today->year + 1, 1, 1)->isLeapYear()) ? 28 : $p['day'])->startOfDay()
                : $annivThisYear;

            $daysUntil = (int) $today->diffInDays($annivNext, false);
            $yearsElapsed = max(0, $today->year - $p['year']);
            $formattedDate = sprintf('%02d/%02d/%04d', $p['day'], $p['month'], $p['year']);
            $targetDateIso = $annivNext->format('Y-m-d');
            $yearsLabel = \App\Services\RemembranceTickerService::formatYearsElapsed($yearsElapsed);

            if ($daysUntil === 0) {
                $timingLabel = 'اليوم';
            } elseif ($daysUntil === 1) {
                $timingLabel = 'غداً';
            } elseif ($daysUntil === 2) {
                $timingLabel = 'بعد يومين';
            } elseif ($daysUntil <= 7) {
                $timingLabel = "بعد {$daysUntil} أيام";
            } else {
                $timingLabel = $p['day'] . ' ' . ($arabicMonths[$p['month']] ?? '');
            }

            $baseParams = array_filter([
                'memorial_name' => $rec['name'],
                'memorial_date' => $formattedDate,
                'memorial_years' => $yearsLabel,
                'memorial_block' => $rec['block'] !== '' ? $rec['block'] : null,
                'tomb_id' => $rec['tomb_id'] ?? null,
                'member_id' => $rec['member_id'] ?? null,
                'gender' => $rec['gender'] ?? null,
            ]);

            $normKey = $rec['norm_key'] ?? \App\Services\RemembranceTickerService::normalizeArabicKey($rec['name']);
            $linkedSched = $scheduledByMemorialKey[$normKey] ?? null;

            $entry = [
                'norm_key' => $normKey,
                'name' => $rec['name'],
                'gender' => $rec['gender'] ?? 'male',
                'source_label' => $rec['source_label'],
                'block' => $rec['block'],
                'photo_url' => $rec['photo_url'] ?? null,
                'formatted_date' => $formattedDate,
                'day_month_arabic' => $p['day'] . ' ' . ($arabicMonths[$p['month']] ?? ''),
                'target_date_iso' => $targetDateIso,
                'years_label' => $yearsLabel,
                'days_until' => $daysUntil,
                'timing_label' => $timingLabel,
                'day_of_month' => $p['day'],
                'is_scheduled' => $linkedSched !== null,
                'scheduled_status' => $linkedSched ? $linkedSched->status : null,
                'edit_url' => $rec['edit_url'],
                'prayer_url' => route('send.notification', $baseParams),
                'schedule_url' => route('send.notification', array_merge($baseParams, [
                    'schedule_mode' => 1,
                    'target_date' => $targetDateIso,
                ])),
            ];

            if ($daysUntil === 0) {
                $todayItems[] = $entry;
            }
            if ($daysUntil >= 1 && $daysUntil <= 2) {
                $upcoming48hItems[] = $entry;
            }
            if ($daysUntil >= 0 && $daysUntil <= 7) {
                $weekItems[] = $entry;
            }
            if ($p['month'] === (int) $today->month) {
                $monthItems[] = $entry;
            }
        }

        usort($todayItems, fn ($a, $b) => strcmp($a['name'], $b['name']));
        usort($upcoming48hItems, fn ($a, $b) => ($a['days_until'] <=> $b['days_until']) ?: strcmp($a['name'], $b['name']));
        usort($weekItems, fn ($a, $b) => ($a['days_until'] <=> $b['days_until']) ?: strcmp($a['name'], $b['name']));
        usort($monthItems, fn ($a, $b) => ($a['days_until'] <=> $b['days_until']) ?: ($a['day_of_month'] <=> $b['day_of_month']));

        $defaultTab = !empty($todayItems) ? 'today' : (!empty($weekItems) ? 'week' : 'month');

        return [
            'today_label' => $today->day . ' ' . ($arabicMonths[(int) $today->month] ?? '') . ' ' . $today->year,
            'month_name' => $arabicMonths[(int) $today->month] ?? '',
            'default_tab' => $defaultTab,
            'today' => $todayItems,
            'upcoming_48h' => $upcoming48hItems,
            'week' => $weekItems,
            'month' => $monthItems,
            'total_parsed' => count($pool),
        ];
    }
}

