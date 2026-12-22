@extends('exam.portal.layout')
@section('title', $title)
@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px"><h1 style="font-size:30px">{{ $title }}</h1><span class="card" style="padding:10px 16px;background:#f2fbff;border-color:#c7e8f7;color:#0e6a8c;font-weight:600">⏱ {{ $note }}</span></div>

@if($skillTabs)
<div class="tabs" style="margin-top:18px">@foreach(\App\Http\Controllers\Exam\PortalController::SKILLS as $s)<a class="{{ $skill===$s?'on':'' }}" href="{{ route('exam.portal.section', ['skill'=>$s]) }}">{{ ucfirst($s) }}</a>@endforeach</div>
@endif

<div class="cards4">
  <div class="c4 a">▣ Total : {{ $counts['total'] }}</div><div class="c4 b">✓ Completed : {{ $counts['completed'] }}</div>
  <div class="c4 c">⏸ Paused : {{ $counts['paused'] }}</div><div class="c4 d">✕ Not Started : {{ $counts['not_started'] }}</div>
</div>

<form class="filters" method="get">
  @if($skillTabs)<input type="hidden" name="skill" value="{{ $skill }}">@endif
  <input type="text" name="q" value="{{ request('q') }}" placeholder="Search test">
  <select name="status" onchange="this.form.submit()"><option value="">Status</option>@foreach(['not_started'=>'Not started','paused'=>'Paused','completed'=>'Completed'] as $k=>$v)<option value="{{ $k }}" @selected(request('status')===$k)>{{ $v }}</option>@endforeach</select>
  <select name="difficulty" onchange="this.form.submit()"><option value="">Difficulty</option>@foreach(['easy','medium','hard'] as $d)<option value="{{ $d }}" @selected(request('difficulty')===$d)>{{ ucfirst($d) }}</option>@endforeach</select>
  <a class="reset" href="{{ url()->current() }}{{ $skillTabs ? '?skill='.$skill : '' }}">⟲ Reset Filter</a>
</form>

<table class="tl"><thead><tr><th>Test Number</th><th>Bands</th><th>Actions</th><th>Status</th></tr></thead><tbody>
@forelse($rows as $t)
  @php $can = $svc->canAccess($user, $t); @endphp
  <tr>
    <td><div class="nm">{{ $t->title }}@if($t->difficulty)<span class="badge {{ $t->difficulty }}">{{ ucfirst($t->difficulty) }}</span>@endif @if($t->is_free)<span class="badge free">Free</span>@elseif(!$can)<span class="badge addon">Add-on</span>@endif</div>
      <div class="meta">{{ $t->p_status==='completed' ? 'Attempted' : ($t->p_status==='paused' ? 'In progress' : 'Not attempted') }} · 👥 {{ number_format($t->p_students) }} students · {{ $t->duration_minutes }} min</div></td>
    <td class="nm">{{ $t->p_band !== null ? number_format($t->p_band, 1) : '----' }}</td>
    <td>
      @if(!$can)<a class="btn up" href="{{ route('exam.portal.series') }}">Upgrade</a>
      @elseif($t->p_status==='paused')<a class="btn alt" href="{{ route('exam.run', $t->p_live_id) }}">Resume</a>
      @elseif($t->p_status==='completed')<a class="btn alt" href="{{ route('exam.result', $t->p_last_id) }}">Review</a> <a class="btn alt" href="{{ route('exam.show', $t->slug) }}">Retake</a>
      @else<a class="btn alt" href="{{ route('exam.show', $t->slug) }}">Start Test</a>@endif
    </td>
    <td class="{{ $can ? 'st-'.$t->p_status : 'st-locked' }}">{{ !$can ? 'Locked 🔒' : ['completed'=>'Completed','paused'=>'Paused','not_started'=>'Not Started'][$t->p_status] }}</td>
  </tr>
@empty
  <tr><td colspan="4" class="empty">No tests match. Try resetting the filters.</td></tr>
@endforelse
</tbody></table>

@if($rows->lastPage() > 1)
<div class="pg"><span>Showing {{ $rows->firstItem() }} to {{ $rows->lastItem() }} of {{ $rows->total() }} entries</span>
  @foreach(range(1,$rows->lastPage()) as $p)@if($p==$rows->currentPage())<span class="cur">{{ $p }}</span>@else<a href="{{ $rows->url($p) }}">{{ $p }}</a>@endif @endforeach</div>
@endif
@endsection
