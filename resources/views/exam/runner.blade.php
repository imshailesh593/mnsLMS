<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $test->title }}</title>
<style>
*{box-sizing:border-box}html,body{height:100%;margin:0}
body{font:16px/1.55 system-ui,Segoe UI,Roboto,sans-serif;color:#1f2937;background:#f3f4f6;display:flex;flex-direction:column;
  @if($attempt->mode==='exam') user-select:none; @endif}
#bar{background:#111827;color:#fff;display:flex;align-items:center;justify-content:space-between;padding:8px 16px;gap:12px}
#bar .t{font-weight:600}#timer{font:600 20px ui-monospace,monospace;background:#374151;border-radius:8px;padding:4px 12px}
#timer.low{background:#b91c1c}#tabs{display:flex;gap:6px;background:#e5e7eb;padding:6px 10px;overflow:auto}
#tabs button{border:0;background:#fff;border-radius:8px;padding:6px 12px;cursor:pointer}#tabs button.on{background:#754ffe;color:#fff}
#main{flex:1;display:flex;min-height:0}.pane{flex:1;overflow:auto;padding:16px;background:#fff;margin:8px;border-radius:10px}
#passage{max-width:50%}#passage.hide{display:none}
#nav{background:#fff;border-top:1px solid #e5e7eb;padding:8px 12px;display:flex;flex-wrap:wrap;gap:4px;align-items:center}
#nav button{width:32px;height:32px;border:1px solid #cbd5e1;background:#fff;border-radius:6px;cursor:pointer;font-size:13px}
#nav button.done{background:#dcfce7;border-color:#22c55e}#nav button.flag{border-color:#f59e0b;box-shadow:inset 0 0 0 2px #f59e0b}
.q{padding:10px 0;border-bottom:1px solid #f1f5f9}.q .n{display:inline-block;min-width:28px;font-weight:700}
.q label{display:block;padding:3px 0}.q input[type=text]{width:260px;padding:6px 8px;border:1px solid #cbd5e1;border-radius:6px}
.ins{background:#f8fafc;border-left:4px solid #754ffe;padding:8px 12px;margin:12px 0;border-radius:6px}
.flagbtn{font-size:12px;margin-left:8px;border:0;background:none;color:#b45309;cursor:pointer}
button.primary{background:#754ffe;color:#fff;border:0;border-radius:8px;padding:8px 16px;cursor:pointer}
audio{width:100%;margin:8px 0}#toast{position:fixed;bottom:60px;right:16px;background:#111827;color:#fff;padding:8px 14px;border-radius:8px;display:none}
@media(max-width:800px){#main{flex-direction:column}#passage{max-width:100%}}
</style>
</head>
<body>
<div id="bar"><span class="t">{{ $test->title }} @if($attempt->mode==='practice')<small>(practice)</small>@endif</span>
  <span id="timer">--:--</span>
  <button class="primary" id="submitBtn">Submit</button></div>
<div id="tabs"></div>
<div id="main"><div id="passage" class="pane hide"></div><div id="qpane" class="pane"></div></div>
<div id="nav"></div>
<div id="toast"></div>

<script>
(function () {
  'use strict';
  const DATA_URL = @json(route('exam.data', $attempt->id));
  const CSRF = document.querySelector('meta[name=csrf-token]').content;
  const EXAM_MODE = @json($attempt->mode === 'exam');
  let D = null, answers = {}, dirty = new Set(), blur = 0, remaining = null, curSection = 0, submitting = false;
  const el = (tag, attrs = {}, kids = []) => { const e = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs)) { if (k === 'class') e.className = v; else if (k === 'html') e.innerHTML = v; else if (k === 'text') e.textContent = v; else e.setAttribute(k, v); }
    (Array.isArray(kids) ? kids : [kids]).forEach(c => c && e.appendChild(c)); return e; };
  const toast = (m) => { const t = document.getElementById('toast'); t.textContent = m; t.style.display = 'block'; setTimeout(() => t.style.display = 'none', 2500); };

  if (EXAM_MODE) {
    ['copy', 'cut', 'paste', 'contextmenu'].forEach(ev => document.addEventListener(ev, e => { if (!((e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') && ev === 'paste')) e.preventDefault(); }));
  }
  document.addEventListener('visibilitychange', () => { if (document.hidden && EXAM_MODE) { blur++; save(); } });

  async function api(url, body) {
    const r = await fetch(url, { method: 'POST', credentials: 'same-origin',
      headers: { 'X-CSRF-TOKEN': CSRF, 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify(body) });
    let j = {}; try { j = await r.json(); } catch (e) {}
    return { status: r.status, body: j };
  }

  async function save() {
    if (!D || submitting || (!dirty.size && !blur)) return;
    const payload = {}; dirty.forEach(id => payload[id] = answers[id]);
    const sentBlur = blur; const sent = new Set(dirty); dirty.clear(); blur = 0;
    try {
      const { status, body } = await api(D.urls.save, { answers: payload, blur: sentBlur });
      if (status === 409 && body.result_url) { location.href = body.result_url; return; }
      if (body.remaining !== undefined && body.remaining !== null) remaining = body.remaining;
    } catch (e) { sent.forEach(id => dirty.add(id)); blur += sentBlur; toast('Offline – will retry'); }
  }

  function setAnswer(qid, a) { const row = answers[qid] || { a: null, f: false, t: 0 }; row.a = a; answers[qid] = row; dirty.add(qid); refreshNav(); }
  function isDone(qid) { const a = answers[qid]?.a; return Array.isArray(a) ? a.length > 0 : (a !== null && a !== undefined && String(a).trim() !== ''); }

  function renderQuestion(g, q) {
    const wrap = el('div', { class: 'q', id: 'q' + q.id });
    const head = el('div', {}, [el('span', { class: 'n', text: q.number + '.' }), el('span', { html: q.prompt || '' })]);
    const fl = el('button', { class: 'flagbtn', type: 'button', text: '⚑ flag' });
    fl.onclick = () => { const row = answers[q.id] || { a: null, f: false, t: 0 }; row.f = !row.f; answers[q.id] = row; dirty.add(q.id); refreshNav(); };
    head.appendChild(fl); wrap.appendChild(head);
    const cur = answers[q.id]?.a;
    const name = 'q' + q.id;
    if (g.qtype === 'tfng' || g.qtype === 'ynng') {
      const opts = g.qtype === 'tfng' ? [['true', 'TRUE'], ['false', 'FALSE'], ['not given', 'NOT GIVEN']] : [['yes', 'YES'], ['no', 'NO'], ['not given', 'NOT GIVEN']];
      opts.forEach(([v, l]) => { const i = el('input', { type: 'radio', name, value: v }); if (cur === v) i.checked = true; i.onchange = () => setAnswer(q.id, v); wrap.appendChild(el('label', {}, [i, document.createTextNode(' ' + l)])); });
    } else if (g.qtype === 'mcq_single') {
      (q.options || []).forEach(o => { const i = el('input', { type: 'radio', name, value: o }); if (cur === o) i.checked = true; i.onchange = () => setAnswer(q.id, o); wrap.appendChild(el('label', {}, [i, document.createTextNode(' ' + o)])); });
    } else if (g.qtype === 'mcq_multi') {
      const set = new Set(Array.isArray(cur) ? cur : []);
      (q.options || []).forEach(o => { const i = el('input', { type: 'checkbox', value: o }); if (set.has(o)) i.checked = true;
        i.onchange = () => { i.checked ? set.add(o) : set.delete(o); setAnswer(q.id, Array.from(set)); }; wrap.appendChild(el('label', {}, [i, document.createTextNode(' ' + o)])); });
    } else if (g.qtype === 'matching') {
      const s = el('select', {}); s.appendChild(el('option', { value: '', text: '— choose —' }));
      (g.options || q.options || []).forEach(o => { const op = el('option', { value: o, text: o }); if (cur === o) op.selected = true; s.appendChild(op); });
      s.onchange = () => setAnswer(q.id, s.value); wrap.appendChild(s);
    } else if (g.qtype === 'essay') {
      const ta = el('textarea', { rows: '18', style: 'width:100%;padding:10px;border:1px solid #cbd5e1;border-radius:8px;font:inherit', spellcheck: 'true' });
      ta.value = cur || '';
      const cnt = el('div', { class: 'muted', style: 'margin-top:4px;font-size:13px' });
      const upd = () => { const w = ta.value.trim() ? ta.value.trim().split(/\s+/).length : 0;
        cnt.textContent = 'Words: ' + w + (g.min_words ? ' (minimum ' + g.min_words + ')' : ''); cnt.style.color = (g.min_words && w < g.min_words) ? '#b45309' : '#047857'; };
      ta.oninput = () => { setAnswer(q.id, ta.value); upd(); }; upd();
      wrap.appendChild(ta); wrap.appendChild(cnt);
    } else { // completion / short_answer
      const i = el('input', { type: 'text', autocomplete: 'off', spellcheck: 'false', maxlength: '200', value: cur || '' });
      i.oninput = () => setAnswer(q.id, i.value); wrap.appendChild(i);
      if (g.word_limit) wrap.appendChild(el('small', { text: ' (max ' + g.word_limit + ' words)' }));
    }
    return wrap;
  }

  function renderSection(idx) {
    curSection = idx; const s = D.sections[idx];
    document.querySelectorAll('#tabs button').forEach((b, i) => b.classList.toggle('on', i === idx));
    const pane = document.getElementById('qpane'), pass = document.getElementById('passage');
    pane.innerHTML = ''; pass.innerHTML = '';
    if (s.instructions) pane.appendChild(el('div', { class: 'ins', html: s.instructions }));
    let hasPassage = false;
    s.parts.forEach(p => {
      if (p.passage) { hasPassage = true; pass.appendChild(el('div', { html: p.passage })); }
      if (p.audio_url) {
        const a = el('audio', { src: p.audio_url, preload: 'auto' });
        const key = 'played_' + p.id + '_' + D.urls.save;
        if (EXAM_MODE) {
          const btn = el('button', { class: 'primary', type: 'button', text: localStorage.getItem(key) ? 'Audio already played' : '▶ Play audio (plays once)' });
          if (localStorage.getItem(key)) btn.disabled = true;
          btn.onclick = () => { localStorage.setItem(key, '1'); btn.disabled = true; btn.textContent = 'Playing…'; a.play(); };
          a.addEventListener('ended', () => btn.textContent = 'Audio finished'); pane.appendChild(btn);
        } else { a.controls = true; pane.appendChild(a); }
      }
      p.groups.forEach(g => {
        if (g.instruction) pane.appendChild(el('div', { class: 'ins', html: g.instruction }));
        g.questions.forEach(q => pane.appendChild(renderQuestion(g, q)));
      });
    });
    pass.classList.toggle('hide', !hasPassage);
    refreshNav();
  }

  function allQuestions() { const out = []; D.sections.forEach((s, si) => s.parts.forEach(p => p.groups.forEach(g => g.questions.forEach(q => out.push({ q, si }))))); return out; }
  function refreshNav() {
    const nav = document.getElementById('nav'); nav.innerHTML = '';
    allQuestions().forEach(({ q, si }) => {
      const b = el('button', { type: 'button', text: q.number });
      if (isDone(q.id)) b.classList.add('done'); if (answers[q.id]?.f) b.classList.add('flag');
      b.onclick = () => { if (si !== curSection) renderSection(si); const t = document.getElementById('q' + q.id); if (t) t.scrollIntoView({ behavior: 'smooth', block: 'center' }); };
      nav.appendChild(b);
    });
  }

  function fmt(s) { const m = Math.floor(s / 60), r = s % 60; return String(m).padStart(2, '0') + ':' + String(r).padStart(2, '0'); }
  function tick() {
    const t = document.getElementById('timer');
    if (remaining === null) { t.textContent = 'Practice'; return; }
    remaining = Math.max(0, remaining - 1); t.textContent = fmt(remaining); t.classList.toggle('low', remaining <= 300);
    if (remaining === 0) doSubmit(true);
  }

  async function doSubmit(auto) {
    if (submitting) return;
    if (!auto && !confirm('Submit your answers now? You cannot change them afterwards.')) return;
    submitting = true;
    const payload = {}; Object.keys(answers).forEach(id => payload[id] = answers[id]);
    for (let i = 0; i < 3; i++) {
      try { const { body } = await api(D.urls.submit, { answers: payload }); if (body.result_url) { location.href = body.result_url; return; } } catch (e) {}
      await new Promise(r => setTimeout(r, 1500));
    }
    submitting = false; toast('Could not submit – check your connection and try again');
  }

  (async function init() {
    const r = await fetch(DATA_URL, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
    if (!r.ok) { document.body.innerHTML = '<p style="padding:20px">This attempt is no longer active. <a href="/exams">Back</a></p>'; return; }
    D = await r.json(); remaining = D.remaining;
    Object.entries(D.answers || {}).forEach(([id, v]) => answers[id] = v);
    const tabs = document.getElementById('tabs');
    D.sections.forEach((s, i) => { const b = el('button', { type: 'button', text: s.title }); b.onclick = () => renderSection(i); tabs.appendChild(b); });
    renderSection(0); tick();
    setInterval(tick, 1000); setInterval(save, 8000);
    document.getElementById('submitBtn').onclick = () => doSubmit(false);
    window.addEventListener('beforeunload', e => { if (dirty.size) { e.preventDefault(); e.returnValue = ''; } });
  })();
})();
</script>
</body></html>
