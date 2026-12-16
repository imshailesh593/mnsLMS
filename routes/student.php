<?php

use App\Http\Controllers\frontend\HomeController;
use App\Http\Controllers\student\BecomeInstructorController;
use App\Http\Controllers\student\BlogCommentController;
use App\Http\Controllers\student\BlogController;
use App\Http\Controllers\student\BootcampPurchaseController;
use App\Http\Controllers\student\CartController;
use App\Http\Controllers\student\InvoiceController;
use App\Http\Controllers\student\LiveClassController;
use App\Http\Controllers\student\MessageController;
use App\Http\Controllers\student\MyBootcampsController;
use App\Http\Controllers\student\MyCoursesController;
use App\Http\Controllers\student\MyProfileController;
use App\Http\Controllers\student\MyTeamPackageController;
use App\Http\Controllers\student\OfflinePaymentController;
use App\Http\Controllers\student\PurchaseController;
use App\Http\Controllers\student\QuizController;
use App\Http\Controllers\student\ReviewController;
use App\Http\Controllers\student\WishListController;
use App\Http\Controllers\student\TutorBookingController;
use Illuminate\Support\Facades\Route; 
use App\Http\Controllers\instructor\CourseController;





Route::middleware(['auth'])->group(function () {
    // my profile routes
    Route::controller(MyProfileController::class)->group(function () {
        Route::get('my-profile', 'index')->name('my.profile');
        Route::post('my-profile/update/{user_id}', 'update')->name('update.profile');
        Route::post('update-profile-picture', 'update_profile_picture')->name('update.profile.picture');
        Route::get('child-details', 'child_details')->name('child_details');
        Route::get('child-courses-details', 'child_courses_details')->name('child_courses_details');
    });



     // Appointments

    Route::get('/parent-appointments', [MyProfileController::class, 'appointments'])->name('parent.appointments');

    Route::get('/student-appointments', [MyProfileController::class, 'appointments'])->name('student.appointments');
    
    Route::get('/parent-appointments/create', [MyProfileController::class, 'appointments_create'])->name('parent.appointments.create');

    Route::get('/student-appointments/create', [MyProfileController::class, 'appointments_create'])->name('student.appointments.create');

    Route::post('/parent-appointments/store', [MyProfileController::class, 'appointments_store'])->name('parent.appointments.store');

    Route::any('/parent-appointments/edit/{id}', [MyProfileController::class, 'appointments_edit'])->name('parent.appointments_edit.edit');

    Route::any('/student-appointments/edit/{id}', [MyProfileController::class, 'appointments_edit'])->name('student.appointments_edit.edit');

    Route::post('/parent-appointments/update', [MyProfileController::class, 'appointments_update'])->name('parent.appointments_edit.update');
    
    Route::put('/student/appointment/{id}', [MyProfileController::class, 'appointments_update'])->name('student.appointment_update');

    

    Route::any('/student-appointments/delete/{id}', [MyProfileController::class, 'appointments_delete'])->name('student.appointments.delete');

    Route::any('/parent-appointments/delete/{id}', [MyProfileController::class, 'appointments_delete'])->name('parent.appointments.delete');

    Route::post('/parent-appointment', [MyProfileController::class, 'appointment_store'])->name('parent.appointment_store');

    Route::post('/parent-check-availibility', [MyProfileController::class, 'parent_check_availibility'])->name('parent.check_availibility');

    Route::post('/appointment', [MyProfileController::class, 'appointment_store'])->name('student.appointment_store');
    
    Route::post('/student/get-teacher-schedules', [MyProfileController::class, 'getTeacherSchedules'])->name('student.get_teacher_schedules');
    Route::get('/students-appointments/fetch', [MyProfileController::class, 'getAppointments'])->name('student.appointments.fetch');

    
    
    // ================== Student Appointment Routes ==================
Route::middleware(['auth', 'student'])->group(function () {
    Route::post('/student/check-availability', [MyProfileController::class, 'getTeacherSchedules'])->name('student.check_availability');
});


 
    // Support ticket
    Route::get('support-tickets', [CourseController::class, 'index3'])->name('support_tickets');
    Route::get('support-ticket/create', [CourseController::class, 'create3'])->name('tickets.create');
    Route::post('support-ticket/store', [CourseController::class, 'store3'])->name('tickets.store');
    Route::any('support-ticket/edit/{id}', [CourseController::class, 'edit3'])->name('tickets.edit');
    Route::post('support-ticket/update/{id}', [CourseController::class, 'update3'])->name('tickets.update');
    Route::any('support-ticket/delete/{id}', [CourseController::class, 'destroy3'])->name('tickets.delete');
    Route::post('/support-tickets/reply', [CourseController::class,'reply3'])->name('tickets.reply');
    Route::get('/support-tickets/ajax', [CourseController::class, 'ajax3'])->name('tickets.ajax');

    



    // my wishlist routes
    Route::controller(WishListController::class)->group(function () {
        Route::get('wishlist', 'index')->name('wishlist');
        Route::get('toggleWishItem/{course_id?}', 'toggleWishItem')->name('toggleWishItem');
    });
 
    // my course routes
    Route::controller(MyCoursesController::class)->group(function () {
        Route::get('my-courses', 'index')->name('my.courses');
        Route::get('child-courses', 'index')->name('child.courses');
        Route::get('add-child', 'add_child')->name('add.child');
        Route::get('purchase-history', 'purchase_history')->name('parent.purchase_history');
        Route::post('/register-student', 'register_child')->name('register.student.submit');

        
    });

    // quiz routes
    Route::controller(QuizController::class)->group(function () {
        Route::post('quiz/submit/{id}', 'quiz_submit')->name('quiz.submit');
        Route::get('load/quiz/result/', 'load_result')->name('load.quiz.result');
        Route::get('load/quiz/questions/', 'load_questions')->name('load.quiz.questions');
    });

    // purchase routes
    Route::controller(PurchaseController::class)->group(function () {
        Route::get('purchase/course/{course_id}', 'purchase_course')->name('purchase.course');
        Route::post('payout', 'payout')->name('payout');
        Route::get('purchase-history', 'purchase_history')->name('purchase.history');
        Route::get('invoice/{id}', 'invoice')->name('student.invoice');
    });

    // cart routes
    Route::controller(CartController::class)->group(function () {
        Route::any('cart', 'index')->name('cart');
        Route::get('cart/store/{id}', 'store')->name('cart.store');
        Route::get('cart/delete/{id}', 'delete')->name('cart.delete');
    });

    // review routes
    Route::controller(ReviewController::class)->group(function () {
        Route::post('review/store', 'store')->name('review.store');
        Route::get('review/delete/{id}', 'delete')->name('review.delete');
        Route::post('review/update/{id}', 'update')->name('review.update');
        Route::get('review/like/{id}', 'like')->name('review.like');
        Route::get('review/dislike/{id}', 'dislike')->name('review.dislike');
    });

    // blog
    Route::controller(BlogController::class)->middleware('blog.visibility')->group(function () {
        Route::get('/blog-like', 'blog_like')->name('blog.like');
    });

    // blog comment
    Route::controller(BlogCommentController::class)->middleware('blog.visibility')->group(function () {
        Route::post('/blog/comment/store', 'store')->name('blog.comment.store');
        Route::get('/blog/comment/delete/{id}', 'delete')->name('blog.comment.delete');
        Route::post('/blog/comment/update/{id}', 'update')->name('blog.comment.update');
    });

    // message
    Route::controller(MessageController::class)->group(function () {
        Route::get('/message', 'index')->name('message');
        Route::post('/message/store', 'store')->name('message.store');
        Route::get('/message/fetch', 'fetch_message')->name('message.fetch');
        Route::post('/message/search/student', 'search_student')->name('search.student');
        Route::get('/message/inbox/{user_id}', 'inbox')->name('message.inbox');
    });

    // become instructor
    Route::controller(BecomeInstructorController::class)->group(function () {
        Route::get('/become-an-instructor', 'index')->name('become.instructor');
        Route::post('/become-an-instructor/store', 'store')->name('become.instructor.store');
    });

    // live class
    Route::controller(LiveClassController::class)->group(function () {
        Route::get('live-class/join/{id}', 'live_class_join')->name('live.class.join');
    });

    // my bootcamp routes
    Route::controller(MyBootcampsController::class)->group(function () {
        Route::get('my-bootcamps/', 'index')->name('my.bootcamps');
        Route::get('my-bootcamps/details/{slug?}', 'show')->name('my.bootcamp.details');
        Route::get('my-bootcamps/invoice/{id}', 'invoice')->name('my.bootcamp.invoice');
        Route::get('bootcamp/live/class/join/{topic}', 'join_class')->name('bootcamp.live.class.join');
        Route::get('bootcamp/resource/download/{id}', 'download')->name('bootcamp.resource.download');
        Route::get('bootcamp/resource/play/{file}', 'play')->name('bootcamp.resource.play');
    });

    // purchase bootcamp routes
    Route::controller(BootcampPurchaseController::class)->group(function () {
        Route::get('purchase/bootcamp/{id}', 'purchase')->name('purchase.bootcamp');
    });

    // my team packages
    Route::controller(MyTeamPackageController::class)->group(function () {
        Route::get('my-team-packages/', 'index')->name('my.team.packages');
        Route::get('my-team-packages/details/{slug}', 'show')->name('my.team.packages.details')
            ->middleware('record.exists:team_training_packages,slug');
        Route::get('my-team-packages/search/members/{package_id?}', 'search_members')->name('search.package.members');
        Route::get('my-team-packages/{action}/members', 'member_action')->name('my.team.packages.members.action');
        Route::get('purchase/team-package/{id}', 'purchase')->name('purchase.team.package');
        Route::get('my-team-packages/invoice/{id}', 'invoice')->name('team.package.invoice')
            ->middleware('record.exists:team_package_purchases,id');
    });

    // tutor booking
    Route::controller(TutorBookingController::class)->group(function () {
        Route::get('my-bookings', 'my_bookings')->name('my_bookings');
        Route::get('booking-invoice/{id}', 'booking_invoice')->name('booking_invoice');
        Route::get('purchase/schedule/{id}', 'purchase')->name('purchase_schedule');
        Route::get('my-bookings/tution-class/join/{booking_id}', 'join_class')->name('tution_class.join');

        Route::post('tutor-review', 'tutor_review')->name('tutor_review');
    });

});

//Certificate download
Route::get('certificate/{identifier}', [HomeController::class, 'download_certificate'])->name('certificate');

// offline payment
Route::post('payment/offline/store', [OfflinePaymentController::class, 'store'])->name('payment.offline.store');
