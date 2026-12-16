@extends('layouts.default')

@if(auth()->user()->role == 'parent')
@push('title', get_phrase('Child courses'))
@endif

@if(auth()->user()->role == 'student')
@push('title', get_phrase('My courses'))
@endif

@push('meta')@endpush
@push('css')@endpush
@section('content')




    <section class="my-course-content">
        <div class="profile-banner-area"></div>
        <div class="container profile-banner-area-container">
            <div class="row">
                @include('frontend.default.student.left_sidebar')

                <div class="col-lg-9 px-4">

                    @if(auth()->user()->role == 'parent')
                    <h4 class="g-title">{{ get_phrase('Child Courses') }}</h4>
                    @endif

                    @if(auth()->user()->role == 'student')
                    <h4 class="g-title">{{ get_phrase('My Courses') }}</h4>
                    @endif




<?php 


if(auth()->user()->role == 'parent'){

           $childs = DB::table('users')->where('id', auth()->user()->id)->get();
           $childs_id = '';

           foreach ($childs as $key => $value) {
               $childs_id = $value->child_id;
            //   $childs_name = $value->name;
           }
           

           $Child_arr = explode(",",$childs_id);

           foreach($Child_arr as $Child_ar){
               
          $childs_data = DB::table('users')->where('id', $Child_ar)->get(); 
          foreach($childs_data as $childs_d){
              $child_name = $childs_d->name;
          }
          
          $my_courses = DB::table('enrollments')
            ->join('courses', 'enrollments.course_id', '=', 'courses.id')
            ->join('users', 'courses.user_id', '=', 'users.id')
            ->where('enrollments.user_id', $Child_ar)
            ->whereRaw('enrollments.id = (SELECT MAX(e.id) FROM enrollments e WHERE e.user_id = enrollments.user_id AND e.course_id = enrollments.course_id)')
            ->select('enrollments.*', 'courses.slug', 'courses.title', 'courses.thumbnail', 'users.name as user_name', 'users.photo as user_photo')
            ->paginate(6);
            
            

?>


                    <div class="row mt-5">
                        @foreach ($my_courses as $course)
                        
                            @php
                                $course_progress = progress_bar($course->course_id);
                            @endphp
                            <div class="col-lg-4 col-md-4 col-sm-6 mb-30">
                                <div class="card Ecard g-card c-card">
                                    <h3>Name: {{$child_name}}</h3><hr/>
                                    <div class="card-head">
                                        <img src="{{ get_image($course->thumbnail) }}" alt="course-thumbnail">
                                    </div>
                                    <div class="card-body entry-details">
                                        <div class="info-card mb-15">
                                            <div class="creator">
                                                <img src="{{ get_image($course->user_photo) }}" alt="author-image">
                                                <h5>{{ $course->user_name }}</h5>
                                            </div>
                                        </div>
                                        <div class="entry-title">
                                            <a href="{{ route('course.details', $course->slug) }}">
                                                <h3 class="w-100 ellipsis-line-2">{{ ucfirst($course->title) }}</h3>
                                            </a>
                                        </div>
                                        <div class="single-progress">
                                            <div class="d-flex justify-content-between align-items-center mb-10">
                                                <h5>{{ get_phrase('Progress') }}</h5>
                                                <p>{{ $course_progress }}%</p>
                                            </div>
                                            <div class="progress" role="progressbar" aria-label="Basic example" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
                                                <div class="progress-bar" style="width: {{ $course_progress }}%"></div>
                                            </div>
                                        </div>

                                        <div class="class-details pt-3">
                                            <div class="d-flex gap-3 justify-content-between">
                                                @if($course->expiry_date > 0 && $course->expiry_date < time())
                                                    <div class="class-status">
                                                        <span class="text-capitalize">
                                                            {{ get_phrase('Expired') }}:
                                                        </span>
                                                    </div>
                                                    <div class="class-status">
                                                        <span class="badge bg-danger text-capitalize">
                                                            {{ date('d M Y, H:i A', $course->expiry_date) }}
                                                        </span>
                                                    </div>
                                                @else
                                                    @if($course->expiry_date == 0)
                                                        <div class="class-status">
                                                            <span class="text-capitalize">
                                                                {{ get_phrase('Expiry period') }}:
                                                            </span>
                                                        </div>
                                                        <div class="class-status">
                                                            <span class="badge bg-success text-capitalize">
                                                                {{ get_phrase('Lifetime Access') }}
                                                            </span>
                                                        </div>
                                                    @else
                                                        <div class="class-status">
                                                            <span class="text-capitalize">
                                                                {{ get_phrase('Expiration On') }}:
                                                            </span>
                                                        </div>
                                                        <div class="class-status">
                                                            <span class="badge bg-success text-capitalize">
                                                                {{ date('d M Y, H:i A', $course->expiry_date) }}
                                                            </span>
                                                        </div>
                                                    @endif
                                                @endif
                                            </div>
                                        </div>

                                        @php
                                            $watch_history = App\Models\Watch_history::where('course_id', $course->course_id)
                                                ->where('student_id', auth()->user()->id)
                                                ->first();

                                            $lesson = App\Models\Lesson::where('course_id', $course->course_id)
                                                ->orderBy('sort', 'asc')
                                                ->first();

                                            if (!$watch_history && !$lesson) {
                                                $url = route('course.player', ['slug' => $course->slug]);
                                            } else {
                                                if ($watch_history) {
                                                    $lesson_id = $watch_history->watching_lesson_id;
                                                } elseif ($lesson) {
                                                    $lesson_id = $lesson->id;
                                                }
                                                $url = route('course.player', ['slug' => $course->slug, 'id' => $lesson_id]);
                                            }

                                        @endphp
                                        
                                        @if($course->expiry_date > 0 && $course->expiry_date < time())
                                            <a href="{{ route('purchase.course', ['course_id' => $course->course_id]) }}" class="eBtn learn-btn w-100 text-center mt-20 f-500">
                                                {{ get_phrase('Renew') }}
                                            </a>
                                        
                                        @endif

                                    </div>
                                </div>
                            </div>
                        @endforeach
                        @if ($my_courses->count() == 0)
                            <div class="row bg-white radius-10" style="display:none;">
                                <div class="com-md-12">
                                    @include('frontend.default.empty')
                                </div>
                            </div>
                        @endif
                    </div>

<?php 

}}

?>



<?php 

if(auth()->user()->role != 'parent'){

    
?>

                    <div class="row mt-5">
                        @foreach ($my_courses as $course)
                            @php
                                $course_progress = progress_bar($course->course_id);
                            @endphp
                            <div class="col-lg-4 col-md-4 col-sm-6 mb-30">
                                <div class="card Ecard">
                                    <div class="card-head">
                                        <img src="{{ get_image($course->thumbnail) }}" alt="course-thumbnail">
                                    </div>
                                   
                                   
                                   
                                    <div class="card-body entry-details">
                                        <div class="info-card mb-15">
                                            <div class="creator">
                                                <img src="{{ get_image($course->user_photo) }}" alt="author-image">
                                                <h5>{{ $course->user_name }}</h5>
                                            </div>
                                        </div>
                                        <div class="entry-title">
                                            <a href="{{ route('course.details', $course->slug) }}">
                                                <h3 class="w-100 ellipsis-line-2">{{ ucfirst($course->title) }}</h3>
                                            </a>
                                            
                                            <!--<h4 class="w-100 ellipsis-line-2">{{ ucfirst($course->title) }}</h4>-->
                                            <!--<h4 class="w-100 ellipsis-line-2">{{ ucfirst($course->title) }}</h4>-->
                                        </div>
                                        
                                        <?php 
                                        
                                          $cd = DB::table('batches')->where('id', $course->batch_id)->get();
                                         
                                          $level = 'N/A';
                                          $language = 'N/A';
                                          $batch = 'N/A';
                                        //   echo $course->id;
                                          
                                          foreach($cd as $c){
                                              $batch = $c->batch;
                                          }
                                        
                                        ?>
                                        
                                        <h5 class="" style="font-size:14px; color:#555">Level: {{ ucfirst($course->level) }}</h5>
                                        <h5 class="" style="font-size:14px; color:#555">Language: {{ ucfirst($course->language) }}</h5>
                                        <h5 class="" style="font-size:14px; color:#555">Batch: {{ ucfirst($batch) }}</h5>
                                        
                                        <div class="single-progress" style="margin-top:8px">
                                            <div class="d-flex justify-content-between align-items-center mb-10">
                                                <h5>{{ get_phrase('Progress') }}</h5>
                                                <p>{{ $course_progress }}%</p>
                                            </div>
                                            <div class="progress" role="progressbar" aria-label="Basic example" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
                                                <div class="progress-bar" style="width: {{ $course_progress }}%"></div>
                                            </div>
                                        </div>

                                        <div class="class-details pt-3">
                                            <div class="d-flex gap-3 justify-content-between">
                                                @if($course->expiry_date > 0 && $course->expiry_date < time())
                                                    <div class="class-status">
                                                        <span class="text-capitalize">
                                                            {{ get_phrase('Expired') }}:
                                                        </span>
                                                    </div>
                                                    <div class="class-status">
                                                        <span class="badge bg-danger text-capitalize">
                                                            {{ date('d M Y, H:i A', $course->expiry_date) }}
                                                        </span>
                                                    </div>
                                                @else
                                                    @if($course->expiry_date == 0)
                                                        <div class="class-status">
                                                            <span class="text-capitalize">
                                                                {{ get_phrase('Expiry period') }}:
                                                            </span>
                                                        </div>
                                                        <div class="class-status">
                                                            <span class="badge bg-success text-capitalize">
                                                                {{ get_phrase('Lifetime Access') }}
                                                            </span>
                                                        </div>
                                                    @else
                                                        <div class="class-status">
                                                            <span class="text-capitalize">
                                                                {{ get_phrase('Expiration On') }}:
                                                            </span>
                                                        </div>
                                                        <div class="class-status">
                                                            <span class="badge bg-success text-capitalize">
                                                                {{ date('d M Y, H:i A', $course->expiry_date) }}
                                                            </span>
                                                        </div>
                                                    @endif
                                                @endif
                                            </div>
                                        </div>

                                        @php
                                            $watch_history = App\Models\Watch_history::where('course_id', $course->course_id)
                                                ->where('student_id', auth()->user()->id)
                                                ->first();

                                            $lesson = App\Models\Lesson::where('course_id', $course->course_id)
                                                ->orderBy('sort', 'asc')
                                                ->first();

                                            if (!$watch_history && !$lesson) {
                                                $url = route('course.player', ['slug' => $course->slug]);
                                            } else {
                                                if ($watch_history) {
                                                    $lesson_id = $watch_history->watching_lesson_id;
                                                } elseif ($lesson) {
                                                    $lesson_id = $lesson->id;
                                                }
                                                $url = route('course.player', ['slug' => $course->slug, 'id' => $lesson_id]);
                                            }

                                        @endphp
                                        
                                        @if($course->expiry_date > 0 && $course->expiry_date < time())
                                            <a href="{{ route('purchase.course', ['course_id' => $course->course_id]) }}" class="eBtn gradient learn-btn w-100 text-center mt-20 f-500">
                                                {{ get_phrase('Renew') }}
                                            </a>
                                        @else
                                            @if ($course_progress > 0)
                                                <a href="{{ $url }}" class="eBtn gradient learn-btn w-100 text-center mt-20 f-500" style="color:white">
                                                    {{ get_phrase('Continue') }}
                                                </a>
                                            @else
                                                <a href="{{ $url }}" class="eBtn gradient learn-btn w-100 text-center mt-20 f-500" style="color:white">
                                                    {{ get_phrase('Start Now') }}
                                                </a>
                                                
                                                
                      
                                                
                                            @endif
                                        @endif

                                    </div>
                                    
                             
                                        
                                    
                                </div>
                                
                                       
                            
                                
                                
                            </div>
                            
                            
                            
                        @endforeach
                        @if ($my_courses->count() == 0)
                            <div class="row bg-white radius-10">
                                <div class="com-md-12">
                                    @include('frontend.default.empty')
                                </div>
                            </div>
                        @endif
                    </div>

<?php } ?>


                </div>
            </div>

            <!-- Pagination -->
            @if (count($my_courses) > 0)
                <div class="entry-pagination">
                    <nav aria-label="Page navigation example">
                        {{ $my_courses->links() }}
                    </nav>
                </div>
            @endif
            <!-- Pagination -->
        </div>
    </section>
    <!------------ My wishlist area End  ------------>





@endsection
@push('js')

@endpush
