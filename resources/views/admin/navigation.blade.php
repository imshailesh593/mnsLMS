@php $current_route = Route::currentRouteName(); @endphp

<div class="sidebar-logo-area">
    <a href="{{ route('home') }}" class="sidebar-logos mns-side-brand">
        <img src="{{ asset('assets/frontend/default/image/mns-logo.png') }}" alt="MNS Institute">
        <span class="sidebar-logo-lg"><b>MNS Institute</b><small>{{ $current_route && str_starts_with($current_route, 'admin') ? get_phrase('Admin') : get_phrase('Instructor') }}</small></span>
    </a>
    <button class="sidebar-cross menu-toggler d-block d-lg-none">
        <span class="fi-rr-cross"></span>
    </button>
</div>
<h3 class="sidebar-title fs-12px px-30px pb-20px text-uppercase mt-4">{{ get_phrase('Main Menu') }}</h3>
<div class="sidebar-nav-area">
    <nav class="sidebar-nav">
        <ul class="px-14px pb-24px">

            @if (has_permission('admin.dashboard'))
                <li class="sidebar-first-li {{ $current_route == 'admin.dashboard' ? 'active' : '' }}">
                    <a href="{{ route('admin.dashboard') }}">
                        <span class="icon fi-rr-house-blank"></span>
                        <div class="text">
                            <span>{{ get_phrase('Dashboard') }}</span>
                        </div>
                    </a>
                </li>
            @endif

            @if (has_permission('admin.exam.index'))
                <li class="sidebar-first-li first-li-have-sub {{ str_starts_with((string) $current_route, 'admin.exam.') ? 'active showMenu' : '' }}">
                    <a href="javascript:void(0);">
                        <span class="icon fi fi-rr-edit"></span>
                        <div class="text">
                            <span>{{ get_phrase('Mock Tests') }}</span>
                        </div>
                    </a>
                    <ul class="first-sub-menu">
                        <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('IELTS / OET / PTE') }}</li>
                        <li class="sidebar-second-li {{ $current_route == 'admin.exam.index' ? 'active' : '' }}"><a href="{{ route('admin.exam.index') }}">{{ get_phrase('Tests') }}</a></li>
                        <li class="sidebar-second-li {{ $current_route == 'admin.exam.import.form' ? 'active' : '' }}"><a href="{{ route('admin.exam.import.form') }}">{{ get_phrase('Import test') }}</a></li>
                        <li class="sidebar-second-li {{ $current_route == 'admin.exam.series.create' ? 'active' : '' }}"><a href="{{ route('admin.exam.series.create') }}">{{ get_phrase('New series') }}</a></li>
                        <li class="sidebar-second-li {{ $current_route == 'admin.exam.bands' ? 'active' : '' }}"><a href="{{ route('admin.exam.bands') }}">{{ get_phrase('Band tables') }}</a></li>
                        <li class="first-sub-menu-title fs-14px mb-18px mt-2">{{ get_phrase('MCQ exams') }}</li>
                        <li class="sidebar-second-li {{ str_starts_with($current_route, 'admin.mcq.') ? 'active' : '' }}"><a href="{{ route('admin.mcq.index') }}">{{ get_phrase('MCQ exams') }}</a></li>
                        <li class="sidebar-second-li"><a href="{{ route('marking.queue') }}">{{ get_phrase('Marking queue') }}</a></li>
                    </ul>
                </li>
            @endif


      
            
            @if (has_permission('admin.teachers_permissions'))
                <li class="sidebar-first-li first-li-have-sub @if (
                    $current_route == 'admin.courses' ||
                        $current_route == 'admin.teachers_permissions' ||
                        $current_route == 'admin.students_permissions' ||
                        $current_route == 'admin.parents_permissions') active showMenu @endif">
                    <a href="javascript:void(0);">
                        <span class="icon fi fi-rr-e-learning"></span>
                        <div class="text">
                            <span>{{ get_phrase('Permissions') }}</span>
                        </div>
                    </a>
                    <ul class="first-sub-menu">
                        <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('Course') }}</li>
                        <li class="sidebar-second-li @if ($current_route == 'admin.teachers_permissions' || $current_route == 'admin.teachers_permissions') active @endif">
                            <a href="{{ route('admin.teachers_permissions') }}">{{ get_phrase('Teachers Permissions') }}</a>
                        </li>
                        <li class="sidebar-second-li @if ($current_route == 'admin.course.create') active @endif">
                            <a href="{{ route('admin.students_permissions') }}">{{ get_phrase('Students Permissions') }}</a>
                        </li>
                        
                        
                        <li class="sidebar-second-li @if ($current_route == 'admin.parents_permissions') active @endif">
                            <a href="{{ route('admin.parents_permissions') }}">{{ get_phrase('Parents Permissions') }}</a>
                        </li>
                    </ul>
                </li>
            @endif
            
            
            
            @if (has_permission('admin.categories'))
                <li class="sidebar-first-li {{ $current_route == 'admin.categories' ? 'active' : '' }}">
                    <a href="{{ route('admin.categories') }}">
                        <span class="icon fi-rr-chart-tree-map"></span>
                        <div class="text">
                            <span>{{ get_phrase('Category') }}</span>
                        </div>
                    </a>
                </li>
            @endif
            
            
         
                <li class="sidebar-first-li {{ $current_route == 'admin.instructor.setting' ? 'active' : '' }}">
                    <a href="{{ route('admin.instructor.setting') }}">
                        <span class="icon fi fi-rr-settings"></span>
                        <div class="text">
                            <span>Teacher's Payout Setting</span>
                        </div>
                    </a>
                </li>
        
            
            
            

            @if (has_permission('admin.courses'))
                <li class="sidebar-first-li first-li-have-sub @if (
                    $current_route == 'admin.courses' ||
                        $current_route == 'admin.course.create' ||
                        $current_route == 'admin.course.edit' ||
                        $current_route == 'admin.coupons') active showMenu @endif">
                    <a href="javascript:void(0);">
                        <span class="icon fi fi-rr-e-learning"></span>
                        <div class="text">
                            <span>{{ get_phrase('Course') }}</span>
                        </div>
                    </a>
                    <ul class="first-sub-menu">
                        <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('Course') }}</li>
                        <li class="sidebar-second-li @if ($current_route == 'admin.courses' || $current_route == 'admin.course.edit') active @endif">
                            <a href="{{ route('admin.courses') }}">{{ get_phrase('Manage Courses') }}</a>
                        </li>
                        <li class="sidebar-second-li @if ($current_route == 'admin.course.create') active @endif">
                            <a href="{{ route('admin.course.create') }}">{{ get_phrase('Add New Course') }}</a>
                        </li>
                        
                        
                        <li class="sidebar-second-li @if ($current_route == 'admin.coupons') active @endif">
                            <a href="{{ route('admin.coupons') }}">{{ get_phrase('Coupons') }}</a>
                        </li>
                    </ul>
                </li>
            @endif
            
            
            

            @if(auth()->user()->role == 'admin')
                      
                <li class="sidebar-first-li first-li-have-sub @if (
                        $current_route == 'admin.batches' ||
                        $current_route == 'admin.batches.create' ||
                        $current_route == 'admin.batches.edit') active showMenu @endif">
                    <a href="javascript:void(0);">
                        <span class="icon fi fi-sr-users-alt"></span>
                        <div class="text">
                            <span>{{ get_phrase('Batches') }}</span>
                        </div>
                    </a>
                    <ul class="first-sub-menu">
                        <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('Batches') }}</li>
                        <li class="sidebar-second-li @if ($current_route == 'admin.batches' || $current_route == 'admin.batches.edit') active @endif">
                            <a href="{{ route('admin.batches') }}">{{ get_phrase('Manage Batches') }}</a>
                        </li>
                        <li class="sidebar-second-li @if ($current_route == 'admin.batches.create') active @endif">
                            <a href="{{ route('admin.batches.create') }}">{{ get_phrase('Add New Batches') }}</a>
                        </li>

                    </ul>
                </li>

            @endif


            
     <?php 
     
//      DB::table('languages')->insert([
//     ['name' => 'Assamese'],
//     ['name' => 'Bengali'],
//     ['name' => 'Bodo'],
//     ['name' => 'Dogri'],
//     ['name' => 'Gujarati'],
//     ['name' => 'Hindi'],
//     ['name' => 'Kannada'],
//     ['name' => 'Kashmiri'],
//     ['name' => 'Konkani'],
//     ['name' => 'Maithili'],
//     ['name' => 'Malayalam'],
//     ['name' => 'Manipuri'],
//     ['name' => 'Marathi'],
//     ['name' => 'Nepali'],
//     ['name' => 'Odia'],
//     ['name' => 'Punjabi'],
//     ['name' => 'Sanskrit'],
//     ['name' => 'Santali'],
//     ['name' => 'Sindhi'],
//     ['name' => 'Tamil'],
//     ['name' => 'Telugu'],
//     ['name' => 'Urdu'],
//     ['name' => 'English'],
//     ['name' => 'Bhojpuri'],
//     ['name' => 'Rajasthani'],
//     ['name' => 'Chhattisgarhi'],
// ]);

     
     
     ?>
            
            @if (has_permission('admin.enroll.history') || has_permission('admin.student.enroll'))
                <li
                    class="sidebar-first-li first-li-have-sub {{ $current_route == 'admin.teachers.enroll' || $current_route == 'admin.enroll_teachers.history' ? 'active' : '' }}">
                    <a href="javascript:void(0);">
                        <span class="icon fi-rr-elevator"></span>
                        <div class="text">
                            <span>{{ get_phrase('Teachers enrollment') }}</span>
                        </div>
                    </a>
                    <ul class="first-sub-menu">
                        <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('Course enrollment') }}</li>

                        @if (has_permission('admin.enroll.history'))
                            <li
                                class="sidebar-second-li {{ $current_route == 'admin.enroll_teachers.history' ? 'active' : '' }}">
                                <a
                                    href="{{ route('admin.enroll_teachers.history') }}">{{ get_phrase('Enrollment History') }}</a>
                            </li>
                        @endif

                        @if (has_permission('admin.student.enroll'))
                            <li
                                class="sidebar-second-li {{ $current_route == 'admin.teachers.enroll' ? 'active' : '' }}">
                                <a href="{{ route('admin.teachers.enroll') }}">{{ get_phrase('Enroll Teachers') }}</a>
                            </li>
                        @endif
                    </ul>
                </li>
            @endif




            @if (has_permission('admin.enroll.history') || has_permission('admin.student.enroll'))
                <!--<li-->
                <!--    class="sidebar-first-li first-li-have-sub {{ $current_route == 'admin.student.enroll' || $current_route == 'admin.enroll.history' ? 'active' : '' }}">-->
                <!--    <a href="javascript:void(0);">-->
                <!--        <span class="icon fi-rr-elevator"></span>-->
                <!--        <div class="text">-->
                <!--            <span>{{ get_phrase('Student enrollment') }}</span>-->
                <!--        </div>-->
                <!--    </a>-->
                <!--    <ul class="first-sub-menu">-->
                <!--        <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('Course enrollment') }}</li>-->

                <!--        @if (has_permission('admin.enroll.history'))-->
                <!--            <li-->
                <!--                class="sidebar-second-li {{ $current_route == 'admin.enroll.history' ? 'active' : '' }}">-->
                <!--                <a-->
                <!--                    href="{{ route('admin.enroll.history') }}">{{ get_phrase('Enrollment History') }}</a>-->
                <!--            </li>-->
                <!--        @endif-->

                <!--        @if (has_permission('admin.student.enroll'))-->
                <!--            <li-->
                <!--                class="sidebar-second-li {{ $current_route == 'admin.student.enroll' ? 'active' : '' }}">-->
                <!--                <a href="{{ route('admin.student.enroll') }}">{{ get_phrase('Enroll student') }}</a>-->
                <!--            </li>-->
                <!--        @endif-->
                <!--    </ul>-->
                <!--</li>-->
            @endif




           

            <li class="sidebar-first-li first-li-have-sub @if (
                        $current_route == 'admin.appointments' ||
                        $current_route == 'admin.appointments.create' ||
                        $current_route == 'admin.appointments.edit') active showMenu @endif">
                    <a href="javascript:void(0);">
                        <span class="icon fi fi-sr-users-alt"></span>
                        <div class="text">
                            <span>{{ get_phrase('Book Appointment') }}</span>
                        </div>
                    </a>
                    <ul class="first-sub-menu">
                        <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('All Apointments') }}</li>
                        <li class="sidebar-second-li @if ($current_route == 'admin.appointments' || $current_route == 'admin.appointments.edit') active @endif">
                            <a href="{{ route('admin.appointments') }}">{{ get_phrase('Manage Apointments') }}</a>
                        </li>

                     @if(auth()->user()->role != 'instructor')
                        <li class="sidebar-second-li @if ($current_route == 'admin.appointments.create') active @endif">
                            <a href="{{ route('admin.appointments.create') }}">{{ get_phrase('Add New Apointments') }}</a>
                        </li>
                     @endif

                    </ul>
                </li>

                



            @if (has_permission('admin.bootcamps'))
                <li
                    class="sidebar-first-li first-li-have-sub {{ $current_route == 'admin.bootcamps' || $current_route == 'admin.bootcamp.create' || $current_route == 'admin.bootcamp.edit' || $current_route == 'admin.bootcamp.purchase.history' || $current_route == 'admin.bootcamp.purchase.invoice' || $current_route == 'admin.bootcamp.categories' ? 'active' : '' }}">
                    <a href="javascript:void(0);">
                        <span class="icon fi fi-sr-users-alt"></span>
                        <div class="text">
                            <span>{{ get_phrase('Bootcamp') }}</span>
                        </div>
                    </a>
                    <ul class="first-sub-menu">
                        <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('Bootcamp') }}</li>

                        <li class="sidebar-second-li @if (($current_route == 'admin.bootcamps' || $current_route == 'admin.bootcamp.edit') && request('type') == '') active @endif"><a
                                href="{{ route('admin.bootcamps') }}">{{ get_phrase('Manage Bootcamps') }}</a></li>
                        <li class="sidebar-second-li @if ($current_route == 'admin.bootcamp.create') active @endif">
                            <a href="{{ route('admin.bootcamp.create') }}">{{ get_phrase('Add New Bootcamp') }}</a>
                        </li>
                        <li
                            class="sidebar-second-li {{ $current_route == 'admin.bootcamp.purchase.history' || $current_route == 'admin.bootcamp.purchase.invoice' ? 'active' : '' }}">
                            <a
                                href="{{ route('admin.bootcamp.purchase.history') }}">{{ get_phrase('Purchase History') }}</a>
                        </li>
                        <li
                            class="sidebar-second-li {{ $current_route == 'admin.bootcamp.categories' ? 'active' : '' }}">
                            <a href="{{ route('admin.bootcamp.categories') }}">{{ get_phrase('Category') }}</a>
                        </li>
                    </ul>
                </li>
            @endif

            {{-- @if (has_permission('admin.team.packages'))
                <li class="sidebar-first-li first-li-have-sub @if ($current_route == 'admin.team.packages' || $current_route == 'admin.team.packages.create' || $current_route == 'admin.team.packages.edit' || $current_route == 'admin.team.packages.purchase.history' || $current_route == 'admin.team.packages.purchase.invoice') active showMenu @endif">
                    <a href="javascript:void(0);">
                        <span class="icon fi fi-rr-document-signed"></span>
                        <div class="text">
                            <span>{{ get_phrase('Team Training') }}</span>
                        </div>
                    </a>
                    <ul class="first-sub-menu">
                        <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('Team Training') }}</li>
                        <li class="sidebar-second-li @if ($current_route == 'admin.team.packages' || $current_route == 'admin.team.packages.edit') active @endif">
                            <a href="{{ route('admin.team.packages') }}">{{ get_phrase('Manage Packages') }}</a>
                        </li>
                        <li class="sidebar-second-li @if ($current_route == 'admin.team.packages.create') active @endif">
                            <a href="{{ route('admin.team.packages.create') }}">{{ get_phrase('Add New Package') }}</a>
                        </li>
                        <li class="sidebar-second-li {{ $current_route == 'admin.team.packages.purchase.history' || $current_route == 'admin.team.packages.purchase.invoice' ? 'active' : '' }}">
                            <a href="{{ route('admin.team.packages.purchase.history') }}">{{ get_phrase('Purchase History') }}</a>
                        </li>
                    </ul>
                </li>
            @endif --}}

            @if (has_permission('admin.tutor_categories'))
                <!--<li-->
                <!--    class="sidebar-first-li first-li-have-sub @if ($current_route == 'admin.tutor_subjects' || $current_route == 'admin.tutor_categories') active showMenu @endif">-->
                <!--    <a href="javascript:void(0);">-->
                <!--        <span class="icon fi fi-rr-document-signed"></span>-->
                <!--        <div class="text">-->
                <!--            <span>{{ get_phrase('Booking') }}</span>-->
                <!--        </div>-->
                <!--    </a>-->
                <!--    <ul class="first-sub-menu">-->
                <!--        <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('Tutor Booking') }}</li>-->
                <!--        <li class="sidebar-second-li @if ($current_route == 'admin.tutor_subjects') active @endif">-->
                <!--            <a href="{{ route('admin.tutor_subjects') }}">{{ get_phrase('Subjects') }}</a>-->
                <!--        </li>-->
                <!--        <li class="sidebar-second-li @if ($current_route == 'admin.tutor_categories') active @endif">-->
                <!--            <a href="{{ route('admin.tutor_categories') }}">{{ get_phrase('Subject Category') }}</a>-->
                <!--        </li>-->
                <!--    </ul>-->
                <!--</li>-->
            @endif

            
            
            
            
            


            @if (has_permission('admin.offline.payments') ||
                    has_permission('admin.revenue') ||
                    has_permission('admin.instructor.revenue') ||
                    has_permission('admin.purchase.history'))
                <li
                    class="sidebar-first-li first-li-have-sub {{ $current_route == 'admin.offline.payments' || $current_route == 'admin.revenue' || $current_route == 'admin.instructor.revenue' || $current_route == 'admin.purchase.history' || $current_route == 'admin.purchase.history.invoice' ? 'active' : '' }}">
                    <a href="javascript:void(0);">
                        <span class="icon fi-rr-comment-dollar"></span>
                        <div class="text">
                            <span>{{ get_phrase('Payment Report') }}</span>
                        </div>
                    </a>
                    <ul class="first-sub-menu">
                        <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('Payment Report') }}</li>

                        @if (has_permission('admin.offline.payments'))
                            <li
                                class="sidebar-second-li {{ $current_route == 'admin.offline.payments' ? 'active' : '' }}">
                                <a
                                    href="{{ route('admin.offline.payments') }}">{{ get_phrase('Offline payments') }}</a>
                            </li>
                        @endif

                        @if (has_permission('admin.revenue'))
                            <li class="sidebar-second-li {{ $current_route == 'admin.revenue' ? 'active' : '' }}"><a
                                    href="{{ route('admin.revenue') }}">{{ get_phrase('Admin Revenue') }}</a></li>
                        @endif
                        @if (has_permission('admin.instructor.revenue'))
                            <li
                                class="sidebar-second-li {{ $current_route == 'admin.instructor.revenue' ? 'active' : '' }}">
                                <a
                                    href="{{ route('admin.instructor.revenue') }}">{{ get_phrase('Instructor Revenue') }}</a>
                            </li>
                        @endif
                        @if (has_permission('admin.purchase.history'))
                            <li
                                class="sidebar-second-li {{ $current_route == 'admin.purchase.history' || $current_route == 'admin.purchase.history.invoice' ? 'active' : '' }}">
                                <a
                                    href="{{ route('admin.purchase.history') }}">{{ get_phrase('Payment History') }}</a>
                            </li>
                        @endif
                    </ul>
                </li>
            @endif

            @if (has_permission('admin.admins.index') ||
                    has_permission('admin.instructor.index') ||
                    has_permission('admin.student.index'))
                <li class="sidebar-first-li first-li-have-sub @if (
                    $current_route == 'admin.instructor.index' ||
                        $current_route == 'admin.instructor.create' ||
                        $current_route == 'admin.instructor.edit' ||
                        $current_route == 'admin.instructor.payout' ||
                        $current_route == 'admin.instructor.payout.filter' ||
                        $current_route == 'admin.instructor.setting' ||
                        $current_route == 'admin.instructor.application' ||
                        $current_route == 'admin.admins.index' ||
                        $current_route == 'admin.admins.create' ||
                        $current_route == 'admin.admins.edit' ||
                        $current_route == 'admin.admins.permission' ||
                        $current_route == 'admin.student.index' ||
                        $current_route == 'admin.student.edit' ||
                        $current_route == 'admin.student.create') active @endif">
                    



<?php


    $newAdmins = DB::table('users')->where('role', 'admin')->where('is_new', 1)->count();
    $newTeachers = DB::table('users')->where('role', 'instructor')->where('is_new', 1)->count();
    $newStudents = DB::table('users')->where('role', 'student')->where('is_new', 1)->count();
    $newParents = DB::table('users')->where('role', 'parent')->where('is_new', 1)->count();

    $totalNewUsers = $newAdmins + $newTeachers + $newStudents + $newParents;
    
?>



                    <a href="javascript:void(0);">
                        <span class="icon fi-rr-users"></span>
                        <div class="text">
                            <span>{{ get_phrase('Users') }}</span>
                            @if($totalNewUsers > 0)
                                   <span class="badge bg-danger ms-2">{{ $totalNewUsers }}</span>
                            @endif
                        </div>
                    </a>


                    <ul class="first-sub-menu">
                        <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('Users') }}</li>
                       

                        @if (has_permission('admin.admins.index'))
                            <li
                                class="sidebar-second-li second-li-have-sub @if (
                                    $current_route == 'admin.admins.index' ||
                                        $current_route == 'admin.admins.create' ||
                                        $current_route == 'admin.admins.edit' ||
                                        $current_route == 'admin.admins.permission') active @endif">

                                <a href="javascript:void(0);">{{ get_phrase('Admin') }}
                                                         @if($newAdmins > 0)
        <span class="badge bg-warning ms-2">{{ $newAdmins }}</span>
    @endif
                                </a>
          
                                <ul class="second-sub-menu">
                                    <li class="sidebar-third-li @if (
                                        $current_route == 'admin.admins.index' ||
                                            $current_route == 'admin.admins.permission' ||
                                            $current_route == 'admin.admins.edit') active @endif">
                                        <a
                                            href="{{ route('admin.admins.index') }}">{{ get_phrase('Manage Admin') }}</a>
                                    </li>
                                    <li class="sidebar-third-li @if ($current_route == 'admin.admins.create') active @endif">
                                        <a
                                            href="{{ route('admin.admins.create') }}">{{ get_phrase('Add New Admin') }}</a>
                                    </li>
                                </ul>
                            </li>
                        @endif

                        

                        @if (has_permission('admin.instructor.index'))
                            <li
                                class="sidebar-second-li second-li-have-sub @if (
                                    $current_route == 'admin.instructor.index' ||
                                        $current_route == 'admin.instructor.create' ||
                                        $current_route == 'admin.instructor.edit' ||
                                        $current_route == 'admin.instructor.payout' ||
                                        $current_route == 'admin.instructor.payout.filter' ||
                                        $current_route == 'admin.instructor.setting' ||
                                        $current_route == 'admin.instructor.application') active @endif">
                                <a href="javascript:void(0);">{{ get_phrase('Teachers') }}
                                 @if($newTeachers > 0)
        <span class="badge bg-warning ms-2">{{ $newTeachers }}</span>
    @endif
                                </a>
                                <ul class="second-sub-menu">
                                    <li class="sidebar-third-li @if ($current_route == 'admin.instructor.index' || $current_route == 'admin.instructor.edit') active @endif">
                                        <a
                                            href="{{ route('admin.instructor.index') }}">{{ get_phrase('Manage Teachers') }}</a>
                                    </li>
                                    <li class="sidebar-third-li @if ($current_route == 'admin.instructor.create') active @endif">
                                        <a
                                            href="{{ route('admin.instructor.create') }}">{{ get_phrase('Add new Teachers') }}</a>
                                    </li>
                                    <li class="sidebar-third-li @if ($current_route == 'admin.instructor.payout' || $current_route == 'admin.instructor.payout.filter') active @endif">
                                        <a
                                            href="{{ route('admin.instructor.payout') }}">{{ get_phrase('Teachers Payout') }}</a>
                                    </li>
                                    <li class="sidebar-third-li @if ($current_route == 'admin.instructor.setting') active @endif">
                                        <a
                                            href="{{ route('admin.instructor.setting') }}">{{ get_phrase('Teachers Setting') }}</a>
                                    </li>
                                    <li class="sidebar-third-li @if ($current_route == 'admin.instructor.application') active @endif">
                                        <a
                                            href="{{ route('admin.instructor.application') }}">{{ get_phrase('Application') }}</a>
                                    </li>
                                </ul>
                            </li>
                        @endif



                        @if (has_permission('admin.student.index'))
                            <li
                                class="sidebar-second-li second-li-have-sub @if (
                                    $current_route == 'admin.student.index' ||
                                        $current_route == 'admin.student.edit' ||
                                        $current_route == 'admin.student.create') active @endif">
                                <a href="javascript:void(0);">{{ get_phrase('Student') }}
                                @if($newStudents > 0)
        <span class="badge bg-warning ms-2">{{ $newStudents }}</span>
    @endif
                                </a>
                                <ul class="second-sub-menu">
                                    <li class="sidebar-third-li @if ($current_route == 'admin.student.index' || $current_route == 'admin.student.edit') active @endif">
                                        <a
                                            href="{{ route('admin.student.index') }}">{{ get_phrase('Manage Students') }}</a>
                                    </li>
                                    <li class="sidebar-third-li @if ($current_route == 'admin.student.create') active @endif">
                                        <a
                                            href="{{ route('admin.student.create') }}">{{ get_phrase('Add new Student') }}</a>
                                    </li>
                                </ul>
                            </li>
                        @endif



                        @if(auth()->user()->role == 'admin')
                        <li
                                class="sidebar-second-li second-li-have-sub @if (
                                    $current_route == 'admin.parent.index' ||
                                        $current_route == 'admin.parent.edit' ||
                                        $current_route == 'admin.parent.create') active @endif">
                                <a href="javascript:void(0);">{{ get_phrase('Parents') }}
                                @if($newParents > 0)
        <span class="badge bg-warning ms-2">{{ $newParents }}</span>
    @endif
                                </a>
                                <ul class="second-sub-menu">
                                    <li class="sidebar-third-li @if ($current_route == 'admin.parent.index' || $current_route == 'admin.parent.edit') active @endif">
                                        <a
                                            href="{{ route('admin.parent.index') }}">{{ get_phrase('Manage Parents') }}</a>
                                    </li>
                                    <li class="sidebar-third-li @if ($current_route == 'admin.parent.create') active @endif">
                                        <a
                                            href="{{ route('admin.parent.create') }}">{{ get_phrase('Add new Parents') }}</a>
                                    </li>
                                </ul>
                            </li>
                          @endif




                    </ul>
                </li>
            @endif











            
            <!--@if (has_permission('admin.support_ticket'))-->
                <li class="sidebar-first-li {{ $current_route == 'admin.support_ticket' ? 'active' : '' }}">
                    <a href="{{ route('admin.support_ticket') }}">
                        <span class="icon fi fi-rr-envelope-open-text"></span>
                        <div class="text">
                            <span>{{ get_phrase('Support Tickets') }}</span>
                        </div>
                        @if (
                            $unread_msg =
                                App\Models\Message::where('receiver_id', auth()->user()->id)->where('read', '')->count() > 0)
                            <span class="d-inline-block mt-2px badge bg-danger ms-auto">{{ $unread_msg }}</span>
                        @endif
                    </a>
                </li>
            <!--@endif-->

            @if (has_permission('admin.newsletter'))
                <li
                    class="sidebar-first-li first-li-have-sub {{ $current_route == 'admin.newsletter' || $current_route == 'admin.subscribed_user' ? 'active' : '' }}">
                    <a href="javascript:void(0);">
                        <span class="icon fi fi-rr-envelope-open-text"></span>
                        <div class="text">
                            <span>{{ get_phrase('Newsletter') }}</span>
                        </div>
                    </a>
                    <ul class="first-sub-menu">
                        <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('Newsletter') }}</li>

                        <li class="sidebar-second-li {{ $current_route == 'admin.newsletter' ? 'active' : '' }}"><a
                                href="{{ route('admin.newsletter') }}">{{ get_phrase('Manage Newsletters') }}</a>
                        </li>
                        <li class="sidebar-second-li {{ $current_route == 'admin.subscribed_user' ? 'active' : '' }}">
                            <a href="{{ route('admin.subscribed_user') }}">{{ get_phrase('Subscribed User') }}</a>
                        </li>
                    </ul>
                </li>
            @endif

            @if (has_permission('admin.contacts'))
                <li class="sidebar-first-li {{ $current_route == 'admin.contacts' ? 'active' : '' }}">
                    <a href="{{ route('admin.contacts') }}">
                        <span class="icon fi fi-br-portrait"></span>
                        <div class="text">
                            <span>{{ get_phrase('Contacts') }}</span>
                        </div>
                    </a>
                </li>
            @endif

            @if (has_permission('admin.blogs') ||
                    has_permission('admin.blog.pending') ||
                    has_permission('admin.blog.category') ||
                    has_permission('admin.blog.category'))
                <li
                    class="sidebar-first-li first-li-have-sub {{ $current_route == 'admin.blogs' || $current_route == 'admin.blog.create' || $current_route == 'admin.blog.edit' || $current_route == 'admin.blog.pending' || $current_route == 'admin.blog.category' || $current_route == 'admin.blog.settings' ? 'active' : '' }}">
                    <a href="javascript:void(0);">
                        <span class="icon fi fi-rr-blog-text"></span>
                        <div class="text">
                            <span>{{ get_phrase('Blogs') }}</span>
                        </div>
                    </a>
                    <ul class="first-sub-menu">
                        <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('Blogs') }}</li>
                        @if (has_permission('admin.blogs'))
                            <li class="sidebar-second-li {{ $current_route == 'admin.blogs' ? 'active' : '' }}"><a
                                    href="{{ route('admin.blogs') }}">{{ get_phrase('Manage Blogs') }}</a>
                            </li>
                        @endif
                        @if (has_permission('admin.blog.pending'))
                            <li
                                class="sidebar-second-li {{ $current_route == 'admin.blog.pending' ? 'active' : '' }}">
                                <a href="{{ route('admin.blog.pending') }}">{{ get_phrase('Pending Blogs') }}</a>
                            </li>
                        @endif
                        @if (has_permission('admin.blog.category'))
                            <li
                                class="sidebar-second-li {{ $current_route == 'admin.blog.category' ? 'active' : '' }}">
                                <a href="{{ route('admin.blog.category') }}">{{ get_phrase('Category') }}</a>
                            </li>
                        @endif
                        @if (has_permission('admin.blog.settings'))
                            <li
                                class="sidebar-second-li {{ $current_route == 'admin.blog.settings' ? 'active' : '' }}">
                                <a href="{{ route('admin.blog.settings') }}">{{ get_phrase('Settings') }}</a>
                            </li>
                        @endif
                    </ul>
                </li>
            @endif
        </ul>
    </nav>



    @if (has_permission('admin.system.settings') ||
            has_permission('admin.website.settings') ||
            has_permission('admin.payment.settings') ||
            has_permission('admin.manage.language') ||
            has_permission('admin.notification.settings') ||
            has_permission('admin.live.class.settings') ||
            has_permission('admin.certificate.settings') ||
            has_permission('admin.player.settings') ||
            has_permission('admin.open.ai.settings') ||
            has_permission('admin.pages') ||
            has_permission('admin.seo.settings') ||
            has_permission('admin.about'))
        <nav class="sidebar-nav">
            <h3 class="sidebar-title fs-12px px-30px text-uppercase pb-3">{{ get_phrase('Settings') }}</h3>
            <ul class="px-14px pb-24px mb-5 pb-5">
                <li
                    class="sidebar-first-li first-li-have-sub {{ $current_route == 'admin.system.settings' || $current_route == 'admin.website.settings' || $current_route == 'admin.language.phrase.edit' || $current_route == 'admin.payment.settings' || $current_route == 'admin.manage.language' || $current_route == 'admin.notification.settings' || $current_route == 'admin.live.class.settings' || $current_route == 'admin.live.class.settings' || $current_route == 'admin.certificate.settings' || $current_route == 'admin.player.settings' || $current_route == 'admin.open.ai.settings' || $current_route == 'admin.pages' || $current_route == 'admin.seo.settings' || $current_route == 'admin.about' ? 'active' : '' }}">
                    <a href="javascript:void(0);">
                        <span class="icon fi fi-rr-settings"></span>
                        <div class="text">
                            <span>{{ get_phrase('System Settings') }}</span>
                        </div>
                    </a>
                    <ul class="first-sub-menu">
                        <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('System Settings') }}</li>
                        @if (has_permission('admin.system.settings'))
                            <li
                                class="sidebar-second-li {{ $current_route == 'admin.system.settings' ? 'active' : '' }}">
                                <a
                                    href="{{ route('admin.system.settings') }}">{{ get_phrase('System Settings') }}</a>
                            </li>
                        @endif
                        @if (has_permission('admin.website.settings'))
                            <li
                                class="sidebar-second-li {{ $current_route == 'admin.website.settings' ? 'active' : '' }}">
                                <a
                                    href="{{ route('admin.website.settings') }}">{{ get_phrase('Website Settings') }}</a>
                            </li>
                        @endif
                        @if (has_permission('admin.payment.settings'))
                            <li
                                class="sidebar-second-li {{ $current_route == 'admin.payment.settings' ? 'active' : '' }}">
                                <a
                                    href="{{ route('admin.payment.settings') }}">{{ get_phrase('Payment Settings') }}</a>
                            </li>
                        @endif
                        @if (has_permission('admin.manage.language'))
                            <li
                                class="sidebar-second-li {{ $current_route == 'admin.manage.language' || $current_route == 'admin.language.phrase.edit' ? 'active' : '' }}">
                                <a
                                    href="{{ route('admin.manage.language') }}">{{ get_phrase('Manage Language') }}</a>
                            </li>
                        @endif
                        @if (has_permission('admin.live.class.settings'))
                            <li
                                class="sidebar-second-li {{ $current_route == 'admin.live.class.settings' ? 'active' : '' }}">
                                <a
                                    href="{{ route('admin.live.class.settings') }}">{{ get_phrase('Live Class Settings') }}</a>
                            </li>
                        @endif
                        @if (has_permission('admin.notification.settings'))
                            <li
                                class="sidebar-second-li {{ $current_route == 'admin.notification.settings' ? 'active' : '' }}">
                                <a
                                    href="{{ route('admin.notification.settings') }}">{{ get_phrase('SMTP Settings') }}</a>
                            </li>
                        @endif
                        @if (has_permission('admin.certificate.settings'))
                            <li
                                class="sidebar-second-li {{ $current_route == 'admin.certificate.settings' ? 'active' : '' }}">
                                <a
                                    href="{{ route('admin.certificate.settings') }}">{{ get_phrase('Certificate Settings') }}</a>
                            </li>
                        @endif
                        @if (has_permission('admin.player.settings'))
                            <li
                                class="sidebar-second-li {{ $current_route == 'admin.player.settings' ? 'active' : '' }}">
                                <a
                                    href="{{ route('admin.player.settings') }}">{{ get_phrase('Player Settings') }}</a>
                            </li>
                        @endif
                        @if (has_permission('admin.open.ai.settings'))
                            <li
                                class="sidebar-second-li {{ $current_route == 'admin.open.ai.settings' ? 'active' : '' }}">
                                <a
                                    href="{{ route('admin.open.ai.settings') }}">{{ get_phrase('Open AI Settings') }}</a>
                            </li>
                        @endif
                        @if (has_permission('admin.pages'))
                            <li class="sidebar-second-li {{ $current_route == 'admin.pages' ? 'active' : '' }}"><a
                                    href="{{ route('admin.pages') }}">{{ get_phrase('Home Page Builder') }}</a>
                            </li>
                        @endif
                        @if (has_permission('admin.seo.settings'))
                            <li
                                class="sidebar-second-li {{ $current_route == 'admin.seo.settings' ? 'active' : '' }}">
                                <a href="{{ route('admin.seo.settings') }}">{{ get_phrase('SEO Settings') }}</a>
                            </li>
                        @endif
                        @if (has_permission('admin.about'))
                            <!--<li class="sidebar-second-li {{ $current_route == 'admin.about' ? 'active' : '' }}"><a
                                    href="{{ route('admin.about') }}">{{ get_phrase('About') }}</a></li>-->
                        @endif
                    </ul>
                </li>

                @if (has_permission('admin.manage.profile'))
                    <li class="sidebar-first-li {{ $current_route == 'admin.manage.profile' ? 'active' : '' }}">
                        <a href="{{ route('admin.manage.profile') }}">
                            <span class="icon fi-rr-circle-user"></span>
                            <div class="text">
                                <span>{{ get_phrase('Manage Profile') }}</span>
                            </div>
                        </a>
                    </li>
                @endif
            </ul>
        </nav>
    @endif
</div>

<script>
    "use strict";
    document.addEventListener("DOMContentLoaded", function() {
        // Restore scroll position if it exists in localStorage
        const scrollPos = localStorage.getItem('navScrollPos');
        const sidebarNavArea = document.querySelector('.sidebar-nav-area');
        if (scrollPos) {
            sidebarNavArea.scrollTop = scrollPos;
        }

        // Ensure the active element is visible
        const activeElement = document.querySelector('.sidebar-nav-area .active');
        if (activeElement) {
            const activeElementTop = activeElement.getBoundingClientRect().top;
            const navAreaTop = sidebarNavArea.getBoundingClientRect().top;
            const navAreaBottom = navAreaTop + sidebarNavArea.clientHeight;

            if (activeElementTop < navAreaTop || activeElementTop > navAreaBottom) {
                sidebarNavArea.scrollTop = activeElement.offsetTop - sidebarNavArea.offsetTop;
            }
        }

        // Save scroll position before page unload
        window.addEventListener('beforeunload', function() {
            localStorage.setItem('navScrollPos', sidebarNavArea.scrollTop);
        });
    });
</script>
