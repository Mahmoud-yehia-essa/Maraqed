<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\TombController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\BlockController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AppVersionController;
use App\Http\Controllers\FamilyTreeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\AdminBellController;
use App\Http\Controllers\ScheduledNotificationController;
use App\Http\Controllers\RemembranceCalendarController;
use App\Http\Controllers\AiAgentController;

// Route::get('/', function () {
//     return view('welcome');
// });







Route::get('/', function () {
    // return view('welcome');
    return redirect()->route('dashboard');
});

// Public Privacy Policy & Terms routes (including legacy /maraqed_terms.pdf & /privacy-policy.html redirects)
Route::get('/privacy-policy', function () {
    return view('frontend.privacy_policy');
})->name('privacy.policy');
Route::get('/privacy-policy.html', fn () => redirect()->route('privacy.policy', [], 301));
Route::get('/privacy', fn () => redirect()->route('privacy.policy', [], 301));
Route::get('/terms', fn () => redirect()->route('privacy.policy', [], 301));
Route::get('/maraqed_terms.pdf', fn () => redirect()->route('privacy.policy', [], 301));

// Public brand assets served directly from resources/brand (avoids public/ permission & CDN extension-cache issues)
Route::get('/brand-media/{asset}', function (string $asset) {
    $map = [
        'hero-2-0' => 'logo_maraqed_2_0.png',
        'logo-2-0' => 'logo_mraqed_2_0.png',
        'favicon-2-0' => 'favicon_maraqed_2_0.png',
    ];
    abort_unless(isset($map[$asset]), 404);
    $path = resource_path('brand/' . $map[$asset]);
    abort_unless(is_file($path), 404);

    return response()->file($path, [
        'Content-Type' => 'image/png',
        'Cache-Control' => 'public, max-age=31536000, immutable',
    ]);
})->where('asset', '[a-z0-9\-]+')->name('brand.asset');

// Route::get('/dashboard', function () {
//     return view('dashboard');
// })->middleware(['auth', 'verified'])->name('dashboard');


/// Important add middleware checkUserRole
// Route::controller(DashboardController::class)->middleware(['auth', 'verified','checkUserRole'])->group(function () {


Route::controller(AdminController::class)
->middleware(['checkUserRole','auth'])
->group(function () {
    // Route::get('/admin/logout', 'destroy')->name('admin.logout');

    Route::get('/admin/profile', 'adminProfile')->name('admin.profile');

    Route::post('/admin/profile', 'adminProfileStore')->name('admin.profile.store');

    Route::get('/admin/change/password', 'AdminChangePassword')->name('admin.change.password');


    Route::post('/admin/update/password', 'AdminUpdatePassword')->name('update.password');







});


Route::controller(DashboardController::class)->middleware(['auth', 'verified','checkUserRole'])->group(function () {


    Route::get('/dashboard', 'showDashboard')->name('dashboard');
    Route::get('/admin/live-presence', 'livePresenceAjax')->name('admin.live.presence');


});



Route::controller(TombController::class)->group(function () {


    Route::get('/tomb/{id}', 'showFrontEndTomb')->name('show.front.end.tomb');


});



Route::controller(BlockController::class)->group(function () {


    Route::get('/block/{id}', 'showFrontEndBlock')->name('show.front.end.block');


});



Route::controller(NewsController::class)->group(function () {


    Route::get('/member/{id}', 'showFrontEndMember')->name('show.front.end.member');


});


Route::controller(NotificationController::class)->middleware(['checkUserRole','auth'])->group(function () {


    Route::get('/add/notification', 'sendNotification')->name('send.notification');
        Route::post('/add/notification', 'sendNotificationStore')->name('send.notification.store');

    Route::get('/all/notification', 'alldNotification')->name('all.notification');
    Route::get('/test-notification', 'sendPush')->name('send.push');


        Route::get('/notification/delete/{id}', 'deleteNotification')->name('delete.notification');

                // Route::get('/notification/delete/all', 'deleteAllNotificationCpanel')->name('delete.all.notification.new');

    Route::get('/delete/all/notifcations', 'deleteAllNotifications')->name('delete.notification.all');
    Route::post('/notifications/bulk-delete', 'bulkDeleteNotifications')->name('notifications.bulk.delete');




});



Route::controller(AppVersionController::class)->middleware(['checkUserRole','auth'])->group(function () {


    Route::get('/add/versions', 'addVersions')->name('add.versions');
    Route::post('/update/versions', 'updateVersions')->name('update.versions.store');


});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/admin/logout', [AdminController::class, 'destroy'])->name('admin.logout');

});



Route::controller(TombController::class)->middleware(['checkUserRole','auth'])->group(function () {


    Route::get('/all/tomb', 'allTomb')->name('all.tomb');

    Route::get('/add/tomb', 'addTomb')->name('add.tomb');

    Route::post('/add/tomb', 'addTombStore')->name('add.tomb.store');


    Route::get('/tomb/edit/{id}', 'editTomb')->name('edit.tomb');

    Route::post('/tomb/edit', 'editTombStore')->name('edit.tomb.store');



    Route::get('/tomb/inactive/{id}', 'tombInactive')->name('inactive.tomb');


    Route::get('/tomb/active/{id}', 'tombActive')->name('active.tomb');


    Route::get('/tomb/delete/{id}', 'deleteTomb')->name('delete.tomb');

    Route::post('/tombs/{id}/quick-update', 'quickUpdateTombAjax')->name('tombs.quick.update');
    Route::post('/tombs/{id}/quick-photo', 'updateTombPhotoAjax')->name('tombs.quick.photo');
    Route::post('/tombs/{id}/delete-photo', 'deleteTombPhotoAjax')->name('tombs.delete.photo');
    Route::post('/tombs/bulk-delete', 'bulkDeleteTombsAjax')->name('tombs.bulk.delete');





});


Route::controller(BlockController::class)->middleware(['checkUserRole','auth'])->group(function () {


    Route::get('/all/block', 'allBlock')->name('all.block');

    Route::get('/add/block', 'addBlock')->name('add.block');

    Route::post('/add/block', 'addBlockStore')->name('add.block.store');


    Route::get('/block/edit/{id}', 'editBlock')->name('edit.block');

    Route::post('/block/edit', 'editBlockStore')->name('edit.block.store');



    Route::get('/block/inactive/{id}', 'blockInactive')->name('inactive.block');


    Route::get('/block/active/{id}', 'blockActive')->name('active.block');


    Route::get('/block/delete/{id}', 'deleteBlock')->name('delete.block');

    Route::post('/blocks/{id}/quick-update', 'quickUpdateBlockAjax')->name('blocks.quick.update');
    Route::post('/blocks/{id}/quick-photo', 'updateBlockPhotoAjax')->name('blocks.quick.photo');
    Route::post('/blocks/{id}/delete-photo', 'deleteBlockPhotoAjax')->name('blocks.delete.photo');
    Route::post('/blocks/bulk-delete', 'bulkDeleteBlocksAjax')->name('blocks.bulk.delete');





});





Route::controller(UserController::class)->middleware(['checkUserRole','auth'])->group(function () {


    Route::get('/all/users', 'allUsers')->name('all.users');

    Route::get('/add/user', 'addUser')->name('add.user');
    Route::post('/add/user', 'addUserStore')->name('add.user.store');
    Route::get('/edit/user/{id}', 'editUser')->name('edit.user');

    Route::post('/edit/user', 'editUserStore')->name('edit.user.store');

    Route::get('/user/inactive/{id}', 'userInactive')->name('inactive.user');

    Route::get('/user/active/{id}', 'userActive')->name('active.user');

    Route::get('/user/delete/{id}', 'deleteUser')->name('delete.user');

    Route::post('/users/{id}/quick-update', 'quickUpdateUserAjax')->name('users.quick.update');
    Route::post('/users/{id}/quick-photo', 'updateUserPhotoAjax')->name('users.quick.photo');
    Route::post('/users/{id}/delete-photo', 'deleteUserPhotoAjax')->name('users.delete.photo');
    Route::post('/users/bulk-delete', 'bulkDeleteUsersAjax')->name('users.bulk.delete');

    Route::get('/read-excel', 'readExcel')->name('read.excel');

    // Route::get('/read-excel', [ExcelController::class, 'readExcel']);





});




Route::controller(NewsController::class)->middleware(['checkUserRole','auth'])->group(function () {


    Route::get('/all/news', 'allNews')->name('all.news');

    Route::get('/add/news', 'addNews')->name('add.news');

    Route::post('/add/news', 'addNewsStore')->name('add.news.store');


    Route::get('/news/edit/{id}', 'editNews')->name('edit.news');

    Route::post('/news/edit', 'editNewsStore')->name('edit.news.store');



    Route::get('/news/inactive/{id}', 'newsInactive')->name('inactive.news');


    Route::get('/news/active/{id}', 'newsActive')->name('active.news');


    Route::get('/news/delete/{id}', 'deleteNews')->name('delete.news');

    Route::post('/news/{id}/quick-update', 'quickUpdateNewsAjax')->name('news.quick.update');
    Route::post('/news/{id}/quick-photo', 'updateNewsPhotoAjax')->name('news.quick.photo');
    Route::post('/news/{id}/delete-photo', 'deleteNewsPhotoAjax')->name('news.delete.photo');
    Route::post('/news/bulk-delete', 'bulkDeleteNewsAjax')->name('news.bulk.delete');





});

Route::controller(FamilyTreeController::class)->middleware(['checkUserRole','auth'])->group(function () {
    Route::get('/all/family-tree', 'allFamilyTree')->name('all.family.tree');
    Route::get('/add/family-member', 'addFamilyMember')->name('add.family.member');
    Route::post('/add/family-member', 'storeFamilyMember')->name('store.family.member');
    Route::get('/family-member/edit/{id}', 'editFamilyMember')->name('edit.family.member');
    Route::post('/family-member/edit', 'updateFamilyMember')->name('update.family.member');
    Route::post('/family-member/{id}/quick-photo', 'updateMemberPhotoAjax')->name('quick.photo.family.member');
    Route::post('/family-member/{id}/delete-photo', 'deleteMemberPhotoAjax')->name('delete.photo.family.member');
    Route::get('/family-member/active/{id}', 'memberActive')->name('active.family.member');
    Route::get('/family-member/inactive/{id}', 'memberInactive')->name('inactive.family.member');
    Route::get('/family-member/delete/{id}', 'deleteFamilyMember')->name('delete.family.member');
    Route::get('/family-tree/settings', 'settingsFamilyTree')->name('settings.family.tree');
    Route::post('/family-tree/settings', 'updateSettingsFamilyTree')->name('update.settings.family.tree');
    Route::get('/family-tree/export-json', 'exportFamilyTreeJson')->name('export.family.tree.json');
    Route::get('/family-tree/export-excel', 'exportFamilyTreeCsv')->name('export.family.tree.excel');
    Route::post('/family-tree/import-excel', 'importFamilyTreeCsv')->name('import.family.tree.excel');
    Route::get('/family-tree/restore-seed', 'restoreDefaultSeed')->name('restore.family.tree.seed');
    Route::get('/family-tree/requests', 'requestsFamilyTree')->name('requests.family.tree');
    Route::post('/family-tree/requests/{id}/approve', 'approveFamilyTreeRequest')->name('approve.family.tree.request');
    Route::post('/family-tree/requests/{id}/reject', 'rejectFamilyTreeRequest')->name('reject.family.tree.request');
    Route::post('/family-tree/requests/{id}/delete', 'deleteFamilyTreeRequest')->name('delete.family.tree.request');
    Route::get('/family-tree/tomb-matching', 'autoMatchTombsPage')->name('tomb.matching.family.tree');
    Route::post('/family-tree/tomb-matching/apply', 'applyAutoTombMatches')->name('apply.tomb.matching.family.tree');
});

Route::controller(AdminBellController::class)->middleware(['checkUserRole', 'auth'])->group(function () {
    Route::get('/admin/bell/poll', 'poll')->name('admin.bell.poll');
    Route::post('/admin/bell/mark-read', 'markAllRead')->name('admin.bell.mark.read');
    Route::post('/admin/bell/dismiss-one', 'dismissOne')->name('admin.bell.dismiss.one');
    Route::post('/admin/bell/dismiss-all', 'dismissAll')->name('admin.bell.dismiss.all');
    Route::post('/admin/bell/activate-user/{id}', 'quickActivateUser')->name('admin.bell.activate.user');
    Route::post('/admin/bell/approve-tree/{id}', 'quickApproveTreeRequest')->name('admin.bell.approve.tree');
});

Route::controller(ScheduledNotificationController::class)->middleware(['checkUserRole', 'auth'])->group(function () {
    Route::get('/scheduled/notifications', 'index')->name('scheduled.notifications');
    Route::post('/scheduled/notifications/{id}/update', 'updateSchedule')->name('scheduled.notification.update');
    Route::post('/scheduled/notifications/{id}/toggle-pause', 'togglePause')->name('scheduled.notification.toggle');
    Route::post('/scheduled/notifications/{id}/send-now', 'sendNow')->name('scheduled.notification.send.now');
    Route::post('/scheduled/notifications/{id}/delete', 'destroy')->name('scheduled.notification.delete');
    Route::post('/admin/scheduled-notifications/dispatch-due', 'dispatchDueAjax')->name('scheduled.notification.dispatch.due');
});

Route::controller(RemembranceCalendarController::class)->middleware(['checkUserRole', 'auth'])->group(function () {
    Route::get('/remembrance/calendar', 'index')->name('remembrance.calendar');
    Route::post('/remembrance/calendar/bulk-schedule', 'bulkSchedule')->name('remembrance.calendar.bulk');
    Route::post('/remembrance/calendar/clear-month', 'clearMonthSchedule')->name('remembrance.calendar.clear.month');
});

Route::controller(AiAgentController::class)->middleware(['checkUserRole', 'auth'])->group(function () {
    Route::get('/ai-agent/studio', 'studio')->name('ai.agent.studio');
    Route::post('/ai-agent/simulate', 'simulateAsk')->name('ai.agent.simulate');
    Route::post('/ai-agent/test-gemini', 'testGeminiConnection')->name('ai.agent.test.gemini');
    Route::post('/ai-agent/settings', 'updateSettings')->name('ai.agent.settings.save');
    Route::post('/ai-agent/knowledge', 'storeKnowledge')->name('ai.agent.knowledge.store');
    Route::post('/ai-agent/knowledge/{id}/toggle', 'toggleKnowledge')->name('ai.agent.knowledge.toggle');
    Route::post('/ai-agent/knowledge/{id}/delete', 'deleteKnowledge')->name('ai.agent.knowledge.delete');
    Route::post('/ai-agent/logs/clear', 'clearLogs')->name('ai.agent.logs.clear');
});





require __DIR__.'/auth.php';
