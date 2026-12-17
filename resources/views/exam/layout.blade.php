<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title', 'Mock Tests')</title>
<link rel="icon" href="{{ asset('favicon.ico') }}">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<style>
:root{--p:#2f6fed;--p6:#2459cc;--p5:#eef4ff;--t:#0b1530;--t2:#1f2a44;--m:#5b6784;--b:#e4e9f4;--bg:#f4f6fc;--ok:#12b76a;--warn:#f79009;--bad:#d92d20}
*{box-sizing:border-box}body{margin:0;font:15.5px/1.6 "Plus Jakarta Sans",system-ui,Segoe UI,Roboto,sans-serif;color:var(--t2);background:var(--bg);-webkit-font-smoothing:antialiased}
h1,h2,h3,h4{color:var(--t);letter-spacing:-.02em;margin:0 0 10px;line-height:1.2}h1{font-size:30px;font-weight:800}h2{font-size:22px;font-weight:800}h3{font-size:17px;font-weight:700}
header.top{background:#0b1530;padding:0 24px;height:64px;display:flex;justify-content:space-between;align-items:center;position:sticky;top:0;z-index:20}
header.top a{color:#dbe5ff;text-decoration:none;font-weight:600;font-size:14.5px}header.top a:hover{color:#fff}header.top span{color:#8fa2d6;font-size:14.5px}
.brand{display:flex;align-items:center;gap:11px;color:#fff!important;font-weight:800!important;font-size:16px!important}.brand img{width:34px;height:34px;border-radius:9px}
.brand small{display:block;color:#8fa2d6;font-size:10.5px;font-weight:600;letter-spacing:.09em;text-transform:uppercase;line-height:1.1}
.wrap{max-width:1120px;margin:28px auto;padding:0 20px}
.card{background:#fff;border:1px solid var(--b);border-radius:16px;padding:22px;margin-bottom:16px;box-shadow:0 1px 2px rgba(11,21,48,.04),0 8px 22px rgba(11,21,48,.05)}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:16px}.grid .card{margin:0;display:flex;flex-direction:column;transition:.2s}.grid .card:hover{transform:translateY(-3px);box-shadow:0 18px 40px rgba(11,21,48,.12)}
.btn{display:inline-flex;align-items:center;gap:8px;background:var(--p);color:#fff;border:1px solid var(--p);border-radius:11px;padding:10px 20px;font:700 14.5px "Plus Jakarta Sans",system-ui,sans-serif;cursor:pointer;text-decoration:none;box-shadow:0 6px 16px rgba(47,111,237,.25);transition:.15s}
.grid .card .tag{align-self:flex-start}.grid .card .btn{justify-content:center;margin-top:auto}.btn:hover{background:var(--p6);border-color:var(--p6)}.btn.alt{background:#fff;color:var(--p);border-color:var(--b);box-shadow:none}.btn.alt:hover{border-color:var(--p);background:var(--p5)}
.muted{color:var(--m);font-size:14px}
.tag{display:inline-block;background:var(--p5);color:var(--p6);border-radius:99px;padding:3px 11px;font-size:12px;font-weight:700;margin:0 6px 4px 0}
.flash{padding:12px 16px;border-radius:12px;margin-bottom:16px;font-weight:600}.ok{background:#e7f8ef;color:#067647}.err{background:#fee4e2;color:#b42318}
table{width:100%;border-collapse:collapse}th{font-size:12.5px;text-transform:uppercase;letter-spacing:.06em;color:var(--m);font-weight:700}td,th{padding:11px 10px;border-bottom:1px solid var(--b);text-align:left;vertical-align:top}
input[type=text],input[type=number],select,textarea{font:inherit;border:1px solid var(--b);border-radius:10px;padding:9px 12px;background:#fff;color:var(--t)}
input:focus,select:focus,textarea:focus{outline:none;border-color:var(--p);box-shadow:0 0 0 4px rgba(47,111,237,.12)}
@media(max-width:700px){.wrap{margin:18px auto;padding:0 14px}h1{font-size:25px}}
</style>
@stack('head')
</head>
<body>
<header class="top"><a class="brand" href="{{ route('exam.index') }}"><img src="{{ asset('assets/frontend/default/image/mns-logo.png') }}" alt=""><span>MNS Institute<small>Mock Tests</small></span></a>
<span>@auth {{ auth()->user()->name }} &nbsp;·&nbsp; <a href="{{ route('my.courses') }}">My learning</a> &nbsp;·&nbsp; <a href="{{ route('home') }}">Home</a> @else <a href="{{ route('login') }}">Log in</a> @endauth</span></header>
<div class="wrap">
@if (session('success'))<div class="flash ok">{{ session('success') }}</div>@endif
@if (session('error'))<div class="flash err">{{ session('error') }}</div>@endif
@yield('content')
</div>
</body></html>
