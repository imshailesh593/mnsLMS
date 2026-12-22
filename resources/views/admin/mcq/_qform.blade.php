@php $opts = $q ? array_values($q->options) : []; $ans = $q ? (array) $q->answer : []; @endphp
<form method="post" action="{{ $action }}">@csrf @if($method !== 'POST') @method($method) @endif
 <div class="mb-2"><textarea class="form-control" name="prompt" rows="2" placeholder="Question text" required>{{ $q ? $q->text : '' }}</textarea></div>
 <div class="row g-2">
 @for ($i = 0; $i < 6; $i++)
  <div class="col-md-6"><div class="input-group"><span class="input-group-text"><input type="checkbox" name="correct[]" value="{{ $i }}" title="Correct answer" @checked(isset($opts[$i]) && in_array($opts[$i], $ans, true))> &nbsp;{{ chr(65 + $i) }}</span>
   <input class="form-control" name="options[{{ $i }}]" value="{{ $opts[$i] ?? '' }}" placeholder="Option {{ chr(65 + $i) }}{{ $i > 1 ? ' (optional)' : '' }}" maxlength="1000"></div></div>
 @endfor
 </div>
 <div class="small text-muted mt-1">Tick the box next to every correct option (one tick = single choice, several = multiple choice).</div>
 <div class="row g-2 mt-1"><div class="col-md-2"><input type="number" step="0.01" min="0.01" name="marks" class="form-control" value="{{ $q ? $q->marks + 0 : 1 }}" placeholder="Marks"></div>
  <div class="col-md-10"><input class="form-control" name="explanation" value="{{ $q->explanation ?? '' }}" placeholder="Explanation (optional, shown in review)"></div></div>
 <button class="btn btn-primary btn-sm mt-2">{{ $button }}</button>
</form>
