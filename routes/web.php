<?php

use App\Http\Controllers\CommonController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\ModalController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\frontend\HomeController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\RazorpayWebhookController;
use App\Http\Controllers\MobileWebController;
use App\Http\Controllers\student\QuizController as StudentQuizController;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use App\Models\User;
use App\Http\Controllers\student\MyCoursesController;
use App\Http\Controllers\student\PurchaseController;




// Razorpay webhook (no auth, no CSRF — verified by signature)
Route::post('/webhook/razorpay', [RazorpayWebhookController::class, 'handle'])
    ->middleware('web')
    ->name('webhook.razorpay');

// Mobile app -> website handoff (one-time nonce, 90s, session login)
Route::get('/m/h/{nonce}', [MobileWebController::class, 'handoff'])->middleware('throttle:30,1')->where('nonce', '[A-Za-z0-9]{64}')->name('mobile.handoff');
Route::middleware(['auth'])->prefix('m')->group(function () {
    Route::get('lesson/{id}', [MobileWebController::class, 'lesson'])->whereNumber('id')->name('mobile.lesson');
    Route::get('quiz/{id}', [MobileWebController::class, 'quiz'])->whereNumber('id')->name('mobile.quiz');
    Route::get('file/{id}', [MobileWebController::class, 'file'])->whereNumber('id')->name('mobile.file');
    Route::post('quiz/{id}/submit', [StudentQuizController::class, 'quiz_submit'])->whereNumber('id')->name('mobile.quiz.submit');
});

Route::get('/m/media/{lesson}/{user}', [MobileWebController::class, 'media'])->middleware(['signed', 'throttle:120,1'])->whereNumber(['lesson', 'user'])->name('mobile.media');

//Cache clear route
Route::get('/clear-cache', function () {
    Artisan::call('cache:clear');
    Artisan::call('config:clear');
    Artisan::call('route:clear');
    Artisan::call('view:clear');
    Cache::flush();

    return 'Application cache cleared';
})->middleware(['auth', 'admin']);




Route::get('home/switch/{id}', [HomeController::class, 'homepage_switcher'])->name('home.switch');
Route::get('purchase-history', [MyCoursesController::class, 'purchase_history'])->middleware(['auth'])->name('purchase_history');
Route::get('purchase-history/invoice/{id}', [MyCoursesController::class, 'purchase_history_invoice'])->middleware(['auth'])->name('purchase_history.invoice');



//Redirect route
Route::get('/dashboard', function () {
    if (auth()->user()->role == 'admin') {
        return redirect(route('admin.dashboard'));
    }elseif(auth()->user()->role == 'student'){
        return redirect(route('my.courses'));
    } else {
        return redirect(route('home'));
    }
})->middleware(['auth', 'verified'])->name('dashboard');

//Common modal route
Route::get('modal/{view_path}', [ModalController::class, 'common_view_function'])->where('view_path', '[A-Za-z0-9_.\-]+')->name('modal');
Route::any('get-video-details/{url?}', [CommonController::class, 'get_video_details'])->name('get.video.details');
Route::get('view/{path}', [CommonController::class, 'rendered_view'])->where('path', '[A-Za-z0-9_.\-]+')->name('view');

Route::get('closed_back_to_mobile_ber', function () {
    session()->forget('app_url');
    return redirect()->back();
})->name('closed_back_to_mobile_ber');

//Mobile payment redirect
// removed: web_redirect_to_pay_fee (credentials in URL)


Route::get('/admin/get-batch-details/{id}', function ($id) {
    $batch = DB::table('batches')->where('id', $id)->first();
    if ($batch) {
        return response()->json(['success' => true, 'data' => $batch]);
    } else {
        return response()->json(['success' => false]);
    }
})->middleware(['auth', 'admin']);


// Removed: /user-verify-email/{user_id} — was an IDOR allowing account takeover.
// Email verification now uses Laravel's signed verification.verify route.


//Installation routes
Route::controller(InstallController::class)->group(function () {
    Route::get('/install_ended', 'index');
    Route::get('install/step0', 'step0')->name('step0');
    Route::get('install/step1', 'step1')->name('step1');
    Route::get('install/step2', 'step2')->name('step2');
    Route::any('install/step3', 'step3')->name('step3');
    Route::get('install/step4', 'step4')->name('step4');
    Route::get('install/step4/{confirm_import}', 'confirmImport')->name('step4.confirm_import');
    Route::get('install/install', 'confirmInstall')->name('confirm_install');
    Route::post('install/validate', 'validatePurchaseCode')->name('install.validate');
    Route::any('install/finalizing_setup', 'finalizingSetup')->name('finalizing_setup');
    Route::get('install/success', 'success')->name('success');
});
//Installation routes