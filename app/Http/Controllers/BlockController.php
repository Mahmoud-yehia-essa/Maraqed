<?php

namespace App\Http\Controllers;

use App\Models\Block;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class BlockController extends Controller
{

    private ?bool $cachedHasStatusCol = null;

    public function allBlock(?Request $request = null)
    {
        $request = $request ?? request();

        $statusFilter = trim((string) $request->query('filter', 'all'));
        if (!in_array($statusFilter, ['all', 'blocks_only', 'facilities', 'has_gps', 'missing_data'], true)) {
            $statusFilter = 'all';
        }

        $sortMode = trim((string) $request->query('sort', 'block_asc'));
        if (!in_array($sortMode, ['block_asc', 'block_desc', 'alpha', 'type', 'recent'], true)) {
            $sortMode = 'block_asc';
        }

        $hasStatusCol = $this->blocksHasStatusColumn();
        $blockCounts = $this->computeBlocksKpiCounts();

        if ($request->boolean('ajax') || $request->ajax() || $request->wantsJson()) {
            $perPage = (int) $request->query('per_page', 25);
            if (!in_array($perPage, [15, 25, 50, 100], true)) {
                $perPage = 25;
            }

            $search = trim((string) $request->query('q', ''));
            $query = $this->buildFilteredBlocksQuery($search, $statusFilter);
            $this->applyBlocksSorting($query, $sortMode);

            $paginator = $query->paginate($perPage);

            $items = [];
            foreach ($paginator->items() as $b) {
                $items[] = $this->serializeAdminBlockRow($b, $hasStatusCol);
            }

            return response()->json([
                'status' => true,
                'has_status_col' => $hasStatusCol,
                'items' => $items,
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => max(1, $paginator->lastPage()),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'from' => $paginator->firstItem() ?? 0,
                    'to' => $paginator->lastItem() ?? 0,
                    'has_more' => $paginator->hasMorePages(),
                ],
                'counts' => $blockCounts,
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        return view('admin.block.all_block', compact('statusFilter', 'sortMode', 'blockCounts', 'hasStatusCol'));
    }

    /**
     * Direct inline AJAX field update from /all/block without leaving the page.
     */
    public function quickUpdateBlockAjax(Request $request, $id)
    {
        $block = Block::find($id);
        if (!$block) {
            return response()->json([
                'status' => false,
                'message' => 'البلوك غير موجود.',
            ], 404, [], JSON_UNESCAPED_UNICODE);
        }

        $hasStatusCol = $this->blocksHasStatusColumn();
        $field = trim((string) $request->input('field', ''));

        if ($field === 'name') {
            $newName = trim((string) $request->input('Name', ''));
            if ($newName === '') {
                return response()->json([
                    'status' => false,
                    'message' => 'يرجى إدخال اسم البلوك أو المرفق.',
                ], 422, [], JSON_UNESCAPED_UNICODE);
            }

            $block->Name = $newName;
            $block->save();

            return response()->json([
                'status' => true,
                'message' => 'تم تحديث الاسم إلى «' . $block->Name . '».',
                'item' => $this->serializeAdminBlockRow($block, $hasStatusCol),
                'counts' => $this->computeBlocksKpiCounts(),
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        if ($field === 'block_number') {
            $numRaw = $this->toWesternDigitsString(trim((string) $request->input('BlockNumber', '')));
            $block->BlockNumber = $numRaw;
            $block->save();

            return response()->json([
                'status' => true,
                'message' => 'تم تحديث رقم البلوك لـ «' . $block->Name . '».',
                'item' => $this->serializeAdminBlockRow($block, $hasStatusCol),
                'counts' => $this->computeBlocksKpiCounts(),
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        if ($field === 'block_type') {
            $newType = trim((string) $request->input('BlockType', '1'));
            if (!in_array($newType, ['1', '2', '3', '4'], true)) {
                $newType = '1';
            }

            $block->BlockType = $newType;
            $block->save();

            return response()->json([
                'status' => true,
                'message' => 'تم تغيير نوع «' . $block->Name . '» إلى ' . $this->blockTypeLabel($newType) . '.',
                'item' => $this->serializeAdminBlockRow($block, $hasStatusCol),
                'counts' => $this->computeBlocksKpiCounts(),
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        if ($field === 'range') {
            $startVal = $this->toWesternDigitsString(trim((string) $request->input('Start', '')));
            $endVal = $this->toWesternDigitsString(trim((string) $request->input('End', '')));

            $block->Start = $startVal;
            $block->End = $endVal;
            $block->save();

            return response()->json([
                'status' => true,
                'message' => 'تم تحديث النطاق (من / إلى) لـ «' . $block->Name . '».',
                'item' => $this->serializeAdminBlockRow($block, $hasStatusCol),
                'counts' => $this->computeBlocksKpiCounts(),
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        if ($field === 'coords') {
            $lat = $this->toWesternDigitsString(trim((string) $request->input('Latitude', '')));
            $lng = $this->toWesternDigitsString(trim((string) $request->input('Longitude', '')));

            if (($lat !== '' && !is_numeric($lat)) || ($lng !== '' && !is_numeric($lng))) {
                return response()->json([
                    'status' => false,
                    'message' => 'يرجى إدخال إحداثيات عشرية صحيحة (Latitude / Longitude).',
                ], 422, [], JSON_UNESCAPED_UNICODE);
            }

            $block->Latitude = $lat;
            $block->Longitude = $lng;
            $block->save();

            return response()->json([
                'status' => true,
                'message' => 'تم تحديث الإحداثيات الجغرافية لـ «' . $block->Name . '».',
                'item' => $this->serializeAdminBlockRow($block, $hasStatusCol),
                'counts' => $this->computeBlocksKpiCounts(),
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        if ($field === 'status') {
            if (!$hasStatusCol) {
                return response()->json([
                    'status' => false,
                    'message' => 'عمود الحالة غير مفعّل في جدول البلوكات حالياً.',
                ], 422, [], JSON_UNESCAPED_UNICODE);
            }

            $newStatus = $request->input('status') === 'inactive' ? 'inactive' : 'active';
            $block->status = $newStatus;
            $block->save();

            return response()->json([
                'status' => true,
                'message' => $newStatus === 'active'
                    ? 'تم إظهار «' . $block->Name . '» في التطبيق.'
                    : 'تم إخفاء «' . $block->Name . '» من العرض.',
                'item' => $this->serializeAdminBlockRow($block, $hasStatusCol),
                'counts' => $this->computeBlocksKpiCounts(),
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        return response()->json([
            'status' => false,
            'message' => 'طلب تحديث غير صالح.',
        ], 422, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Inline AJAX block photo upload directly on /all/block.
     */
    public function updateBlockPhotoAjax(Request $request, $id)
    {
        $block = Block::find($id);
        if (!$block) {
            return response()->json([
                'status' => false,
                'message' => 'البلوك غير موجود.',
            ], 404, [], JSON_UNESCAPED_UNICODE);
        }

        $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg,webp,gif|max:6144',
        ], [
            'photo.required' => 'يرجى اختيار ملف صورة.',
            'photo.image' => 'الملف المختار يجب أن يكون صورة صالحة.',
            'photo.mimes' => 'الصيغ المدعومة: JPG, PNG, WEBP, GIF.',
            'photo.max' => 'حجم الصورة يجب ألا يتجاوز 6 ميجابايت.',
        ]);

        $dir = public_path('blocks');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $oldPhoto = trim((string) ($block->Photo ?? ''));
        $file = $request->file('photo');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = date('YmdHi') . '_' . uniqid() . '.' . $ext;
        $file->move($dir, $filename);

        $this->unlinkBlockPhotoIfOwned($oldPhoto);

        $block->Photo = $filename;
        $block->save();

        return response()->json([
            'status' => true,
            'message' => 'تم تحديث صورة «' . $block->Name . '» بنجاح.',
            'item' => $this->serializeAdminBlockRow($block, $this->blocksHasStatusColumn()),
            'counts' => $this->computeBlocksKpiCounts(),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Inline AJAX block photo removal directly on /all/block.
     */
    public function deleteBlockPhotoAjax($id)
    {
        $block = Block::find($id);
        if (!$block) {
            return response()->json([
                'status' => false,
                'message' => 'البلوك غير موجود.',
            ], 404, [], JSON_UNESCAPED_UNICODE);
        }

        $this->unlinkBlockPhotoIfOwned((string) ($block->Photo ?? ''));
        $block->Photo = '';
        $block->save();

        return response()->json([
            'status' => true,
            'message' => 'تم حذف صورة «' . $block->Name . '».',
            'item' => $this->serializeAdminBlockRow($block, $this->blocksHasStatusColumn()),
            'counts' => $this->computeBlocksKpiCounts(),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Bulk or single AJAX permanent block deletion with image cleanup.
     */
    public function bulkDeleteBlocksAjax(Request $request)
    {
        $mode = (string) $request->input('mode', 'selected');

        if ($mode === 'filtered') {
            $search = trim((string) $request->input('q', ''));
            $statusFilter = trim((string) $request->input('filter', 'all'));
            $blocksToDelete = $this->buildFilteredBlocksQuery($search, $statusFilter)
                ->get(['id', 'Photo']);
        } else {
            $ids = array_values(array_unique(array_filter(
                array_map('intval', (array) $request->input('ids', [])),
                fn (int $id) => $id > 0
            )));

            if (empty($ids)) {
                return response()->json([
                    'status' => false,
                    'message' => 'يرجى تحديد بلوك واحد على الأقل للحذف.',
                ], 422, [], JSON_UNESCAPED_UNICODE);
            }

            $blocksToDelete = Block::whereIn('id', $ids)->get(['id', 'Photo']);
        }

        if ($blocksToDelete->isEmpty()) {
            return response()->json([
                'status' => false,
                'message' => 'لا توجد سجلات مطابقة للحذف.',
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        $deleteIds = [];
        foreach ($blocksToDelete as $b) {
            $deleteIds[] = (int) $b->id;
            $this->unlinkBlockPhotoIfOwned((string) ($b->Photo ?? ''));
        }

        $deletedCount = 0;
        foreach (array_chunk($deleteIds, 300) as $chunk) {
            $deletedCount += Block::whereIn('id', $chunk)->delete();
        }

        return response()->json([
            'status' => true,
            'deleted_count' => $deletedCount,
            'message' => "تم حذف ({$deletedCount}) سجل من البلوكات نهائياً بنجاح.",
            'counts' => $this->computeBlocksKpiCounts(),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    private function blocksHasStatusColumn(): bool
    {
        if ($this->cachedHasStatusCol !== null) {
            return $this->cachedHasStatusCol;
        }
        try {
            $this->cachedHasStatusCol = Schema::hasColumn('blocks', 'status');
        } catch (\Throwable $e) {
            $this->cachedHasStatusCol = false;
        }
        return $this->cachedHasStatusCol;
    }

    private function computeBlocksKpiCounts(): array
    {
        $validGpsSql = "(Latitude IS NOT NULL AND Longitude IS NOT NULL AND TRIM(Latitude) NOT IN ('', '0', '0.0', 'null') AND TRIM(Longitude) NOT IN ('', '0', '0.0', 'null'))";
        $validPhotoSql = "(Photo IS NOT NULL AND LOWER(TRIM(Photo)) NOT IN ('', 'non', 'non.jpg', 'non.png', 'no_image.jpg', 'null'))";

        $row = Block::selectRaw("
            COUNT(*) as total_all,
            SUM(CASE WHEN BlockType = '1' OR BlockType IS NULL OR TRIM(BlockType) = '' THEN 1 ELSE 0 END) as blocks_only_count,
            SUM(CASE WHEN BlockType IN ('2', '3', '4') THEN 1 ELSE 0 END) as facilities_count,
            SUM(CASE WHEN {$validGpsSql} THEN 1 ELSE 0 END) as gps_count,
            SUM(CASE WHEN NOT ({$validGpsSql}) OR NOT ({$validPhotoSql}) THEN 1 ELSE 0 END) as missing_count
        ")->first();

        return [
            'all' => (int) ($row->total_all ?? 0),
            'blocks_only' => (int) ($row->blocks_only_count ?? 0),
            'facilities' => (int) ($row->facilities_count ?? 0),
            'has_gps' => (int) ($row->gps_count ?? 0),
            'missing_data' => (int) ($row->missing_count ?? 0),
        ];
    }

    private function buildFilteredBlocksQuery(string $search, string $statusFilter)
    {
        $query = Block::query();

        $validGpsSql = "(Latitude IS NOT NULL AND Longitude IS NOT NULL AND TRIM(Latitude) NOT IN ('', '0', '0.0', 'null') AND TRIM(Longitude) NOT IN ('', '0', '0.0', 'null'))";
        $validPhotoSql = "(Photo IS NOT NULL AND LOWER(TRIM(Photo)) NOT IN ('', 'non', 'non.jpg', 'non.png', 'no_image.jpg', 'null'))";

        if ($statusFilter === 'blocks_only') {
            $query->where(function ($q) {
                $q->where('BlockType', '1')->orWhereNull('BlockType')->orWhereRaw("TRIM(BlockType) = ''");
            });
        } elseif ($statusFilter === 'facilities') {
            $query->whereIn('BlockType', ['2', '3', '4']);
        } elseif ($statusFilter === 'has_gps') {
            $query->whereRaw($validGpsSql);
        } elseif ($statusFilter === 'missing_data') {
            $query->whereRaw("NOT ({$validGpsSql}) OR NOT ({$validPhotoSql})");
        }

        if ($search !== '') {
            $westernSearch = $this->toWesternDigitsString($search);
            $cleanSearch = ltrim($westernSearch, '#');

            $normNameSql = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(COALESCE(Name, '')), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), 'ة', 'ه'), 'ى', 'ي')";
            $normTerm = $this->normalizeArabicBlockText($westernSearch);
            $blockCandidate = trim(preg_replace('/^(القطعه|قطعه|البلوك|بلوك)\s*/u', '', $normTerm) ?? '');
            $words = array_values(array_filter(preg_split('/\s+/u', $normTerm) ?: [], fn ($w) => $w !== ''));

            $matchedTypes = [];
            if (str_contains($normTerm, 'مسجد')) {
                $matchedTypes[] = '2';
            }
            if (str_contains($normTerm, 'صاله') || str_contains($normTerm, 'عزاء')) {
                $matchedTypes[] = '3';
            }
            if (str_contains($normTerm, 'مغسل')) {
                $matchedTypes[] = '4';
            }

            $likeRaw = '%' . $westernSearch . '%';

            $query->where(function ($q) use ($cleanSearch, $words, $normNameSql, $blockCandidate, $matchedTypes, $likeRaw) {
                if ($cleanSearch !== '' && ctype_digit($cleanSearch)) {
                    $q->orWhere('id', (int) $cleanSearch)
                      ->orWhere('BlockNumber', $cleanSearch);
                }

                if ($blockCandidate !== '' && ctype_digit($blockCandidate)) {
                    $q->orWhere('BlockNumber', $blockCandidate);
                }

                if (!empty($matchedTypes)) {
                    $q->orWhereIn('BlockType', $matchedTypes);
                }

                if (!empty($words)) {
                    $combinedSql = "CONCAT({$normNameSql}, ' ', COALESCE(BlockNumber, ''), ' ', COALESCE(Start, ''), ' ', COALESCE(End, ''))";
                    $q->orWhere(function ($wq) use ($words, $combinedSql) {
                        foreach ($words as $w) {
                            $wq->whereRaw("{$combinedSql} LIKE ?", ['%' . $w . '%']);
                        }
                    });
                }

                $q->orWhere('Start', 'like', $likeRaw)
                  ->orWhere('End', 'like', $likeRaw)
                  ->orWhere('BlockNumber', 'like', $likeRaw);
            });
        }

        return $query;
    }

    private function applyBlocksSorting($query, string $sortMode): void
    {
        if ($sortMode === 'block_desc') {
            $query->orderByRaw("TRIM(COALESCE(BlockNumber, '')) = '' ASC")
                  ->orderByRaw("CAST(BlockNumber AS UNSIGNED) DESC")
                  ->orderByDesc('id');
            return;
        }

        if ($sortMode === 'alpha') {
            $query->orderBy('Name', 'asc')->orderBy('id', 'asc');
            return;
        }

        if ($sortMode === 'type') {
            $query->orderByRaw("CAST(COALESCE(NULLIF(TRIM(BlockType), ''), '1') AS UNSIGNED) ASC")
                  ->orderByRaw("TRIM(COALESCE(BlockNumber, '')) = '' ASC")
                  ->orderByRaw("CAST(BlockNumber AS UNSIGNED) ASC");
            return;
        }

        if ($sortMode === 'recent') {
            $query->orderByDesc('id');
            return;
        }

        // Default 'block_asc': matches original BlockController::allBlock() ordering
        $query->orderByRaw("TRIM(COALESCE(BlockNumber, '')) = '' ASC")
              ->orderByRaw("CAST(BlockNumber AS UNSIGNED) ASC")
              ->orderBy('id', 'asc');
    }

    private function blockTypeLabel(?string $type): string
    {
        return match (trim((string) $type)) {
            '2' => 'مسجد',
            '3' => 'صالة عزاء',
            '4' => 'مغسل',
            default => 'بلوك',
        };
    }

    private function normalizeArabicBlockText(string $text): string
    {
        $converted = strtr($text, [
            'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي', 'ـ' => '',
        ]);
        $clean = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $converted) ?? $converted;
        return mb_strtolower(trim($clean), 'UTF-8');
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

    private function unlinkBlockPhotoIfOwned(?string $rawValue): void
    {
        $val = trim((string) ($rawValue ?? ''));
        $placeholders = ['', 'non', 'non.jpg', 'non.png', 'no_image.jpg', 'null'];

        if ($val === '' || preg_match('#^https?://#i', $val)) {
            return;
        }

        $cleanName = basename($val);
        if ($cleanName === '' || in_array(strtolower($cleanName), $placeholders, true)) {
            return;
        }

        $fullPath = public_path('blocks/' . $cleanName);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    private function serializeAdminBlockRow(Block $b, bool $hasStatusCol): array
    {
        $photoRaw = trim((string) ($b->Photo ?? ''));
        $placeholders = ['', 'non', 'non.jpg', 'non.png', 'no_image.jpg', 'null'];
        $hasPhoto = false;
        $photoUrl = '';

        if (!in_array(strtolower($photoRaw), $placeholders, true)) {
            if (preg_match('#^https?://#i', $photoRaw)) {
                $hasPhoto = true;
                $photoUrl = $photoRaw;
            } else {
                $cleanName = basename($photoRaw);
                if ($cleanName !== '' && !in_array(strtolower($cleanName), $placeholders, true) && is_file(public_path('blocks/' . $cleanName))) {
                    $hasPhoto = true;
                    $photoUrl = url('blocks/' . rawurlencode($cleanName));
                }
            }
        }

        $lat = trim((string) ($b->Latitude ?? ''));
        $lng = trim((string) ($b->Longitude ?? ''));
        $hasGps = $lat !== '' && $lng !== ''
            && !in_array(strtolower($lat), ['0', '0.0', 'null'], true)
            && !in_array(strtolower($lng), ['0', '0.0', 'null'], true)
            && is_numeric($lat) && is_numeric($lng);

        $rawType = trim((string) ($b->BlockType ?? '1'));
        if (!in_array($rawType, ['1', '2', '3', '4'], true)) {
            $rawType = '1';
        }

        $isActive = !$hasStatusCol || strtolower((string) ($b->status ?? 'active')) !== 'inactive';

        return [
            'id' => (int) $b->id,
            'name' => (string) ($b->Name ?? ''),
            'block_number' => trim((string) ($b->BlockNumber ?? '')),
            'block_type' => $rawType,
            'block_type_label' => $this->blockTypeLabel($rawType),
            'start' => trim((string) ($b->Start ?? '')),
            'end' => trim((string) ($b->End ?? '')),
            'latitude' => $lat,
            'longitude' => $lng,
            'has_gps' => $hasGps,
            'maps_url' => $hasGps ? ('https://www.google.com/maps/search/?api=1&query=' . rawurlencode($lat . ',' . $lng)) : '',
            'has_photo' => $hasPhoto,
            'photo_url' => $photoUrl,
            'status' => $isActive ? 'active' : 'inactive',
            'edit_url' => route('edit.block', $b->id),
        ];
    }

    public function addBlock()
    {

        return view('admin.block.add_block');
    }

    public function addBlockStore(Request $request)
    {


        $request->validate([
            'Name' => 'required|string',


            'Photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:6000',

        ], [
            'Name.required' => 'حقل الاسم مطلوب.',
            'Name.string' => 'يجب أن يكون الاسم  نصًا.',







            'Photo.image' => 'يجب أن يكون الملف صورة.',
            'Photo.mimes' => 'يجب أن تكون الصورة من نوع jpeg أو png أو jpg أو gif.',
            'Photo.max' => 'يجب ألا يتجاوز حجم الصورة 60 ميغابايت.',


        ]);



        $filenamePhoto = "";

        if ($request->file('Photo')) {
            // $file = $request->file('photo');
            // $filename = date('YmdHi').$file->getClientOriginalName();
            // $file->move(public_path('upload/user_images'),$filename);


            $file = $request->file('Photo');
            $filenamePhoto = date('YmdHi') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('blocks'), $filenamePhoto);
        }







        // Block::create([
        //     'Name' => $request->Name,
        //     'Latitude' => $request->Latitude,

        //     'Longitude' => $request->Longitude,
        //     'Start' => $request->Start,
        //     'End' => $request->End,
        //     'BlockNumber' => $request->BlockNumber,
        //     'BlockType' => $request->BlockType,
        //     'Photo' =>  $filenamePhoto,

        // ]);

        Block::create([
    'Name' => $request->Name,
    'Latitude' => $request->Latitude ?? '',
    'Longitude' => $request->Longitude ?? '',
    'Start' => $request->Start ?? '',
    'End' => $request->End ?? '',
    'BlockNumber' => $request->BlockNumber ?? '',
    'BlockType' => $request->BlockType ?? '',
    'Photo' => $filenamePhoto ?? '',
]);

        $notification = array(
            'message' => 'تم اضافة البلوك',
            'alert-type' => 'success'
        );

        return redirect()->route('all.block')->with($notification);


        // return $request;

    }


    public function editBlock($id)
    {

        $block = Block::findOrFail($id);






        return view('admin.block.edit_block',compact('block'));





    }




    public function editBlockStore(Request $request)
    {


        $block_id = $request->id;
        $old_Photo = $request->old_Photo;

        $block = Block::findOrFail($block_id);





        $request->validate([
            'Name' => 'required|string',


            'Photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:6000',

        ], [
            'Name.required' => 'حقل الاسم مطلوب.',
            'Name.string' => 'يجب أن يكون الاسم  نصًا.',







            'Photo.image' => 'يجب أن يكون الملف صورة.',
            'Photo.mimes' => 'يجب أن تكون الصورة من نوع jpeg أو png أو jpg أو gif.',
            'Photo.max' => 'يجب ألا يتجاوز حجم الصورة 60 ميغابايت.',


        ]);


        // $filename = "";

        $pathPhoto = 'blocks/'.$old_Photo;




        if ($request->file('Photo')) {


            $file = $request->file('Photo');
            $filename = date('YmdHi') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('blocks'), $filename);


            if (file_exists($pathPhoto) && $old_Photo != "" ) {
                unlink($pathPhoto);
             }


             $block->Photo = $filename;








        }









        // $block->Name = $request->Name;
        // $block->Latitude = $request->Latitude;
        // $block->Longitude = $request->Longitude;


        // $block->Start = $request->Start;
        // $block->End = $request->End;

        // $block->BlockNumber = $request->BlockNumber;
        // $block->BlockType = $request->BlockType;


        $block->Name = $request->Name;
$block->Latitude = $request->Latitude ?? '';
$block->Longitude = $request->Longitude ?? '';
$block->Start = $request->Start ?? '';
$block->End = $request->End ?? '';
$block->BlockNumber = $request->BlockNumber ?? '';
$block->BlockType = $request->BlockType ?? '';






        $block->save();

        $notification = array(
            'message' => 'تم التعديل',
            'alert-type' => 'success'
        );
        return redirect()->route('all.block')->with($notification);











    }


    public function deleteBlock($id){


        $block = Block::findOrFail($id);
        $Photo = $block->Photo;




        // unlink($img );

      //  return $user->photo;




        $pathPhoto = 'blocks/'.$block->Photo;

        if ($block->Photo && file_exists(public_path($pathPhoto))) {
            unlink(public_path($pathPhoto));
        }


        Block::findOrFail($id)->delete();
        $notification = array(
            'message' => 'تم حذف',
            'alert-type' => 'success'
        );
        return redirect()->route('all.block')->with($notification);

        // return redirect()->back()->with($notification);
    }// End Method



    public function showFrontEndBlock($id)
    {

        $block = Block::findOrFail($id);

        return view('frontend.block.block',compact('block'));
    }


    public function blockInactive($id){
        Block::findOrFail($id)->update(['status' => 'inactive']);
        $notification = array(
            'message' => ' غير مفعل',
            'alert-type' => 'success'
        );
        return redirect()->back()->with($notification);
    }// End Method
      public function blockActive($id){
        Block::findOrFail($id)->update(['status' => 'active']);
        $notification = array(
            'message' => 'مفعل',
            'alert-type' => 'success'
        );
        return redirect()->back()->with($notification);
    }// End Method




     //Api


    //  public function getBlockApi(Request $request)
    //  {
    //      $limit = (int) $request->limit; // Get limit from query, default to 0

    //      // Fetch blocks based on limit
    //      $blocks = $limit > 0
    //          ? Block::latest()->take($limit)->get()
    //          : Block::latest()->get();

    //      return response()->json($blocks);
    //  }


    public function getBlockApi(Request $request)
{
    $limit = (int) $request->limit;

    $query = Block::orderByRaw("BlockNumber = '' ASC")
                  ->orderByRaw("CAST(BlockNumber AS UNSIGNED) ASC");

    $blocks = $limit > 0
        ? $query->take($limit)->get()
        : $query->get();

    return response()->json($blocks);
}
}
