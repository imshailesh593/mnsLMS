@if (get_frontend_settings('recaptcha_status'))
    @push('js')
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    @endpush
@endif
@php
    $mns_phone = trim((string) get_settings('phone'));
    $mns_phone = str_contains($mns_phone, '143-52') ? '' : $mns_phone;
    $mns_email = get_settings('system_email') ?: config('mail.from.address');
    $mns_social = array_filter([
        'instagram' => get_frontend_settings('instagram'), 'youtube' => get_frontend_settings('youtube'),
        'whatsapp' => get_frontend_settings('whatsapp'), 'facebook-f' => get_frontend_settings('facebook'),
        'twitter' => get_frontend_settings('twitter'), 'linkedin-in' => get_frontend_settings('linkedin'),
    ], fn ($u) => $u && $u !== '#');
@endphp
<footer class="mns-footer">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-4">
                <div class="brandline"><img src="{{ asset('assets/frontend/default/image/mns-logo.png') }}" alt="MNS Institute"><b>MNS Institute</b></div>
                <p style="max-width:340px;line-height:1.7">{{ get_phrase('Expert-led preparation for IELTS, OET and PTE — with realistic mock tests, human marking and a clear path to your target band.') }}</p>
                @if ($mns_social)
                    <div class="soc">
                        @foreach ($mns_social as $ico => $url)<a href="{{ $url }}" target="_blank" rel="noopener" aria-label="{{ $ico }}"><i class="fa-brands fa-{{ $ico }}"></i></a>@endforeach
                    </div>
                @endif
            </div>
            <div class="col-6 col-lg-2">
                <h5>{{ get_phrase('Prepare') }}</h5>
                <ul>
                    <li><a href="{{ route('exam.index') }}">{{ get_phrase('Mock Tests') }}</a></li>
                    <li><a href="{{ route('courses') }}">{{ get_phrase('Courses') }}</a></li>
                    <li><a href="{{ route('bootcamps') }}">{{ get_phrase('Bootcamp') }}</a></li>
                    <li><a href="{{ route('tutor_list') }}">{{ get_phrase('Find A Tutor') }}</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h5>{{ get_phrase('Company') }}</h5>
                <ul>
                    <li><a href="{{ route('about.us') }}">{{ get_phrase('About Us') }}</a></li>
                    <li><a href="{{ route('blogs') }}">{{ get_phrase('Blog') }}</a></li>
                    <li><a href="{{ route('faq') }}">{{ get_phrase('FAQ') }}</a></li>
                    <li><a href="{{ route('contact.us') }}">{{ get_phrase('Contact') }}</a></li>
                </ul>
            </div>
            <div class="col-lg-4">
                <h5>{{ get_phrase('Stay in the loop') }}</h5>
                <p style="font-size:14.5px;line-height:1.6">{{ get_phrase('Exam tips, new mock tests and offers — no spam.') }}</p>
                <form action="{{ route('newsletter.store') }}" method="post" class="news" id="newslater-form">
                    @csrf
                    <input type="email" name="email" required placeholder="{{ get_phrase('Email address') }}">
                    @if (get_frontend_settings('recaptcha_status'))
                        <button class="mns-btn mns-btn-primary g-recaptcha" data-sitekey="{{ get_frontend_settings('recaptcha_sitekey') }}" data-callback="onNewslaterSubmit" data-action="submit">{{ get_phrase('Join') }}</button>
                    @else
                        <button class="mns-btn mns-btn-primary">{{ get_phrase('Join') }}</button>
                    @endif
                </form>
                <ul class="mt-4" style="font-size:14px">
                    @if ($mns_phone !== '')<li><i class="fa-solid fa-phone me-2"></i><a href="tel:{{ preg_replace('/[^+0-9]/', '', $mns_phone) }}">{{ $mns_phone }}</a></li>@endif
                    @if (trim((string) get_settings('address')) !== '' && !str_contains((string) get_settings('address'), 'Sydney'))<li><i class="fa-solid fa-location-dot me-2"></i>{{ get_settings('address') }}</li>@endif
                    @if ($mns_email)<li><i class="fa-solid fa-envelope me-2"></i><a href="mailto:{{ $mns_email }}">{{ $mns_email }}</a></li>@endif
                </ul>
            </div>
        </div>
        <div class="legal">
            <span>&copy; {{ date('Y') }} MNS Institute. {{ get_phrase('All rights reserved.') }}</span>
            <ul>
                <li><a href="{{ route('privacy.policy') }}">{{ get_phrase('Privacy Policy') }}</a></li>
                <li><a href="{{ route('terms.condition') }}">{{ get_phrase('Terms') }}</a></li>
                <li><a href="{{ route('refund.policy') }}">{{ get_phrase('Refunds') }}</a></li>
                <li><a href="{{ route('cookie.policy') }}">{{ get_phrase('Cookies') }}</a></li>
            </ul>
        </div>
    </div>
</footer>
@push('js')
    <script>
        "use strict";
        function onNewslaterSubmit(token) { document.getElementById("newslater-form").submit(); }
    </script>
@endpush
