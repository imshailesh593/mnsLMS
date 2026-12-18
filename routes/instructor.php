<?php

use App\Http\Controllers\frontend\LanguageController;
use App\Http\Controllers\instructor\BlogController;
use App\Http\Controllers\instructor\BootcampController;
use App\Http\Controllers\instructor\BootcampLiveClassController;
use App\Http\Controllers\instructor\BootcampModuleController;
use App\Http\Controllers\instructor\BootcampResourceController;
use App\Http\Controllers\instructor\CourseController;
use App\Http\Controllers\instructor\DashboardController;
use App\Http\Controllers\instructor\LessonController;
use App\Http\Controllers\instructor\MyProfileController;
use App\Http\Controllers\instructor\PayoutController;
use App\Http\Controllers\instructor\PayoutSettingsController;
use App\Http\Controllers\instructor\QuestionController;
use App\Http\Controllers\instructor\QuizController;
use App\Http\Controllers\instructor\SalesReportController;
use App\Http\Controllers\instructor\SectionController;
use App\Http\Controllers\instructor\TeamTrainingController;
use App\Http\Controllers\instructor\OpenAiController;
use App\Http\Controllers\instructor\TutorBookingController;
use App\Http\Controllers\instructor\LiveClassController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\instructor\ScheduleController;
use App\Http\Controllers\Admin\CategoryController;
// use App\Http\Controllers\instructor\SupportTicketControllers;
use App\Http\Controllers\Admin\SupportTicketControllers;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
 */

Route::name('instructor.')->prefix('instructor')->middleware(['instructor'])->group(function () {
    // dashboard
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('categories', [CategoryController::class, 'index'])->name('categories');

    // Courses route
    Route::controller(CourseController::class)->group(function () {
        Route::get('courses', 'index')->name('courses');
        Route::get('course/create', 'create')->name('course.create');
        Route::post('course/store', 'store')->name('course.store');
        Route::get('course/edit/{id}', 'edit')->name('course.edit')->middleware('instructor.owns:course,id');
        Route::post('course/update/{id}', 'update')->name('course.update')->middleware('instructor.owns:course,id');
        Route::get('course/duplicate/{id}', 'duplicate')->name('course.duplicate')->middleware('instructor.owns:course,id');
        Route::get('course/delete/{id}', 'delete')->name('course.delete')->middleware('instructor.owns:course,id');
        Route::get('course/draft/{id}', 'draft')->name('course.draft')->middleware('instructor.owns:course,id');
        Route::get('course/status/{type}/{id}', 'status')->name('course.status')->middleware('instructor.owns:course,id');

    });


     // Batches
    Route::get('batches', [CourseController::class, 'batches'])->name('batches');
    Route::get('batches/create', [CourseController::class, 'batches_create'])->name('batches.create');
    Route::post('batches/store', [CourseController::class, 'batches_store'])->name('batches.store')->middleware('instructor.owns:course,course_id');
    Route::any('batches/edit/{id}', [CourseController::class, 'batches_edit'])->name('batches.edit')->middleware('instructor.owns:batch,id');
    Route::post('batches/update', [CourseController::class, 'batches_update'])->name('batches.update')->middleware('instructor.owns:batch,id');
    Route::any('batches/delete/{id}', [CourseController::class, 'batches_delete'])->name('batches.delete')->middleware('instructor.owns:batch,id');
    
    
    // Classes
    Route::get('classes', [CourseController::class, 'classes'])->name('classes');
    Route::get('classes/create', [CourseController::class, 'classes_create'])->name('classes.create');
    Route::post('classes/store', [CourseController::class, 'classes_store'])->name('classes.store')->middleware('instructor.owns:course,course_id');
    Route::any('classes/edit/{id}', [CourseController::class, 'classes_edit'])->name('classes.edit')->middleware('instructor.owns:batch,id');
    Route::post('classes/update', [CourseController::class, 'classes_update'])->name('classes.update')->middleware('instructor.owns:batch,id');
    Route::any('classes/delete/{id}', [CourseController::class, 'classes_delete'])->name('classes.delete')->middleware('instructor.owns:batch,id');
    
    // Support ticket
    Route::get('support-tickets', [CourseController::class, 'index2'])->name('support_tickets');
    Route::get('support-ticket/create', [CourseController::class, 'create2'])->name('tickets.create');
    Route::post('support-ticket/store', [CourseController::class, 'store2'])->name('tickets.store');
    Route::any('support-ticket/edit/{id}', [CourseController::class, 'edit2'])->name('tickets.edit')->middleware('instructor.owns:ticket,id');
    Route::post('support-ticket/update/{id}', [CourseController::class, 'update2'])->name('tickets.update')->middleware('instructor.owns:ticket,id');
    Route::any('support-ticket/delete/{id}', [CourseController::class, 'destroy2'])->name('tickets.delete')->middleware('instructor.owns:ticket,id');
    Route::post('/support-tickets/reply', [CourseController::class,'reply2'])->name('tickets.reply');
    Route::get('/support-tickets/ajax', [CourseController::class, 'ajax2'])->name('tickets.ajax');
    Route::post('/course-upload-video', [CourseController::class, 'course_video_upload'])
    ->name('course_video.upload');

    
    
    
    // Route::middleware('auth')->group(function(){

    //     Route::get('/my-tickets', [UserTicketController::class,'index'])->name('user.tickets');
    //     Route::get('/my-tickets/create', [UserTicketController::class,'create']);
    //     Route::post('/my-tickets/store', [UserTicketController::class,'store']);
    //     Route::get('/my-tickets/view/{id}', [UserTicketController::class,'show']);
    //     Route::post('/my-tickets/reply', [UserTicketController::class,'reply'])->name('user.ticket.reply');

    // });

    
    
    
        // course enrolment route
    Route::get('enrolled_students', [CourseController::class, 'enrolled_students'])->name('enrolled_students');
    Route::get('instructor/enrolled-students/ajax', [CourseController::class, 'enrolled_students_ajax'])
    ->name('enrolled_students_ajax');
    
    Route::get('enroll_history_teachers/edit/{id}', [CourseController::class, 'enroll_history_teachers_edit'])->name('enroll_teachers.history.edit');
    Route::get('/instructor/get-course-details', [CourseController::class, 'getCourseDetails'])->name('getCourseDetails');
    Route::post('update/teachers', [CourseController::class, 'teachers_update'])->name('teachers.update2');

    // Route::get('enroll_history', 'enroll_history')->name('enroll.history');
        // Route::get('enroll_history/delete/{id}', 'enroll_history_delete')->name('enroll.history.delete');
        // Route::get('enroll_student', 'student_enrol')->name('student.enroll');
        // Route::get('get/students', 'student_get')->name('student.get');
        // Route::post('post/students', 'student_post')->name('student.post');
        


    // Appointments
    Route::get('appointments', [CourseController::class, 'appointments'])->name('appointments');
    
    Route::get('appointments/create', [CourseController::class, 'appointments_create'])->name('appointments.create');

    Route::post('appointments/store', [CourseController::class, 'appointments_store'])->name('appointments.store');

    Route::any('appointments/edit/{id}', [CourseController::class, 'appointments_edit'])->name('appointments_edit.edit')->middleware('instructor.owns:appointment,id');

    Route::post('appointments/update', [CourseController::class, 'appointments_update'])->name('appointments_edit.update')->middleware('instructor.owns:appointment,id');

    Route::any('appointments/delete/{id}', [CourseController::class, 'appointments_delete'])->name('appointments.delete')->middleware('instructor.owns:appointment,id');

    Route::post('/appointment', [CourseController::class, 'appointment_store'])->name('appointment_store');

    Route::post('/check-availibility', [CourseController::class, 'check_availibility'])->name('check_availibility');

    Route::get('/appointments-approved/{id}', [CourseController::class, 'appointments_approved'])->name('appointments_approved.approved')->middleware('instructor.owns:appointment,id');

    Route::get('/appointments-reject/{id}', [CourseController::class, 'appointments_reject'])->name('appointments_reject.reject')->middleware('instructor.owns:appointment,id');
    



    // Schedules

    Route::get('/manage-schedule', [CourseController::class, 'manage_schedule'])->name('manage_schedule');

    Route::get('/create-schedule', [CourseController::class, 'create_schedule'])->name('schedule.create');

    Route::post('/schedule-store', [CourseController::class, 'teacher_schedule_store'])->name('teacher_schedule_store');

    Route::get('/schedule-edit/{id}', [TutorBookingController::class, 'schedule_edit'])->name('schedule_edit')->middleware('instructor.owns:tutorsched,id');

    Route::post('/schedule-update/{id}', [TutorBookingController::class, 'schedule_update'])->name('schedule_update')->middleware('instructor.owns:tutorsched,id');

    Route::any('/schedule-delete/{id}', [TutorBookingController::class, 'schedule_delete'])->name('schedule_delete')->middleware('instructor.owns:tutorsched,id');
    
    Route::get('/teacher-create-schedule', [CourseController::class, 'teacher_create_schedule'])->name('teacher_create_schedule');
    Route::get('/teacher-schedule', [CourseController::class, 'teacher_manage_schedule'])->name('teacher_manage_schedule');
    
    Route::get('/teacher-schedule/edit-record/{id}', [CourseController::class, 'teacher_editrecord_schedule'])->name('teacher_editrecord_schedule')->middleware('instructor.owns:tsched,id');
    Route::get('/teacher-schedule/delete-record/{id}', [CourseController::class, 'teacher_deleterecord_schedule'])->name('teacher_deleterecord_schedule')->middleware('instructor.owns:tsched,id');
    Route::post('/schedule-updaterecord', [CourseController::class, 'teacher_schedule_updaterecord'])->name('teacher_schedule_updaterecord')->middleware('instructor.owns:tsched,id');
    
    Route::post('/instructor/save-schedule', [CourseController::class, 'saveSchedule'])->name('save_schedule');
    Route::get('/instructor/schedules/filter', [CourseController::class, 'filterSchedules'])->name('schedules.filter');
 
    Route::post('/instructor/get-existing-schedules', [CourseController::class, 'getExistingSchedules'])
    ->name('get_existing_schedules');

    Route::get('/instructor/get-calendar-schedules', [CourseController::class, 'getCalendarSchedules'])->name('get_calendar_schedules');

    

// (removed: abandoned ScheduleController duplicate — views/schema never existed; use the CourseController schedule routes above)

  
    

    // Meetings

    Route::get('/start-meeting/{id}', [CourseController::class, 'start_meeting'])->name('start_meeting')->middleware('instructor.owns:meeting,id');

    Route::get('meetings', [CourseController::class, 'manage_meetings'])->name('meetings');
    Route::get('meetings/create', [CourseController::class, 'meetings_create'])->name('meetings.create');
    Route::post('meetings/store', [CourseController::class, 'meetings_store'])->name('meetings.store');
    Route::any('meetings/edit/{id}', [CourseController::class, 'meetings_edit'])->name('meetings.edit')->middleware('instructor.owns:meeting,id');
    Route::post('meetings/update', [CourseController::class, 'meetings_update'])->name('meetings.update')->middleware('instructor.owns:meeting,id');
    Route::any('meetings/delete/{id}', [CourseController::class, 'meetings_delete'])->name('meetings.delete')->middleware('instructor.owns:meeting,id');
    Route::post('/course-upload-thumbnails', [CourseController::class, 'course_thumbnails_upload'])
    ->name('course_thumbnails_upload');

    

    //Section route
    Route::controller(SectionController::class)->group(function () {
        Route::post('section/store', 'store')->name('section.store')->middleware('instructor.owns:course,course_id');
        Route::post('section/update', 'update')->name('section.update')->middleware('instructor.owns:section,section_id');
        Route::get('section/delete/{id}', 'delete')->name('section.delete')->middleware('instructor.owns:section,id');
        Route::post('section/sort', 'sort')->name('section.sort')->middleware('instructor.owns:section,json:itemJSON');
    });

    // Lesson route
    Route::controller(LessonController::class)->group(function () {
        Route::post('lesson/store', 'store')->name('lesson.store')->middleware('instructor.owns:course,course_id');
        Route::post('lesson/update', 'update')->name('lesson.update')->middleware('instructor.owns:lesson,id');
        Route::get('lesson/delete/{id}', 'delete')->name('lesson.delete')->middleware('instructor.owns:lesson,id');
        Route::post('lesson/sort', 'sort')->name('lesson.sort')->middleware('instructor.owns:lesson,json:itemJSON');
    });

    // course quiz
    Route::controller(QuizController::class)->group(function () {
        Route::post('course/quiz/store', 'store')->name('course.quiz.store')->middleware('instructor.owns:section,section');
        Route::post('course/quiz/update/{id}', 'update')->name('course.quiz.update')->middleware('instructor.owns:quiz,id');
        Route::get('quiz/participant/result', 'result')->name('quiz.participant.result');
        Route::get('quiz/result/preview', 'result_preview')->name('quiz.result.preview');
    });

    // question route
    Route::controller(QuestionController::class)->group(function () {
        Route::post('course/question/store', 'store')->name('course.question.store')->middleware('instructor.owns:quiz,quiz_id');
        Route::get('course/question/delete/{id}', 'delete')->name('course.question.delete')->middleware('instructor.owns:question,id');
        Route::post('course/question/update/{id}', 'update')->name('course.question.update')->middleware('instructor.owns:question,id');
        Route::get('course/question/sort/', 'sort')->name('course.question.sort')->middleware('instructor.owns:question,json:itemJSON');

        Route::get('load/question/type/', 'load_type')->name('load.question.type');
    });

    // blog route
    Route::controller(BlogController::class)->middleware('instructorBlogPermission')->group(function () {
        Route::get('blogs', 'index')->name('blogs');
        Route::get('blog/create', 'create')->name('blog.create');
        Route::post('blog/store', 'store')->name('blog.store');
        Route::get('blog/edit/{id}', 'edit')->name('blog.edit');
        Route::post('blog/update/{id}', 'update')->name('blog.update');
        Route::get('blog/delete/{id}', 'delete')->name('blog.delete');
        Route::get('blog/pending', 'pending')->name('blog.pending');
    });

    // sales report
    Route::controller(SalesReportController::class)->group(function () {
        Route::get('sales-report', 'index')->name('sales.report');
    });
    //Open Ai 
    Route::controller(OpenAiController::class)->group(function () {
        Route::post('open-ai/generate', 'generate')->name('open.ai.generate');
    });

    // payout route
    Route::controller(PayoutController::class)->group(function () {
        Route::get('payout-reports', 'index')->name('payout.reports');
        Route::any('payout/request', 'store')->name('payout.request');
        Route::get('payout/request/delete/{id}', 'delete')->name('payout.delete');
        Route::get('payout_report_withdrawal', 'payout_report_withdrawal')->name('payout_report_withdrawal');
    });

    //payout setting
    Route::controller(PayoutSettingsController::class)->group(function () {
        Route::get('payout_setting', 'payout_setting')->name('payout.setting');
        Route::post('payout_setting/store', 'payout_setting_store')->name('payout.setting.store');
    });

    //manage profile
    Route::controller(MyProfileController::class)->group(function () {
        Route::get('manage_profile', 'manage_profile')->name('manage.profile');
        Route::post('manage_profile/update', 'manage_profile_update')->name('manage.profile.update');

        Route::get('manage_resume', 'manage_resume')->name('manage.resume');
        Route::post('resume/education-add', 'education_add')->name('manage.education_add');
        Route::post('resume/education-update/{index}', 'education_update')->name('manage.education_update');
        Route::get('resume/education-remove/{index}', 'education_remove')->name('manage.education.remove');
    });

    // bootcamp
    Route::controller(BootcampController::class)->group(function () {
        Route::get('bootcamps/', 'index')->name('bootcamps');
        Route::get('bootcamp/create', 'create')->name('bootcamp.create');
        Route::get('bootcamp/edit/{id}', 'edit')->name('bootcamp.edit')->middleware('instructor.owns:bootcamp,id');
        Route::post('bootcamp/store', 'store')->name('bootcamp.store');
        Route::get('bootcamp/delete/{id}', 'delete')->name('bootcamp.delete')->middleware('instructor.owns:bootcamp,id');
        Route::post('bootcamp/update/{id}', 'update')->name('bootcamp.update')->middleware('instructor.owns:bootcamp,id');
        Route::get('bootcamp/status/{id}', 'status')->name('bootcamp.status')->middleware('instructor.owns:bootcamp,id');
        Route::get('bootcamp/duplicate/{id}', 'duplicate')->name('bootcamp.duplicate')->middleware('instructor.owns:bootcamp,id');
        Route::get('bootcamp/purchase/history/', 'purchase_history')->name('bootcamp.purchase.history');
        Route::get('bootcamp/purchase/invoice/{id}', 'invoice')->name('bootcamp.purchase.invoice');
    });

    // bootcamp module
    Route::controller(BootcampModuleController::class)->group(function () {
        Route::post('bootcamp/module/store', 'store')->name('bootcamp.module.store')->middleware('instructor.owns:bootcamp,bootcamp_id');
        Route::get('bootcamp/module/delete/{id}', 'delete')->name('bootcamp.module.delete')->middleware('instructor.owns:module,id');
        Route::post('bootcamp/module/update/{id}', 'update')->name('bootcamp.module.update')->middleware('instructor.owns:module,id');
        Route::get('bootcamp/module/sort', 'sort')->name('bootcamp.module.sort')->middleware('instructor.owns:module,json:itemJSON');
    });

    // bootcamp live class
    Route::controller(BootcampLiveClassController::class)->group(function () {
        Route::post('bootcamp/live-class/store', 'store')->name('bootcamp.live.class.store')->middleware('instructor.owns:module,module_id');
        Route::get('bootcamp/live-class/delete/{id}', 'delete')->name('bootcamp.live.class.delete')->middleware('instructor.owns:bclass,id');
        Route::post('bootcamp/live-class/update/{id}', 'update')->name('bootcamp.live.class.update')->middleware('instructor.owns:bclass,id');
        Route::get('bootcamp/live-class/sort', 'sort')->name('bootcamp.live.class.sort')->middleware('instructor.owns:bclass,json:itemJSON');

        Route::get('bootcamp/live/class/join/{topic}', 'join_class')->name('bootcamp.live.class.join');
        Route::get('bootcamp/live/class/end/{id}', 'stop_class')->name('bootcamp.class.end')->middleware('instructor.owns:bclass,id');
    });

    // bootcamp resource
    Route::controller(BootcampResourceController::class)->group(function () {
        Route::post('bootcamp/resource/store', 'store')->name('bootcamp.resource.store')->middleware('instructor.owns:module,module_id');
        Route::get('bootcamp/resource/delete/{id}', 'delete')->name('bootcamp.resource.delete')->middleware('instructor.owns:bresource,id');
        Route::get('bootcamp/resource/download/{id}', 'download')->name('bootcamp.resource.download')->middleware('instructor.owns:bresource,id');
    });

    // team training
    Route::controller(TeamTrainingController::class)->group(function () {
        Route::get('team-packages', 'index')->name('team.packages');
        Route::view('team-packages/create', 'instructor.team_training.create')->name('team.packages.create');
        Route::post('team-packages/store', 'store')->name('team.packages.store');
        Route::get('team-packages/purchase/history', 'purchase_history')->name('team.packages.purchase.history');

        Route::middleware(['record.exists:team_training_packages,id,user_id'])->group(function () {
            Route::get('team-packages/edit/{id}', 'edit')->name('team.packages.edit');
            Route::post('team-packages/update/{id}', 'update')->name('team.packages.update');
            Route::get('team-packages/delete/{id}', 'delete')->name('team.packages.delete');
            Route::get('team-packages/duplicate/{id}', 'duplicate')->name('team.packages.duplicate');
            Route::get('team-packages/toggle-status/{id}', 'toggle_status')->name('team.toggle.status');
            Route::get('team-packages/purchase/invoice/{id}', 'invoice')->name('team.packages.purchase.invoice');
        });

        Route::get('get-courses-by-privacy/', 'get_courses')->name('get.courses.by.privacy');
        Route::get('get-courses-price/', 'get_course_price')->name('get.course.price');
    });

    // tutor booking
    Route::controller(TutorBookingController::class)->group(function () {
        
        Route::get('tutor-booking/my-subjects', 'my_subjects')->name('my_subjects');
        Route::get('tutor-booking/my-subject/create', 'my_subject_add')->name('my_subject_add');
        Route::post('tutor-booking/my-subject/store', 'my_subject_store')->name('my_subject_store');
        Route::get('tutor-booking/my-subject/edit', 'my_subject_edit')->name('my_subject_edit');
        Route::post('tutor-booking/my-subject/update/{id}', 'my_subject_update')->name('my_subject_update')->middleware('instructor.owns:tcanteach,id');
        Route::get('tutor-booking/my-subject/delete/{id}', 'my_subject_delete')->name('my_subject_delete')->middleware('instructor.owns:tcanteach,id');
        Route::get('tutor-booking/my-subject/delete-category/{id}', 'my_subject_category_delete')->name('my_subject_category_delete');

        Route::get('tutor-booking/manage-schedules', 'manage_schedules')->name('manage_schedules');
        Route::get('tutor-booking/manage-schedules-by-date/{date}', 'manage_schedules_by_date')->name('manage_schedules_by_date');
        Route::get('tutor-booking/schedule/edit/{id}', 'schedule_edit')->name('tutor_booking.schedule_edit')->middleware('instructor.owns:tutorsched,id');
        Route::post('tutor-booking/schedule/update/{id}', 'schedule_update')->name('tutor_booking.schedule_update')->middleware('instructor.owns:tutorsched,id');
        Route::get('tutor-booking/schedule/delete/{id}', 'schedule_delete')->name('tutor_booking.schedule_delete')->middleware('instructor.owns:tutorsched,id');
        Route::get('tutor-booking/schedule-add', 'add_schedule')->name('add_schedule');
        Route::post('tutor-booking/schedule/store', 'schedule_store')->name('schedule_store');

        Route::get('tutor_booking/tutor-booking-list', 'tutor_booking_list')->name('tutor_booking_list');
        Route::get('tutor_booking/tution-class/join/{booking_id}', 'join_class')->name('tution_class.join');

        Route::get('get-subject-by-category-id/', 'subject_by_category_id')->name('get.subject_by_category_id');
    });

    Route::controller(LiveClassController::class)->group(function () {
        Route::post('live-class/store/{course_id}', 'live_class_store')->name('live.class.store')->middleware('instructor.owns:course,course_id');
        Route::post('live-class/update/{id}', 'live_class_update')->name('live.class.update')->middleware('instructor.owns:liveclass,id');
        Route::get('live-class/delete/{id}', 'live_class_delete')->name('live.class.delete')->middleware('instructor.owns:liveclass,id');

        Route::get('live-class/start/{id}', 'live_class_start')->name('live.class.start')->middleware('instructor.owns:liveclass,id');

        Route::get('live-class/settings', 'live_class_settings')->name('live.class.settings');
        Route::post('live-class/settings/update', 'update_live_class_settings')->name('live.class.settings.update');
    });

});

Route::get('instructor/select-language/{language}', [LanguageController::class, 'select_lng'])->name('instructor.select.language');
