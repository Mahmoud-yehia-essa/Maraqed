<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Notification;
use Illuminate\Http\Request;
use App\Services\FirebaseNotificationService;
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
        $isMemorialPrefill = false;

        $memorialName = trim((string) $request->query('memorial_name', ''));
        if ($memorialName !== '') {
            $isMemorialPrefill = true;
            $memorialDate = trim((string) $request->query('memorial_date', ''));
            $memorialYears = trim((string) $request->query('memorial_years', ''));
            $memorialBlock = trim((string) $request->query('memorial_block', ''));

            if ($prefillTitle === '') {
                $prefillTitle = "ذكرى وفاة {$memorialName} — دعاء وترحّم";
            }

            if ($prefillDescription === '') {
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

                $prefillDescription = '<p><strong>إنا لله وإنا إليه راجعون</strong></p>'
                    . "<p>تمرّ علينا ذكرى وفاة فقيد العائلة <strong>{$safeName}</strong> رحمه الله وأسكنه فسيح جناته.</p>"
                    . $metaLine
                    . '<p>نسألكم الدعاء له وقراءة سورة الفاتحة على روحه الطاهرة. اللهم اغفر له وارحمه وعافه واعف عنه وأكرم نزله ووسّع مدخله واجعل قبره روضة من رياض الجنة.</p>';
            }
        }

        return view('admin.notification.send_notification', compact(
            'users',
            'prefillTitle',
            'prefillDescription',
            'isMemorialPrefill'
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
    ], [
        'title.required' => 'حقل العنوان مطلوب.',
        'title.string' => 'يجب أن يكون العنوان نصًا.',
        'description.required' => 'حقل الوصف مطلوب.',
        'description.string' => 'يجب أن يكون الوصف نصًا.',
        'user_select.required' => 'يجب اختيار مستخدم واحد على الأقل.',
        'user_select.array' => 'صيغة غير صحيحة لاختيارات المستخدم.',
        'user_select.min' => 'يجب اختيار مستخدم واحد على الأقل.',
    ]);

    // تجهيز وصف الإشعار مع الصورة إن وُجدت
    $modifiedDescription = "";

    if ($request->hasFile('Photo')) {
        $file = $request->file('Photo');
        $filenamePhoto = date('YmdHi') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('notification'), $filenamePhoto);

        $imagePath = url('notification/'.$filenamePhoto);
        $imageHtml = '<img src="' . $imagePath . '" alt="Notification Image" style="max-width: 100%; height: auto; display: block; margin-bottom: 10px;">';
        $modifiedDescription = $imageHtml . $request->description;
    } else {
        $modifiedDescription = $request->description;
    }

    $selectedUsers = $request->input('user_select'); // هذا مصفوفة

    if (in_array('all', $selectedUsers)) {
        // جلب كل المستخدمين الذين لديهم توكن صالح (غير فارغ)
        $users = User::whereNotNull('token')
            ->where('token', '!=', '')
            ->get(['id', 'token']);
    } else {
        // جلب المستخدمين المختارين فقط
        $users = User::whereIn('id', $selectedUsers)
            ->whereNotNull('token')
            ->where('token', '!=', '')
            ->get(['id', 'token']);
    }

    @set_time_limit(120);

    $title = (string) $request->title;
    $body = "";
    $postId = '123';
    $status = 'active';
    $now = now();

    // 1. إدخال الإشعارات في قاعدة البيانات بدفعات مجمّعة سريعة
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
        if (! empty($rows)) {
            Notification::insert($rows);
        }
    }

    // 2. حساب عدد الإشعارات غير المقروءة لكل مستخدم باستعلام مجمّع واحد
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

    // 3. تجهيز دفعات الإرسال المتوازي (50 جهاز في الدفعة) مع منع تكرار نفس التوكن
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

    $notification = [
        'message' => 'تم إرسال الإشعار بنجاح للمستخدمين المحددين.',
        'alert-type' => 'success'
    ];

    return redirect()->route('all.notification')->with($notification);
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











    public function alldNotification()
    {
        $notification = Notification::latest()->get();

return view('admin.notification.all_notification',compact('notification'));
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
