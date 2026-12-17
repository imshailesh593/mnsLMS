<!DOCTYPE html>
<html lang="en">

<head>
    @include('layouts.seo')
    @stack('meta')

    <!-- fav icon -->
    <link rel="shortcut icon" href="{{ favicon_url() }}" />

    <!-- owl carousel -->
    <link rel="stylesheet" href="{{ asset('assets/frontend/default/css/owl.carousel.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/frontend/default/css/owl.theme.default.min.css') }}">

    <!-- Jquery Ui Css -->
    <link rel="stylesheet" href="{{ asset('assets/frontend/default/css/jquery-ui.css') }}">

    <!-- Nice Select Css -->
    <link rel="stylesheet" href="{{ asset('assets/frontend/default/css/nice-select.css') }}">

    <!-- Fontawasome Css -->
    <link rel="stylesheet" href="{{ asset('assets/frontend/default/css/all.min.css') }}">

    {{-- New Css Link --}}
    <link rel="stylesheet" href="{{ asset('assets/frontend/default/vendors/swiper/swiper-bundle.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/frontend/default/vendors/slick/slick.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/frontend/default/vendors/slick/slick-theme.css') }}">

    <!-- Flat Pickr -->
    <link rel="stylesheet" href="{{ asset('assets/frontend/default/vendors/flatpickr/flatpickr.min.css') }}">

    <!-- FlatIcons Css -->
    <link rel="stylesheet" href="{{ asset('assets/global/icons/uicons-bold-rounded/css/uicons-bold-rounded.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/global/icons/uicons-regular-rounded/css/uicons-regular-rounded.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/global/icons/uicons-solid-rounded/css/uicons-solid-rounded.css') }}" />

    <!-- Custom Fonts -->
    <link rel="stylesheet" href="{{ asset('assets/frontend/default/css/custome-front/custom-fronts.css') }}">

    <!-- Player Css -->
    <link rel="stylesheet" href="{{ asset('assets/frontend/default/css/plyr.css') }}">

    <!-- Bootstrap Css -->
    <link rel="stylesheet" href="{{ asset('assets/frontend/default/css/bootstrap.min.css') }}">

    <!-- Main Css -->
    <link rel="stylesheet" href="{{ asset('assets/frontend/default/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/frontend/default/css/responsive.css') }}">

    <!-- Yaireo Tagify -->
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/global/tagify-master/dist/tagify.css') }}" rel="stylesheet" type="text/css" />

    <!-- Custom Style -->
    <link rel="stylesheet" href="{{ asset('assets/frontend/default/css/custom_style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/frontend/default/css/new_responsive.css') }}">

    <!-- MNS design system -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('assets/frontend/default/css/mns-theme.css') }}?v=10">

    <!-- Jquery Js -->
    <script src="{{ asset('assets/frontend/default/js/jquery-3.7.1.min.js') }}"></script>
    @stack('css')

</head>

<body>
    @php $current_route_name = Route::currentRouteName(); @endphp
    @php
        if (session('home')) {
            $home_page = App\Models\Builder_page::where('id', session('home'))->firstOrNew();
        } else {
            $home_page = App\Models\Builder_page::where('status', 1)->firstOrNew();
        }
    @endphp

    @if ($home_page->is_permanent == 1)
        @include('components.home_made_by_developer.top_bar')
        @include('components.home_made_by_developer.header')
        <section> 
            @yield('content')
        </section>
        @include('components.home_made_by_developer.footer')
    @else
        @if ($current_route_name == 'home' || $current_route_name == 'admin.page.preview')
            <section>
                @yield('content')
            </section>
        @else
            @php $builder_files = $home_page->html ? json_decode($home_page->html, true) : []; @endphp
            @if (in_array('top_bar', $builder_files))
                @include('components.home_made_by_builder.top_bar')
            @endif

            @if (in_array('header', $builder_files))
                @include('components.home_made_by_builder.header')
            @endif

            <section>
                @yield('content')
            </section>

            @if (in_array('footer', $builder_files))
                @include('components.home_made_by_builder.footer')
            @endif
        @endif
    @endif

    <!-- Bootstrap Js -->
    <script src="{{ asset('assets/frontend/default/js/bootstrap.bundle.min.js') }}"></script>


    <!-- nice select js -->
    <script src="{{ asset('assets/frontend/default/js/jquery.nice-select.min.js') }}"></script>

    {{-- New Js Link  --}}
    <script src="{{ asset('assets/frontend/default/vendors/swiper/swiper-bundle.min.js') }}"></script>
    <script src="{{ asset('assets/frontend/default/vendors/counterup/jquery.counterup.min.js') }}"></script>
    <script src="{{ asset('assets/frontend/default/vendors/counterup/jquery.waypoints.js') }}"></script>
    <script src="{{ asset('assets/frontend/default/vendors/slick/slick.min.js') }}"></script>

    <script src="{{ asset('assets/frontend/default/vendors/flatpickr/flatpickr.min.js') }}"></script>

    <!-- owl carousel js -->
    <script src="{{ asset('assets/frontend/default/js/owl.carousel.min.js') }}"></script>


    <!-- Player Js -->
    <script src="{{ asset('assets/frontend/default/js/plyr.js') }}"></script>


    <!-- Yaireo Tagify -->
    <script src="{{ asset('assets/global/tagify-master/dist/tagify.min.js') }}"></script>


    <!-- Jquery Ui Js -->
    <script src="{{ asset('assets/frontend/default/js/jquery-ui.min.js') }}"></script>


    <!-- price range Js -->
    <script src="{{ asset('assets/frontend/default/js/price_range_script.js') }}"></script>


    <!-- Main Js -->
    <script src="{{ asset('assets/frontend/default/js/script.js') }}"></script>

    @if(get_frontend_settings('cookie_status'))
        @include('frontend.default.cookie')
    @endif
 
    <!-- End Footer -->
    @include('frontend.default.modal')
    <!-- toster file -->
    @include('frontend.default.toaster')
    <!-- custom scripts -->
    @include('frontend.default.scripts')
    @stack('js')
    
<style>
    
.gradient {
    background-image: linear-gradient( to right, #2f6fed 0%, #2459cc 51%, #2f6fed 100% );
    transition: 0.5s;
    background-size: 200% auto;
    box-shadow: 0 0 20px #eee;
}

:root {
    --font-family: "Poppins", sans-serif;
    --bg-white: #fff;
    --text-color: #6b7385;
    --color-white: #fff;
    --color-1: #2f6fed;
    --color-2: #192335;
    --color-black: #000;
    --box-shadow: rgba(100, 100, 111, 0.2) 12px 11px 34px 11px;
    --box-shadow-2: rgba(100, 100, 111, 0.2) 0px 7px 29px 0px;
}

.ps-border{
    /*background-image: linear-gradient( to right, #c664ff 0%, #84c2bc 51%, #c664ff 100% );*/
}

.pr-wrap {
    background-image: linear-gradient( to right, #2f6fed 0%, #2459cc 51%, #2f6fed 100% );
    transition: 0.5s;
    background-size: 200% auto;
    box-shadow: 0 0 20px #eee;
    border-radius: 20px;
}

.user-slider .owl-nav .owl-prev, .user-slider .owl-nav .owl-next {
    background-image: linear-gradient( to right, #2f6fed 0%, #2459cc 51%, #2f6fed 100% ) !important;
}

.logo-image img {
    height: 90px;
    object-fit: cover;
}

body > section > header > div > div.row.flex-md-nowrap > div:nth-child(2){
    margin-top:22px;
    margin-left:15px;
}

body > section > header > div > div.row.flex-md-nowrap > div.col-sm-5.col-md-3.col-xl-4.ms-lg-0.col-auto.ms-auto{
    margin-top:22px;
}

body > section > header > div > div.row.flex-md-nowrap > div.ms-lg-auto.col-auto{
    margin-top:28px;
}


.sidebar-logo-area .sidebar-logo-lg {
    height: 80px !important;
    margin-left: 15px;
    padding-left: auto;
}

.profile-banner-area {
    background: linear-gradient(90deg, #0D98BA 26%, #0D98BA 93%);
    width: 100%;
    height: 310px;
    position: relative;
    z-index: -1;
}

/*.profile-banner-area {*/
/*    background: linear-gradient(90deg, #2459cc 26%, #0D98BA 93%);*/
/*    width: 100%;*/
/*    height: 310px;*/
/*    position: relative;*/
/*    z-index: -1;*/
/*}*/

.breadcum-area {
    background: linear-gradient(90deg, #0D98BA 26%, #0D98BA 93%);
    position: relative;
    z-index: 0;
}

/*.breadcum-area {*/
/*    background: linear-gradient(90deg, #2459cc 26%, #0D98BA 93%);*/
/*    position: relative;*/
/*    z-index: 0;*/
/*}*/

/*.gradient {*/
/*    background-image: linear-gradient( to right, #2f57ef 0%, #c664ff 51%, #c664ff 100% );*/
/*    transition: 0.5s;*/
/*    background-size: 200% auto;*/
/*    box-shadow: 0 0 20px #eee;*/
/*}*/


.coourse-playlist-item.active {
    background: linear-gradient(90deg, #0D98BA 26%, #0D98BA 93%) !important;
}


    
</style>    


<script>
    
    $(document).ready(function(){
        
        $('.btn-purple-sm2').addClass('eBtn gradient');
        
        
    });
    
    
    
</script>

    
    
</body>





</html>
