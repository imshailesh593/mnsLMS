@extends('exam.portal.layout')
@section('title', 'Band Calculator')
@section('content')
<h1 style="font-size:30px;margin-bottom:6px">IELTS Band Score Calculator</h1><p class="muted">Average of four sections, rounded the official way: .25 rounds up to the next half band, .75 rounds up to the next whole band.</p>
<div class="card" style="max-width:760px;margin-top:18px"><div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px">
@foreach(['Listening','Reading','Writing','Speaking'] as $s)<label style="font-weight:700;color:var(--t)">{{ $s }}<select class="bc" style="width:100%;margin-top:6px;font:600 15px inherit;padding:11px;border:1px solid var(--b);border-radius:10px">@for($b=9;$b>=0;$b-=.5)<option value="{{ $b }}" @selected($b==6)>{{ number_format($b,1) }}</option>@endfor</select></label>@endforeach</div>
<div style="text-align:center;margin-top:26px"><div style="font-size:60px;font-weight:800;color:var(--p)" id="ov">6.0</div><div style="font-weight:700;color:var(--m);letter-spacing:.08em">OVERALL BAND</div><div id="lv" style="margin-top:6px;font-weight:700;color:var(--t)"></div></div></div>
<script>
var L={9:'Expert User',8:'Very Good User',7:'Good User',6:'Competent User',5:'Modest User',4:'Limited User',3:'Extremely Limited User',2:'Intermittent User',1:'Non User',0:'Did not attempt'};
function calc(){var v=[...document.querySelectorAll('.bc')].map(s=>+s.value),m=v.reduce((a,b)=>a+b,0)/4,o=Math.floor(m*2+0.5+1e-9)/2;document.getElementById('ov').textContent=o.toFixed(1);document.getElementById('lv').textContent=L[Math.floor(o)]||''}
document.querySelectorAll('.bc').forEach(s=>s.onchange=calc);calc();
</script>
@endsection
