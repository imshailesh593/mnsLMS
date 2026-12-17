@extends('layouts.default')
@push('title', get_phrase('IELTS, OET & PTE preparation'))
@push('meta')
    <meta name="description" content="Prepare for IELTS, OET and PTE with realistic mock tests, expert-led courses and human marking. MNS Institute.">
@endpush

@section('content')
@php
    $mns_courses = App\Models\Course::where('status', 'active')->latest('id')->take(6)->get();
    $mns_reviews = App\Models\Review::whereNotNull('review')->where('review', '!=', '')->where('rating', '>=', 4)->latest('id')->take(3)->get();
    $mns_blogs = $blogs ?? collect();
@endphp

{{-- HERO --}}
<section class="mns-hero">
    <div class="container">
        <div class="row align-items-center gy-5">
            <div class="col-lg-7">
                <span class="mns-eyebrow"><i class="dot"></i>{{ get_phrase('IELTS · OET · PTE — all four skills') }}</span>
                <h1>{{ get_phrase('Build your career.') }} <em>{{ get_phrase('Go global.') }}</em></h1>
                <p class="lead">{{ get_phrase('Practise on timed, exam-style mock tests, get Writing and Speaking marked by real examiners, and learn from expert-led courses — all in one place.') }}</p>
                <div class="cta">
                    <a href="{{ route('exam.index') }}" class="mns-btn mns-btn-primary mns-btn-lg"><i class="fa-solid fa-play"></i>{{ get_phrase('Take a mock test') }}</a>
                    <a href="{{ route('courses') }}" class="mns-btn mns-btn-ghost mns-btn-lg">{{ get_phrase('Browse courses') }}</a>
                </div>
                <div class="proof">
                    <div><b>IELTS · OET · PTE</b><span>{{ get_phrase('Three exams, one platform') }}</span></div>
                    <div><b>{{ get_phrase('Instant') }}</b><span>{{ get_phrase('Reading & Listening scores') }}</span></div>
                    <div><b>{{ get_phrase('Human') }}</b><span>{{ get_phrase('Writing & Speaking marking') }}</span></div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="mns-bandcard">
                    <div class="hd"><b>{{ get_phrase('Sample score report') }}</b><span>{{ get_phrase('Band 7.5') }}</span></div>
                    @foreach ([['Listening', 8.0, 89], ['Reading', 7.5, 83], ['Writing', 7.0, 78], ['Speaking', 7.5, 83]] as [$sk, $bd, $pc])
                        <div class="mns-skill">
                            <div class="row1"><span>{{ get_phrase($sk) }}</span><span>{{ number_format($bd, 1) }}</span></div>
                            <div class="bar"><i style="width: {{ $pc }}%"></i></div>
                        </div>
                    @endforeach
                    <div class="overall"><span>{{ get_phrase('Overall band') }}</span><strong>7.5</strong></div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- EXAM TRACKS --}}
<section class="mns-section">
    <div class="container">
        <div class="mns-head center">
            <span class="mns-kicker">{{ get_phrase('Choose your exam') }}</span>
            <h2 class="mns-title">{{ get_phrase('Prepare for the test you are taking') }}</h2>
            <p class="mns-sub">{{ get_phrase('Every track follows the real exam format, timing and marking criteria.') }}</p>
        </div>
        <div class="row g-4">
            @foreach ([
                ['IELTS', 'fa-earth-asia', 'Academic & General Training. Band scores from 0–9 with criterion-level feedback.', ['Listening', 'Reading', 'Writing', 'Speaking']],
                ['OET', 'fa-user-doctor', 'Built for healthcare professionals — role-play speaking and profession-specific tasks.', ['Listening', 'Reading', 'Writing', 'Speaking']],
                ['PTE', 'fa-bolt', 'Computer-based format with all PTE question types and 10–90 scoring.', ['Speaking & Writing', 'Reading', 'Listening']],
            ] as [$name, $icon, $desc, $tags])
                <div class="col-md-4">
                    <a href="{{ route('exam.index') }}" class="mns-track">
                        <div class="ico"><i class="fa-solid {{ $icon }}"></i></div>
                        <h3>{{ $name }}</h3>
                        <p>{{ get_phrase($desc) }}</p>
                        <div class="tags">@foreach ($tags as $t)<span>{{ get_phrase($t) }}</span>@endforeach</div>
                        <span class="go">{{ get_phrase('Start practising') }} &rarr;</span>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- WHY --}}
<section class="mns-section alt">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-4">
                <span class="mns-kicker">{{ get_phrase('Why MNS') }}</span>
                <h2 class="mns-title">{{ get_phrase('Practice that feels like exam day') }}</h2>
                <p class="mns-sub">{{ get_phrase('Know exactly where you stand and what to fix next — before you sit the real thing.') }}</p>
                <a href="{{ route('exam.index') }}" class="mns-btn mns-btn-primary mt-3">{{ get_phrase('See mock tests') }} &rarr;</a>
            </div>
            <div class="col-lg-8">
                <div class="row g-4">
                    @foreach ([
                        ['fa-stopwatch', 'Real timing', 'A server-side timer and exam-style interface — no pausing, just like the real test.'],
                        ['fa-pen-to-square', 'Examiner marking', 'Writing and Speaking are marked by trained examiners against the official criteria.'],
                        ['fa-chart-line', 'Band-score reports', 'See your band per skill and overall, with feedback on every criterion.'],
                        ['fa-layer-group', 'Test series', 'Buy a full series once and unlock every test in it for your whole preparation.'],
                        ['fa-microphone', 'Speaking practice', 'Record your answers in the browser or the app and get them marked.'],
                        ['fa-mobile-screen', 'Web and mobile', 'Start on your laptop, continue on your phone — your progress follows you.'],
                    ] as [$ic, $h, $p])
                        <div class="col-md-6">
                            <div class="mns-feature">
                                <div class="ico"><i class="fa-solid {{ $ic }}"></i></div>
                                <h4>{{ get_phrase($h) }}</h4>
                                <p>{{ get_phrase($p) }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

{{-- HOW IT WORKS --}}
<section class="mns-section">
    <div class="container">
        <div class="mns-head center">
            <span class="mns-kicker">{{ get_phrase('How it works') }}</span>
            <h2 class="mns-title">{{ get_phrase('From first test to target band') }}</h2>
        </div>
        <div class="mns-steps">
            <div class="mns-step"><h4>{{ get_phrase('Take a diagnostic') }}</h4><p>{{ get_phrase('Sit a full mock test to find your starting level in every skill.') }}</p></div>
            <div class="mns-step"><h4>{{ get_phrase('Get marked') }}</h4><p>{{ get_phrase('Instant scores for Reading and Listening; examiner feedback for Writing and Speaking.') }}</p></div>
            <div class="mns-step"><h4>{{ get_phrase('Learn what you need') }}</h4><p>{{ get_phrase('Fill the gaps with focused courses and live tutor sessions.') }}</p></div>
            <div class="mns-step"><h4>{{ get_phrase('Retest and improve') }}</h4><p>{{ get_phrase('Track your band across attempts until you are exam-ready.') }}</p></div>
        </div>
    </div>
</section>

{{-- COURSES --}}
@if ($mns_courses->count())
<section class="mns-section alt">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mns-head">
            <div>
                <span class="mns-kicker">{{ get_phrase('Courses') }}</span>
                <h2 class="mns-title mb-0">{{ get_phrase('Learn from expert instructors') }}</h2>
            </div>
            <a href="{{ route('courses') }}" class="mns-btn mns-btn-ghost">{{ get_phrase('View all courses') }} &rarr;</a>
        </div>
        <div class="row g-4">
            @foreach ($mns_courses as $c)
                @php $teacher = App\Models\User::find($c->user_id); @endphp
                <div class="col-md-6 col-lg-4">
                    <a href="{{ route('course.details', $c->slug) }}" class="mns-course">
                        <div class="thumb" style="background-image:url('{{ get_image($c->thumbnail) }}')">
                            @if ($c->level)<span class="lvl">{{ $c->level }}</span>@endif
                        </div>
                        <div class="body">
                            <h4>{{ $c->title }}</h4>
                            @if ($teacher)<div class="by"><i class="fa-regular fa-user me-1"></i>{{ $teacher->name }}</div>@endif
                            <div class="foot">
                                <span class="price">
                                    @if (isset($c->is_paid) && $c->is_paid == 0){{ get_phrase('Free') }}
                                    @elseif (isset($c->discount_flag) && $c->discount_flag == 1){{ currency($c->discounted_price) }}
                                    @else{{ currency($c->price) }}@endif
                                </span>
                                <span class="rate" style="color:var(--mns-brand)">{{ get_phrase('View') }} &rarr;</span>
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- REVIEWS (only real ones) --}}
@if ($mns_reviews->count())
<section class="mns-section">
    <div class="container">
        <div class="mns-head center">
            <span class="mns-kicker">{{ get_phrase('Student voices') }}</span>
            <h2 class="mns-title">{{ get_phrase('What our students say') }}</h2>
        </div>
        <div class="row g-4">
            @foreach ($mns_reviews as $r)
                @php $ru = App\Models\User::find($r->user_id); @endphp
                <div class="col-md-4">
                    <div class="mns-quote">
                        <div class="stars">@for ($i = 0; $i < (int) $r->rating; $i++)<i class="fa-solid fa-star"></i>@endfor</div>
                        <p>&ldquo;{{ \Illuminate\Support\Str::limit(strip_tags($r->review), 220) }}&rdquo;</p>
                        @if ($ru)<div class="who"><img src="{{ get_image($ru->photo) }}" alt=""><div><b>{{ $ru->name }}</b><span>{{ get_phrase('Student') }}</span></div></div>@endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- CTA --}}
<section class="mns-section" style="padding-top:0">
    <div class="container">
        <div class="mns-cta">
            <h2>{{ get_phrase('Ready to find your band?') }}</h2>
            <p style="font-size:17px;max-width:520px;margin:0 auto 28px">{{ get_phrase('Create a free account and take your first mock test today.') }}</p>
            <div class="d-flex gap-2 justify-content-center flex-wrap">
                @auth
                    <a href="{{ route('exam.index') }}" class="mns-btn mns-btn-primary mns-btn-lg">{{ get_phrase('Go to mock tests') }}</a>
                @else
                    <a href="{{ route('register.form') }}" class="mns-btn mns-btn-primary mns-btn-lg">{{ get_phrase('Create free account') }}</a>
                    <a href="{{ route('login') }}" class="mns-btn mns-btn-ghost mns-btn-lg">{{ get_phrase('Log in') }}</a>
                @endauth
            </div>
        </div>
    </div>
</section>
@endsection
