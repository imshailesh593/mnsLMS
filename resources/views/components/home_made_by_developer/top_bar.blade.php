@php
    $mns_phone = trim((string) get_settings('phone'));
    $mns_phone = str_contains($mns_phone, '143-52') ? '' : $mns_phone; // stock placeholder
@endphp
<div class="mns-announce">
    <div class="container">
        <span>
            <i class="fa-solid fa-bolt me-1" style="color:var(--mns-accent)"></i>
            {{ get_phrase('Free IELTS, OET & PTE mock test — see your band in minutes.') }}
            <a href="{{ route('exam.index') }}" class="ms-2">{{ get_phrase('Try it now') }} &rarr;</a>
        </span>
        <span class="mns-hide-md">
            @if ($mns_phone !== '')
                <a href="tel:{{ $mns_phone }}"><i class="fa-solid fa-phone me-1"></i>{{ $mns_phone }}</a><span class="sep">|</span>
            @endif
            <a href="{{ route('contact.us') }}">{{ get_phrase('Contact us') }}</a>
        </span>
    </div>
</div>
