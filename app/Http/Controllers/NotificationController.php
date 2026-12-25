<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Notification;
use App\Models\ScheduledNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\FirebaseNotificationService;
use App\Services\RemembranceTickerService;
use App\Services\ScheduledNotificationService;
use Carbon\Carbon;



class NotificationController extends Controller
{



    public function deleteAllNotifications()
{
  // return "run";
    Notification::query()->delete(); // أو استخدم Notification::truncate();

    $notification = array(
        'message' => 'تم الحذف',
        'alert-type' => 'success'
    );

    return redirect()->route('all.notification')->with($notification);
}

public function sendPush()
{
    $token = 'ckmYSOB8Q7-MMlIf9dzXhb:APA91bFFRW3JwlbuwIcac5v-tn4h49V0IVQLG05yxA6i1syO7fJemn_nn7QTvQRvs00BQkH4fCC0Rk00pGajlhgGwt1wesW6SoQ3rxrbrkc7SHfs0_w4ufk'; // Get this from DB or user
    $title = 'Hello from Laravel';
    $body = 'This is a test notification';
    $postId = '123';
    $status = 'active';

    $response = (new FirebaseNotificationService())->sendNotification($token, $title, $body, $postId, $status, 1);

    return response()->json($response);
}

    public function sendNotification(Request $request)
    {
        $users = User::where('token', '!=', '')
            ->orderBy('Name', 'asc')
            ->get();

        $prefillTitle = trim((string) $request->query('title', ''));
        $prefillDescription = trim((string) $request->query('description', ''));
        $prefillDescriptionMale = '';
        $prefillDescriptionFemale = '';
        $prefillGender = in_array($request->query('gender'), ['male', 'female'], true)
            ? (string) $request->query('gender')
            : 'male';
        $isMemorialPrefill = false;
        $prefillScheduleMode = $request->boolean('schedule_mode');
        $prefillTargetDate = trim((string) $request->query('target_date', ''));

        $memorialName = trim((string) $request->query('memorial_name', ''));
        $memorialNormKey = '';
        $prefillPhotos = [
            'primary_url' => null,
            'primary_label' => null,
            'portrait_url' => null,
            'headstone_url' => null,
        ];

        if ($memorialName !== '') {
            $isMemorialPrefill = true;
            $memorialNormKey = RemembranceTickerService::normalizeArabicKey($memorialName);
            $memorialDate = trim((string) $request->query('memorial_date', ''));
            $memorialYears = trim((string) $request->query('memorial_years', ''));
            $memorialBlock = trim((string) $request->query('memorial_block', ''));
            $tombId = $request->filled('tomb_id') ? (int) $request->query('tomb_id') : null;
            $memberId = $request->filled('member_id') ? (int) $request->query('member_id') : null;

            $explicitGender = $request->query('gender');
            $gender = in_array($explicitGender, ['male', 'female'], true)
                ? $explicitGender
                : RemembranceTickerService::detectArabicGender($memorialName);
            $prefillGender = $gender;
            $isFemale = ($gender === 'female');

            // Auto-resolve deceased photo from Family Tree / Tomb Portrait / Tomb Headstone
            $prefillPhotos = ScheduledNotificationService::lookupPhotosForMemorial($tombId, $memberId, $memorialName);

            if ($prefillTitle === '') {
                $prefillTitle = "ذكرى وفاة {$memorialName} — دعاء وترحّم";
            }

            $safeName = e($memorialName);
            $metaParts = [];
            if ($memorialDate !== '') {
                $metaParts[] = 'تاريخ الوفاة: ' . e($memorialDate);
            }
            if ($memorialYears !== '') {
                $metaParts[] = e($memorialYears);
            }
            if ($memorialBlock !== '') {
                $metaParts[] = 'بلوك ' . e($memorialBlock);
            }
            $metaLine = !empty($metaParts) ? '<p>(' . implode(' • ', $metaParts) . ')</p>' : '';

            $prefillDescriptionFemale = '<p><strong>إنا لله وإنا إليه راجعون</strong></p>'
                . "<p>تمرّ علينا ذكرى وفاة فقيدة العائلة <strong>{$safeName}</strong> رحمها الله وأسكنها فسيح جناته.</p>"
                . $metaLine
                . '<p>نسألكم الدعاء لها وقراءة سورة الفاتحة على روحها الطاهرة. اللهم اغفر لها وارحمها وعافها واعف عنها وأكرم نزلها ووسّع مدخلها واجعل قبرها روضة من رياض الجنة.</p>';

            $prefillDescriptionMale = '<p><strong>إنا لله وإنا إليه راجعون</strong></p>'
                . "<p>تمرّ علينا ذكرى وفاة فقيد العائلة <strong>{$safeName}</strong> رحمه الله وأسكنه فسيح جناته.</p>"
                . $metaLine
                . '<p>نسألكم الدعاء له وقراءة سورة الفاتحة على روحه الطاهرة. اللهم اغفر له وارحمه وعافه واعف عنه وأكرم نزله ووسّع مدخله واجعل قبره روضة من رياض الجنة.</p>';

            if ($prefillDescription === '') {
                $prefillDescription = $isFemale ? $prefillDescriptionFemale : $prefillDescriptionMale;
            }
        }

        return view('admin.notification.send_notification', compact(
            'users',
            'prefillTitle',
            'prefillDescription',
            'prefillDescriptionMale',
            'prefillDescriptionFemale',
            'prefillGender',
            'isMemorialPrefill',
            'memorialName',
            'memorialNormKey',
            'prefillPhotos',
            'prefillScheduleMode',
            'prefillTargetDate'
        ));
    }

    /*

     public function sendNotificationStore(Request $request)
    {
        $request->validate([
            'title' => 'required|string',
            'description' => 'required|string',




        ], [
            'title.required' => 'حقل العنوان مطلوب.',
            'title.string' => 'يجب أن يكون العنوان  نصًا.',

               'description.required' => 'حقل الوصف مطلوب.',
            'description.string' => 'يجب أن يكون الوصف  نصًا.',

        ]);



            $user = User::latest()->get();


        foreach($user as $user)
        {

          $tokenArray[] = $user->token;


          Notification::insert([

            'user_id'=>$user->id,
            'title'=>$request->title,

            'des'=>$request->description,
            "created_at" => Carbon::now(),




          ]);
        }


        //Please chatGPT i want here to insertt for all tokens in tokenArray in code below please

   $token = 'ckmYSOB8Q7-MMlIf9dzXhb:APA91bFFRW3JwlbuwIcac5v-tn4h49V0IVQLG05yxA6i1syO7fJemn_nn7QTvQRvs00BQkH4fCC0Rk00pGajlhgGwt1wesW6SoQ3rxrbrkc7SHfs0_w4ufk'; // Get this from DB or user
    $title = $request->title;
    // $body = $request->description;
        $body = "";

    $postId = '123';
    $status = 'active';

    $response = (new FirebaseNotificationService())->sendNotification($token, $title, $body, $postId, $status, 1);


// return $request;



   $notification = array(
            'message' => 'تم ارسال الاشعار',
            'alert-type' => 'success'
        );
        return redirect()->route('all.notification')->with($notification);
    }



*/




    ////End Notificaiton function
/*

    public function sendNotificationStore(Request $request)
{
    $request->validate([
        'title' => 'required|string',
        'description' => 'required|string',
                'title' => 'required|string',
    'user_select' => 'required|array|min:1',


    ], [
        'title.required' => 'حقل العنوان مطلوب.',
        'title.string' => 'يجب أن يكون العنوان نصًا.',
        'description.required' => 'حقل الوصف مطلوب.',
        'description.string' => 'يجب أن يكون الوصف نصًا.',
         'user_select.required' => 'يجب اختيار مستخدم واحد على الأقل.',
    'user_select.array' => 'صيغة غير صحيحة لاختيارات المستخدم.',
    'user_select.min' => 'يجب اختيار مستخدم واحد على الأقل.',

    ]);

$modifiedDescription = "";

  $filenamePhoto = "";
        if ($request->file('Photo')) {
            // $file = $request->file('photo');
            // $filename = date('YmdHi').$file->getClientOriginalName();
            // $file->move(public_path('upload/user_images'),$filename);


            $file = $request->file('Photo');
            $filenamePhoto = date('YmdHi') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('notification'), $filenamePhoto);

$imagePath = 'https://maraqed.com/admin/public/notification/'.$filenamePhoto;

            // Create the image HTML tag
$imageHtml = '<img src="' . $imagePath . '" alt="Notification Image" style="max-width: 100%; height: auto; display: block; margin-bottom: 10px;">';

// Prepend the image to the description
$modifiedDescription = $imageHtml . $request->description;

        }
        else
        {

            $modifiedDescription = $request->description;
        }

    if($request->user_select == "all")
    {

    $users = User::latest()->get();






    $tokenArray = []; // Initialize the array

    $usersIds = [];

    foreach ($users as $user) {
        if ($user->token) {
            $tokenArray[] = $user->token;
            $usersIds[] = $user->id;


            Notification::insert([
                'user_id' => $user->id,
                'title' => $request->title,
                'des' => $modifiedDescription,
                'created_at' => Carbon::now(),
            ]);

        }
    }

    }
    else
    {
        $userId = $request->user_select;
        $user = User::find($userId);
        $usersIds[] = $userId;


        $tokenArray[] = $user->token;
            Notification::insert([
                'user_id' => $userId,
                'title' => $request->title,
                'des' => $modifiedDescription,
                'created_at' => Carbon::now(),
            ]);

    }
    // إعداد بيانات الإشعار
    $title = $request->title;
    $body = ""; // إذا كنت لا تريد محتوى في الإشعار
    $postId = '123';
    $status = 'active';

    // إرسال الإشعار لكل توكن في المصفوفة
    // foreach ($tokenArray as $token) {
    foreach ($tokenArray as $index => $token) {

            $userId = $usersIds[$index] ?? null;

            $getNotificationsByUserCount = Notification::where('user_id',$userId)->where('user_view','no')->count();




        //i want to print here every usersIds in array
        (new FirebaseNotificationService())->sendNotification($token, $title, $body, $postId, $status,$getNotificationsByUserCount);
    }

    $notification = array(
        'message' => 'تم إرسال الإشعار بنجاح لجميع المستخدمين.',
        'alert-type' => 'success'
    );

    return redirect()->route('all.notification')->with($notification);
}
    */


public function sendNotificationStore(Request $request)
{
    $request->validate([
        'title' => 'required|string',
        'description' => 'required|string',
        'user_select' => 'required|array|min:1',
        'Photo' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:8000',
    ], [
        'title.required' => 'حقل العنوان مطلوب.',
        'title.string' => 'يجب أن يكون العنوان نصًا.',
        'description.required' => 'حقل الوصف مطلوب.',
        'description.string' => 'يجب أن يكون الوصف نصًا.',
        'user_select.required' => 'يجب اختيار مستخدم واحد على الأقل.',
        'user_select.array' => 'صيغة غير صحيحة لاختيارات المستخدم.',
        'user_select.min' => 'يجب اختيار مستخدم واحد على الأقل.',
        'Photo.image' => 'يجب أن يكون الملف المرفق صورة صحيحة.',
    ]);

    // 1. Resolve image URL (either newly uploaded file OR auto-attached deceased photo)
    $photoUrl = null;
    if ($request->hasFile('Photo')) {
        $dir = public_path('notification');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $file = $request->file('Photo');
        $filenamePhoto = date('YmdHi') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $file->move($dir, $filenamePhoto);
        $photoUrl = url('notification/' . $filenamePhoto);
    } elseif ($request->filled('existing_photo_url')) {
        $candidateUrl = trim((string) $request->input('existing_photo_url'));
        if (preg_match('/^https?:\/\//i', $candidateUrl)) {
            $photoUrl = $candidateUrl;
        }
    }

    $selectedUsers = (array) $request->input('user_select', []);
    $isAllUsers = in_array('all', $selectedUsers, true);
    $deliveryMode = $request->input('delivery_mode', 'immediate');

    // 2. Scheduled Delivery Mode
    if ($deliveryMode === 'scheduled') {
        ScheduledNotificationService::ensureSchema();

        $unixTs = (int) $request->input('scheduled_unix_ts', 0);
        $rawLocal = trim((string) $request->input('scheduled_at_local', ''));

        if ($unixTs > 0) {
            $targetUtc = Carbon::createFromTimestampUTC($unixTs);
        } elseif ($rawLocal !== '') {
            $tzOffsetMin = (int) $request->input('tz_offset_minutes', -180);
            $targetUtc = Carbon::parse($rawLocal, 'UTC')->addMinutes($tzOffsetMin);
        } else {
            return redirect()->back()->withInput()->with([
                'message' => 'يرجى تحديد تاريخ ووقت إرسال الإشعار المجدول.',
                'alert-type' => 'error',
            ]);
        }

        if ($targetUtc->lte(Carbon::now('UTC')->subSeconds(10))) {
            return redirect()->back()->withInput()->with([
                'message' => 'موعد الجدولة المحدد قد مضى — يرجى اختيار وقت مستقبلي.',
                'alert-type' => 'warning',
            ]);
        }

        $memName = trim((string) $request->input('memorial_name', '')) ?: null;
        $memKey = trim((string) $request->input('memorial_key', ''));
        if ($memKey === '' && $memName !== null) {
            $memKey = RemembranceTickerService::normalizeArabicKey($memName);
        }

        ScheduledNotification::create([
            'title' => trim((string) $request->title),
            'description' => (string) $request->description,
            'photo_url' => $photoUrl,
            'target_type' => $isAllUsers ? 'all' : 'selected',
            'target_user_ids' => $isAllUsers
                ? null
                : array_values(array_filter(array_map('intval', $selectedUsers), fn (int $v) => $v > 0)),
            'memorial_key' => $memKey ?: null,
            'memorial_name' => $memName,
            'scheduled_at' => $targetUtc->format('Y-m-d H:i:s'),
            'timezone_label' => trim((string) $request->input('timezone_label', '')) ?: null,
            'status' => 'pending',
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('scheduled.notifications')->with([
            'message' => 'تمت جدولة الإشعار بنجاح وسيُرسل تلقائياً في الموعد المحدد.',
            'alert-type' => 'success',
        ]);
    }

    // 3. Immediate Delivery Mode (Default)
    ScheduledNotificationService::broadcastNow(
        (string) $request->title,
        (string) $request->description,
        $photoUrl,
        $selectedUsers
    );

    return redirect()->route('all.notification')->with([
        'message' => 'تم إرسال الإشعار بنجاح للمستخدمين المحددين.',
        'alert-type' => 'success',
    ]);
}










     public function deleteNotification($id){
        // $notification = User::findOrFail($id);
        Notification::findOrFail($id)->delete();
        $notification = array(
            'message' => 'تم الحذف',
            'alert-type' => 'success'
        );
        return redirect()->route('all.notification')->with($notification);

        // return redirect()->back()->with($notification);
    }// End Method











    public function alldNotification(Request $request)
    {
        $statsRow = Notification::selectRaw("
            COUNT(*) as total_all,
            SUM(CASE WHEN user_view = 'yes' THEN 1 ELSE 0 END) as viewed_count,
            SUM(CASE WHEN user_view = 'no' THEN 1 ELSE 0 END) as unviewed_count,
            SUM(CASE WHEN user_view NOT IN ('yes', 'no') OR user_view IS NULL THEN 1 ELSE 0 END) as deleted_view_count
        ")->first();

        $stats = [
            'total_all' => (int) ($statsRow->total_all ?? 0),
            'viewed_count' => (int) ($statsRow->viewed_count ?? 0),
            'unviewed_count' => (int) ($statsRow->unviewed_count ?? 0),
            'deleted_view_count' => (int) ($statsRow->deleted_view_count ?? 0),
        ];

        if ($request->boolean('ajax') || $request->ajax() || $request->wantsJson()) {
            $perPage = (int) $request->query('per_page', 25);
            if (!in_array($perPage, [15, 25, 50, 100], true)) {
                $perPage = 25;
            }

            $search = trim((string) $request->query('q', ''));
            $statusFilter = trim((string) $request->query('status', 'all'));

            $query = $this->buildFilteredNotificationsQuery($search, $statusFilter)
                ->with(['user:id,Name,Tel'])
                ->orderByDesc('id');

            $paginator = $query->paginate($perPage);

            $items = [];
            foreach ($paginator->items() as $row) {
                $plainDes = trim(preg_replace('/\s+/u', ' ', strip_tags(html_entity_decode((string) ($row->des ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'))) ?? '');
                $excerpt = mb_strlen($plainDes) > 95 ? (mb_substr($plainDes, 0, 95) . '...') : $plainDes;

                $items[] = [
                    'id' => (int) $row->id,
                    'title' => (string) ($row->title ?? ''),
                    'des_html' => (string) ($row->des ?? ''),
                    'des_excerpt' => $excerpt,
                    'user_id' => $row->user_id ? (int) $row->user_id : null,
                    'recipient_name' => $row->user ? (string) $row->user->Name : null,
                    'recipient_phone' => ($row->user && !empty($row->user->Tel)) ? (string) $row->user->Tel : null,
                    'user_view' => (string) ($row->user_view ?? ''),
                    'time_human' => $row->created_at ? Carbon::parse($row->created_at)->diffForHumans() : '—',
                    'time_exact' => $row->created_at ? Carbon::parse($row->created_at)->format('Y-m-d H:i') : '',
                ];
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
                'stats' => $stats,
            ], 200, [], JSON_UNESCAPED_UNICODE);
        }

        return view('admin.notification.all_notification', compact('stats'));
    }

    /**
     * Bulk or single AJAX deletion of notifications (selected IDs or all matching filter).
     */
    public function bulkDeleteNotifications(Request $request)
    {
        $mode = (string) $request->input('mode', 'selected');
        $deletedCount = 0;

        if ($mode === 'all') {
            $deletedCount = Notification::query()->count();
            Notification::query()->delete();
        } elseif ($mode === 'filtered') {
            $search = trim((string) $request->input('q', ''));
            $statusFilter = trim((string) $request->input('status', 'all'));
            $q = $this->buildFilteredNotificationsQuery($search, $statusFilter);
            $deletedCount = (clone $q)->count();
            $q->delete();
        } else {
            $ids = array_values(array_unique(array_filter(
                array_map('intval', (array) $request->input('ids', [])),
                fn (int $id) => $id > 0
            )));

            if (empty($ids)) {
                return response()->json([
                    'status' => false,
                    'message' => 'يرجى تحديد إشعار واحد على الأقل للحذف.',
                ], 422, [], JSON_UNESCAPED_UNICODE);
            }

            // Chunk deletion safely even if hundreds of IDs are selected
            foreach (array_chunk($ids, 500) as $chunk) {
                $deletedCount += Notification::whereIn('id', $chunk)->delete();
            }
        }

        return response()->json([
            'status' => true,
            'deleted_count' => $deletedCount,
            'message' => "تم حذف ({$deletedCount}) إشعار بنجاح.",
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    private function buildFilteredNotificationsQuery(string $search, string $statusFilter)
    {
        $query = Notification::query();

        if ($statusFilter === 'yes') {
            $query->where('user_view', 'yes');
        } elseif ($statusFilter === 'no') {
            $query->where('user_view', 'no');
        } elseif ($statusFilter === 'deleted') {
            $query->where(function ($q) {
                $q->whereNotIn('user_view', ['yes', 'no'])
                  ->orWhereNull('user_view');
            });
        }

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($search, $like) {
                if (ctype_digit($search)) {
                    $q->orWhere('id', (int) $search)
                      ->orWhere('user_id', (int) $search);
                }
                $q->orWhere('title', 'like', $like)
                  ->orWhere('des', 'like', $like)
                  ->orWhereHas('user', function ($uq) use ($like) {
                      $uq->where('Name', 'like', $like)
                         ->orWhere('Tel', 'like', $like);
                  });
            });
        }

        return $query;
    }



    // UpdateNotificationUserView




     public function UpdateNotificationUserView(Request $request)
    {




        $notification_id = $request->id;

       $Notification_user_view = $request->user_view;


        $notification = Notification::findOrFail($notification_id);


        $notification->user_view = $Notification_user_view;


        $notification->save();







        return response()->json([
            'success' => true,
        ], 200);







    }


    // getNotificationApiForUser



    /*
     public function getNotificationApiForUser(Request $request)
    {





        $user_id = $request->id;

        $notification = Notification::where("user_id",$user_id)->where('user_view','no')->get();

            return response()->json($notification);







    }
            */


public function getNotificationApiForUser(Request $request)
{
    $user_id = $request->id;

    // $notifications = Notification::where("user_id", $user_id)
    //     ->where('user_view', 'no')
    //     ->get();



        $notifications = Notification::where("user_id", $user_id)->latest()->get();



    // تعديل كل عنصر لإضافة created_at بصيغة "منذ ساعة"
    $formatted = $notifications->map(function ($item) {
        return [
            'id' => $item->id,
            'user_id' => $item->user_id,
            'title' => $item->title,
            'des' => $item->des,
            'user_view' => $item->user_view,
            'date' => $item->date,
            'created_at' => Carbon::parse($item->created_at)->diffForHumans(), // التنسيق هنا
        ];
    });

    return response()->json($formatted);
}

}
