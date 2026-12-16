<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\frontend\CourseController;
use App\Http\Controllers\ApiController;
use App\Http\Controllers\MobileApiController;


/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('/login', [ApiController::class, 'login'])->middleware('throttle:auth');
Route::post('/signup', [ApiController::class, 'signup'])->middleware('throttle:auth');
Route::post('/forgot_password', [ApiController::class, 'forgot_password'])->middleware('throttle:auth');

// Email + new-device verification (code based, rate limited)
Route::post('/verify_email_address', [MobileApiController::class, 'verify_email_address'])->middleware('throttle:auth');
Route::post('/resend_verification_code', [MobileApiController::class, 'resend_verification_code'])->middleware('throttle:auth');
Route::post('/new_login_confirmation/submit', [MobileApiController::class, 'new_login_confirmation_submit'])->middleware('throttle:auth');
Route::post('/new_login_confirmation/resend', [MobileApiController::class, 'new_login_confirmation_resend'])->middleware('throttle:auth');

// Public catalog & app configuration endpoints (accessible to guests and authenticated users)
Route::get('/system_settings', [ApiController::class, 'system_settings']);
Route::get('/app_logo', [ApiController::class, 'app_logo']);
Route::get('/addon_status', [ApiController::class, 'addon_status']);
Route::get('/top_courses/{top_course_id?}', [ApiController::class, 'top_courses']);
Route::get('/all_categories', [ApiController::class, 'all_categories']);
Route::get('/categories/{category_id?}', [ApiController::class, 'categories']);
Route::get('/category_details', [ApiController::class, 'category_details']);
Route::get('/sub_categories/{id?}', [ApiController::class, 'sub_categories']);
Route::get('/category_wise_course', [ApiController::class, 'category_wise_course']);
Route::get('/category_subcategory_wise_course', [ApiController::class, 'category_subcategory_wise_course']);
Route::get('/filter_course', [ApiController::class, 'filter_course']);
Route::get('/languages', [ApiController::class, 'languages']);
Route::get('/courses_by_search_string', [ApiController::class, 'courses_by_search_string']);
Route::get('/course_details_by_id', [ApiController::class, 'course_details_by_id']);
Route::get('/bundles/{limit?}', [ApiController::class, 'bundles']);
Route::get('/bundle_courses/{id?}', [ApiController::class, 'bundle_courses']);

// Authenticated endpoints (support both Sanctum Bearer token and mobile auth_token query/body param)
Route::group([], function () {
    Route::get('/userdata', [ApiController::class, 'userdata']);
    Route::post('/upload_user_image', [ApiController::class, 'upload_user_image']);
    Route::get('/my_wishlist', [ApiController::class, 'my_wishlist']);
    Route::get('/toggle_wishlist_items', [ApiController::class, 'toggle_wishlist_items']);
    Route::get('/my_courses', [ApiController::class, 'my_courses']);
    Route::get('/my_bundles', [ApiController::class, 'my_bundles']);
    Route::get('/sections', [ApiController::class, 'sections']);
    Route::post('/update_password', [ApiController::class, 'update_password']);
    Route::post('/update_userdata', [ApiController::class, 'update_userdata']);
    Route::post('/account_disable', [MobileApiController::class, 'account_disable'])->middleware('throttle:auth');
    Route::get('/cart_list', [ApiController::class, 'cart_list']);
    Route::get('/toggle_cart_items', [ApiController::class, 'toggle_cart_items']);
    Route::get('/save_course_progress', [ApiController::class, 'save_course_progress']);
    Route::post('/update_watch_history/{token?}', [ApiController::class, 'update_watch_history']);
    Route::post('/logout', [ApiController::class, 'logout']);

    // One-time handoff to the website (checkout, lesson/quiz webviews, protected files)
    Route::post('/media_link', [MobileApiController::class, 'media_link'])->middleware('throttle:60,1');
    Route::post('/handoff', [MobileApiController::class, 'handoff'])->middleware('throttle:20,1');
    // Mock test results (read-only; tests themselves run in the web view)
    Route::get('/exam_catalogue', [\App\Http\Controllers\ExamApiController::class, 'catalogue'])->middleware('throttle:60,1');
    Route::get('/exam_results', [\App\Http\Controllers\ExamApiController::class, 'results'])->middleware('throttle:60,1');
    Route::get('/exam_results/{attempt}', [\App\Http\Controllers\ExamApiController::class, 'result'])->middleware('throttle:60,1')->whereNumber('attempt');
    Route::post('/add_questions_reply/{question_id}', [MobileApiController::class, 'add_questions_reply']);
    Route::get('/my_bundle_course_details/{bundle_id}/{course_id}', fn() => response()->json([]));

    // Zoom live class
    Route::get('zoom/meetings', [ApiController::class, 'live_class_schedules']);
    Route::get('zoom_live_class', [ApiController::class, 'live_class_schedules']);

    Route::get('payment/{token}', [ApiController::class, 'payment']);

    Route::get('free_course_enroll/{course_id}', [ApiController::class, 'free_course_enroll']);
    Route::get('enroll_free_course', [ApiController::class, 'enroll_free_course']);

    Route::get('cart_tools', [ApiController::class, 'cart_tools']);

    // Forum compatibility endpoints
    Route::get('/forum_questions/{token}/{course_id}/{page?}', [ApiController::class, 'forum_questions']);
    Route::get('/search_forum_questions/{token}/{course_id}', [ApiController::class, 'search_forum_questions']);
    Route::post('/forum_add_questions/{course_id}', [ApiController::class, 'forum_add_questions']);
    Route::get('/forum_child_questions/{question_id}', [ApiController::class, 'forum_child_questions']);
    Route::get('/forum_question_vote/{question_id}/{token?}', [ApiController::class, 'forum_question_vote']);
    Route::get('/forum_question_delete/{question_id}/{token?}', [ApiController::class, 'forum_question_delete']);
});

