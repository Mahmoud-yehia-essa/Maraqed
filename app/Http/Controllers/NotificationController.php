<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\FirebaseNotificationService;


class NotificationController extends Controller
{

public function sendPush()
{
    $token = 'ckmYSOB8Q7-MMlIf9dzXhb:APA91bFFRW3JwlbuwIcac5v-tn4h49V0IVQLG05yxA6i1syO7fJemn_nn7QTvQRvs00BQkH4fCC0Rk00pGajlhgGwt1wesW6SoQ3rxrbrkc7SHfs0_w4ufk'; // Get this from DB or user
    $title = 'Hello from Laravel';
    $body = 'This is a test notification';
    $postId = '123';
    $status = 'active';

    $response = (new FirebaseNotificationService())->sendNotification($token, $title, $body, $postId, $status);

    return response()->json($response);
}

    public function sendNotification()
    {
return view('admin.notification.send_notification');
    }

     public function sendNotificationStore(Request $request)
    {

   $token = 'ckmYSOB8Q7-MMlIf9dzXhb:APA91bFFRW3JwlbuwIcac5v-tn4h49V0IVQLG05yxA6i1syO7fJemn_nn7QTvQRvs00BQkH4fCC0Rk00pGajlhgGwt1wesW6SoQ3rxrbrkc7SHfs0_w4ufk'; // Get this from DB or user
    $title = $request->title;
    // $body = $request->description;
        $body = "";

    $postId = '123';
    $status = 'active';

    $response = (new FirebaseNotificationService())->sendNotification($token, $title, $body, $postId, $status);


return $request;
    }


    public function alldNotification()
    {
return view('admin.notification.all_notification');
    }
}
