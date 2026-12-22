@extends('exam.portal.layout')
@section('title', 'Dashboard')
@php
  $first = explode(' ', trim(auth()->user()->name))[0];
  function bandChart($pts, $id){
    if(!$pts) return '<div class="empty" style="height:160px">No attempts yet &mdash; finish a test to see your progress.</div>';
    $w=640;$h=170;$n=count($pts);$o='<svg viewBox="0 0 '.$w.' '.($h+26).'" width="100%" role="img" aria-label="Band chart">';
    for($g=0;$g<=9;$g+=3){$y=$h-($g/9)*$h;$o.='<line x1="28" x2="'.$w.'" y1="'.$y.'" y2="'.$y.'" stroke="#eef0f7"/><text x="0" y="'.($y+4).'" font-size="11" fill="#8b94ad">'.$g.'</text>';}
    $bw=min(46,($w-40)/max($n,1)*.6);
    foreach($pts as $i=>$p){$x=36+$i*(($w-60)/max($n,1));$bh=($p['band']/9)*$h;$o.='<rect x="'.$x.'" y="'.($h-$bh).'" width="'.$bw.'" height="'.$bh.'" rx="6" fill="#1736d6"/><text x="'.($x+$bw/2).'" y="'.($h-$bh-5).'" font-size="11" text-anchor="middle" fill="#0b1530" font-weight="700">'.number_format($p['band'],1).'</text><text x="'.($x+$bw/2).'" y="'.($h+16).'" font-size="10.5" text-anchor="middle" fill="#8b94ad">'.e($p['label']).'</text>';}
    return $o.'</svg>';
  }
@endphp
@section('content')
<div class="dgrid">
 <div>
  <div class="hero">
    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center"><span style="font-weight:700">Welcome Back, {{ $first }}! 👋</span>
      <span><button class="pill" type="button" onclick="mic()">🎤 Check Microphone</button> <button class="pill y" type="button" onclick="setTarget()">✎ Set Target Band</button></span></div>
    <h2 style="margin:16px 0 8px">Let’s Target <b id="tb">6</b> band</h2>
    <div style="font-weight:700">Start strong and stay consistent!</div><div style="opacity:.8;margin-bottom:14px">Practice regularly and watch your skills improve.</div>
    <div style="background:rgba(255,255,255,.1);border-radius:12px;padding:12px 16px;display:flex;gap:14px;align-items:center"><span style="font-weight:700;white-space:nowrap">Weekly goal progress</span><div class="bar" style="flex:1"><div style="width:{{ min(100, round($weekDone/7*100)) }}%"></div></div><span style="font-weight:700;white-space:nowrap">{{ $weekDone }} / 7 tests completed</span></div>
  </div>
  <div class="card" style="margin-top:20px"><h3>Mock Test Performance</h3>{!! bandChart($mockSeries,'m') !!}</div>
 </div>
 <div>
  <div class="stat" style="background:#fbfff0"><div style="font-weight:700;color:var(--t)">Completed Mock Tests</div><div class="n">{{ $mockDone }} <small>/ {{ $mockTotal }}</small></div><a class="btn dark" href="{{ route('exam.portal.mock') }}">Continue Mock Prep →</a></div>
  <div class="stat" style="background:#f2fbff"><div style="font-weight:700;color:var(--t)">Completed Section Tests</div><div class="n">{{ $secDone }} <small>/ {{ $secTotal }}</small></div><a class="btn dark" href="{{ route('exam.portal.section') }}">Continue Section Prep →</a></div>
  <div class="card"><h3>Average Mock Test Band</h3><div style="font-size:44px;font-weight:800;color:var(--t);text-align:center;margin:8px 0">{{ $avg !== null ? number_format($avg,1) : '0.0' }}</div>
    <div style="display:flex;justify-content:space-between;background:#f3fbe9;border-radius:10px;padding:10px 14px;margin-bottom:8px;font-weight:700"><span>Highest Band</span><span>{{ $high !== null ? number_format($high,1) : '0.0' }}</span></div>
    <div style="display:flex;justify-content:space-between;background:#fdf0f0;border-radius:10px;padding:10px 14px;font-weight:700"><span>Lowest Band</span><span>{{ $low !== null ? number_format($low,1) : '0.0' }}</span></div></div>
 </div>
</div>

<div class="card" style="margin-top:20px"><h3>Section Test Performance</h3>
  <div class="tabs" style="margin-top:12px" id="sk">@foreach($bySkill as $s=>$pts)<a href="#" data-s="{{ $s }}" class="{{ $loop->first?'on':'' }}">{{ ucfirst($s) }}</a>@endforeach</div>
  @foreach($bySkill as $s=>$pts)<div class="skp" data-s="{{ $s }}" style="{{ $loop->first?'':'display:none' }}">{!! bandChart($pts,$s) !!}</div>@endforeach
</div>

@if($recent->count())
<div class="card" style="margin-top:20px"><h3 style="margin-bottom:8px">Recent attempts</h3><table class="tl"><tbody>
@foreach($recent as $a)<tr><td class="nm">{{ $a->test->title ?? '—' }}@if($a->part_id) <span class="badge addon">Practice</span>@endif</td><td class="muted">{{ $a->created_at->format('d M Y H:i') }}</td>
 <td>@if($a->status==='submitted'){{ $a->raw_score }}/{{ $a->max_score }} @if($a->band!==null)· <b>Band {{ $a->band }}</b>@endif @else In progress @endif</td>
 <td><a class="btn alt" href="{{ $a->status==='submitted' ? route('exam.result',$a->id) : route('exam.run',$a->id) }}">{{ $a->status==='submitted' ? 'Review' : 'Resume' }}</a></td></tr>@endforeach
</tbody></table></div>
@endif
<script>
(function(){var t=localStorage.getItem('target_band')||'6';document.getElementById('tb').textContent=t;
window.setTarget=function(){var v=prompt('Target band (1 - 9)',t);if(v&&+v>=1&&+v<=9){t=String(+v);localStorage.setItem('target_band',t);document.getElementById('tb').textContent=t}};
window.mic=function(){navigator.mediaDevices&&navigator.mediaDevices.getUserMedia({audio:true}).then(function(s){s.getTracks().forEach(function(x){x.stop()});alert('Microphone works ✔')}).catch(function(){alert('Microphone is blocked or missing. Allow access in your browser.')})};
document.querySelectorAll('#sk a').forEach(function(a){a.onclick=function(e){e.preventDefault();document.querySelectorAll('#sk a').forEach(function(x){x.classList.remove('on')});a.classList.add('on');document.querySelectorAll('.skp').forEach(function(p){p.style.display=p.dataset.s===a.dataset.s?'':'none'})}});})();
</script>
@endsection
