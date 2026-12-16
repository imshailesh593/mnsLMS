<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title', 'Mock Tests')</title>
<style>
:root{--p:#754ffe;--t:#273242;--m:#6b7280;--b:#e5e7eb;--bg:#f5f9fa}
*{box-sizing:border-box}body{margin:0;font:16px/1.55 system-ui,Segoe UI,Roboto,sans-serif;color:var(--t);background:var(--bg)}
header.top{background:#fff;border-bottom:1px solid var(--b);padding:12px 20px;display:flex;justify-content:space-between;align-items:center}
header.top a{color:var(--t);text-decoration:none;font-weight:600}.wrap{max-width:1100px;margin:24px auto;padding:0 16px}
.card{background:#fff;border:1px solid var(--b);border-radius:12px;padding:18px;margin-bottom:16px}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px}
.btn{display:inline-block;background:var(--p);color:#fff;border:0;border-radius:10px;padding:10px 18px;font-size:15px;cursor:pointer;text-decoration:none}
.btn.alt{background:#fff;color:var(--p);border:1px solid var(--p)}.muted{color:var(--m);font-size:14px}
.tag{display:inline-block;background:#eef;border-radius:20px;padding:2px 10px;font-size:12px;margin-right:6px}
.flash{padding:10px 14px;border-radius:8px;margin-bottom:14px}.ok{background:#d9f7e4}.err{background:#fde2e2}
table{width:100%;border-collapse:collapse}td,th{padding:8px;border-bottom:1px solid var(--b);text-align:left;vertical-align:top}
</style>
@stack('head')
</head>
<body>
<header class="top"><a href="{{ route('exam.index') }}">Mock Tests</a>
<span>@auth {{ auth()->user()->name }} · <a href="{{ route('home') }}">Home</a> @else <a href="{{ route('login') }}">Log in</a> @endauth</span></header>
<div class="wrap">
@if (session('success'))<div class="flash ok">{{ session('success') }}</div>@endif
@if (session('error'))<div class="flash err">{{ session('error') }}</div>@endif
@yield('content')
</div>
</body></html>
