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

          <?php 
          

             $permissions = DB::table('teachers_permission')
             ->where('slug', 'dashboard')
             ->where('value', 1)
             ->get();
             
             $perm = 0;
             foreach($permissions as $key => $row){
                 $perm = 1;
             }
             
             if($perm){
             
      
          ?>

            <li class="sidebar-first-li {{ $current_route == 'instructor.dashboard' ? 'active' : '' }}">
                <a href="{{ route('instructor.dashboard') }}">
                    <span class="icon fi-rr-house-blank"></span>
                    <div class="text">
                        <span>{{ get_phrase('Dashboard') }}</span>
                    </div>
                </a>
            </li>
            
            <?php } ?>
            
            
        <?php 
          

             $permissions = DB::table('teachers_permission')
             ->where('slug', 'category')
             ->where('value', 1)
             ->get();
             
             $perm = 0;
             foreach($permissions as $key => $row){
                 $perm = 1;
             }
             
             if($perm){
             
      
          ?>
            
                <li class="sidebar-first-li {{ $current_route == 'instructor.categories' ? 'active' : '' }}">
                    <a href="{{ route('instructor.categories') }}">
                        <span class="icon fi-rr-chart-tree-map"></span>
                        <div class="text">
                            <span>{{ get_phrase('Category') }}</span>
                        </div>
                    </a>
                </li>
           
             <?php } ?>   



        <?php 
          

             $permissions = DB::table('teachers_permission')
             ->where('slug', 'course')
             ->where('value', 1)
             ->get();
             
             $perm = 0;
             foreach($permissions as $key => $row){
                 $perm = 1;
             }
             
             if($perm){
             
      
          ?>
          
            <li class="sidebar-first-li first-li-have-sub @if ($current_route == 'instructor.courses' || $current_route == 'instructor.course.create' || $current_route == 'instructor.course.edit') active showMenu @endif">
                <a href="javascript:void(0);">
                    <span class="icon fi fi-rr-e-learning"></span>
                    <div class="text">
                        <span>{{ get_phrase('Course') }}</span>
                    </div>
                </a>
                <ul class="first-sub-menu">
                    <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('Course') }}</li>
                    <li class="sidebar-second-li @if ($current_route == 'instructor.courses' || $current_route == 'instructor.course.edit') active @endif">
                        <a href="{{ route('instructor.courses') }}">{{ get_phrase('Manage Courses') }}</a>
                    </li>
                    <li class="sidebar-second-li @if ($current_route == 'instructor.course.create') active @endif">
                        <a href="{{ route('instructor.course.create') }}">{{ get_phrase('Add New Course') }}</a>
                    </li>
                </ul>
            </li>

            <?php } ?>   


            <!--<li class="sidebar-first-li first-li-have-sub @if ($current_route == 'instructor.meetings' || $current_route == 'instructor.meetings.create' || $current_route == 'instructor.meetings.edit') active showMenu @endif">-->
            <!--    <a href="javascript:void(0);">-->
            <!--        <span class="icon fi fi-rr-e-learning"></span>-->
            <!--        <div class="text">-->
            <!--            <span>{{ get_phrase('Online Class') }}</span>-->
            <!--        </div>-->
            <!--    </a>-->
            <!--    <ul class="first-sub-menu">-->
            <!--        <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('Manage Meetings') }}</li>-->
            <!--        <li class="sidebar-second-li @if ($current_route == 'instructor.meetings' || $current_route == 'instructor.meetings.edit') active @endif">-->
            <!--            <a href="{{ route('instructor.meetings') }}">{{ get_phrase('Manage Meetings') }}</a>-->
            <!--        </li>-->
            <!--        <li class="sidebar-second-li @if ($current_route == 'instructor.meetings.create') active @endif">-->
            <!--            <a href="{{ route('instructor.meetings.create') }}">{{ get_phrase('Add New Meeting') }}</a>-->
            <!--        </li>-->
            <!--    </ul>-->
            <!--</li>-->
            
            
        <?php 
          

             $permissions = DB::table('teachers_permission')
             ->where('slug', 'batches-view')
             ->where('value', 1)
             ->get();
             
             $perm = 0;
             foreach($permissions as $key => $row){
                 $perm = 1;
             }
             
             if($perm){
             
      
          ?>
            
                      
                <li class="sidebar-first-li first-li-have-sub @if (
                        $current_route == 'instructor.batches' ||
                        $current_route == 'instructor.batches.create' ||
                        $current_route == 'instructor.batches.edit') active showMenu @endif">
                   
                </li>
                
                
                  <li class="sidebar-first-li first-li-have-sub @if (
                        $current_route == 'instructor.batches' ||
                        $current_route == 'instructor.batches.create' ||
                        $current_route == 'instructor.batches.edit') active showMenu @endif">
                    <a href="javascript:void(0);">
                        <span class="icon fi fi-sr-users-alt"></span>
                        <div class="text">
                            <span>{{ get_phrase('Batches') }}</span>
                        </div>
                    </a>
                    <ul class="first-sub-menu">
                        <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('Batches') }}</li>
                        <li class="sidebar-second-li @if ($current_route == 'instructor.batches' || $current_route == 'instructor.batches.edit') active @endif">
                            <a href="{{ route('instructor.batches') }}">{{ get_phrase('Manage Batches') }}</a>
                        </li>
                        <li class="sidebar-second-li @if ($current_route == 'instructor.batches.create') active @endif">
                            <a href="{{ route('instructor.batches.create') }}">{{ get_phrase('Add New Batches') }}</a>
                        </li>

                    </ul>
                </li>


            
        <?php } ?>   
  
            
            
            @if(auth()->user()->role == 'admin' || auth()->user()->role == 'instructor')
                      
                <li class="sidebar-first-li first-li-have-sub @if (
                        $current_route == 'instructor.classes' ||
                        $current_route == 'instructor.classes.create' ||
                        $current_route == 'instructor.classes.edit') active showMenu @endif" style="display:none">
                    <a href="javascript:void(0);">
                        <span class="icon fi fi-sr-users-alt"></span>
                        <div class="text">
                            <span>{{ get_phrase('Classes') }}</span>
                        </div>
                    </a>
                    <ul class="first-sub-menu">
                        <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('Classes') }}</li>
                        <li class="sidebar-second-li @if ($current_route == 'instructor.classes' || $current_route == 'instructor.classes.edit') active @endif">
                            <a href="{{ route('instructor.classes') }}">{{ get_phrase('Manage Classes') }}</a>
                        </li>
                        <li class="sidebar-second-li @if ($current_route == 'instructor.classes.create') active @endif">
                            <a href="{{ route('instructor.classes.create') }}">{{ get_phrase('Add New Class') }}</a>
                        </li>

                    </ul>
                </li>

            @endif
            
            
            
            
            
                    <?php 
          

             $permissions = DB::table('teachers_permission')
             ->where('slug', 'students-enrolled')
             ->where('value', 1)
             ->get();
             
             $perm = 0;
             foreach($permissions as $key => $row){
                 $perm = 1;
             }
             
             if($perm){
             
      
          ?>
            
            <!--<li-->
            <!--        class="sidebar-first-li first-li-have-sub {{ $current_route == 'instructor.enrolled_students' || $current_route == 'instructor.enrolled_students' ? 'active' : '' }}">-->
            <!--        <a href="{{route('instructor.enrolled_students')}}">-->
            <!--            <span class="icon fi-rr-elevator"></span>-->
            <!--            <div class="text">-->
            <!--                <span>{{ get_phrase('Enrolled Students') }}</span>-->
            <!--            </div>-->
            <!--        </a>-->
            <!--        <ul class="first-sub-menu">-->
            <!--            <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('Course enrollment') }}</li>-->

            <!--                <li-->
            <!--                    class="sidebar-second-li {{ $current_route == 'instructor.enrolled_students' ? 'active' : '' }}">-->
            <!--                    <a-->
            <!--                        href="{{route('instructor.enrolled_students')}}">{{ get_phrase('Enrollment History') }}</a>-->
            <!--                </li>-->
                        
            <!--        </ul>-->
            <!--    </li>-->
<?php } ?>



                    <?php 
          

             $permissions = DB::table('teachers_permission')
             ->where('slug', 'appointment')
             ->where('value', 1)
             ->get();
             
             $perm = 0;
             foreach($permissions as $key => $row){
                 $perm = 1;
             }
             
             if($perm){
             
      
          ?>
           

            <li class="sidebar-first-li first-li-have-sub @if (
                        $current_route == 'instructor.appointments' ||
                        $current_route == 'instructor.appointments.create' ||
                        $current_route == 'instructor.teacher_manage_schedule' ||
                        $current_route == 'instructor.teacher_create_schedule' ||
                        $current_route == 'instructor.appointments.edit') active showMenu @endif">
                    <a href="javascript:void(0);">
                        <span class="icon fi fi-sr-users-alt"></span>
                        <div class="text">

                            @if(auth()->user()->role != 'instructor')
                               <span>{{ get_phrase('Book Appointment') }}</span>
                            @endif

                            @if(auth()->user()->role == 'instructor')
                               <span>{{ get_phrase('Appointment') }}</span>
                            @endif
 
                        </div>
                    </a>
                    <ul class="first-sub-menu">
                        <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('All Apointments') }}</li>
                        <li class="sidebar-second-li @if ($current_route == 'instructor.appointments' || $current_route == 'instructor.appointments.edit') active @endif">
                            <a href="{{ route('instructor.appointments') }}">{{ get_phrase('Manage Schedules') }}</a>
                        </li>
                        
                              @if(auth()->user()->role == 'instructor')
                        <li class="sidebar-second-li @if ($current_route == 'instructor.teacher_create_schedule') active @endif">
                            <a href="{{ route('instructor.teacher_create_schedule') }}">{{ get_phrase('Add Schedules') }}</a>
                        </li>
                     @endif


                     @if(auth()->user()->role != 'instructor')
                        <li class="sidebar-second-li @if ($current_route == 'instructor.appointments.create') active @endif">
                            <a href="{{ route('instructor.appointments.create') }}">{{ get_phrase('Add New Apointments') }}</a>
                        </li>
                     @endif

                     @if(auth()->user()->role == 'instructorpk')
                        <li class="sidebar-second-li @if ($current_route == 'instructor.appointments.create') active @endif">
                            <a href="{{ route('instructor.manage_schedule') }}">{{ get_phrase('Add Schedule') }}</a>
                        </li>
                     @endif
                     
                     @if(auth()->user()->role == 'instructor')
                        <li class="sidebar-second-li @if ($current_route == 'instructor.teacher_manage_schedule') active @endif">
                            <a href="{{ route('instructor.teacher_manage_schedule') }}">{{ get_phrase('All appointments') }}</a>
                        </li>
                     @endif
                     
               
                    </ul>
                </li>

                <?php } ?>
                
                
                
                <li class="sidebar-first-li {{ $current_route == 'instructor.support_tickets' ? 'active' : '' }}">
                    <a href="{{ route('instructor.support_tickets') }}">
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
            
                
                
                
                            <?php 
          

             $permissions = DB::table('teachers_permission')
             ->where('slug', 'bootcamp')
             ->where('value', 1)
             ->get();
             
             $perm = 0;
             foreach($permissions as $key => $row){
                 $perm = 1;
             }
             
             if($perm){
             
      
          ?>        
                


            <li
                class="sidebar-first-li first-li-have-sub {{ $current_route == 'instructor.bootcamps' || $current_route == 'instructor.bootcamp.purchase.history' || $current_route == 'instructor.bootcamp.purchase.invoice' || $current_route == 'instructor.bootcamp.create' || $current_route == 'instructor.bootcamp.edit' || $current_route == 'instructor.bootcamp.categories' ? 'active' : '' }}">
                <a href="javascript:void(0);">
                    <span class="icon fi fi-sr-users-alt"></span>
                    <div class="text">
                        <span>{{ get_phrase('Bootcamp') }}</span>
                    </div>
                </a>
                <ul class="first-sub-menu">
                    <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('Bootcamp') }}</li>

                    <li class="sidebar-second-li @if (($current_route == 'instructor.bootcamps' || $current_route == 'instructor.bootcamp.edit') && request('type') == '') active @endif"><a href="{{ route('instructor.bootcamps') }}">{{ get_phrase('Manage Bootcamps') }}</a></li>
                    <li class="sidebar-second-li @if ($current_route == 'instructor.bootcamp.create') active @endif">
                        <a href="{{ route('instructor.bootcamp.create') }}">{{ get_phrase('Add New Bootcamp') }}</a>
                    </li>
                    <li class="sidebar-second-li {{ $current_route == 'instructor.bootcamp.purchase.history' || $current_route == 'instructor.bootcamp.purchase.invoice' ? 'active' : '' }}">
                        <a href="{{ route('instructor.bootcamp.purchase.history') }}">{{ get_phrase('Purchase History') }}</a>
                    </li>
                </ul>
            </li>
            
            
                 <?php } ?>


            {{-- <li class="sidebar-first-li first-li-have-sub @if ($current_route == 'instructor.team.packages' || $current_route == 'instructor.team.packages.create' || $current_route == 'instructor.team.packages.edit' || $current_route == 'instructor.team.packages.purchase.history' || $current_route == 'instructor.team.packages.purchase.invoice') active showMenu @endif">
                <a href="javascript:void(0);">
                    <span class="icon fi fi-rr-document-signed"></span>
                    <div class="text">
                        <span>{{ get_phrase('Team Training') }}</span>
                    </div>
                </a>
                <ul class="first-sub-menu">
                    <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('Team Training') }}</li>
                    <li class="sidebar-second-li @if ($current_route == 'instructor.team.packages' || $current_route == 'instructor.team.packages.edit') active @endif">
                        <a href="{{ route('instructor.team.packages') }}">{{ get_phrase('Manage Packages') }}</a>
                    </li>
                    <li class="sidebar-second-li @if ($current_route == 'instructor.team.packages.create') active @endif">
                        <a href="{{ route('instructor.team.packages.create') }}">{{ get_phrase('Add New Package') }}</a>
                    </li>
                    <li class="sidebar-second-li {{ $current_route == 'instructor.team.packages.purchase.history' || $current_route == 'instructor.team.packages.purchase.invoice' ? 'active' : '' }}">
                        <a href="{{ route('instructor.team.packages.purchase.history') }}">{{ get_phrase('Purchase History') }}</a>
                    </li>
                </ul>
            </li> --}}

            <!--<li class="sidebar-first-li first-li-have-sub @if ($current_route == 'instructor.my_subjects' ||  $current_route == 'instructor.manage_schedules' || $current_route == 'instructor.manage_schedules_by_date' || $current_route == 'instructor.add_schedule' || $current_route == 'instructor.tutor_booking_list') active showMenu @endif">-->
            <!--    <a href="javascript:void(0);">-->
            <!--        <span class="icon fi fi-rr-document-signed"></span>-->
            <!--        <div class="text">-->
            <!--            <span>{{ get_phrase('Booking') }}</span>-->
            <!--        </div>-->
            <!--    </a>-->
            <!--    <ul class="first-sub-menu">-->
            <!--        <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('Tutor Booking') }}</li>-->
            <!--        <li class="sidebar-second-li @if ($current_route == 'instructor.my_subjects') active @endif">-->
            <!--            <a href="{{ route('instructor.my_subjects') }}">{{ get_phrase('My Subjects') }}</a>-->
            <!--        </li>-->
            <!--        <li class="sidebar-second-li @if ($current_route == 'instructor.manage_schedules' || $current_route == 'instructor.manage_schedules_by_date') active @endif">-->
            <!--            <a href="{{ route('instructor.manage_schedules') }}">{{ get_phrase('Manage Schedules') }}</a>-->
            <!--        </li>-->
            <!--        <li class="sidebar-second-li @if ($current_route == 'instructor.add_schedule') active @endif">-->
            <!--            <a href="{{ route('instructor.add_schedule') }}">{{ get_phrase('Add Booking') }}</a>-->
            <!--        </li>-->
            <!--        <li class="sidebar-second-li {{ $current_route == 'instructor.tutor_booking_list' ? 'active' : '' }}">-->
            <!--            <a href="{{ route('instructor.tutor_booking_list', ['tab' => 'live_and_upcoming']) }}">{{ get_phrase('All Bookings') }}</a>-->
            <!--        </li>-->
            <!--    </ul>-->
            <!--</li>-->


                            <?php 
          

             $permissions = DB::table('teachers_permission')
             ->where('slug', 'sales')
             ->where('value', 1)
             ->get();
             
             $perm = 0;
             foreach($permissions as $key => $row){
                 $perm = 1;
             }
             
             if($perm){
             
      
          ?>        
             

            <li class="sidebar-first-li {{ $current_route == 'instructor.sales.report' ? 'active' : '' }}">
                <a href="{{ route('instructor.sales.report') }}">
                    <span class="icon fi fi-sr-arrow-trend-up"></span>
                    <div class="text">
                        <span>{{ get_phrase('Sales') }}</span>
                    </div>
                </a>
            </li>
            
            <?php } ?>
            
            
                                        <?php 
          

             $permissions = DB::table('teachers_permission')
             ->where('slug', 'payouts')
             ->where('value', 1)
             ->get();
             
             $perm = 0;
             foreach($permissions as $key => $row){
                 $perm = 1;
             }
             
             if($perm){
             
      
          ?>        
             

            <li class="sidebar-first-li first-li-have-sub @if ($current_route == 'instructor.payout.reports' || $current_route == 'instructor.payout.setting') active showMenu @endif">
                <a href="javascript:void(0);">
                    <span class="icon fi fi-rr-file-invoice-dollar"></span>
                    <div class="text">
                        <span>{{ get_phrase('Payout') }}</span>
                    </div>
                </a>
                <ul class="first-sub-menu">
                    <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('Payout') }}</li>
                    <li class="sidebar-second-li @if ($current_route == 'instructor.payout.reports' || $current_route == 'instructor.course.edit') active @endif">
                        <a href="{{ route('instructor.payout.reports') }}">{{ get_phrase('Withdraw') }}</a>
                    </li>
                    <li class="sidebar-second-li @if ($current_route == 'instructor.payout.setting') active @endif">
                        <a href="{{ route('instructor.payout.setting') }}">{{ get_phrase('Settings') }}</a>
                    </li>
                </ul>
            </li>
            
            <?php } ?>
            
            
        <?php 
          

             $permissions = DB::table('teachers_permission')
             ->where('slug', 'blogs')
             ->where('value', 1)
             ->get();
             
             $perm = 0;
             foreach($permissions as $key => $row){
                 $perm = 1;
             }
             
             if($perm){
             
      
          ?>        
             


            @if (get_frontend_settings('instructors_blog_permission'))
                <li class="sidebar-first-li first-li-have-sub @if ($current_route == 'instructor.blogs' || $current_route == 'instructor.blog.create' || $current_route == 'instructor.blog.edit' || $current_route == 'instructor.blog.pending') active showMenu @endif">
                    <a href="javascript:void(0);">
                        <span class="icon fi fi-rr-blog-text"></span>
                        <div class="text">
                            <span>{{ get_phrase('Blogs') }}</span>
                        </div>
                    </a>
                    <ul class="first-sub-menu">
                        <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('Blogs') }}</li>
                        <li class="sidebar-second-li @if ($current_route == 'instructor.blogs' || $current_route == 'instructor.blog.edit') active @endif">
                            <a href="{{ route('instructor.blogs') }}">{{ get_phrase('Manage Blogs') }}</a>
                        </li>
                        <li class="sidebar-second-li @if ($current_route == 'instructor.blog.create') active @endif">
                            <a href="{{ route('instructor.blog.create') }}">{{ get_phrase('Add New Blog') }}</a>
                        </li>
                        <li class="sidebar-second-li @if ($current_route == 'instructor.blog.pending') active @endif">
                            <a href="{{ route('instructor.blog.pending') }}">{{ get_phrase('Pending Blogs') }}</a>
                        </li>
                    </ul>
                </li>
            @endif
            
            
            <?php } ?>

            <li class="sidebar-first-li first-li-have-sub @if ($current_route == 'instructor.manage.profile' || $current_route == 'instructor.manage.resume') active showMenu @endif">
                <a href="javascript:void(0);">
                    <span class="icon fi-rr-circle-user"></span>
                    <div class="text">
                        <span>{{ get_phrase('Manage Profile') }}</span>
                    </div>
                </a>
                <ul class="first-sub-menu">
                    <li class="first-sub-menu-title fs-14px mb-18px">{{ get_phrase('Manage Profile') }}</li>
                    <li class="sidebar-second-li @if ($current_route == 'instructor.manage.profile') active @endif">
                        <a href="{{ route('instructor.manage.profile') }}">{{ get_phrase('Profile Settings') }}</a>
                    </li>
                    <li class="sidebar-second-li @if ($current_route == 'instructor.manage.resume') active @endif">
                        <a href="{{ route('instructor.manage.resume') }}">{{ get_phrase('Manage Resume') }}</a>
                    </li>
                </ul>
            </li>
        </ul>
    </nav>
</div>
