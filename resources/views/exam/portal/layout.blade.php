<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title', 'Test Portal') · MNS Institute</title>
<link rel="icon" href="{{ asset('favicon.ico') }}">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<style>
:root{--p:#0a1a8c;--p2:#1736d6;--pl:#eef1ff;--t:#0b1530;--t2:#1f2a44;--m:#5b6784;--b:#e8ebf5;--bg:#fff;--ok:#12b76a;--warn:#f79009;--bad:#d92d20;--acc:#ffd23f}
*{box-sizing:border-box}body{margin:0;font:15px/1.55 "Plus Jakarta Sans",system-ui,Segoe UI,Roboto,sans-serif;color:var(--t2);background:#fff;-webkit-font-smoothing:antialiased}
a{color:inherit;text-decoration:none}h1,h2,h3{color:var(--t);letter-spacing:-.02em;margin:0;line-height:1.2}
.app{display:grid;grid-template-columns:272px 1fr;min-height:100vh}
aside{border-right:1px solid var(--b);padding:18px 16px;position:sticky;top:0;height:100vh;overflow:auto;background:#fff}
.logo{display:flex;align-items:center;gap:10px;padding:6px 10px 20px;font-weight:800;color:var(--p);font-size:18px}.logo img{width:36px;height:36px;border-radius:10px}
.logo small{display:block;font-size:10.5px;color:var(--m);letter-spacing:.09em;text-transform:uppercase;font-weight:700;line-height:1.1}
.grp{font-size:11.5px;font-weight:800;color:#8b94ad;letter-spacing:.1em;text-transform:uppercase;padding:14px 12px 6px}
.nav a{display:flex;align-items:center;gap:12px;padding:10px 12px;border-radius:12px;font-weight:600;color:var(--t2);margin-bottom:2px}
.nav a i{width:34px;height:34px;border-radius:10px;background:#f1f3fa;display:grid;place-items:center;font-style:normal;font-size:16px}
.nav a:hover{background:#f6f7fd}.nav a.on{background:var(--pl);color:var(--p)}.nav a.on i{background:var(--p);color:#fff}
main{min-width:0}
.top{display:flex;align-items:center;gap:12px;padding:14px 28px;border-bottom:1px solid var(--b);position:sticky;top:0;background:#fff;z-index:10}
.mod{background:var(--p);color:#fff;border-radius:11px;padding:10px 16px;font-weight:700;font-size:14px;border:0;font-family:inherit}
select.mod{appearance:none;padding-right:16px;cursor:pointer}
.sp{flex:1}.user{display:flex;align-items:center;gap:10px;font-weight:700;color:var(--t)}.user small{display:block;color:var(--m);font-weight:500;font-size:12px;line-height:1.1}
.av{width:42px;height:42px;border-radius:50%;background:#e8ebf5;display:grid;place-items:center;font-weight:800;color:var(--p)}
.page{padding:28px;max-width:1280px}
.hero{background:linear-gradient(135deg,#0a1a8c,#0b2bd0);color:#fff;border-radius:22px;padding:26px 30px}
.hero h2{color:#fff;font-size:30px}.hero h2 b{color:var(--acc);border-bottom:3px solid var(--acc)}
.pill{display:inline-flex;align-items:center;gap:8px;border:0;border-radius:11px;padding:10px 16px;font:700 13.5px/1 inherit;cursor:pointer;background:#fff;color:var(--p)}
.pill.y{background:var(--acc);color:#1b1b1b}
.bar{height:10px;background:rgba(255,255,255,.18);border-radius:99px;overflow:hidden}.bar>div{height:100%;background:var(--acc);border-radius:99px}
.card{background:#fff;border:1px solid var(--b);border-radius:18px;padding:22px}
.dgrid{display:grid;grid-template-columns:1fr 340px;gap:20px}
.stat{border:1px solid var(--b);border-radius:16px;padding:16px 18px;margin-bottom:14px}
.stat .n{font-size:30px;font-weight:800;color:var(--t)}.stat .n small{font-size:16px;color:var(--m);font-weight:600}
.btn{display:inline-flex;align-items:center;gap:8px;background:var(--p);color:#fff;border:1px solid var(--p);border-radius:10px;padding:8px 16px;font:700 13.5px "Plus Jakarta Sans",sans-serif;cursor:pointer}
.btn.dark{background:#111;border-color:#111;width:100%;justify-content:center}.btn.alt{background:#fff;color:var(--p)}.btn.up{background:linear-gradient(90deg,#d71f1f,#0a1a8c);border:0}
.cards4{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin:20px 0}
.c4{border:1.5px solid;border-radius:14px;padding:16px 20px;font-weight:700;font-size:17px;color:var(--t)}
.c4.a{background:#f2f8ff;border-color:#bcd8f7}.c4.b{background:#f3fcf5;border-color:#aee3b9}.c4.c{background:#fffcf0;border-color:#f1dc94}.c4.d{background:#fff4fb;border-color:#f3bce0}
.filters{display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-bottom:6px}
.filters select,.filters input{font:600 14px inherit;border:1px solid var(--b);border-radius:10px;padding:11px 14px;background:#fff;color:var(--t2);min-width:140px}
.filters a.reset{color:var(--p);font-weight:700}
.tabs{display:flex;gap:8px;margin:0 0 18px}.tabs a{padding:10px 18px;border-radius:11px;background:#f1f3fa;font-weight:700;color:var(--t2)}.tabs a.on{background:var(--p);color:#fff}
table.tl{width:100%;border-collapse:collapse;margin-top:10px}.tl th{text-align:left;color:var(--p);font-size:15px;padding:14px 12px;border-bottom:1px solid var(--b)}
.tl td{padding:16px 12px;border-bottom:1px solid #f0f2f8;vertical-align:middle}.tl tr:hover td{background:#fafbff}
.tl .nm{font-weight:700;color:var(--t);font-size:15.5px}.tl .meta{color:var(--m);font-size:13px;margin-top:4px}
.badge{display:inline-block;border-radius:99px;padding:3px 12px;font-size:12.5px;font-weight:700;margin-left:6px}
.easy{background:#dcfae6;color:#067647}.medium{background:#fef0c7;color:#b54708}.hard{background:#fee4e2;color:#b42318}.addon{background:#ede9fe;color:#5925dc}.free{background:#dcfae6;color:#067647}
.st-completed{color:#067647;font-weight:700}.st-paused{color:#b54708;font-weight:700}.st-not_started{color:#c01048;font-weight:700}.st-locked{color:var(--p);font-weight:700}
.pg{display:flex;gap:6px;margin-top:18px;align-items:center;color:var(--m)}.pg a,.pg span.cur{padding:7px 13px;border-radius:9px;border:1px solid var(--b);font-weight:700;color:var(--t2)}.pg span.cur{background:var(--p);color:#fff;border-color:var(--p)}
.flash{padding:12px 16px;border-radius:12px;margin-bottom:16px;font-weight:600}.ok{background:#e7f8ef;color:#067647}.err{background:#fee4e2;color:#b42318}
.muted{color:var(--m)}.empty{padding:40px;text-align:center;color:var(--m)}
@media(max-width:1000px){.app{grid-template-columns:1fr}aside{position:static;height:auto;border-right:0;border-bottom:1px solid var(--b)}.dgrid{grid-template-columns:1fr}.cards4{grid-template-columns:repeat(2,1fr)}.page{padding:18px}}
</style>
@stack('head')
</head>
<body>
@php
  $nav = [
    ['dashboard', 'exam.portal.dashboard', 'Dashboard', '▦'],
    ['practice',  'exam.portal.practice',  'Practice', '✎'],
    ['section',   'exam.portal.section',   'Section Test', '◫'],
    ['mock',      'exam.portal.mock',      'Mock Test', '▣'],
    ['series',    'exam.portal.series',    'Test Series', '₹'],
    ['results',   'exam.portal.results',   'My Results', '✔'],
  ];
  $res = [['calculator', 'exam.portal.calculator', 'Band Calculator', '∑']];
@endphp
<div class="app">
<aside>
  <a class="logo" href="{{ route('exam.portal.dashboard') }}"><img src="{{ asset('assets/frontend/default/image/mns-logo.png') }}" alt=""><span>MNS Institute<small>Test Portal</small></span></a>
  <div class="grp">Practice</div>
  <nav class="nav">@foreach($nav as [$k,$r,$l,$i])<a class="{{ $active===$k?'on':'' }}" href="{{ route($r) }}"><i>{{ $i }}</i>{{ $l }}</a>@endforeach</nav>
  <div class="grp">Resources</div>
  <nav class="nav">@foreach($res as [$k,$r,$l,$i])<a class="{{ $active===$k?'on':'' }}" href="{{ route($r) }}"><i>{{ $i }}</i>{{ $l }}</a>@endforeach
    <a href="{{ route('my.courses') }}"><i>▶</i>My Courses</a><a href="{{ route('home') }}"><i>⌂</i>Main Website</a></nav>
</aside>
<main>
  <div class="top">
    <form method="get" action="{{ url()->current() }}">
      <select class="mod" name="exam" onchange="this.form.submit()">@foreach($types as $t)<option value="{{ $t->code }}" @selected($type && $type->id===$t->id)>{{ $t->name }}</option>@endforeach</select>
    </form>
    <span class="sp"></span>
    <div class="user"><div class="av">{{ strtoupper(substr(auth()->user()->name,0,1)) }}</div><div>{{ \Illuminate\Support\Str::limit(auth()->user()->name,18) }}<small>Student</small></div></div>
  </div>
  <div class="page">
    @if (session('success'))<div class="flash ok">{{ session('success') }}</div>@endif
    @if (session('error'))<div class="flash err">{{ session('error') }}</div>@endif
    @yield('content')
  </div>
</main>
</div>
</body></html>
