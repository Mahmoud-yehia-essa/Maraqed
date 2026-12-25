<?php

namespace App\Http\Controllers;

use App\Models\News;
use Illuminate\Http\Request;
use Carbon\Carbon;


class NewsController extends Controller
{


    public function allNews(?Request $request = null)
    {
        $request = $request ?? request();

        $statusFilter = trim((string) $request->query('filter', 'all'));
        if (!in_array($statusFilter, ['all', 'complete', 'missing_photo', 'short_bio'], true)) {
            $statusFilter = 'all';
        }

        $sortMode = trim((string) $request->query('sort', 'latest'));
        if (!in_array($sortMode, ['latest', 'oldest', 'alpha'], true)) {
            $sortMode = 'latest';
        }

        $newsCounts = $this->computeNewsKpiCounts();

        if ($request->boolean('ajax') || $request->ajax() || $request->wantsJson()) {
            $perPage = (int) $request->query('per_page', 25);
            if (!in_array($perPage, [15, 25, 50, 100], true)) {
                $perPage = 25;
            }

            $search = trim((string) $request->query('q', ''));
            $query = $this->buildFilteredNewsQuery($search, $statusFilter);

            if ($sortMode === 'oldest') {
                $query->orderBy('created_at', 'asc')->orderBy('id', 'asc');
            } elseif ($sortMode === 'alpha') {
                $query->orderBy('title', 'asc')->orderBy('id', 'asc');
            } else {
                $query->orderByDesc('created_at')->orderByDesc('id');
            }

            $paginator = $query->paginate($perPage);
            Carbon::setLocale('ar');

            $items = [];
            foreach ($paginator->items() as $n) {
                $items[] = $this->serializeAdminNewsRow($n);
            }

            return response()->json([
                'status' => true,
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
                'counts' => $newsCounts,
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        return view('admin.news.all_news', compact('statusFilter', 'sortMode', 'newsCounts'));
    }

    /**
     * Direct inline AJAX update for title and/or biography (des) from /all/news.
     */
    public function quickUpdateNewsAjax(Request $request, $id)
    {
        $news = News::find($id);
        if (!$news) {
            return response()->json([
                'status' => false,
                'message' => 'الشخصية غير موجودة.',
            ], 404, [], JSON_UNESCAPED_UNICODE);
        }

        $field = trim((string) $request->input('field', ''));
        Carbon::setLocale('ar');

        if ($field === 'title') {
            $newTitle = trim((string) $request->input('title', ''));
            if ($newTitle === '') {
                return response()->json([
                    'status' => false,
                    'message' => 'يرجى إدخال اسم الشخصية / العنوان.',
                ], 422, [], JSON_UNESCAPED_UNICODE);
            }

            $news->title = $newTitle;
            $news->save();

            return response()->json([
                'status' => true,
                'message' => 'تم تحديث العنوان إلى «' . $news->title . '».',
                'item' => $this->serializeAdminNewsRow($news),
                'counts' => $this->computeNewsKpiCounts(),
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        if ($field === 'des') {
            $newDes = trim((string) $request->input('des', ''));
            if ($newDes === '') {
                return response()->json([
                    'status' => false,
                    'message' => 'يرجى إدخال نص السيرة أو الوصف.',
                ], 422, [], JSON_UNESCAPED_UNICODE);
            }

            $news->des = $newDes;
            $news->save();

            return response()->json([
                'status' => true,
                'message' => 'تم تحديث السيرة لـ «' . $news->title . '» بنجاح.',
                'item' => $this->serializeAdminNewsRow($news),
                'counts' => $this->computeNewsKpiCounts(),
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        if ($field === 'both') {
            $newTitle = trim((string) $request->input('title', ''));
            $newDes = trim((string) $request->input('des', ''));

            if ($newTitle === '' || $newDes === '') {
                return response()->json([
                    'status' => false,
                    'message' => 'يرجى إدخال العنوان ونص السيرة.',
                ], 422, [], JSON_UNESCAPED_UNICODE);
            }

            $news->title = $newTitle;
            $news->des = $newDes;
            $news->save();

            return response()->json([
                'status' => true,
                'message' => 'تم حفظ بيانات وسيرة «' . $news->title . '» بنجاح.',
                'item' => $this->serializeAdminNewsRow($news),
                'counts' => $this->computeNewsKpiCounts(),
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        return response()->json([
            'status' => false,
            'message' => 'طلب تحديث غير صالح.',
        ], 422, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Inline AJAX personality photo upload directly on /all/news.
     */
    public function updateNewsPhotoAjax(Request $request, $id)
    {
        $news = News::find($id);
        if (!$news) {
            return response()->json([
                'status' => false,
                'message' => 'الشخصية غير موجودة.',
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

        $dir = public_path('news');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $oldPhoto = trim((string) ($news->photo ?? ''));
        $file = $request->file('photo');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = date('YmdHi') . '_' . uniqid() . '.' . $ext;
        $file->move($dir, $filename);

        $this->unlinkNewsPhotoIfOwned($oldPhoto);

        $news->photo = $filename;
        $news->save();

        Carbon::setLocale('ar');

        return response()->json([
            'status' => true,
            'message' => 'تم تحديث صورة «' . $news->title . '» بنجاح.',
            'item' => $this->serializeAdminNewsRow($news),
            'counts' => $this->computeNewsKpiCounts(),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Inline AJAX personality photo removal directly on /all/news.
     */
    public function deleteNewsPhotoAjax($id)
    {
        $news = News::find($id);
        if (!$news) {
            return response()->json([
                'status' => false,
                'message' => 'الشخصية غير موجودة.',
            ], 404, [], JSON_UNESCAPED_UNICODE);
        }

        $this->unlinkNewsPhotoIfOwned((string) ($news->photo ?? ''));
        $news->photo = '';
        $news->save();

        Carbon::setLocale('ar');

        return response()->json([
            'status' => true,
            'message' => 'تم حذف صورة «' . $news->title . '».',
            'item' => $this->serializeAdminNewsRow($news),
            'counts' => $this->computeNewsKpiCounts(),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Bulk or single AJAX permanent deletion of personality records with image cleanup.
     */
    public function bulkDeleteNewsAjax(Request $request)
    {
        $mode = (string) $request->input('mode', 'selected');

        if ($mode === 'filtered') {
            $search = trim((string) $request->input('q', ''));
            $statusFilter = trim((string) $request->input('filter', 'all'));
            $newsToDelete = $this->buildFilteredNewsQuery($search, $statusFilter)
                ->get(['id', 'photo']);
        } else {
            $ids = array_values(array_unique(array_filter(
                array_map('intval', (array) $request->input('ids', [])),
                fn (int $id) => $id > 0
            )));

            if (empty($ids)) {
                return response()->json([
                    'status' => false,
                    'message' => 'يرجى تحديد شخصية واحدة على الأقل للحذف.',
                ], 422, [], JSON_UNESCAPED_UNICODE);
            }

            $newsToDelete = News::whereIn('id', $ids)->get(['id', 'photo']);
        }

        if ($newsToDelete->isEmpty()) {
            return response()->json([
                'status' => false,
                'message' => 'لا توجد سجلات مطابقة للحذف.',
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        $deleteIds = [];
        foreach ($newsToDelete as $n) {
            $deleteIds[] = (int) $n->id;
            $this->unlinkNewsPhotoIfOwned((string) ($n->photo ?? ''));
        }

        $deletedCount = 0;
        foreach (array_chunk($deleteIds, 300) as $chunk) {
            $deletedCount += News::whereIn('id', $chunk)->delete();
        }

        return response()->json([
            'status' => true,
            'deleted_count' => $deletedCount,
            'message' => "تم حذف ({$deletedCount}) شخصية نهائياً بنجاح.",
            'counts' => $this->computeNewsKpiCounts(),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    private function computeNewsKpiCounts(): array
    {
        $allRecords = News::select('id', 'photo', 'des')->get();

        $total = 0;
        $complete = 0;
        $missingPhoto = 0;
        $shortBio = 0;

        foreach ($allRecords as $r) {
            $total++;
            $photoInfo = $this->resolveNewsPhotoInfo($r->photo ?? null);
            $plainBio = trim(strip_tags((string) ($r->des ?? '')));
            $bioLen = mb_strlen($plainBio, 'UTF-8');

            $isShort = ($bioLen < 80);
            if (!$photoInfo['has_photo']) {
                $missingPhoto++;
            }
            if ($isShort) {
                $shortBio++;
            }
            if ($photoInfo['has_photo'] && !$isShort) {
                $complete++;
            }
        }

        return [
            'all' => $total,
            'complete' => $complete,
            'missing_photo' => $missingPhoto,
            'short_bio' => $shortBio,
        ];
    }

    private function buildFilteredNewsQuery(string $search, string $statusFilter)
    {
        $query = News::query();

        $validPhotoSql = "(photo IS NOT NULL AND LOWER(TRIM(photo)) NOT IN ('', 'non', 'non.jpg', 'non.png', 'no_image.jpg', 'null'))";

        if ($statusFilter === 'missing_photo') {
            $query->whereRaw("NOT ({$validPhotoSql})");
        } elseif ($statusFilter === 'short_bio') {
            $query->whereRaw("CHAR_LENGTH(TRIM(COALESCE(des, ''))) < 80");
        } elseif ($statusFilter === 'complete') {
            $query->whereRaw("{$validPhotoSql} AND CHAR_LENGTH(TRIM(COALESCE(des, ''))) >= 80");
        }

        if ($search !== '') {
            $westernSearch = $this->toWesternDigitsNews($search);
            $cleanSearch = ltrim($westernSearch, '#');

            $normTitleSql = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(COALESCE(title, '')), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), 'ة', 'ه'), 'ى', 'ي')";
            $normDesSql = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(COALESCE(des, '')), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), 'ة', 'ه'), 'ى', 'ي')";

            $normTerm = $this->normalizeArabicNewsText($westernSearch);
            $words = array_values(array_filter(preg_split('/\s+/u', $normTerm) ?: [], fn ($w) => $w !== ''));

            $query->where(function ($q) use ($cleanSearch, $words, $normTitleSql, $normDesSql) {
                if ($cleanSearch !== '' && ctype_digit($cleanSearch)) {
                    $q->orWhere('id', (int) $cleanSearch);
                }

                if (!empty($words)) {
                    $combinedSql = "CONCAT({$normTitleSql}, ' ', {$normDesSql})";
                    $q->orWhere(function ($wq) use ($words, $combinedSql) {
                        foreach ($words as $w) {
                            $wq->whereRaw("{$combinedSql} LIKE ?", ['%' . $w . '%']);
                        }
                    });
                }
            });
        }

        return $query;
    }

    private function resolveNewsPhotoInfo(?string $rawValue): array
    {
        $val = trim((string) ($rawValue ?? ''));
        $placeholders = ['', 'non', 'non.jpg', 'non.png', 'no_image.jpg', 'null'];

        if (in_array(strtolower($val), $placeholders, true)) {
            return ['has_photo' => false, 'url' => ''];
        }

        if (preg_match('#^https?://#i', $val)) {
            return ['has_photo' => true, 'url' => $val];
        }

        $cleanName = basename($val);
        if ($cleanName !== '' && !in_array(strtolower($cleanName), $placeholders, true) && is_file(public_path('news/' . $cleanName))) {
            return [
                'has_photo' => true,
                'url' => url('news/' . rawurlencode($cleanName)),
            ];
        }

        return ['has_photo' => false, 'url' => ''];
    }

    private function unlinkNewsPhotoIfOwned(?string $rawValue): void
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

        $fullPath = public_path('news/' . $cleanName);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    private function normalizeArabicNewsText(string $text): string
    {
        $converted = strtr($text, [
            'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي', 'ـ' => '',
        ]);
        $clean = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $converted) ?? $converted;
        return mb_strtolower(trim($clean), 'UTF-8');
    }

    private function toWesternDigitsNews(string $input): string
    {
        return strtr($input, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
    }

    private function serializeAdminNewsRow(News $n): array
    {
        $photoInfo = $this->resolveNewsPhotoInfo($n->photo ?? null);
        $rawDes = trim((string) ($n->des ?? ''));
        $plainDes = trim(preg_replace('/\s+/u', ' ', strip_tags($rawDes)) ?? '');
        $excerpt = mb_strlen($plainDes, 'UTF-8') > 165
            ? (mb_substr($plainDes, 0, 165, 'UTF-8') . '…')
            : $plainDes;

        $createdDate = $n->created_at ? Carbon::parse($n->created_at)->format('Y-m-d') : '';
        $createdHuman = $n->created_at
            ? $this->toWesternDigitsNews(Carbon::parse($n->created_at)->diffForHumans())
            : '';

        return [
            'id' => (int) $n->id,
            'title' => (string) ($n->title ?? ''),
            'des' => $rawDes,
            'excerpt' => $excerpt,
            'char_count' => mb_strlen($plainDes, 'UTF-8'),
            'has_photo' => $photoInfo['has_photo'],
            'photo_url' => $photoInfo['url'],
            'created_at' => $createdDate,
            'created_human' => $createdHuman,
            'edit_url' => route('edit.news', $n->id),
            'public_url' => route('show.front.end.member', $n->id),
        ];
    }

    public function addNews()
    {

        return view('admin.news.add_news');
    }

    public function addNewsStore(Request $request)
    {


        $request->validate([
            'title' => 'required|string',
            'des' => 'required|string',


            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:6000|required',

        ], [
            'title.required' => 'حقل العنوان مطلوب.',
            'title.string' => 'يجب أن يكون العنوان  نصًا.',
            'des.required' => 'حقل الوصف مطلوب.',


            'des.string' => 'يجب أن يكون الوصف  نصًا.',




            'photo.required' => 'يجب اضافة صورة ',

            'photo.image' => 'يجب أن يكون الملف صورة.',
            'photo.mimes' => 'يجب أن تكون الصورة من نوع jpeg أو png أو jpg أو gif.',
            'photo.max' => 'يجب ألا يتجاوز حجم الصورة 60 ميغابايت.',


        ]);



        $filenamePhoto = "";

        if ($request->file('photo')) {
            // $file = $request->file('photo');
            // $filename = date('YmdHi').$file->getClientOriginalName();
            // $file->move(public_path('upload/user_images'),$filename);


            $file = $request->file('photo');
            $filenamePhoto = date('YmdHi') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('news'), $filenamePhoto);
        }






        News::create([
            'title' => $request->title,

            'des' => $request->des,

            'photo' =>  $filenamePhoto,

        ]);

        $notification = array(
            'message' => 'تم اضافة الخبر',
            'alert-type' => 'success'
        );

        return redirect()->route('all.news')->with($notification);


        // return $request;

    }


    public function editNews($id)
    {

        $news = News::findOrFail($id);






        return view('admin.news.edit_news',compact('news'));





    }




    public function editNewsStore(Request $request)
    {


        $news_id = $request->id;
        $old_photo = $request->old_photo;

        $news = News::findOrFail($news_id);





        $request->validate([
            'title' => 'required|string',
            'des' => 'required|string',


            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:6000',

        ], [
            'title.required' => 'حقل العنوان مطلوب.',
            'title.string' => 'يجب أن يكون العنوان  نصًا.',
            'des.required' => 'حقل الوصف مطلوب.',


            'des.string' => 'يجب أن يكون الوصف  نصًا.',





            'Photo.image' => 'يجب أن يكون الملف صورة.',
            'Photo.mimes' => 'يجب أن تكون الصورة من نوع jpeg أو png أو jpg أو gif.',
            'Photo.max' => 'يجب ألا يتجاوز حجم الصورة 60 ميغابايت.',


        ]);


        // $filename = "";

        $pathPhoto = 'news/'.$old_photo;




        if ($request->file('photo')) {



            $file = $request->file('photo');
            $filename = date('YmdHi') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('news'), $filename);


            if (file_exists($pathPhoto) && $old_photo != "" ) {
                unlink($pathPhoto);
             }


             $news->photo = $filename;








        }








        $news->title = $request->title;
        $news->des = $request->des;




        $news->save();

        $notification = array(
            'message' => 'تم التعديل',
            'alert-type' => 'success'
        );
        return redirect()->route('all.news')->with($notification);











    }


    public function deleteNews($id){


        $news = News::findOrFail($id);
        $photo = $news->photo;








        $pathPhoto = 'news/'.$news->photo;

        if ($news->photo && file_exists(public_path($pathPhoto))) {
            unlink(public_path($pathPhoto));
        }


        News::findOrFail($id)->delete();
        $notification = array(
            'message' => 'تم حذف',
            'alert-type' => 'success'
        );
        return redirect()->route('all.news')->with($notification);

        // return redirect()->back()->with($notification);
    }// End Method









     //Frontend

     public function showFrontEndMember($id)
     {
         $news = News::findOrFail($id);
         return view('frontend.family-members', compact('news'));
     }


     //Api


     public function getNews(Request $request)
     {
         $limit = $request->input('limit', 0); // Default to 0 if not provided

         if ($limit > 0) {
             $news = News::latest()->limit($limit)->get();
         } else {
             $news = News::latest()->get();
         }

         // Add 'time_ago' to each item
         $news->transform(function ($item) {
             $item->time_ago = Carbon::parse($item->created_at)->diffForHumans(null, false, false, 2);
             return $item;
         });

         return response()->json($news);
     }


}
