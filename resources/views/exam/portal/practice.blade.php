@extends('exam.portal.layout')
@section('title', 'Practice')
@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px"><h1 style="font-size:30px">Practice</h1><span class="card" style="padding:10px 16px;background:#f2fbff;border-color:#c7e8f7;color:#0e6a8c;font-weight:600">Practise one part at a time and see your score straight away</span></div>

<div class="tabs" style="margin-top:18px">@foreach(\App\Http\Controllers\Exam\PortalController::SKILLS as $s)<a class="{{ $skill===$s?'on':'' }}" href="{{ route('exam.portal.practice', ['skill'=>$s]) }}">{{ ucfirst($s) }}</a>@endforeach</div>

<div class="cards4">
  <div class="c4 a">▣ Total : {{ $counts['total'] }}</div><div class="c4 b">✓ Practiced : {{ $counts['practiced'] }}</div>
  <div class="c4 c">⏸ In progress : {{ $counts['in_progress'] }}</div><div class="c4 d">✕ Not Practiced : {{ $counts['not_practiced'] }}</div>
</div>

<form class="filters" method="get">
  <input type="hidden" name="skill" value="{{ $skill }}">
  <input type="text" name="q" value="{{ request('q') }}" placeholder="Search by ID or test">
  <select name="part" onchange="this.form.submit()"><option value="">All parts</option>@foreach($partNums as $n)<option value="{{ $n }}" @selected((int)request('part')===$n)>Part {{ $n }}</option>@endforeach</select>
  <select name="status" onchange="this.form.submit()"><option value="">Status</option>@foreach(['not_practiced'=>'Not practiced','in_progress'=>'In progress','practiced'=>'Practiced'] as $k=>$v)<option value="{{ $k }}" @selected(request('status')===$k)>{{ $v }}</option>@endforeach</select>
  <select name="qtype" onchange="this.form.submit()"><option value="">Question type</option>@foreach($qtypeOpts as $t)<option value="{{ $t }}" @selected(request('qtype')===$t)>{{ ucfirst(str_replace('_',' ',$t)) }}</option>@endforeach</select>
  <a class="reset" href="{{ route('exam.portal.practice', ['skill'=>$skill]) }}">⟲ Reset Filter</a>
</form>

<table class="tl"><thead><tr><th>Question ID</th><th>Source</th><th>Score</th><th>Actions</th><th>Status</th></tr></thead><tbody>
@forelse($rows as $r)
  <tr>
    <td><div class="nm">{{ $r->code }}@if($r->is_free)<span class="badge free">Free</span>@elseif($r->locked)<span class="badge addon">Add-on</span>@endif</div>
      <div class="meta">{{ $r->part_title ?: $r->sec_title }} · {{ $r->qn }} question{{ $r->qn==1?'':'s' }} · {{ ucfirst(str_replace('_',' ',implode(', ', $r->qtypes))) }}</div></td>
    <td class="muted">{{ $r->test_title }}</td>
    <td class="nm">{{ $r->p_best !== null ? rtrim(rtrim(number_format($r->p_best,1),'0'),'.').' / '.rtrim(rtrim(number_format($r->p_max,1),'0'),'.') : '----' }}</td>
    <td>
      @if($r->locked)<a class="btn up" href="{{ route('exam.portal.series') }}">Upgrade</a>
      @elseif($r->p_status==='in_progress')<a class="btn alt" href="{{ route('exam.run', $r->p_live) }}">Resume</a>
      @else
        @if($r->p_status==='practiced')<a class="btn alt" href="{{ route('exam.result', $r->p_last) }}">Review</a>@endif
        <form method="post" action="{{ route('exam.portal.practice.start', $r->part_id) }}" style="display:inline">@csrf<button class="btn alt">{{ $r->p_status==='practiced' ? 'Practice again' : 'Practice' }}</button></form>
      @endif
    </td>
    <td class="{{ $r->locked ? 'st-locked' : ($r->p_status==='practiced' ? 'st-completed' : ($r->p_status==='in_progress' ? 'st-paused' : 'st-not_started')) }}">{{ $r->locked ? 'Locked 🔒' : ['practiced'=>'Practiced','in_progress'=>'In progress','not_practiced'=>'Not Practiced'][$r->p_status] }}</td>
  </tr>
@empty
  <tr><td colspan="5" class="empty">No practice items for {{ $skill }} yet.</td></tr>
@endforelse
</tbody></table>
@if($rows->lastPage() > 1)
<div class="pg"><span>Showing {{ $rows->firstItem() }} to {{ $rows->lastItem() }} of {{ $rows->total() }} entries</span>
  @foreach(range(1,$rows->lastPage()) as $p)@if($p==$rows->currentPage())<span class="cur">{{ $p }}</span>@else<a href="{{ $rows->url($p) }}">{{ $p }}</a>@endif @endforeach</div>
@endif
@endsection
