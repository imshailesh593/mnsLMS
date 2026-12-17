@extends('layouts' . '.' . get_frontend_settings('theme'))
@push('title', get_phrase('Email Verification'))
@push('meta')@endpush
@push('css')
@endpush
@section('content')
    <!------------------- Login Area Start  ------>
    <section class="login-area">
        <div class="container">
            <div class="row">
                <div class="col-lg-7 col-md-6">
                    <div class="mns-auth-side">
                        <a href="{{ route('home') }}" class="mns-brand"><img src="{{ asset('assets/frontend/default/image/mns-logo.png') }}" alt="MNS Institute"><span><b style="color:#fff">MNS Institute</b><small style="color:#93a3d1">{{ get_phrase('Go Global') }}</small></span></a>
                        <h2>{{ get_phrase('Your next band score starts here.') }}</h2>
                        <ul>
                            <li><i class="fa-solid fa-circle-check"></i>{{ get_phrase('Timed IELTS, OET & PTE mock tests') }}</li>
                            <li><i class="fa-solid fa-circle-check"></i>{{ get_phrase('Writing & Speaking marked by examiners') }}</li>
                            <li><i class="fa-solid fa-circle-check"></i>{{ get_phrase('Expert-led courses and live tutors') }}</li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-5 col-md-6">
                    <form action="{{ route('verification.send') }}" class="global-form login-form mt-25" method="POST">
                        @csrf
                        <h4 class="g-title">{{ get_phrase('Email Verification') }}</h4>
                        <p class="description">{{ get_phrase('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }} </p>

                        @if (session('status') == 'verification-link-sent')
                            <p class="description mt-4 text-success">{{ get_phrase('A new verification link has been sent to the email address you provided during registration.') }}</p>
                        @endif
                        
                        <button type="submit" class="eBtn gradient w-100 mt-5">{{ get_phrase('Resend Verification Email') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </section>
    <!------------------- Login Area End  ------>
@endsection
@push('js')

@endpush

