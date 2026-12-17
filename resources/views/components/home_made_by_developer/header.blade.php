@php
    $parent_categories = DB::table('categories')->where('parent_id', 0)->latest('id')->take(10)->get();
    $current_route = Route::currentRouteName();
    $mns_user = auth()->user();
    $mns_cart = $mns_user ? App\Models\CartItem::where('user_id', $mns_user->id)->count() : 0;
    $mns_logo = asset('assets/frontend/default/image/mns-logo.png');
@endphp

<header class="mns-header">
    <div class="container">
        <div class="bar">
            <a href="{{ route('home') }}" class="mns-brand">
                <img src="{{ $mns_logo }}" alt="MNS Institute">
                <span><b>MNS Institute</b><small>{{ get_phrase('Go Global') }}</small></span>
            </a>

            <ul class="mns-nav">
                <li><a href="{{ route('home') }}" class="@if ($current_route == 'home') active @endif">{{ get_phrase('Home') }}</a></li>
                <li><a href="{{ route('exam.index') }}" class="@if (str_starts_with((string) $current_route, 'exam.')) active @endif">{{ get_phrase('Mock Tests') }}</a></li>
                <li>
                    <a href="{{ route('courses') }}" class="@if ($current_route == 'courses') active @endif">{{ get_phrase('Courses') }} <i class="fa-solid fa-angle-down" style="font-size:10px"></i></a>
                    <ul class="mns-drop">
                        @foreach ($parent_categories as $cat)
                            <li><a href="{{ route('courses', $cat->slug) }}"><i class="{{ $cat->icon ?: 'fa-solid fa-book' }}"></i>{{ ucfirst($cat->title) }}</a></li>
                        @endforeach
                        <li><a href="{{ route('courses') }}"><i class="fa-solid fa-list-ul"></i>{{ get_phrase('All Courses') }}</a></li>
                    </ul>
                </li>
                <li><a href="{{ route('bootcamps') }}" class="@if (in_array($current_route, ['bootcamps', 'bootcamp.details'])) active @endif">{{ get_phrase('Bootcamp') }}</a></li>
                <li><a href="{{ route('tutor_list') }}" class="@if ($current_route == 'tutor_list') active @endif">{{ get_phrase('Find A Tutor') }}</a></li>
            </ul>

            <form action="{{ route('courses') }}" method="get" class="mns-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="search" placeholder="{{ get_phrase('Search courses') }}" value="{{ request('search') }}">
            </form>

            <div class="mns-actions">
                <a href="{{ route('cart') }}" class="mns-icon-btn" title="{{ get_phrase('Cart') }}">
                    <i class="fa-solid fa-bag-shopping"></i>
                    @if ($mns_cart > 0)<span class="mns-badge">{{ $mns_cart }}</span>@endif
                </a>
                @if ($mns_user)
                    <a href="{{ route('wishlist') }}" class="mns-icon-btn mns-hide-md" title="{{ get_phrase('Wishlist') }}"><i class="fa-regular fa-heart"></i></a>
                    <div class="dropdown mns-user mns-hide-md">
                        <button class="us-btn dropdown-toggle p-0 border-0 bg-transparent" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <img src="{{ get_image($mns_user->photo) }}" alt="{{ $mns_user->name }}">
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" style="border-radius:14px;border-color:var(--mns-line);box-shadow:var(--mns-shadow-lg);min-width:220px;padding:8px">
                            <li class="px-3 py-2"><b style="color:var(--mns-ink)">{{ ucfirst($mns_user->name) }}</b><br><small>{{ ucfirst($mns_user->role) }}</small></li>
                            <li><hr class="dropdown-divider"></li>
                            @if (in_array($mns_user->role, ['admin', 'instructor']))
                                <li><a class="dropdown-item" href="{{ route($mns_user->role . '.dashboard') }}">{{ get_phrase('Dashboard') }}</a></li>
                            @endif
                            @if ($mns_user->role != 'admin')
                                <li><a class="dropdown-item" href="{{ route('my.courses') }}">{{ get_phrase('My Courses') }}</a></li>
                                <li><a class="dropdown-item" href="{{ route('exam.index') }}">{{ get_phrase('Mock Tests') }}</a></li>
                                <li><a class="dropdown-item" href="{{ route('my.bootcamps') }}">{{ get_phrase('My Bootcamps') }}</a></li>
                                <li><a class="dropdown-item" href="{{ route('message') }}">{{ get_phrase('Message') }}</a></li>
                                <li><a class="dropdown-item" href="{{ route('purchase.history') }}">{{ get_phrase('Purchase History') }}</a></li>
                                <li><a class="dropdown-item" href="{{ route('my.profile') }}">{{ get_phrase('My Profile') }}</a></li>
                            @endif
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="{{ route('logout') }}">{{ get_phrase('Log Out') }}</a></li>
                        </ul>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="mns-btn mns-btn-ghost mns-hide-md">{{ get_phrase('Log in') }}</a>
                    <a href="{{ route('register.form') }}" class="mns-btn mns-btn-primary mns-hide-md">{{ get_phrase('Sign up') }}</a>
                @endif
                <button class="mns-icon-btn mns-menu-toggle border-0 bg-transparent" type="button" data-bs-toggle="offcanvas" data-bs-target="#mnsMobileNav" aria-controls="mnsMobileNav" aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
            </div>
        </div>
    </div>
</header>

<div class="offcanvas offcanvas-start" tabindex="-1" id="mnsMobileNav" style="max-width:320px">
    <div class="offcanvas-header">
        <a href="{{ route('home') }}" class="mns-brand"><img src="{{ $mns_logo }}" alt=""><span><b>MNS Institute</b></span></a>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        <form action="{{ route('courses') }}" method="get" class="mns-search mb-3" style="max-width:none;display:block">
            <i class="fa-solid fa-magnifying-glass"></i><input type="text" name="search" placeholder="{{ get_phrase('Search courses') }}">
        </form>
        <ul class="list-unstyled d-grid gap-1 mb-4">
            @foreach ([['home', 'Home'], ['exam.index', 'Mock Tests'], ['courses', 'Courses'], ['bootcamps', 'Bootcamp'], ['tutor_list', 'Find A Tutor']] as [$r, $label])
                <li><a class="d-block px-3 py-2 rounded-3 fw-semibold text-decoration-none" style="color:var(--mns-ink-2)" href="{{ route($r) }}">{{ get_phrase($label) }}</a></li>
            @endforeach
            @auth
                @if ($mns_user->role != 'admin')
                    <li><a class="d-block px-3 py-2 rounded-3 fw-semibold text-decoration-none" style="color:var(--mns-ink-2)" href="{{ route('my.courses') }}">{{ get_phrase('My Courses') }}</a></li>
                    <li><a class="d-block px-3 py-2 rounded-3 fw-semibold text-decoration-none" style="color:var(--mns-ink-2)" href="{{ route('my.profile') }}">{{ get_phrase('My Profile') }}</a></li>
                @else
                    <li><a class="d-block px-3 py-2 rounded-3 fw-semibold text-decoration-none" style="color:var(--mns-ink-2)" href="{{ route('admin.dashboard') }}">{{ get_phrase('Dashboard') }}</a></li>
                @endif
            @endauth
        </ul>
        @auth
            <a href="{{ route('logout') }}" class="mns-btn mns-btn-ghost w-100 justify-content-center">{{ get_phrase('Log Out') }}</a>
        @else
            <div class="d-grid gap-2">
                <a href="{{ route('login') }}" class="mns-btn mns-btn-ghost justify-content-center">{{ get_phrase('Log in') }}</a>
                <a href="{{ route('register.form') }}" class="mns-btn mns-btn-primary justify-content-center">{{ get_phrase('Sign up') }}</a>
            </div>
        @endauth
    </div>
</div>
