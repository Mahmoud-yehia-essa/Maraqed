<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Notification;
use App\Services\AuthOtpService;
use App\Services\FirebaseNotificationService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

use App\Imports\ExcelImport;
use Maatwebsite\Excel\Facades\Excel;
use Laravel\Sanctum\PersonalAccessToken;


class UserController extends Controller
{
    //
    public function allUsers(Request $request)
    {
        $statusFilter = $request->query('filter', 'all');
        $query = User::latest();

        if ($statusFilter === 'inactive') {
            $query->where(function ($q) {
                $q->whereNull('role')->orWhere('role', '!=', 'admin');
            })->where(function ($q) {
                $q->where('status', 'inactive')->orWhereNull('status')->orWhere('status', '');
            });
        } elseif ($statusFilter === 'active') {
            $query->where('status', 'active');
        }

        $users = $query->get();

        $userCounts = [
            'all' => User::count(),
            'inactive' => User::where(function ($q) {
                $q->whereNull('role')->orWhere('role', '!=', 'admin');
            })->where(function ($q) {
                $q->where('status', 'inactive')->orWhereNull('status')->orWhere('status', '');
            })->count(),
            'active' => User::where('status', 'active')->count(),
        ];

        return view('admin.users.all_users', compact('users', 'statusFilter', 'userCounts'));
    }

    public function addUser()
    {
        return view('admin.users.add_user');
    }

    public function editUser($id)
    {
        $user = User::findOrFail($id);
        return view('admin.users.edit_user',compact('user'));
    }


    public function editUserStore(Request $request)
    {



        $user_id = $request->id;
        $old_Photo = $request->old_Photo;

        $user = User::findOrFail($user_id);





        $request->validate([
            'Name' => 'required|string',
            'Photo2' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:6000',



        ], [
            'Name.required' => 'حقل الاسم مطلوب.',
            'Name.string' => 'يجب أن يكون الاسم  نصًا.',






            'Photo.image' => 'يجب أن يكون الملف صورة.',
            'Photo.mimes' => 'يجب أن تكون الصورة من نوع jpeg أو png أو jpg أو gif.',
            'Photo.max' => 'يجب ألا يتجاوز حجم الصورة 60 ميغابايت.',

        ]);



        $pathPhoto = 'users/'.$old_Photo;




        if ($request->file('Photo')) {


            $file = $request->file('Photo');
            $filename = date('YmdHi') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('users'), $filename);


            if (file_exists($pathPhoto) && $old_Photo != "" ) {
                unlink($pathPhoto);
             }


             $user->Photo = $filename;








        }








        $normalizedEmail = $this->normalizeEmailValue($request->email);
        $normalizedTel = $this->normalizePhoneValue($request->Tel);

        $dupErrors = [];
        if ($normalizedEmail !== null && $this->emailAlreadyExists($normalizedEmail, (int) $user->id)) {
            $dupErrors['email'] = 'البريد الإلكتروني مسجّل مسبقاً لحساب آخر.';
        }
        if ($normalizedTel !== '' && $this->phoneAlreadyExists($normalizedTel, (int) $user->id)) {
            $dupErrors['Tel'] = 'رقم الهاتف مسجّل مسبقاً لحساب آخر.';
        }
        if (!empty($dupErrors)) {
            return redirect()->back()->withErrors($dupErrors)->withInput();
        }

        $user->Name = $request->Name;
        $user->Tel = $normalizedTel !== '' ? $normalizedTel : $request->Tel;
        $user->email = $normalizedEmail;
        $user->Tel2 = $request->Tel2;
        $user->role = $request->role;

        if($request->password != "")
        {
            $password = Hash::make($request->password);
        $user->password = $password;


        }



        $user->save();

        $notification = array(
            'message' => 'تم التعديل',
            'alert-type' => 'success'
        );
        return redirect()->route('all.users')->with($notification);











    }




    public function addUserStore(Request $request)
    {


        $request->validate([
            'Name' => 'required|string',
            'Photo2' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:6000',



        ], [
            'Name.required' => 'حقل الاسم مطلوب.',
            'Name.string' => 'يجب أن يكون الاسم  نصًا.',






            'Photo.image' => 'يجب أن يكون الملف صورة.',
            'Photo.mimes' => 'يجب أن تكون الصورة من نوع jpeg أو png أو jpg أو gif.',
            'Photo.max' => 'يجب ألا يتجاوز حجم الصورة 60 ميغابايت.',

        ]);





        $normalizedEmail = $this->normalizeEmailValue($request->email);
        $normalizedTel = $this->normalizePhoneValue($request->Tel);

        $dupErrors = [];
        if ($normalizedTel === '') {
            $dupErrors['Tel'] = 'حقل رقم الهاتف مطلوب.';
        } elseif ($this->phoneAlreadyExists($normalizedTel)) {
            $dupErrors['Tel'] = 'رقم الهاتف مسجّل مسبقاً لحساب آخر.';
        }
        if ($normalizedEmail !== null && $this->emailAlreadyExists($normalizedEmail)) {
            $dupErrors['email'] = 'البريد الإلكتروني مسجّل مسبقاً لحساب آخر.';
        }
        if (!empty($dupErrors)) {
            return redirect()->back()->withErrors($dupErrors)->withInput();
        }

        $password = "";

        if($request->password != "")
        {
            $password = Hash::make($request->password);


        }



        $filenamePhoto = "";

        if ($request->file('Photo')) {
            // $file = $request->file('photo');
            // $filename = date('YmdHi').$file->getClientOriginalName();
            // $file->move(public_path('upload/user_images'),$filename);


            $file = $request->file('Photo');
            $filenamePhoto = date('YmdHi') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('users'), $filenamePhoto);
        }




        User::create([
            'Name' => $request->Name,

            'email' => $normalizedEmail,

            'Tel' => $normalizedTel,

            'role' => $request->role,
            'Tel2' => $request->Tel2,
            'password' =>  $password,



            'Photo' =>  $filenamePhoto,

        ]);

        $notification = array(
            'message' => 'تم اضافة المستخدم',
            'alert-type' => 'success'
        );

        return redirect()->route('all.users')->with($notification);


        // return $request;

    }



    public function deleteUser($id){


        $user = User::findOrFail($id);
        $Photo = $user->Photo;




        // unlink($img );

      //  return $user->photo;

        $pathPhoto = 'users/'.$user->Photo;

        if ($user->Photo&& file_exists(public_path($pathPhoto))) {
            unlink(public_path($pathPhoto));
        }





        User::findOrFail($id)->delete();
        $notification = array(
            'message' => 'تم حذف',
            'alert-type' => 'success'
        );
        return redirect()->route('all.users')->with($notification);

        // return redirect()->back()->with($notification);
    }// End Method


    public function userInactive($id){
        User::findOrFail($id)->update(['status' => 'inactive']);
        $notification = array(
            'message' => ' غير مفعل',
            'alert-type' => 'success'
        );
        return redirect()->back()->with($notification);
    }// End Method
      public function userActive($id){
        $user = User::findOrFail($id);
        $wasActive = strtolower((string) ($user->status ?? '')) === 'active';
        $user->update(['status' => 'active']);
        $user->refresh();

        $pushResult = ['pushed' => false, 'has_token' => false];
        if (!$wasActive) {
            $pushResult = self::notifyUserAccountActivated($user);
        }

        $msg = $wasActive
            ? 'الحساب مفعّل مسبقاً'
            : ($pushResult['pushed']
                ? 'تم تفعيل الحساب وإرسال إشعار Push للعضو بنجاح'
                : ($pushResult['has_token']
                    ? 'تم تفعيل الحساب وحفظ الإشعار داخل التطبيق (تعذّر إيصال إشعار Push للجهاز)'
                    : 'تم تفعيل الحساب وحفظ الإشعار داخل التطبيق (لم يُسجَّل رمز إشعارات لجهاز العضو بعد)'));

        $notification = array(
            'message' => $msg,
            'alert-type' => 'success'
        );
        return redirect()->back()->with($notification);
    }

    /**
     * Records an in-app notification and dispatches a Push Notification (FCM)
     * to the member immediately when Admin activates their account.
     *
     * @return array{pushed: bool, has_token: bool}
     */
    public static function notifyUserAccountActivated(User $user): array
    {
        $user->refresh();
        $displayName = trim((string) ($user->Name ?? ''));
        $title = 'تم تفعيل حسابك في تطبيق مراقد';
        $body = 'أهلاً بك ' . ($displayName !== '' ? $displayName : 'عضونا الكريم')
            . '، تمت الموافقة على تفعيل حسابك من قِبل الإدارة ويمكنك الآن الدخول واستخدام التطبيق.';

        // 1) Persist in user's in-app notifications list
        try {
            Notification::insert([
                'user_id' => $user->id,
                'title' => $title,
                'des' => '<p>' . e($body) . '</p>',
                'user_view' => 'no',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to record activation notification in DB', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }

        // 2) Dispatch live FCM Push Notification if device token is registered
        $deviceToken = trim((string) ($user->token ?? ''));
        if ($deviceToken === '' || strtolower($deviceToken) === 'null' || strtolower($deviceToken) === 'non') {
            Log::info('Activation push skipped: user has no registered device token yet', [
                'user_id' => $user->id,
            ]);
            return ['pushed' => false, 'has_token' => false];
        }

        $badgeCount = 1;
        try {
            $badgeCount = max(
                1,
                (int) Notification::where('user_id', $user->id)
                    ->where('user_view', 'no')
                    ->count()
            );
        } catch (\Throwable $e) {
        }

        try {
            $response = (new FirebaseNotificationService())->sendNotification(
                $deviceToken,
                $title,
                $body,
                'account_activated',
                'active',
                $badgeCount
            );
            $pushed = is_array($response) && !empty($response['name']) && !isset($response['error']);
            if (!$pushed) {
                Log::warning('Activation FCM push returned non-success response', [
                    'user_id' => $user->id,
                    'response' => $response,
                ]);
            }
            return ['pushed' => $pushed, 'has_token' => true];
        } catch (\Throwable $e) {
            Log::warning('Failed to dispatch activation FCM push', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
            return ['pushed' => false, 'has_token' => true];
        }
    }


    /// Api

    private function normalizeEmailValue(?string $email): ?string
    {
        if ($email === null) {
            return null;
        }
        $trimmed = trim(preg_replace('/[\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $email) ?? '');
        if ($trimmed === '') {
            return null;
        }
        return mb_strtolower($trimmed, 'UTF-8');
    }

    private function normalizePhoneValue(?string $phone): string
    {
        if ($phone === null) {
            return '';
        }
        $western = strtr($phone, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
        $cleaned = preg_replace('/[\s\-\(\)\.\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $western) ?? '';
        $cleaned = trim($cleaned);
        if ($cleaned === '') {
            return '';
        }
        if (str_starts_with($cleaned, '00')) {
            $cleaned = '+' . substr($cleaned, 2);
        }
        $hasPlus = str_starts_with($cleaned, '+');
        $digits = preg_replace('/\D+/', '', $cleaned) ?? '';
        if ($digits === '') {
            return '';
        }
        return ($hasPlus ? '+' : '+') . $digits;
    }

    private function phoneDigitsSqlExpression(): string
    {
        $cleanSql = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(TRIM(Tel), ' ', ''), '-', ''), '(', ''), ')', ''), '.', '')";
        return "CASE
            WHEN SUBSTR($cleanSql, 1, 1) = '+' THEN SUBSTR($cleanSql, 2)
            WHEN SUBSTR($cleanSql, 1, 2) = '00' THEN SUBSTR($cleanSql, 3)
            ELSE $cleanSql
        END";
    }

    private function emailAlreadyExists(?string $normalizedEmail, ?int $ignoreUserId = null): bool
    {
        if ($normalizedEmail === null || $normalizedEmail === '') {
            return false;
        }
        $query = User::whereNotNull('email')
            ->whereRaw('LOWER(TRIM(email)) = ?', [$normalizedEmail]);
        if ($ignoreUserId !== null) {
            $query->where('id', '!=', $ignoreUserId);
        }
        return $query->exists();
    }

    private function phoneAlreadyExists(string $normalizedPhone, ?int $ignoreUserId = null): bool
    {
        if ($normalizedPhone === '') {
            return false;
        }
        $digitsOnly = ltrim($normalizedPhone, '+');
        if ($digitsOnly === '') {
            return false;
        }
        $digitsSql = $this->phoneDigitsSqlExpression();
        $query = User::whereNotNull('Tel')
            ->whereRaw("$digitsSql = ?", [$digitsOnly]);
        if ($ignoreUserId !== null) {
            $query->where('id', '!=', $ignoreUserId);
        }
        return $query->exists();
    }

    public function getUserByPhoneApi(Request $request)
    {
        $rawInput = trim((string) $request->phone);

        if ($rawInput !== '' && str_contains($rawInput, '@')) {
            $normalizedEmail = $this->normalizeEmailValue($rawInput);
            $users = $normalizedEmail !== null
                ? User::whereNotNull('email')
                    ->whereRaw('LOWER(TRIM(email)) = ?', [$normalizedEmail])
                    ->get()
                : collect();
            return response()->json($users);
        }

        $normalizedPhone = $this->normalizePhoneValue($rawInput);
        $digitsOnly = ltrim($normalizedPhone, '+');
        if ($digitsOnly === '') {
            return response()->json([]);
        }

        $digitsSql = $this->phoneDigitsSqlExpression();
        $users = User::whereNotNull('Tel')
            ->whereRaw("$digitsSql = ?", [$digitsOnly])
            ->get();

        return response()->json($users);
    }

    /**
     * POST /api/login/email
     * Authenticates a member using Email + Password, verifying bcrypt hash
     * and checking admin activation status (`active` vs `inactive`).
     */
    public function loginByEmailApi(Request $request)
    {
        $normalizedEmail = $this->normalizeEmailValue($request->input('email'));
        $password = trim((string) $request->input('password', ''));

        if ($normalizedEmail === null || !filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'success' => false,
                'code_key' => 'invalid_email',
                'message' => 'الرجاء إدخال بريد إلكتروني صحيح.',
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        if ($password === '') {
            return response()->json([
                'success' => false,
                'code_key' => 'missing_password',
                'message' => 'الرجاء إدخال كلمة المرور.',
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        $user = User::whereNotNull('email')
            ->whereRaw('LOWER(TRIM(email)) = ?', [$normalizedEmail])
            ->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'code_key' => 'user_not_found',
                'message' => 'لا يوجد مستخدم مسجّل بهذا البريد الإلكتروني.',
            ], 404, [], JSON_UNESCAPED_UNICODE);
        }

        $storedHash = trim((string) ($user->password ?? ''));
        if ($storedHash === '') {
            return response()->json([
                'success' => false,
                'code_key' => 'no_password_set',
                'message' => 'لم يتم تعيين كلمة مرور لهذا الحساب بعد، يرجى تسجيل الدخول برقم الهاتف أو التواصل مع الإدارة.',
            ], 401, [], JSON_UNESCAPED_UNICODE);
        }

        if (!Hash::check($password, $storedHash)) {
            return response()->json([
                'success' => false,
                'code_key' => 'invalid_credentials',
                'message' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.',
            ], 401, [], JSON_UNESCAPED_UNICODE);
        }

        $userPayload = [
            'id' => $user->id,
            'Name' => $user->Name,
            'Tel' => $user->Tel,
            'email' => $user->email,
            'Tel2' => $user->Tel2,
            'Photo' => $user->Photo,
            'role' => $user->role,
            'status' => $user->status,
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
        ];

        if (strtolower((string) ($user->status ?? '')) === 'inactive') {
            return response()->json([
                'success' => false,
                'code_key' => 'account_inactive',
                'message' => 'الحساب مسجّل ولكن غير مفعّل بعد، يرجى التواصل مع الإدارة لتفعيل الحساب.',
                'user' => $userPayload,
            ], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $sessionPhone = !empty(trim((string) ($user->Tel ?? '')))
            ? trim((string) $user->Tel)
            : $normalizedEmail;

        return response()->json([
            'success' => true,
            'code_key' => 'email_login_success',
            'message' => 'تم تسجيل الدخول بنجاح.',
            'session_phone' => $sessionPhone,
            'user' => $userPayload,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }



    public function getUsers(Request $request)
    {

        // For paganation
        $limit = $request->input('limit', 20); // default to 10 users per page
        $users = User::latest()->paginate($limit);

        return response()->json($users);
    //end  For paganation




    }


    // public function readExcel()
    // {
    //     $path = public_path('users.xlsx'); // Make sure this file exists

    //     // Start output buffering to capture print_r output
    //     ob_start();
    //     Excel::import(new ExcelImport, $path);
    //     $output = ob_get_clean();

    //     return "<pre>$output</pre>";
    // }


    public function readExcel()
{
    $path = public_path('users.xlsx');
    \Maatwebsite\Excel\Facades\Excel::import(new \App\Imports\ExcelImport, $path);

    return "Users imported into Name and Tel columns successfully!";
}



    public function registerApi(Request $request)
{
    $name = trim((string) $request->input('Name', ''));
    $normalizedTel = $this->normalizePhoneValue($request->input('Tel'));
    $normalizedEmail = $this->normalizeEmailValue($request->input('email'));
    $normalizedTel2 = $this->normalizePhoneValue($request->input('Tel2'));
    $registrationMode = strtolower(trim((string) $request->input('registration_mode', '')));
    $rawPassword = (string) $request->input('password', '');
    $trimmedPassword = trim($rawPassword);

    if ($normalizedTel === '' || strlen(ltrim($normalizedTel, '+')) < 7) {
        return response()->json([
            'success' => false,
            'error_code' => 'missing_phone',
            'message' => 'الرجاء إدخال رقم هاتف صحيح.',
        ], 422);
    }

    if ($registrationMode === 'email' && $normalizedEmail === null) {
        return response()->json([
            'success' => false,
            'error_code' => 'invalid_email',
            'message' => 'الرجاء إدخال البريد الإلكتروني.',
        ], 422);
    }

    if ($normalizedEmail !== null && !filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL)) {
        return response()->json([
            'success' => false,
            'error_code' => 'invalid_email',
            'message' => 'الرجاء إدخال بريد إلكتروني صحيح.',
        ], 422);
    }

    if ($registrationMode === 'email' && $trimmedPassword === '') {
        return response()->json([
            'success' => false,
            'error_code' => 'missing_password',
            'message' => 'الرجاء إدخال كلمة المرور.',
        ], 422);
    }

    if ($trimmedPassword !== '' && mb_strlen($trimmedPassword, 'UTF-8') < 6) {
        return response()->json([
            'success' => false,
            'error_code' => 'weak_password',
            'message' => 'يجب أن تكون كلمة المرور 6 أحرف على الأقل.',
        ], 422);
    }

    $emailDuplicate = $this->emailAlreadyExists($normalizedEmail);
    $phoneDuplicate = $this->phoneAlreadyExists($normalizedTel);

    if ($emailDuplicate && $phoneDuplicate) {
        return response()->json([
            'success' => false,
            'error_code' => 'duplicate_both',
            'message' => 'البريد الإلكتروني ورقم الهاتف مسجّلان مسبقاً في التطبيق. يرجى تسجيل الدخول أو استخدام بيانات مختلفة.',
        ], 409);
    }

    if ($emailDuplicate) {
        return response()->json([
            'success' => false,
            'error_code' => 'duplicate_email',
            'message' => 'البريد الإلكتروني مسجّل مسبقاً لحساب آخر، يرجى استخدام بريد إلكتروني مختلف.',
        ], 409);
    }

    if ($phoneDuplicate) {
        return response()->json([
            'success' => false,
            'error_code' => 'duplicate_phone',
            'message' => 'رقم الهاتف مسجّل مسبقاً في التطبيق، يرجى تسجيل الدخول به أو استخدام رقم هاتف آخر.',
        ], 409);
    }

    // For phone-mode self-registration, require a valid server-verified phone OTP token
    if ($registrationMode === 'phone') {
        $verificationToken = trim((string) $request->input('phone_verification_token', ''));
        if (!AuthOtpService::consumeRegisterVerificationToken($normalizedTel, $verificationToken)) {
            return response()->json([
                'success' => false,
                'error_code' => 'phone_not_verified',
                'message' => 'يرجى تأكيد رقم الهاتف بكود التحقق قبل إتمام إنشاء الحساب.',
            ], 422);
        }
    }

    // Create user safely (also catch unique constraint race conditions)
    try {
        $userPayload = [
            'Name' => $name !== '' ? $name : $request->Name,
            'Tel' => $normalizedTel,
            'email' => $normalizedEmail,
            'Tel2' => $normalizedTel2 !== '' ? $normalizedTel2 : $request->Tel2,
            'Photo' => $request->Photo,
            'status' => $request->filled('status') ? $request->status : 'inactive',
        ];
        if ($trimmedPassword !== '') {
            $userPayload['password'] = Hash::make($trimmedPassword);
        }
        if ($request->filled('token')) {
            $userPayload['token'] = trim((string) $request->input('token'));
        }
        $userCreated = User::create($userPayload);
    } catch (QueryException $e) {
        if ((string) $e->getCode() === '23000') {
            return response()->json([
                'success' => false,
                'error_code' => 'duplicate_phone',
                'message' => 'البريد الإلكتروني أو رقم الهاتف مسجّل مسبقاً في التطبيق.',
            ], 409);
        }
        throw $e;
    }

    if ($userCreated) {
        $token = $userCreated->createToken('ourapptoken')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Registration successful',
            'user' => $userCreated,
            'token' => $token
        ], 201);
    }

    return response()->json([
        'success' => false,
        'message' => 'Registration failed'
    ], 500);
}

    public function uploadImageApi(Request $request)
    {



        if ($request->file('photo')) {
            $file = $request->file('photo');
            @unlink(public_path('users/'.$user->photo));
            $filename = 'app-'.date('YmdHi').$file->getClientOriginalName();
            $file->move(public_path('users'),$filename);


            return response()->json(['link' => $filename], 200);

        }

      else {
            return response()->json(['error' => 'Image not provided'], 400);
        }




    }



      public function editUserApi(Request $request)
    {
        $user_id = $request->id;
        $user = User::findOrFail($user_id);

        $normalizedEmail = $this->normalizeEmailValue($request->email);
        $normalizedTel = $this->normalizePhoneValue($request->Tel);

        $emailDuplicate = $this->emailAlreadyExists($normalizedEmail, (int) $user->id);
        $phoneDuplicate = $normalizedTel !== '' && $this->phoneAlreadyExists($normalizedTel, (int) $user->id);

        if ($emailDuplicate && $phoneDuplicate) {
            return response()->json([
                'success' => false,
                'error_code' => 'duplicate_both',
                'message' => 'البريد الإلكتروني ورقم الهاتف مسجّلان مسبقاً لحساب آخر.',
            ], 409);
        }

        if ($emailDuplicate) {
            return response()->json([
                'success' => false,
                'error_code' => 'duplicate_email',
                'message' => 'البريد الإلكتروني مسجّل مسبقاً لحساب آخر.',
            ], 409);
        }

        if ($phoneDuplicate) {
            return response()->json([
                'success' => false,
                'error_code' => 'duplicate_phone',
                'message' => 'رقم الهاتف مسجّل مسبقاً لحساب آخر.',
            ], 409);
        }

        $user->Name = $request->Name;
        $user->Tel = $normalizedTel !== '' ? $normalizedTel : $request->Tel;
        $user->email = $normalizedEmail;
        $user->Tel2 = $request->Tel2;
        $user->Photo = $request->Photo;
        $user->save();

        $token = "Non";

        return response()->json([
            'success' => true,
            'message' => 'updated user successful',
            'user' => $user, // Return all user data
            'token' => $token
        ], 200);
    }

   public function uploadUpadteImageApi(Request $request,$user_id)
    {


        $user = User::find($user_id);

                $imageFolder = $request->imageFolder;

        if ($request->file('photo')) {
            $file = $request->file('photo');
            // @unlink(public_path('users/'.$user->Photo));
                        @unlink(public_path($imageFolder.'/'.$user->Photo));

            $filename = 'app-'.date('YmdHi').$file->getClientOriginalName();
                        $file->move(public_path($imageFolder),$filename);

            // $file->move(public_path('users'),$filename);


            return response()->json(['link' => $filename], 200);

        }

      else {
            return response()->json(['error' => 'Image not provided'], 400);
        }




    }


    public function deleteUserApi(Request $request)
    {
        $id = $request->input('delet_user_id')
            ?? $request->input('user_id')
            ?? $request->input('id');

        if (!$id) {
            return response()->json([
                'success' => false,
                'message' => 'User ID is required',
            ], 422);
        }

        $user = User::find($id);
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found',
            ], 404);
        }

        // Remove profile photo safely if stored locally
        if (!empty($user->Photo)) {
            $path = public_path('users/' . basename($user->Photo));
            if (is_file($path)) {
                @unlink($path);
            }
        }

        // Revoke Sanctum API tokens & remove user-linked notifications/sessions
        try {
            $user->tokens()->delete();
        } catch (\Throwable $e) {
        }

        try {
            Notification::where('user_id', $user->id)->delete();
        } catch (\Throwable $e) {
        }

        try {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        } catch (\Throwable $e) {
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'user deleted successful',
        ], 200);
    }// End Method


        public function getAllUserByNameApi(Request $request)
    {


                $keyWord = $request->Name;

        $normalizedKey = $this->normalizeArabic($keyWord);

        $users = User::whereRaw("REPLACE(REPLACE(REPLACE(LOWER(Name), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا') LIKE ?", ['%' . $normalizedKey . '%'])
            ->orderByRaw("CASE
                            WHEN LOWER(SUBSTRING_INDEX(REPLACE(REPLACE(REPLACE(Name, 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), ' ', 1)) = ?
                            THEN 0
                            ELSE 1
                         END", [$normalizedKey])
            ->get();

        return response()->json($users);
    }

    private function normalizeArabic($text)
{
    $text = str_replace(['أ', 'إ', 'آ'], 'ا', $text);
    return mb_strtolower($text);
}







     public function updateTokenApi(Request $request)
    {
        $user_id = $request->id;
        $user = User::findOrFail($user_id);

        $incomingToken = trim((string) ($request->token ?? ''));
        if (
            $incomingToken !== '' &&
            strtolower($incomingToken) !== 'null' &&
            strtolower($incomingToken) !== 'non'
        ) {
            $user->token = $incomingToken;
            $user->save();
        }

        $token = "Non";

        return response()->json([
            'success' => true,
            'message' => 'updated user successful',
            'user' => $user, // Return all user data
            'token' => $token
        ], 200);
    }





}
