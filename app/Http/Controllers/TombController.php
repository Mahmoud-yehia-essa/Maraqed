<?php

namespace App\Http\Controllers;

use App\Models\Tomb;
use App\Models\FamilyTreeMember;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;


class TombController extends Controller
{
    //

    // public function allTomb()
    // {
    //     $tombs = Tomb::latest()->get();

    //     return view('admin.tomb.all_tomb',compact('tombs'));
    // }



    /*
  public function allTomb()
{
    $tombs = Tomb::all()->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            // Normalize different date formats to Carbon
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                // Format: d/m/Y (e.g., 29/4/2021)
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                // Format: Y-m-d (e.g., 2025-05-20)
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {
            // If the format is incorrect or parsing fails
        }

        return 0; // If unrecognized or invalid, push to end
    })->values(); // Reindex collection

    return view('admin.tomb.all_tomb', compact('tombs'));
}
    */
/////
/*
public function allTomb()
{
    $tombs = Tomb::all()->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                // Format: d/m/Y
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                // Format: Y-m-d
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {}

        return 0;
    })->values();

    // Format DeathDate to Y-m-d
    foreach ($tombs as $tomb) {
        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->DeathDate)) {
                $tomb->DeathDate = \Carbon\Carbon::createFromFormat('d/m/Y', $tomb->DeathDate)->format('Y-m-d');
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->DeathDate)) {
                // Already correct format, optional to reformat:
                $tomb->DeathDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->DeathDate)->format('Y-m-d');
            }
        } catch (\Exception $e) {
            $tomb->DeathDate = null; // Or leave as-is if preferred
        }
    }

    return view('admin.tomb.all_tomb', compact('tombs'));
}
    */



    /* good
    public function allTomb()
{
    $tombs = Tomb::all()->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                // Assuming DeathDate is in d/m/Y format
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {}

        return 0;
    })->values();

    foreach ($tombs as $tomb) {
        // Format DeathDate to Y-m-d
        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->DeathDate)) {
                $tomb->DeathDate = \Carbon\Carbon::createFromFormat('d/m/Y', $tomb->DeathDate)->format('Y-m-d');
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->DeathDate)) {
                $tomb->DeathDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->DeathDate)->format('Y-m-d');
            }
        } catch (\Exception $e) {
            $tomb->DeathDate = null;
        }

        // Format birthDateFull to m/d/Y (correct interpretation of your data)
        try {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->birthDateFull)) {
                $tomb->birthDateFull = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->birthDateFull)->format('m/d/Y');
            } elseif (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->birthDateFull)) {
                // This is m/d/Y (e.g. 10/19/1986), so parse accordingly
                $tomb->birthDateFull = \Carbon\Carbon::createFromFormat('m/d/Y', $tomb->birthDateFull)->format('m/d/Y');
            }
        } catch (\Exception $e) {
            $tomb->birthDateFull = null;
        }
    }

    return view('admin.tomb.all_tomb', compact('tombs'));
}


*/

    public function allTomb(?Request $request = null)
    {
        $request = $request ?? request();

        $statusFilter = trim((string) $request->query('filter', 'all'));
        if (!in_array($statusFilter, ['all', 'active', 'inactive', 'has_gps', 'missing_data'], true)) {
            $statusFilter = 'all';
        }

        $sortMode = trim((string) $request->query('sort', 'latest'));
        if (!in_array($sortMode, ['latest', 'oldest', 'alpha', 'block', 'recent_added'], true)) {
            $sortMode = 'latest';
        }

        $tombCounts = $this->computeTombsKpiCounts();

        if ($request->boolean('ajax') || $request->ajax() || $request->wantsJson()) {
            $perPage = (int) $request->query('per_page', 25);
            if (!in_array($perPage, [15, 25, 50, 100], true)) {
                $perPage = 25;
            }
            $page = max(1, (int) $request->query('page', 1));
            $search = trim((string) $request->query('q', ''));

            $matching = $this->buildFilteredTombsQuery($search, $statusFilter)->get();
            $sorted = $this->sortAdminTombsCollection($matching, $sortMode);

            $total = $sorted->count();
            $lastPage = max(1, (int) ceil($total / $perPage));
            if ($page > $lastPage) {
                $page = $lastPage;
            }

            $pageSlice = $sorted->forPage($page, $perPage)->values();
            Carbon::setLocale('ar');

            $items = [];
            foreach ($pageSlice as $tomb) {
                $items[] = $this->serializeAdminTombRow($tomb);
            }

            $from = $total > 0 ? (($page - 1) * $perPage + 1) : 0;
            $to = $total > 0 ? min($total, $from + count($items) - 1) : 0;

            return response()->json([
                'status' => true,
                'items' => $items,
                'pagination' => [
                    'current_page' => $page,
                    'last_page' => $lastPage,
                    'per_page' => $perPage,
                    'total' => $total,
                    'from' => $from,
                    'to' => $to,
                    'has_more' => $page < $lastPage,
                ],
                'counts' => $tombCounts,
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        $burialPlaces = Tomb::query()
            ->whereNotNull('TombPlace')
            ->whereRaw("TRIM(TombPlace) != ''")
            ->select('TombPlace')
            ->distinct()
            ->orderBy('TombPlace')
            ->limit(60)
            ->pluck('TombPlace')
            ->values()
            ->all();

        return view('admin.tomb.all_tomb', compact('statusFilter', 'sortMode', 'tombCounts', 'burialPlaces'));
    }

    /**
     * Direct inline AJAX field update from /all/tomb without leaving the page.
     */
    public function quickUpdateTombAjax(Request $request, $id)
    {
        $tomb = Tomb::find($id);
        if (!$tomb) {
            return response()->json([
                'status' => false,
                'message' => 'المرقد غير موجود.',
            ], 404, [], JSON_UNESCAPED_UNICODE);
        }

        $field = trim((string) $request->input('field', ''));
        Carbon::setLocale('ar');

        if ($field === 'name') {
            $newName = trim((string) $request->input('Name', ''));
            if ($newName === '') {
                return response()->json([
                    'status' => false,
                    'message' => 'يرجى إدخال اسم المرحوم.',
                ], 422, [], JSON_UNESCAPED_UNICODE);
            }

            $tomb->Name = $newName;
            if ($request->has('BirtDate')) {
                $ageRaw = $this->toWesternDigitsString(trim((string) $request->input('BirtDate', '')));
                $tomb->BirtDate = $ageRaw !== '' ? $ageRaw : null;
            }
            $tomb->save();

            return response()->json([
                'status' => true,
                'message' => 'تم تحديث بيانات الاسم بنجاح.',
                'item' => $this->serializeAdminTombRow($tomb),
                'counts' => $this->computeTombsKpiCounts(),
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        if ($field === 'age') {
            $ageRaw = $this->toWesternDigitsString(trim((string) $request->input('BirtDate', '')));
            if ($ageRaw !== '' && (!ctype_digit($ageRaw) || (int) $ageRaw > 160)) {
                return response()->json([
                    'status' => false,
                    'message' => 'يرجى إدخال عمر صحيح بالأرقام.',
                ], 422, [], JSON_UNESCAPED_UNICODE);
            }

            $tomb->BirtDate = $ageRaw !== '' ? $ageRaw : null;
            $tomb->save();

            return response()->json([
                'status' => true,
                'message' => 'تم تحديث العمر لـ «' . $tomb->Name . '».',
                'item' => $this->serializeAdminTombRow($tomb),
                'counts' => $this->computeTombsKpiCounts(),
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        if ($field === 'death_date') {
            $rawDate = $this->toWesternDigitsString(trim((string) $request->input('DeathDate', '')));
            if ($rawDate === '') {
                $tomb->DeathDate = null;
            } else {
                $parsed = $this->parseAdminFlexibleDate($rawDate, 'd/m/Y');
                if (!$parsed) {
                    return response()->json([
                        'status' => false,
                        'message' => 'صيغة تاريخ الوفاة غير صحيحة.',
                    ], 422, [], JSON_UNESCAPED_UNICODE);
                }
                $tomb->DeathDate = $parsed->format('Y-m-d');
            }
            $tomb->save();

            return response()->json([
                'status' => true,
                'message' => 'تم تحديث تاريخ الوفاة لـ «' . $tomb->Name . '».',
                'item' => $this->serializeAdminTombRow($tomb),
                'counts' => $this->computeTombsKpiCounts(),
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        if ($field === 'birth_date') {
            $rawDate = $this->toWesternDigitsString(trim((string) $request->input('birthDateFull', '')));
            if ($rawDate === '') {
                $tomb->birthDateFull = null;
            } else {
                $parsed = $this->parseAdminFlexibleDate($rawDate, 'm/d/Y');
                if (!$parsed) {
                    return response()->json([
                        'status' => false,
                        'message' => 'صيغة تاريخ الميلاد غير صحيحة.',
                    ], 422, [], JSON_UNESCAPED_UNICODE);
                }
                $tomb->birthDateFull = $parsed->format('Y-m-d');
            }
            $tomb->save();

            return response()->json([
                'status' => true,
                'message' => 'تم تحديث تاريخ الميلاد لـ «' . $tomb->Name . '».',
                'item' => $this->serializeAdminTombRow($tomb),
                'counts' => $this->computeTombsKpiCounts(),
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        if ($field === 'place') {
            $place = trim((string) $request->input('TombPlace', ''));
            $tomb->TombPlace = $place !== '' ? $place : null;
            $tomb->save();

            return response()->json([
                'status' => true,
                'message' => 'تم تحديث مكان الدفن لـ «' . $tomb->Name . '».',
                'item' => $this->serializeAdminTombRow($tomb),
                'counts' => $this->computeTombsKpiCounts(),
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        if ($field === 'location_nums') {
            $block = $this->toWesternDigitsString(trim((string) $request->input('BlockNumber', '')));
            $line = $this->toWesternDigitsString(trim((string) $request->input('Vertical', '')));
            $num = $this->toWesternDigitsString(trim((string) $request->input('TombNumber', '')));

            $tomb->BlockNumber = $block !== '' ? $block : null;
            $tomb->Vertical = $line !== '' ? $line : null;
            $tomb->TombNumber = $num !== '' ? $num : null;
            $tomb->save();

            return response()->json([
                'status' => true,
                'message' => 'تم تحديث بيانات القطعة ورقم المرقد لـ «' . $tomb->Name . '».',
                'item' => $this->serializeAdminTombRow($tomb),
                'counts' => $this->computeTombsKpiCounts(),
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        if ($field === 'status') {
            $newStatus = $request->input('status') === 'inactive' ? 'inactive' : 'active';
            $tomb->status = $newStatus;
            $tomb->save();

            return response()->json([
                'status' => true,
                'message' => $newStatus === 'active'
                    ? 'تم إظهار مرقد «' . $tomb->Name . '» في التطبيق.'
                    : 'تم إخفاء مرقد «' . $tomb->Name . '» من العرض.',
                'item' => $this->serializeAdminTombRow($tomb),
                'counts' => $this->computeTombsKpiCounts(),
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        return response()->json([
            'status' => false,
            'message' => 'طلب تحديث غير صالح.',
        ], 422, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Inline AJAX upload for either Portrait (Photo2) or Headstone (DeathPhoto) directly on /all/tomb.
     */
    public function updateTombPhotoAjax(Request $request, $id)
    {
        $tomb = Tomb::find($id);
        if (!$tomb) {
            return response()->json([
                'status' => false,
                'message' => 'المرقد غير موجود.',
            ], 404, [], JSON_UNESCAPED_UNICODE);
        }

        $request->validate([
            'type' => 'required|in:portrait,headstone',
            'photo' => 'required|image|mimes:jpeg,png,jpg,webp,gif|max:6144',
        ], [
            'photo.required' => 'يرجى اختيار ملف صورة.',
            'photo.image' => 'الملف المختار يجب أن يكون صورة صالحة.',
            'photo.mimes' => 'الصيغ المدعومة: JPG, PNG, WEBP, GIF.',
            'photo.max' => 'حجم الصورة يجب ألا يتجاوز 6 ميجابايت.',
        ]);

        $isHeadstone = $request->input('type') === 'headstone';
        $folder = $isHeadstone ? 'death_photos' : 'photos2';
        $column = $isHeadstone ? 'DeathPhoto' : 'Photo2';
        $label = $isHeadstone ? 'صورة الشاهد' : 'الصورة الشخصية';

        $dir = public_path($folder);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $oldPhoto = trim((string) ($tomb->{$column} ?? ''));
        $file = $request->file('photo');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = date('YmdHi') . '_' . uniqid() . '.' . $ext;
        $file->move($dir, $filename);

        $this->unlinkTombPhotoIfOwned($folder, $oldPhoto);

        $tomb->{$column} = $filename;
        $tomb->save();

        Carbon::setLocale('ar');

        return response()->json([
            'status' => true,
            'message' => 'تم تحديث ' . $label . ' لـ «' . $tomb->Name . '» بنجاح.',
            'item' => $this->serializeAdminTombRow($tomb),
            'counts' => $this->computeTombsKpiCounts(),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Inline AJAX removal for either Portrait (Photo2) or Headstone (DeathPhoto) directly on /all/tomb.
     */
    public function deleteTombPhotoAjax(Request $request, $id)
    {
        $tomb = Tomb::find($id);
        if (!$tomb) {
            return response()->json([
                'status' => false,
                'message' => 'المرقد غير موجود.',
            ], 404, [], JSON_UNESCAPED_UNICODE);
        }

        $isHeadstone = $request->input('type') === 'headstone';
        $folder = $isHeadstone ? 'death_photos' : 'photos2';
        $column = $isHeadstone ? 'DeathPhoto' : 'Photo2';
        $label = $isHeadstone ? 'صورة الشاهد' : 'الصورة الشخصية';

        $oldPhoto = trim((string) ($tomb->{$column} ?? ''));
        $this->unlinkTombPhotoIfOwned($folder, $oldPhoto);

        $tomb->{$column} = '';
        $tomb->save();

        Carbon::setLocale('ar');

        return response()->json([
            'status' => true,
            'message' => 'تم حذف ' . $label . ' لـ «' . $tomb->Name . '».',
            'item' => $this->serializeAdminTombRow($tomb),
            'counts' => $this->computeTombsKpiCounts(),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Bulk or single AJAX permanent tomb deletion with photo cleanup and family-tree unlink.
     */
    public function bulkDeleteTombsAjax(Request $request)
    {
        $mode = (string) $request->input('mode', 'selected');

        if ($mode === 'filtered') {
            $search = trim((string) $request->input('q', ''));
            $statusFilter = trim((string) $request->input('filter', 'all'));
            $tombsToDelete = $this->buildFilteredTombsQuery($search, $statusFilter)
                ->get(['id', 'Photo2', 'DeathPhoto']);
        } else {
            $ids = array_values(array_unique(array_filter(
                array_map('intval', (array) $request->input('ids', [])),
                fn (int $id) => $id > 0
            )));

            if (empty($ids)) {
                return response()->json([
                    'status' => false,
                    'message' => 'يرجى تحديد مرقد واحد على الأقل للحذف.',
                ], 422, [], JSON_UNESCAPED_UNICODE);
            }

            $tombsToDelete = Tomb::whereIn('id', $ids)->get(['id', 'Photo2', 'DeathPhoto']);
        }

        if ($tombsToDelete->isEmpty()) {
            return response()->json([
                'status' => false,
                'message' => 'لا توجد مراقد مطابقة للحذف.',
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        $deleteIds = [];
        foreach ($tombsToDelete as $t) {
            $deleteIds[] = (int) $t->id;
            $this->unlinkTombPhotoIfOwned('photos2', (string) ($t->Photo2 ?? ''));
            $this->unlinkTombPhotoIfOwned('death_photos', (string) ($t->DeathPhoto ?? ''));
        }

        $hasTreeTable = false;
        try {
            $hasTreeTable = Schema::hasTable('family_tree_members');
        } catch (\Throwable $e) {
        }

        $deletedCount = 0;
        foreach (array_chunk($deleteIds, 300) as $chunk) {
            if ($hasTreeTable) {
                try {
                    FamilyTreeMember::whereIn('linked_tomb_id', $chunk)->update(['linked_tomb_id' => null]);
                } catch (\Throwable $e) {
                }
            }
            $deletedCount += Tomb::whereIn('id', $chunk)->delete();
        }

        return response()->json([
            'status' => true,
            'deleted_count' => $deletedCount,
            'message' => "تم حذف ({$deletedCount}) مرقد نهائياً بنجاح.",
            'counts' => $this->computeTombsKpiCounts(),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    private function computeTombsKpiCounts(): array
    {
        $validGpsSql = "(Latitude IS NOT NULL AND Longitude IS NOT NULL AND TRIM(Latitude) NOT IN ('', '0', '0.0', 'null') AND TRIM(Longitude) NOT IN ('', '0', '0.0', 'null'))";
        $validHeadstoneSql = "(DeathPhoto IS NOT NULL AND LOWER(TRIM(DeathPhoto)) NOT IN ('', 'non', 'non.jpg', 'non.png', 'no_image.jpg', 'no_pathdeathphoto.jpg', 'null'))";

        $row = Tomb::selectRaw("
            COUNT(*) as total_all,
            SUM(CASE WHEN status = 'active' OR status IS NULL OR status = '' THEN 1 ELSE 0 END) as active_count,
            SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive_count,
            SUM(CASE WHEN {$validGpsSql} THEN 1 ELSE 0 END) as gps_count,
            SUM(CASE WHEN NOT ({$validGpsSql}) OR NOT ({$validHeadstoneSql}) THEN 1 ELSE 0 END) as missing_count
        ")->first();

        return [
            'all' => (int) ($row->total_all ?? 0),
            'active' => (int) ($row->active_count ?? 0),
            'inactive' => (int) ($row->inactive_count ?? 0),
            'has_gps' => (int) ($row->gps_count ?? 0),
            'missing_data' => (int) ($row->missing_count ?? 0),
        ];
    }

    private function buildFilteredTombsQuery(string $search, string $statusFilter)
    {
        $query = Tomb::query();

        $validGpsSql = "(Latitude IS NOT NULL AND Longitude IS NOT NULL AND TRIM(Latitude) NOT IN ('', '0', '0.0', 'null') AND TRIM(Longitude) NOT IN ('', '0', '0.0', 'null'))";
        $validHeadstoneSql = "(DeathPhoto IS NOT NULL AND LOWER(TRIM(DeathPhoto)) NOT IN ('', 'non', 'non.jpg', 'non.png', 'no_image.jpg', 'no_pathdeathphoto.jpg', 'null'))";

        if ($statusFilter === 'active') {
            $query->where(function ($q) {
                $q->where('status', 'active')->orWhereNull('status')->orWhere('status', '');
            });
        } elseif ($statusFilter === 'inactive') {
            $query->where('status', 'inactive');
        } elseif ($statusFilter === 'has_gps') {
            $query->whereRaw($validGpsSql);
        } elseif ($statusFilter === 'missing_data') {
            $query->whereRaw("NOT ({$validGpsSql}) OR NOT ({$validHeadstoneSql})");
        }

        if ($search !== '') {
            $westernSearch = $this->toWesternDigitsString($search);
            $cleanSearch = ltrim($westernSearch, '#');

            $normNameSql = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(COALESCE(Name, '')), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), 'ة', 'ه'), 'ى', 'ي')";
            $normPlaceSql = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(COALESCE(TombPlace, '')), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), 'ة', 'ه'), 'ى', 'ي')";

            $normQuery = $this->normalizeArabicExtended($westernSearch);
            $blockCandidate = trim(preg_replace('/^(القطعه|قطعه|البلوك|بلوك)\s*/u', '', $normQuery) ?? '');
            $words = array_values(array_filter(preg_split('/\s+/u', $normQuery) ?: [], fn ($w) => $w !== ''));

            $likeRaw = '%' . $westernSearch . '%';

            $query->where(function ($q) use ($westernSearch, $cleanSearch, $words, $normNameSql, $normPlaceSql, $blockCandidate, $likeRaw) {
                if ($cleanSearch !== '' && ctype_digit($cleanSearch)) {
                    $q->orWhere('id', (int) $cleanSearch)
                      ->orWhere('BlockNumber', $cleanSearch)
                      ->orWhere('TombNumber', $cleanSearch);
                }

                if ($blockCandidate !== '' && ctype_digit($blockCandidate)) {
                    $q->orWhere('BlockNumber', $blockCandidate);
                }

                // Multi-word normalized Arabic matching across Name + TombPlace combined
                if (!empty($words)) {
                    $combinedNormSql = "CONCAT({$normNameSql}, ' ', {$normPlaceSql}, ' ', COALESCE(BlockNumber, ''), ' ', COALESCE(DeathDate, ''))";
                    $q->orWhere(function ($wq) use ($words, $combinedNormSql) {
                        foreach ($words as $w) {
                            $wq->whereRaw("{$combinedNormSql} LIKE ?", ['%' . $w . '%']);
                        }
                    });
                }

                $q->orWhere('DeathDate', 'like', $likeRaw)
                  ->orWhere('birthDateFull', 'like', $likeRaw)
                  ->orWhere('TombPlace', 'like', $likeRaw);
            });
        }

        return $query;
    }

    private function sortAdminTombsCollection(Collection $items, string $sortMode): Collection
    {
        if ($sortMode === 'alpha') {
            return $items->sortBy(fn ($t) => trim((string) ($t->Name ?? '')))->values();
        }

        if ($sortMode === 'block') {
            return $items->sort(function ($a, $b) {
                $ba = trim((string) ($a->BlockNumber ?? ''));
                $bb = trim((string) ($b->BlockNumber ?? ''));
                $na = is_numeric($ba) ? (int) $ba : 999999;
                $nb = is_numeric($bb) ? (int) $bb : 999999;
                if ($na !== $nb) {
                    return $na <=> $nb;
                }
                return $this->tombDateSortKey($b->DeathDate ?? null) <=> $this->tombDateSortKey($a->DeathDate ?? null);
            })->values();
        }

        if ($sortMode === 'recent_added') {
            return $items->sortByDesc(fn ($t) => (int) ($t->id ?? 0))->values();
        }

        if ($sortMode === 'oldest') {
            return $items->sort(function ($a, $b) {
                $ka = $this->tombDateSortKey($a->DeathDate ?? null);
                $kb = $this->tombDateSortKey($b->DeathDate ?? null);
                if ($ka === 0 && $kb > 0) return 1;
                if ($kb === 0 && $ka > 0) return -1;
                if ($ka !== $kb) return $ka <=> $kb;
                return ((int) ($a->id ?? 0)) <=> ((int) ($b->id ?? 0));
            })->values();
        }

        // Default: 'latest' (most recent DeathDate first, empty/invalid dates at bottom)
        return $items->sort(function ($a, $b) {
            $ka = $this->tombDateSortKey($a->DeathDate ?? null);
            $kb = $this->tombDateSortKey($b->DeathDate ?? null);
            if ($ka !== $kb) {
                return $kb <=> $ka;
            }
            return ((int) ($b->id ?? 0)) <=> ((int) ($a->id ?? 0));
        })->values();
    }

    /**
     * Epoch-safe YYYYMMDD integer sort key (handles historical dates pre-1970 and keeps empty dates at 0).
     */
    private function tombDateSortKey(?string $date): int
    {
        if ($date === null) {
            return 0;
        }
        $d = trim($date);
        if ($d === '' || $d === '0000-00-00') {
            return 0;
        }
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $d, $m)) {
            return ((int) $m[1]) * 10000 + ((int) $m[2]) * 100 + ((int) $m[3]);
        }
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $d, $m)) {
            return ((int) $m[3]) * 10000 + ((int) $m[2]) * 100 + ((int) $m[1]);
        }
        return 0;
    }

    private function parseAdminFlexibleDate(?string $raw, string $slashFormat = 'd/m/Y'): ?Carbon
    {
        if ($raw === null) {
            return null;
        }
        $val = trim($raw);
        if ($val === '' || $val === '0000-00-00') {
            return null;
        }

        try {
            if (preg_match('/^\d{4}-\d{1,2}-\d{1,2}/', $val)) {
                return Carbon::createFromFormat('Y-m-d', substr($val, 0, 10));
            }
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $val)) {
                return Carbon::createFromFormat($slashFormat, $val);
            }
        } catch (\Throwable $e) {
            try {
                if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $val)) {
                    $alt = $slashFormat === 'd/m/Y' ? 'm/d/Y' : 'd/m/Y';
                    return Carbon::createFromFormat($alt, $val);
                }
            } catch (\Throwable $e2) {
            }
        }

        return null;
    }

    private function resolveTombPhotoInfo(string $folder, ?string $rawValue): array
    {
        $val = trim((string) ($rawValue ?? ''));
        $placeholders = ['', 'non', 'non.jpg', 'non.png', 'no_image.jpg', 'no_photo2.jpg', 'no_pathdeathphoto.jpg', 'null'];

        if (in_array(strtolower($val), $placeholders, true)) {
            return ['has_photo' => false, 'url' => ''];
        }

        if (preg_match('#^https?://#i', $val)) {
            return ['has_photo' => true, 'url' => $val];
        }

        $cleanName = basename($val);
        if ($cleanName !== '' && !in_array(strtolower($cleanName), $placeholders, true) && is_file(public_path($folder . '/' . $cleanName))) {
            return [
                'has_photo' => true,
                'url' => url($folder . '/' . rawurlencode($cleanName)),
            ];
        }

        return ['has_photo' => false, 'url' => ''];
    }

    private function unlinkTombPhotoIfOwned(string $folder, ?string $rawValue): void
    {
        $val = trim((string) ($rawValue ?? ''));
        $placeholders = ['', 'non', 'non.jpg', 'non.png', 'no_image.jpg', 'no_photo2.jpg', 'no_pathdeathphoto.jpg', 'null'];

        if ($val === '' || preg_match('#^https?://#i', $val)) {
            return;
        }

        $cleanName = basename($val);
        if ($cleanName === '' || in_array(strtolower($cleanName), $placeholders, true)) {
            return;
        }

        $fullPath = public_path($folder . '/' . $cleanName);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    private function toWesternDigitsString(string $input): string
    {
        return strtr($input, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
    }

    private function serializeAdminTombRow(Tomb $t): array
    {
        $deathCarbon = $this->parseAdminFlexibleDate($t->DeathDate ?? null, 'd/m/Y');
        $birthCarbon = $this->parseAdminFlexibleDate($t->birthDateFull ?? null, 'm/d/Y');

        $deathYmd = $deathCarbon ? $deathCarbon->format('Y-m-d') : '';
        $deathHuman = $deathCarbon
            ? $this->toWesternDigitsString($deathCarbon->diffForHumans() . ' تقريباً')
            : '';

        $birthYmd = $birthCarbon ? $birthCarbon->format('Y-m-d') : '';

        $portrait = $this->resolveTombPhotoInfo('photos2', $t->Photo2 ?? null);
        $headstone = $this->resolveTombPhotoInfo('death_photos', $t->DeathPhoto ?? null);

        $lat = trim((string) ($t->Latitude ?? ''));
        $lng = trim((string) ($t->Longitude ?? ''));
        $hasGps = $lat !== '' && $lng !== ''
            && !in_array(strtolower($lat), ['0', '0.0', 'null'], true)
            && !in_array(strtolower($lng), ['0', '0.0', 'null'], true)
            && is_numeric($lat) && is_numeric($lng);

        $isActive = strtolower((string) ($t->status ?? 'active')) !== 'inactive';

        return [
            'id' => (int) $t->id,
            'name' => (string) ($t->Name ?? ''),
            'age' => trim((string) ($t->BirtDate ?? '')),
            'birth_date' => $birthYmd,
            'death_date' => $deathYmd,
            'death_human' => $deathHuman,
            'place' => trim((string) ($t->TombPlace ?? '')),
            'block_number' => trim((string) ($t->BlockNumber ?? '')),
            'vertical' => trim((string) ($t->Vertical ?? '')),
            'tomb_number' => trim((string) ($t->TombNumber ?? '')),
            'has_gps' => $hasGps,
            'maps_url' => $hasGps ? ('https://www.google.com/maps/search/?api=1&query=' . rawurlencode($lat . ',' . $lng)) : '',
            'has_portrait' => $portrait['has_photo'],
            'portrait_url' => $portrait['url'],
            'has_headstone' => $headstone['has_photo'],
            'headstone_url' => $headstone['url'],
            'status' => $isActive ? 'active' : 'inactive',
            'edit_url' => route('edit.tomb', $t->id),
            'public_url' => route('show.front.end.tomb', $t->id),
        ];
    }



    public function addTomb()
    {

        return view('admin.tomb.add_tomb');
    }

    public function addTombStore(Request $request)
    {


        $request->validate([
            'Name' => 'required|string',
            'DeathDate' => 'required|string',
            'BirtDate' => 'required|string',
            // 'Vertical' => 'required|string',
            // 'Horizontal' => 'required|string',
            // 'TombNumber' => 'required|string',
            // 'TombPlace' => 'required|string',
            // 'Latitude' => 'required|string',

            // 'Longitude' => 'required|string',

            'Photo2' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:6000',
            'DeathPhoto' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:6000',

        ], [
            'Name.required' => 'حقل الاسم مطلوب.',
            'Name.string' => 'يجب أن يكون الاسم  نصًا.',

            'DeathDate.required' => 'حقل تاريخ الوفاة مطلوب.',
            'BirtDate.required' => 'حقل العمر مطلوب.',


            'Vertical.required' => 'حقل عمودي مطلوب.',
            'Horizontal.required' => 'حقل أفقي مطلوب.',
            'Horizontal.required' => 'حقل أفقي مطلوب.',







            'Photo2.image' => 'يجب أن يكون الملف صورة.',
            'Photo2.mimes' => 'يجب أن تكون الصورة من نوع jpeg أو png أو jpg أو gif.',
            'Photo2.max' => 'يجب ألا يتجاوز حجم الصورة 2 ميغابايت.',



            'DeathPhoto.image' => 'يجب أن يكون شهادة الوفاة صورة.',
            'DeathPhoto.mimes' => 'يجب أن تكون الصورة من نوع jpeg أو png أو jpg أو gif.',
            'DeathPhoto.max' => 'يجب ألا يتجاوز حجم شهادة الوفاة 2 ميغابايت.',
        ]);



        $filenamePhoto2 = "non.jpg";

        if ($request->file('Photo2')) {
            // $file = $request->file('photo');
            // $filename = date('YmdHi').$file->getClientOriginalName();
            // $file->move(public_path('upload/user_images'),$filename);


            $file = $request->file('Photo2');
            $filenamePhoto2 = date('YmdHi') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('photos2'), $filenamePhoto2);
        }


        $filenameDeathPhoto = "non.jpg";

        if ($request->file('DeathPhoto')) {
            // $file = $request->file('photo');
            // $filename = date('YmdHi').$file->getClientOriginalName();
            // $file->move(public_path('upload/user_images'),$filename);


            $file = $request->file('DeathPhoto');
            $filenameDeathPhoto = date('YmdHi') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('death_photos'), $filenameDeathPhoto);
        }

        // 'TombNumber' => 'required|string',
        // 'TombPlace' => 'required|string',
        // 'Latitude' => 'required|string',

        // 'Longitude' => 'required|string',

        Tomb::create([
            'Name' => $request->Name,
            'DeathDate' => $request->DeathDate,

            'BirtDate' => $request->BirtDate,
            'birthDateFull' => $request->birthDateFull,


            'Vertical' => $request->Vertical,
                        'BlockNumber' => $request->BlockNumber,


            'Horizontal' => $request->Horizontal,
            'TombNumber' => $request->TombNumber,

            'TombPlace' => $request->TombPlace,


            'Latitude' => $request->Latitude,
            'Longitude' => $request->Longitude,
            'Photo2' =>  $filenamePhoto2,
            'DeathPhoto' => $filenameDeathPhoto,

        ]);

        $notification = array(
            'message' => 'تم اضافة المرقد',
            'alert-type' => 'success'
        );

        return redirect()->route('all.tomb')->with($notification);


        // return $request;

    }


    public function editTomb($id)
    {

        $tomb = Tomb::findOrFail($id);






        return view('admin.tomb.edit_tomb',compact('tomb'));





    }




    public function editTombStore(Request $request)
    {


        $tomb_id = $request->id;
        $old_Photo2 = $request->old_Photo2;
        $old_DeathPhoto = $request->old_DeathPhoto;

        $tomb = Tomb::findOrFail($tomb_id);


        $request->validate([
            'Name' => 'required|string',
            'DeathDate' => 'required|string',
            'BirtDate' => 'required|string',
            // 'Vertical' => 'required|string',
            // 'Horizontal' => 'required|string',
            // 'TombNumber' => 'required|string',
            // 'TombPlace' => 'required|string',
            // 'Latitude' => 'required|string',

            // 'Longitude' => 'required|string',

            'Photo2' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:6000',
            'DeathPhoto' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:6000',

        ], [
            'Name.required' => 'حقل الاسم مطلوب.',
            'Name.string' => 'يجب أن يكون الاسم  نصًا.',

            'DeathDate.required' => 'حقل تاريخ الوفاة مطلوب.',
            'BirtDate.required' => 'حقل العمر مطلوب.',


            'Vertical.required' => 'حقل عمودي مطلوب.',
            'Horizontal.required' => 'حقل أفقي مطلوب.',
            'Horizontal.required' => 'حقل أفقي مطلوب.',







            'Photo2.image' => 'يجب أن يكون الملف صورة.',
            'Photo2.mimes' => 'يجب أن تكون الصورة من نوع jpeg أو png أو jpg أو gif.',
            'Photo2.max' => 'يجب ألا يتجاوز حجم الصورة 2 ميغابايت.',



            'DeathPhoto.image' => 'يجب أن يكون شهادة الوفاة صورة.',
            'DeathPhoto.mimes' => 'يجب أن تكون الصورة من نوع jpeg أو png أو jpg أو gif.',
            'DeathPhoto.max' => 'يجب ألا يتجاوز حجم شهادة الوفاة 2 ميغابايت.',
        ]);




        // $filename = "";

        $pathPhoto2 = 'photos2/'.$old_Photo2;




        if ($request->file('Photo2')) {


            $file = $request->file('Photo2');
            $filename = date('YmdHi') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('photos2'), $filename);


            if (file_exists($pathPhoto2) && $old_Photo2 != "" ) {
                unlink($pathPhoto2);
             }


             $tomb->Photo2 = $filename;








        }


        $pathDeathPhoto = 'death_photos/'.$old_DeathPhoto;




        if ($request->file('DeathPhoto')) {


            $file = $request->file('DeathPhoto');
            $filename = date('YmdHi') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('death_photos'), $filename);


            if (file_exists($pathDeathPhoto) && $old_DeathPhoto != "" ) {
                unlink($pathDeathPhoto);
             }


             $tomb->DeathPhoto = $filename;








        }


        $tomb->Name = $request->Name;
        $tomb->DeathDate = $request->DeathDate;
        $tomb->BirtDate = $request->BirtDate;

                $tomb->birthDateFull = $request->birthDateFull;

        $tomb->Vertical = $request->Vertical;
        $tomb->Horizontal = $request->Horizontal;
                $tomb->BlockNumber = $request->BlockNumber;


        $tomb->TombNumber = $request->TombNumber;
        $tomb->TombPlace = $request->TombPlace;
        $tomb->Latitude = $request->Latitude;
        $tomb->Longitude = $request->Longitude;

        $tomb->save();

        $notification = array(
            'message' => 'تم التعديل',
            'alert-type' => 'success'
        );
        return redirect()->route('all.tomb')->with($notification);











    }


    public function deleteTomb($id){


        $tomb = Tomb::findOrFail($id);
        $DeathPhoto = $tomb->DeathPhoto;
        $Photo2 = $tomb->Photo2;




        // unlink($img );

      //  return $user->photo;

        $pathDeathPhoto = 'death_photos/'.$tomb->DeathPhoto;

        if ($tomb->DeathPhoto&& file_exists(public_path($pathDeathPhoto))) {
            unlink(public_path($pathDeathPhoto));
        }


        $pathPhoto2 = 'photos2/'.$tomb->Photo2;

        if ($tomb->Photo2 && file_exists(public_path($pathPhoto2))) {
            unlink(public_path($pathPhoto2));
        }


        Tomb::findOrFail($id)->delete();
        $notification = array(
            'message' => 'تم حذف',
            'alert-type' => 'success'
        );
        return redirect()->route('all.tomb')->with($notification);

        // return redirect()->back()->with($notification);
    }// End Method



    /*

    public function showFrontEndTomb($id)
    {

        $tomb = Tomb::findOrFail($id);
        // return "mm";

        return view('frontend.tomb.tomb',compact('tomb'));
    }
        */

        public function showFrontEndTomb($id)
{
    $tomb = Tomb::findOrFail($id);

    // Format DeathDate to Y-m-d
    try {
        if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->DeathDate)) {
            $tomb->DeathDate = \Carbon\Carbon::createFromFormat('d/m/Y', $tomb->DeathDate)->format('Y-m-d');
        } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->DeathDate)) {
            $tomb->DeathDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->DeathDate)->format('Y-m-d');
        }
    } catch (\Exception $e) {
        $tomb->DeathDate = null;
    }

    // Format birthDateFull to Y-m-d
    try {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->birthDateFull)) {
            $tomb->birthDateFull = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->birthDateFull)->format('Y-m-d');
        } elseif (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->birthDateFull)) {
            $tomb->birthDateFull = \Carbon\Carbon::createFromFormat('m/d/Y', $tomb->birthDateFull)->format('Y-m-d');
        }
    } catch (\Exception $e) {
        $tomb->birthDateFull = null;
    }

    return view('frontend.tomb.tomb', compact('tomb'));
}



    public function tombInactive($id){
        Tomb::findOrFail($id)->update(['status' => 'inactive']);
        $notification = array(
            'message' => ' غير مفعل',
            'alert-type' => 'success'
        );
        return redirect()->back()->with($notification);
    }// End Method
      public function tombActive($id){
        Tomb::findOrFail($id)->update(['status' => 'active']);
        $notification = array(
            'message' => 'مفعل',
            'alert-type' => 'success'
        );
        return redirect()->back()->with($notification);
    }// End Method



    /// API


    /*
    public function searchTombApi(Request $request)
    {




        $keyWord = $request->keyWord;

        // Normalize Arabic characters for matching
        $normalizedKey = $this->normalizeArabic($keyWord);






        $results = Tomb::whereRaw("REPLACE(REPLACE(REPLACE(LOWER(Name), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا') LIKE ?", ['%' . $normalizedKey . '%'])
            ->orderByRaw("CASE
                            WHEN LOWER(SUBSTRING_INDEX(REPLACE(REPLACE(REPLACE(Name, 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), ' ', 1)) = ?
                            THEN 0
                            ELSE 1
                         END", [$normalizedKey])
            ->get();


        return response()->json($results);


    }
        */



        /*
        public function searchTombApi(Request $request)
{
    if ($request->filled('page')) {
        return $this->searchTombsPaginated($request, 'name');
    }

    $keyWord = $request->keyWord;

    // Normalize Arabic characters for matching
    $normalizedKey = $this->normalizeArabic($keyWord);

    $results = Tomb::whereRaw("REPLACE(REPLACE(REPLACE(LOWER(Name), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا') LIKE ?", ['%' . $normalizedKey . '%'])
        ->orderByRaw("CASE
                        WHEN LOWER(SUBSTRING_INDEX(REPLACE(REPLACE(REPLACE(Name, 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), ' ', 1)) = ?
                        THEN 0
                        ELSE 1
                     END", [$normalizedKey])
        ->get();

    // Sort results by most recent DeathDate
    $sortedResults = $results->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {
            // Invalid format
        }

        return 0;
    })->values(); // Reindex the collection

    return response()->json($sortedResults);
}
    */


    /* last one
    public function searchTombApi(Request $request)
{
    if ($request->filled('page')) {
        return $this->searchTombsPaginated($request, 'name');
    }

    $keyWord = $request->keyWord;

    // Normalize Arabic characters for matching
    $normalizedKey = $this->normalizeArabic($keyWord);

    $results = Tomb::whereRaw("REPLACE(REPLACE(REPLACE(LOWER(Name), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا') LIKE ?", ['%' . $normalizedKey . '%'])
        ->orderByRaw("CASE
                        WHEN LOWER(SUBSTRING_INDEX(REPLACE(REPLACE(REPLACE(Name, 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), ' ', 1)) = ?
                        THEN 0
                        ELSE 1
                     END", [$normalizedKey])
        ->get();

    // Sort and normalize DeathDate
    $sortedResults = $results->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {}

        return 0;
    })->values();

    // Format DeathDate for all results
    foreach ($sortedResults as $tomb) {
        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->DeathDate)) {
                $tomb->DeathDate = \Carbon\Carbon::createFromFormat('d/m/Y', $tomb->DeathDate)->format('Y-m-d');
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->DeathDate)) {
                $tomb->DeathDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->DeathDate)->format('Y-m-d');
            }
        } catch (\Exception $e) {
            $tomb->DeathDate = null;
        }
    }

    return response()->json($sortedResults);
}

*/

public function searchTombApi(Request $request)
{
    if ($request->filled('page')) {
        return $this->searchTombsPaginated($request, 'name');
    }

    $keyWord = $request->keyWord;

    // Normalize Arabic characters for matching
    $normalizedKey = $this->normalizeArabic($keyWord);

    $results = Tomb::whereRaw("REPLACE(REPLACE(REPLACE(LOWER(Name), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا') LIKE ?", ['%' . $normalizedKey . '%'])
        ->orderByRaw("CASE
                        WHEN LOWER(SUBSTRING_INDEX(REPLACE(REPLACE(REPLACE(Name, 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), ' ', 1)) = ?
                        THEN 0
                        ELSE 1
                     END", [$normalizedKey])
        ->get();

    // Sort by DeathDate descending
    $sortedResults = $results->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {}

        return 0;
    })->values();

    // Format DeathDate and birthDateFull
    foreach ($sortedResults as $tomb) {
        // Format DeathDate
        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->DeathDate)) {
                $tomb->DeathDate = \Carbon\Carbon::createFromFormat('d/m/Y', $tomb->DeathDate)->format('Y-m-d');
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->DeathDate)) {
                $tomb->DeathDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->DeathDate)->format('Y-m-d');
            }
        } catch (\Exception $e) {
            $tomb->DeathDate = null;
        }

        // Parse and reformat birthDateFull
        $formattedBirthDate = null;
        try {
            if (!empty($tomb->birthDateFull)) {
                if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->birthDateFull)) {
                    $formattedBirthDate = \Carbon\Carbon::createFromFormat('m/d/Y', $tomb->birthDateFull)->format('Y-m-d');
                } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->birthDateFull)) {
                    $formattedBirthDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->birthDateFull)->format('Y-m-d');
                }
            }
        } catch (\Exception $e) {
            $formattedBirthDate = null;
        }

        $tomb->birthDateFull = $formattedBirthDate;
    }

    return response()->json($sortedResults);
}







/*

    public function searchTombByPlaceApi(Request $request)
    {


        $keyWord = $request->keyWord;

        // Normalize Arabic characters for matching
        $normalizedKey = $this->normalizeArabic($keyWord);






        $results = Tomb::whereRaw("REPLACE(REPLACE(REPLACE(LOWER(TombPlace), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا') LIKE ?", ['%' . $normalizedKey . '%'])
            ->orderByRaw("CASE
                            WHEN LOWER(SUBSTRING_INDEX(REPLACE(REPLACE(REPLACE(Name, 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), ' ', 1)) = ?
                            THEN 0
                            ELSE 1
                         END", [$normalizedKey])
            ->get();



        return response()->json($results);




    }
        */



        /*
        public function searchTombByPlaceApi(Request $request)
{
    if ($request->filled('page')) {
        return $this->searchTombsPaginated($request, 'place');
    }

    $keyWord = $request->keyWord;

    // Normalize Arabic characters for matching
    $normalizedKey = $this->normalizeArabic($keyWord);

    $results = Tomb::whereRaw("REPLACE(REPLACE(REPLACE(LOWER(TombPlace), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا') LIKE ?", ['%' . $normalizedKey . '%'])
        ->orderByRaw("CASE
                        WHEN LOWER(SUBSTRING_INDEX(REPLACE(REPLACE(REPLACE(Name, 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), ' ', 1)) = ?
                        THEN 0
                        ELSE 1
                     END", [$normalizedKey])
        ->get();

    // Sort results by most recent DeathDate
    $sortedResults = $results->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {
            // Ignore invalid formats
        }

        return 0;
    })->values(); // Reindex collection

    return response()->json($sortedResults);
}

*/

/*
public function searchTombByPlaceApi(Request $request)
{
    $keyWord = $request->keyWord;

    // Normalize Arabic characters for matching
    $normalizedKey = $this->normalizeArabic($keyWord);

    $results = Tomb::whereRaw("REPLACE(REPLACE(REPLACE(LOWER(TombPlace), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا') LIKE ?", ['%' . $normalizedKey . '%'])
        ->orderByRaw("CASE
                        WHEN LOWER(SUBSTRING_INDEX(REPLACE(REPLACE(REPLACE(Name, 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), ' ', 1)) = ?
                        THEN 0
                        ELSE 1
                     END", [$normalizedKey])
        ->get();

    // Sort results by most recent DeathDate
    $sortedResults = $results->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {}

        return 0;
    })->values(); // Reindex collection

    // Format DeathDate and add DeathDateHuman
    \Carbon\Carbon::setLocale('ar'); // Set Arabic locale for human-readable format

    foreach ($sortedResults as $tomb) {
        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->DeathDate)) {
                $carbonDate = \Carbon\Carbon::createFromFormat('d/m/Y', $tomb->DeathDate);
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->DeathDate)) {
                $carbonDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->DeathDate);
            }

            if (isset($carbonDate)) {
                $tomb->DeathDate = $carbonDate->format('Y-m-d');
                $tomb->DeathDateHuman = $carbonDate->diffForHumans();
            }
        } catch (\Exception $e) {
            $tomb->DeathDate = null;
            $tomb->DeathDateHuman = null;
        }
    }

    return response()->json($sortedResults);
}
    */


    public function searchTombByPlaceApi(Request $request)
{
    if ($request->filled('page')) {
        return $this->searchTombsPaginated($request, 'place');
    }

    $keyWord = $request->keyWord;

    // Normalize Arabic characters for matching
    $normalizedKey = $this->normalizeArabic($keyWord);

    $results = Tomb::whereRaw("REPLACE(REPLACE(REPLACE(LOWER(TombPlace), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا') LIKE ?", ['%' . $normalizedKey . '%'])
        ->orderByRaw("CASE
                        WHEN LOWER(SUBSTRING_INDEX(REPLACE(REPLACE(REPLACE(Name, 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), ' ', 1)) = ?
                        THEN 0
                        ELSE 1
                     END", [$normalizedKey])
        ->get();

    // Sort results by most recent DeathDate
    $sortedResults = $results->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {}

        return 0;
    })->values(); // Reindex collection

    \Carbon\Carbon::setLocale('ar'); // Set Arabic for human date

    foreach ($sortedResults as $tomb) {
        // Format DeathDate and DeathDateHuman
        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->DeathDate)) {
                $carbonDate = \Carbon\Carbon::createFromFormat('d/m/Y', $tomb->DeathDate);
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->DeathDate)) {
                $carbonDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->DeathDate);
            }

            if (isset($carbonDate)) {
                $tomb->DeathDate = $carbonDate->format('Y-m-d');
                $tomb->DeathDateHuman = $carbonDate->diffForHumans();
            }
        } catch (\Exception $e) {
            $tomb->DeathDate = null;
            $tomb->DeathDateHuman = null;
        }

        // Format birthDateFull to Y-m-d
        $formattedBirthDate = null;
        try {
            if (!empty($tomb->birthDateFull)) {
                if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->birthDateFull)) {
                    $formattedBirthDate = \Carbon\Carbon::createFromFormat('m/d/Y', $tomb->birthDateFull)->format('Y-m-d');
                } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->birthDateFull)) {
                    $formattedBirthDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->birthDateFull)->format('Y-m-d');
                }
            }
        } catch (\Exception $e) {
            $formattedBirthDate = null;
        }

        $tomb->birthDateFull = $formattedBirthDate;
    }

    return response()->json($sortedResults);
}




/*
    public function searchTombByBlockApi(Request $request)
    {




 $keyWord = $request->keyWord;

        $results = Tomb::where('BlockNumber',$keyWord)->get();

        return response()->json($results);


    }
        */


        /*
        public function searchTombByBlockApi(Request $request)
{
    if ($request->filled('page')) {
        return $this->searchTombsPaginated($request, 'block');
    }

    $keyWord = $request->keyWord;

    $results = Tomb::where('BlockNumber', $keyWord)->get();

    // Sort results by most recent DeathDate
    $sortedResults = $results->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {
            // Invalid date format
        }

        return 0;
    })->values(); // Reindex collection

    return response()->json($sortedResults);
}
    */


/////

/*
public function searchTombByBlockApi(Request $request)
{
    $keyWord = $request->keyWord;

    $results = Tomb::where('BlockNumber', $keyWord)->get();

    // Sort results by most recent DeathDate
    $sortedResults = $results->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {
            // Invalid date
        }

        return 0;
    })->values(); // Reindex collection

    // Format DeathDate and add DeathDateHuman
    \Carbon\Carbon::setLocale('ar'); // Set Arabic for human-readable time

    foreach ($sortedResults as $tomb) {
        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->DeathDate)) {
                $carbonDate = \Carbon\Carbon::createFromFormat('d/m/Y', $tomb->DeathDate);
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->DeathDate)) {
                $carbonDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->DeathDate);
            }

            if (isset($carbonDate)) {
                $tomb->DeathDate = $carbonDate->format('Y-m-d');
                $tomb->DeathDateHuman = $carbonDate->diffForHumans();
            }
        } catch (\Exception $e) {
            $tomb->DeathDate = null;
            $tomb->DeathDateHuman = null;
        }
    }

    return response()->json($sortedResults);
}
    */

    public function searchTombByBlockApi(Request $request)
{
    if ($request->filled('page')) {
        return $this->searchTombsPaginated($request, 'block');
    }

    $keyWord = $request->keyWord;

    $results = Tomb::where('BlockNumber', $keyWord)->get();

    // Sort results by most recent DeathDate
    $sortedResults = $results->sortByDesc(function ($tomb) {
        $date = $tomb->DeathDate;

        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('d/m/Y', $date)->timestamp;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
            }
        } catch (\Exception $e) {
            // Invalid date
        }

        return 0;
    })->values(); // Reindex collection

    \Carbon\Carbon::setLocale('ar'); // Set Arabic for human-readable time

    foreach ($sortedResults as $tomb) {
        // Format DeathDate and DeathDateHuman
        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->DeathDate)) {
                $carbonDate = \Carbon\Carbon::createFromFormat('d/m/Y', $tomb->DeathDate);
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->DeathDate)) {
                $carbonDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->DeathDate);
            }

            if (isset($carbonDate)) {
                $tomb->DeathDate = $carbonDate->format('Y-m-d');
                $tomb->DeathDateHuman = $carbonDate->diffForHumans();
            }
        } catch (\Exception $e) {
            $tomb->DeathDate = null;
            $tomb->DeathDateHuman = null;
        }

        // Format birthDateFull to Y-m-d
        $formattedBirthDate = null;
        try {
            if (!empty($tomb->birthDateFull)) {
                if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $tomb->birthDateFull)) {
                    $formattedBirthDate = \Carbon\Carbon::createFromFormat('m/d/Y', $tomb->birthDateFull)->format('Y-m-d');
                } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tomb->birthDateFull)) {
                    $formattedBirthDate = \Carbon\Carbon::createFromFormat('Y-m-d', $tomb->birthDateFull)->format('Y-m-d');
                }
            }
        } catch (\Exception $e) {
            $formattedBirthDate = null;
        }

        $tomb->birthDateFull = $formattedBirthDate;
    }

    return response()->json($sortedResults);
}



    // Helper function to normalize Arabic letters
private function normalizeArabic($text)
{
    $text = str_replace(['أ', 'إ', 'آ'], 'ا', $text);
    return mb_strtolower($text);
}

    /**
     * High-speed backwards-compatible paginated search endpoint handler.
     * Triggered only when `page` is provided in the request payload; legacy callers
     * without `page` continue receiving the exact original JSON array response.
     */
    private function searchTombsPaginated(Request $request, string $mode)
    {
        $rawKeyword = trim((string) $request->input('keyWord', ''));
        $page = max(1, (int) $request->input('page', 1));
        $perPage = min(100, max(5, (int) $request->input('per_page', 25)));
        $sort = (string) $request->input('sort', 'latest'); // latest | alpha | block

        $normalizedQuery = $this->normalizeArabicExtended($rawKeyword);
        $query = Tomb::query();

        if ($mode === 'block') {
            $cleanBlock = preg_replace('/^(القطعه|قطعه|البلوك|بلوك)\s*/u', '', $normalizedQuery);
            $cleanBlock = trim($cleanBlock !== '' ? $cleanBlock : $rawKeyword);
            $query->where(function ($q) use ($cleanBlock, $rawKeyword) {
                $q->where('BlockNumber', $cleanBlock)
                  ->orWhere('BlockNumber', $rawKeyword)
                  ->orWhere('BlockNumber', 'LIKE', '%' . $cleanBlock . '%');
            });
        } elseif ($mode === 'place') {
            $tokens = array_values(array_filter(preg_split('/\s+/u', $normalizedQuery) ?: []));
            $sqlExpr = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(COALESCE(TombPlace, '')), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), 'ة', 'ه'), 'ى', 'ي')";
            foreach ($tokens as $tok) {
                $query->whereRaw("$sqlExpr LIKE ?", ['%' . $tok . '%']);
            }
        } else {
            $tokens = array_values(array_filter(preg_split('/\s+/u', $normalizedQuery) ?: []));
            $sqlExpr = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(COALESCE(Name, '')), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), 'ة', 'ه'), 'ى', 'ي')";
            foreach ($tokens as $tok) {
                $query->whereRaw("$sqlExpr LIKE ?", ['%' . $tok . '%']);
            }
        }

        $results = $query->get();
        $firstQueryToken = '';
        if ($normalizedQuery !== '') {
            $parts = preg_split('/\s+/u', $normalizedQuery);
            $firstQueryToken = $parts[0] ?? '';
        }

        // Fast lightweight sort (uses pure mktime math instead of instantiating hundreds of Carbon objects)
        if ($sort === 'alpha') {
            $sorted = $results->sortBy(function ($tomb) {
                return trim((string) ($tomb->Name ?? ''));
            })->values();
        } elseif ($sort === 'block') {
            $sorted = $results->sortBy(function ($tomb) {
                $bn = trim((string) ($tomb->BlockNumber ?? ''));
                return is_numeric($bn) ? (int) $bn : 999999;
            })->values();
        } else {
            $sorted = $results->sort(function ($a, $b) use ($firstQueryToken, $mode) {
                if ($mode === 'name' && $firstQueryToken !== '') {
                    $aFirst = strtok($this->normalizeArabicExtended((string) ($a->Name ?? '')), ' ') ?: '';
                    $bFirst = strtok($this->normalizeArabicExtended((string) ($b->Name ?? '')), ' ') ?: '';
                    $aExact = ($aFirst === $firstQueryToken) ? 0 : 1;
                    $bExact = ($bFirst === $firstQueryToken) ? 0 : 1;
                    if ($aExact !== $bExact) {
                        return $aExact <=> $bExact;
                    }
                }
                $ta = $this->fastDateTimestamp($a->DeathDate ?? null);
                $tb = $this->fastDateTimestamp($b->DeathDate ?? null);
                if ($ta !== $tb) {
                    return $tb <=> $ta; // newest first
                }
                return ((int) ($b->id ?? 0)) <=> ((int) ($a->id ?? 0));
            })->values();
        }

        $total = $sorted->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $pageSlice = $sorted->forPage($page, $perPage)->values();

        // Format Carbon dates ONLY for the 25 items in the current page slice!
        \Carbon\Carbon::setLocale('ar');
        foreach ($pageSlice as $tomb) {
            $this->formatSingleTombDates($tomb);
        }

        return response()->json([
            'data' => $pageSlice,
            'meta' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => $lastPage,
                'has_more' => $page < $lastPage,
            ],
        ]);
    }

    private function normalizeArabicExtended(string $text): string
    {
        $western = strtr($text, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي',
            'ـ' => '',
        ]);
        $clean = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $western) ?? $western;
        return mb_strtolower(trim($clean));
    }

    private function fastDateTimestamp(?string $date): int
    {
        if ($date === null) {
            return 0;
        }
        $d = trim($date);
        if ($d === '' || $d === '0000-00-00') {
            return 0;
        }
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $d, $m)) {
            return (int) (@mktime(0, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1]) ?: 0);
        }
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $d, $m)) {
            return (int) (@mktime(0, 0, 0, (int) $m[2], (int) $m[1], (int) $m[3]) ?: 0);
        }
        return 0;
    }

    private function formatSingleTombDates($tomb): void
    {
        try {
            $carbonDate = null;
            $rawDeath = (string) ($tomb->DeathDate ?? '');
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $rawDeath)) {
                $carbonDate = \Carbon\Carbon::createFromFormat('d/m/Y', $rawDeath);
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}/', $rawDeath)) {
                $carbonDate = \Carbon\Carbon::createFromFormat('Y-m-d', substr($rawDeath, 0, 10));
            }

            if ($carbonDate !== null) {
                $tomb->DeathDate = $carbonDate->format('Y-m-d');
                $tomb->DeathDateHuman = $carbonDate->diffForHumans();
            }
        } catch (\Exception $e) {
            $tomb->DeathDate = null;
            $tomb->DeathDateHuman = null;
        }

        $formattedBirthDate = null;
        try {
            $rawBirth = (string) ($tomb->birthDateFull ?? '');
            if ($rawBirth !== '') {
                if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $rawBirth)) {
                    $formattedBirthDate = \Carbon\Carbon::createFromFormat('m/d/Y', $rawBirth)->format('Y-m-d');
                } elseif (preg_match('/^\d{4}-\d{2}-\d{2}/', $rawBirth)) {
                    $formattedBirthDate = \Carbon\Carbon::createFromFormat('Y-m-d', substr($rawBirth, 0, 10))->format('Y-m-d');
                }
            }
        } catch (\Exception $e) {
            $formattedBirthDate = null;
        }
        $tomb->birthDateFull = $formattedBirthDate;
    }





// public function searchTombByDateApi(Request $request)
// {
//     $keyWord = $request->keyWord;

//     // Get all records first
//     $results = Tomb::all()->map(function ($item) use ($keyWord) {
//         // Mark valid if exact match
//         $item->valid = ($item->DeathDate === $keyWord);

//         // Add a sortable date field
//         try {
//             $item->parsedDeathDate = Carbon::createFromFormat('d/m/Y', $item->DeathDate);
//         } catch (\Exception $e) {
//             $item->parsedDeathDate = null; // Handle invalid formats safely
//         }

//         return $item;
//     });

//     // Sort by parsedDeathDate descending (newest first)
//     $sortedResults = $results->sortByDesc('parsedDeathDate')->values();

//     return response()->json($sortedResults);
// }



/*
public function searchTombByDateApi(Request $request)
{
    // return "ada";
    $keyWord = $request->keyWord;
    $limit = (int) $request->limit; // default is 0 if not set

    // Get all re   cords first
    $results = Tomb::all()->map(function ($item) use ($keyWord) {
        // Mark valid if exact match
        $item->valid = ($item->DeathDate === $keyWord);

        // Add a sortable date field
        try {
            $item->parsedDeathDate = Carbon::createFromFormat('d/m/Y', $item->DeathDate);
        } catch (\Exception $e) {
            $item->parsedDeathDate = null; // Handle invalid formats safely
        }

        return $item;
    });

    // Sort by id descending (newest entries first)
    $sortedResults = $results->sortByDesc('id')->values();

    // Apply limit if it's greater than 0
    if ($limit > 0) {
        $sortedResults = $sortedResults->take($limit);
    }

    return response()->json($sortedResults);
}

*/

public function searchTombByDateApi(Request $request)
{
    // return "ada";
    $keyWord = $request->keyWord;
    $limit = (int) $request->limit; // default is 0 if not set

    // Get all records first
    $results = Tomb::all()->map(function ($item) use ($keyWord) {
        // Mark valid if exact match
        $item->valid = ($item->DeathDate === $keyWord);

        // Add a sortable date field
        $item->parsedDeathDateTimestamp = -PHP_INT_MAX;
        try {
            $date = trim($item->DeathDate);
            if (!empty($date)) {
                if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $date)) {
                    $parts = explode('/', $date);
                    $day = str_pad($parts[0], 2, '0', STR_PAD_LEFT);
                    $month = str_pad($parts[1], 2, '0', STR_PAD_LEFT);
                    $year = $parts[2];
                    $item->parsedDeathDateTimestamp = \Carbon\Carbon::createFromFormat('d/m/Y', "$day/$month/$year")->timestamp;
                } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                    $item->parsedDeathDateTimestamp = \Carbon\Carbon::createFromFormat('Y-m-d', $date)->timestamp;
                }
            }
        } catch (\Exception $e) {
            $item->parsedDeathDateTimestamp = -PHP_INT_MAX; // Handle invalid formats safely
        }

        return $item;
    });

    // Sort by parsedDeathDateTimestamp descending (newest entries first).
    // Invalid/empty dates will have timestamp -PHP_INT_MAX and will appear at the end.
    $sortedResults = $results->sortByDesc('parsedDeathDateTimestamp')->values();

    // Apply limit if it's greater than 0
    if ($limit > 0) {
        $sortedResults = $sortedResults->take($limit);
    }

    return response()->json($sortedResults);
}




    public function addTombApi(Request $request) {


    // Create user
    $tombCreated = Tomb::create([
       'Name' => $request->Name,
            'DeathDate' => $request->DeathDate,

            'BirtDate' => $request->BirtDate,
            'Vertical' => $request->Vertical,
            'Horizontal' => $request->Horizontal,
            'TombNumber' => $request->TombNumber,
            'Latitude' => $request->Latitude,
            'Longitude' => $request->Longitude,
            'Photo2' =>  $request->Photo2,
            'DeathPhoto' => $request->DeathPhoto,
            'BlockNumber' => $request->BlockNumber,
            'TombPlace' => $request->TombPlace,




    ]);

    if ($tombCreated) {

        return response()->json([
            'success' => true,
            'message' => 'tomb Created successful',
            'tomb' => $tombCreated,
        ], 201);
    }

    return response()->json([
        'success' => false,
        'message' => 'Registration failed'
    ], 500);
}

  public function uploadImageDeathApi(Request $request)
    {



        if ($request->file('photo')) {
            $file = $request->file('photo');
            @unlink(public_path('photos2/'.$user->photo));
            $filename = 'app-'.date('YmdHi').$file->getClientOriginalName();
            $file->move(public_path('photos2'),$filename);


            return response()->json(['link' => $filename], 200);

        }

      else {
            return response()->json(['error' => 'Image not provided'], 400);
        }




    }


      public function uploadImageShahedApi(Request $request)
    {



        if ($request->file('photo')) {
            $file = $request->file('photo');
            @unlink(public_path('death_photos/'.$user->photo));
            $filename = 'app-'.date('YmdHi').$file->getClientOriginalName();
            $file->move(public_path('death_photos'),$filename);


            return response()->json(['link' => $filename], 200);

        }

      else {
            return response()->json(['error' => 'Image not provided'], 400);
        }




    }




        public function editTombApi(Request $request)
    {


        // return "ok";
        $tomb_id = $request->id;

        $tomb = Tomb::findOrFail($tomb_id);









        $tomb->Name = $request->Name;
        $tomb->DeathDate = $request->DeathDate;
        $tomb->BirtDate = $request->BirtDate;

        $tomb->Vertical = $request->Vertical;

        $tomb->Horizontal = $request->Horizontal;
        $tomb->TombNumber = $request->TombNumber;
        $tomb->Latitude = $request->Latitude;
        $tomb->Longitude = $request->Longitude;
        $tomb->Photo2 = $request->Photo2;

         $tomb->DeathPhoto = $request->DeathPhoto;

                  $tomb->BlockNumber = $request->BlockNumber;
                                    $tomb->TombPlace = $request->TombPlace;




        $tomb->save();





        $token = "Non";

        return response()->json([
            'success' => true,
            'message' => 'updated tomb successful',
            'tomb' => $tomb, // Return all user data
            'token' => $token
        ], 200);







    }



      public function uploadUpadteImageApi(Request $request,$id)
    {


        $tomb = Tomb::find($id);
        $imageFolder = $request->imageFolder;



        if ($request->file('photo')) {
            $file = $request->file('photo');
            @unlink(public_path($imageFolder.'/'.$user->Photo));
            $filename = 'app-'.date('YmdHi').$file->getClientOriginalName();
            $file->move(public_path($imageFolder),$filename);


            return response()->json(['link' => $filename], 200);

        }

      else {
            return response()->json(['error' => 'Image not provided'], 400);
        }




    }


}
