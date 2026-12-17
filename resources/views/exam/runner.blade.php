<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $test->title }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<style>
:root{--p:#2f6fed;--p6:#2459cc;--p5:#eef4ff;--ink:#0b1530;--line:#e4e9f4}
*{box-sizing:border-box}html,body{height:100%;margin:0}
body{font:15.5px/1.6 "Plus Jakarta Sans",system-ui,Segoe UI,Roboto,sans-serif;color:#1f2a44;background:#f4f6fc;display:flex;flex-direction:column;-webkit-font-smoothing:antialiased;
  @if($attempt->mode==='exam') user-select:none; @endif}
#bar{background:var(--ink);color:#fff;display:flex;align-items:center;justify-content:space-between;padding:0 20px;height:60px;gap:14px;flex-shrink:0}
#bar .t{font-weight:700;display:flex;align-items:center;gap:11px;min-width:0;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
#bar .t img{width:30px;height:30px;border-radius:8px;flex-shrink:0}#bar .t small{background:rgba(255,255,255,.12);border-radius:99px;padding:2px 10px;font-size:11.5px;font-weight:600}
#timer{font:700 19px ui-monospace,SFMono-Regular,Menlo,monospace;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.18);border-radius:10px;padding:5px 14px;letter-spacing:.04em}
#timer.low{background:#d92d20;border-color:#d92d20;animation:pulse 1s infinite}@keyframes pulse{50%{opacity:.7}}
#tabs{display:flex;gap:6px;background:#fff;border-bottom:1px solid var(--line);padding:8px 14px;overflow:auto;flex-shrink:0}
#tabs:empty{display:none}
#tabs button{border:1px solid var(--line);background:#fff;border-radius:99px;padding:6px 16px;cursor:pointer;font:600 13.5px inherit;color:#1f2a44;white-space:nowrap}
#tabs button.on{background:var(--p);border-color:var(--p);color:#fff}
#tabs button.locked{opacity:.45;cursor:not-allowed}
#transferBanner{background:#fff7e0;border-bottom:1px solid #f1d28a;color:#6b4e00;padding:9px 18px;font-weight:600;font-size:14px;flex-shrink:0}
#transferBanner.hide{display:none}
.finishSec{margin:22px 0 8px}
#main{flex:1;display:flex;min-height:0;gap:0;padding:6px}.pane{flex:1;overflow:auto;padding:24px 26px;background:#fff;margin:6px;border-radius:16px;border:1px solid var(--line);box-shadow:0 1px 2px rgba(11,21,48,.04)}
#passage{max-width:50%}#passage.hide{display:none}
#nav{background:#fff;border-top:1px solid var(--line);padding:10px 16px;display:flex;flex-wrap:wrap;gap:6px;align-items:center;flex-shrink:0}
#nav button{min-width:34px;height:34px;border:1px solid var(--line);background:#fff;border-radius:9px;cursor:pointer;font:600 13px inherit;color:#1f2a44}
#nav button:hover{border-color:var(--p)}
#nav button.done{background:#e7f8ef;border-color:#12b76a;color:#067647}#nav button.flag{border-color:#f79009;box-shadow:inset 0 0 0 2px #f79009}
.q{padding:14px 0;border-bottom:1px solid #eef1f8}.q .n{display:inline-block;min-width:30px;font-weight:800;color:var(--p)}
.q label{display:block;padding:6px 10px;border-radius:9px;cursor:pointer}.q label:hover{background:var(--p5)}
.q input[type=text]{width:280px;max-width:100%;padding:8px 11px;border:1px solid var(--line);border-radius:9px;font:inherit}
.q input[type=text]:focus,textarea:focus{outline:none;border-color:var(--p);box-shadow:0 0 0 4px rgba(47,111,237,.12)}
.ins{background:var(--p5);border-left:4px solid var(--p);padding:11px 15px;margin:12px 0;border-radius:10px;color:#1f2a44}
.flagbtn{font-size:12px;margin-left:8px;border:0;background:none;color:#b54708;cursor:pointer;font-weight:600}
button.primary{background:var(--p);color:#fff;border:0;border-radius:10px;padding:9px 20px;cursor:pointer;font:700 14px inherit;box-shadow:0 4px 12px rgba(47,111,237,.3)}
button.primary:hover{background:var(--p6)}
audio{width:100%;margin:8px 0}#toast{position:fixed;bottom:70px;right:18px;background:var(--ink);color:#fff;padding:10px 16px;border-radius:11px;display:none;font-weight:600;box-shadow:0 10px 30px rgba(11,21,48,.3)}
textarea{font-family:inherit;border:1px solid var(--line);border-radius:10px;padding:12px;line-height:1.6}
.q select{font:inherit;border:1px solid var(--line);border-radius:9px;padding:7px 10px;background:#fff;max-width:100%}
@media(max-width:800px){#main{flex-direction:column}#passage{max-width:100%}.pane{padding:18px}#bar{padding:0 12px}}
</style>
</head>
<body>
<div id="bar"><span class="t"><img src="{{ asset('assets/frontend/default/image/mns-logo.png') }}" alt="">{{ $test->title }} @if($attempt->mode==='practice')<small>(practice)</small>@endif</span>
  <span id="timer">--:--</span>
  <button class="primary" id="submitBtn">Submit</button></div>
<div id="transferBanner" class="hide"></div>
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
    } else if (g.qtype === 'mcq_single' || g.qtype === 'pte_select_missing' || g.qtype === 'pte_highlight_summary') {
      (q.options || []).forEach(o => { const i = el('input', { type: 'radio', name, value: o }); if (cur === o) i.checked = true; i.onchange = () => setAnswer(q.id, o); wrap.appendChild(el('label', {}, [i, document.createTextNode(' ' + o)])); });
    } else if (g.qtype === 'mcq_multi' || g.qtype === 'pte_highlight_incorrect') {
      const set = new Set(Array.isArray(cur) ? cur : []);
      (q.options || []).forEach(o => { const i = el('input', { type: 'checkbox', value: o }); if (set.has(o)) i.checked = true;
        i.onchange = () => { i.checked ? set.add(o) : set.delete(o); setAnswer(q.id, Array.from(set)); }; wrap.appendChild(el('label', {}, [i, document.createTextNode(' ' + o)])); });
    } else if (g.qtype === 'pte_reorder') {
      const list = Array.isArray(cur) && cur.length ? [...cur] : [...(q.options || [])];
      const box = el('div', { style: 'display:flex;flex-direction:column;gap:6px;margin-top:6px' });
      const draw = () => {
        box.innerHTML = '';
        list.forEach((item, idx) => {
          const row = el('div', { style: 'display:flex;align-items:center;gap:8px;padding:6px 10px;border:1px solid #cbd5e1;border-radius:6px;background:#f8fafc' });
          const up = el('button', { type: 'button', text: '↑', style: 'padding:2px 8px;cursor:pointer' });
          const dn = el('button', { type: 'button', text: '↓', style: 'padding:2px 8px;cursor:pointer' });
          up.disabled = idx === 0; dn.disabled = idx === list.length - 1;
          up.onclick = () => { [list[idx - 1], list[idx]] = [list[idx], list[idx - 1]]; setAnswer(q.id, [...list]); draw(); };
          dn.onclick = () => { [list[idx + 1], list[idx]] = [list[idx], list[idx + 1]]; setAnswer(q.id, [...list]); draw(); };
          row.appendChild(up); row.appendChild(dn); row.appendChild(el('span', { text: item }));
          box.appendChild(row);
        });
      };
      draw(); wrap.appendChild(box);
    } else if (g.qtype === 'pte_fill_blanks_drag') {
      const opts = g.options || q.options || [];
      const blanks = Math.max(1, Number(g.word_limit || 1));
      const vals = Array.isArray(cur) ? [...cur] : Array(blanks).fill('');
      for (let bi = 0; bi < blanks; bi++) {
        const s = el('select', { style: 'margin-right:8px;margin-top:4px;padding:4px 8px' });
        s.appendChild(el('option', { value: '', text: 'Blank ' + (bi + 1) + ' — choose —' }));
        opts.forEach(o => { const op = el('option', { value: o, text: o }); if (vals[bi] === o) op.selected = true; s.appendChild(op); });
        s.onchange = () => { vals[bi] = s.value; setAnswer(q.id, [...vals]); };
        wrap.appendChild(s);
      }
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
    } else if (g.qtype === 'speaking_prompt') {
      const box = el('div', { style: 'background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px;margin-top:8px' });
      const statusEl = el('div', { style: 'font-size:13px;margin-bottom:8px;color:#475569', text: q.recording_url ? 'Recording saved on server.' : 'Check microphone permission, then record your response.' });
      const timerEl = el('div', { style: 'font:600 15px ui-monospace,monospace;margin-bottom:8px;color:#111827' });
      const controls = el('div', { style: 'display:flex;gap:8px;flex-wrap:wrap;align-items:center' });
      const micBtn = el('button', { type: 'button', style: 'padding:6px 12px;border:1px solid #cbd5e1;background:#fff;border-radius:6px;cursor:pointer', text: 'Check Mic' });
      const prepSec = Number(g.prep_seconds || 0);
      const talkSec = Number(g.talk_seconds || 60);
      const prepBtn = prepSec > 0 ? el('button', { type: 'button', style: 'padding:6px 12px;border:1px solid #2f6fed;color:#2f6fed;background:#fff;border-radius:6px;cursor:pointer', text: 'Start ' + prepSec + 's Prep' }) : null;
      const recBtn = el('button', { type: 'button', class: 'primary', text: q.recording_url ? 'Re-record' : 'Start Recording' });
      const stopBtn = el('button', { type: 'button', style: 'padding:8px 14px;border:0;border-radius:8px;background:#b91c1c;color:#fff;cursor:pointer;display:none', text: 'Stop Recording' });
      const audioEl = el('audio', { controls: 'true', style: 'margin-top:10px;' + (q.recording_url ? '' : 'display:none') });
      if (q.recording_url) audioEl.src = q.recording_url;

      let mediaStream = null, recorder = null, recTimer = null, prepTimer = null, elapsed = 0, chunkIdx = 0, uploadChain = Promise.resolve();
      const fmtSec = (s) => String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');

      const uploadChunk = (blob, idx, isFinal, dur) => {
        uploadChain = uploadChain.then(async () => {
          const fd = new FormData();
          fd.append('chunk', blob, 'chunk.webm');
          fd.append('chunk_index', String(idx));
          fd.append('is_final', isFinal ? '1' : '0');
          fd.append('duration_seconds', String(dur));
          fd.append('mime_type', blob.type || 'audio/webm');
          const r = await fetch(q.chunk_url, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' }, body: fd });
          const j = await r.json().catch(() => ({}));
          if (r.status === 409 && j.result_url) { location.href = j.result_url; return; }
          if (isFinal && j.ok) {
            setAnswer(q.id, { recording: true, duration: dur });
            if (j.recording_url) { audioEl.src = j.recording_url + '?t=' + Date.now(); audioEl.style.display = 'block'; }
            statusEl.textContent = 'Recording uploaded (' + dur + 's).'; statusEl.style.color = '#047857';
          }
        }).catch(() => { statusEl.textContent = 'Upload error — please retry.'; statusEl.style.color = '#b91c1c'; });
      };

      const ensureMic = async () => {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
          statusEl.textContent = 'Microphone recording is not supported in this browser.'; statusEl.style.color = '#b91c1c'; return null;
        }
        try {
          if (!mediaStream) mediaStream = await navigator.mediaDevices.getUserMedia({ audio: true });
          statusEl.textContent = 'Microphone ready.'; statusEl.style.color = '#047857';
          return mediaStream;
        } catch (err) {
          statusEl.textContent = 'Microphone permission denied: ' + (err.message || 'allow mic access'); statusEl.style.color = '#b91c1c'; return null;
        }
      };

      const startRecording = async () => {
        clearInterval(prepTimer);
        const stream = await ensureMic();
        if (!stream) return;
        const mime = MediaRecorder.isTypeSupported('audio/webm;codecs=opus') ? 'audio/webm;codecs=opus'
          : (MediaRecorder.isTypeSupported('audio/webm') ? 'audio/webm' : '');
        const localBlobs = [];
        chunkIdx = 0; elapsed = 0;
        recorder = mime ? new MediaRecorder(stream, { mimeType: mime }) : new MediaRecorder(stream);
        recorder.ondataavailable = (e) => {
          if (e.data && e.data.size > 0) {
            localBlobs.push(e.data);
            if (recorder.state === 'recording') { uploadChunk(e.data, chunkIdx++, false, elapsed); }
          }
        };
        recorder.onstop = () => {
          clearInterval(recTimer);
          const mimeType = (localBlobs[0] && localBlobs[0].type) || mime || 'audio/webm';
          uploadChunk(new Blob([], { type: mimeType }), chunkIdx++, true, elapsed);
          audioEl.src = URL.createObjectURL(new Blob(localBlobs, { type: mimeType }));
          audioEl.style.display = 'block';
          recBtn.style.display = 'inline-block'; recBtn.textContent = 'Re-record'; stopBtn.style.display = 'none';
          if (prepBtn) prepBtn.disabled = false;
        };
        recorder.start(3000);
        recBtn.style.display = 'none'; stopBtn.style.display = 'inline-block';
        if (prepBtn) prepBtn.disabled = true;
        statusEl.textContent = 'Recording in progress…'; statusEl.style.color = '#b91c1c';
        timerEl.textContent = 'Talk time: ' + fmtSec(elapsed) + ' / ' + fmtSec(talkSec);
        recTimer = setInterval(() => {
          elapsed++;
          timerEl.textContent = 'Talk time: ' + fmtSec(elapsed) + ' / ' + fmtSec(talkSec);
          if (elapsed >= talkSec && recorder && recorder.state === 'recording') recorder.stop();
        }, 1000);
      };

      micBtn.onclick = ensureMic;
      recBtn.onclick = startRecording;
      stopBtn.onclick = () => { if (recorder && recorder.state === 'recording') recorder.stop(); };
      if (prepBtn) {
        prepBtn.onclick = () => {
          let pLeft = prepSec;
          prepBtn.disabled = true;
          timerEl.textContent = 'Preparation: ' + fmtSec(pLeft);
          prepTimer = setInterval(() => {
            pLeft--;
            timerEl.textContent = 'Preparation: ' + fmtSec(Math.max(0, pLeft));
            if (pLeft <= 0) { clearInterval(prepTimer); startRecording(); }
          }, 1000);
        };
      }

      controls.appendChild(micBtn);
      if (prepBtn) controls.appendChild(prepBtn);
      controls.appendChild(recBtn);
      controls.appendChild(stopBtn);
      box.appendChild(statusEl); box.appendChild(timerEl); box.appendChild(controls); box.appendChild(audioEl);
      wrap.appendChild(box);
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
        const a = el('audio', EXAM_MODE ? { preload: 'none' } : { src: p.audio_url, preload: 'auto' }); // exam mode: src is set on Play so the server window starts then
        const key = 'played_' + p.id + '_' + D.urls.save;
        if (EXAM_MODE) {
          const btn = el('button', { class: 'primary', type: 'button', text: localStorage.getItem(key) ? 'Audio already played' : '▶ Play audio (plays once)' });
          if (localStorage.getItem(key)) btn.disabled = true;
          btn.onclick = () => { localStorage.setItem(key, '1'); btn.disabled = true; btn.textContent = 'Playing…'; a.src = p.audio_url; a.play(); };
          a.addEventListener('ended', () => btn.textContent = 'Audio finished'); pane.appendChild(btn);
        } else { a.controls = true; pane.appendChild(a); }
      }
      p.groups.forEach(g => {
        if (g.instruction) pane.appendChild(el('div', { class: 'ins', html: g.instruction }));
        g.questions.forEach(q => pane.appendChild(renderQuestion(g, q)));
      });
    });
    pass.classList.toggle('hide', !hasPassage);
    if (D.lock && idx < D.sections.length - 1) {
      const f = el('button', { class: 'primary finishSec', type: 'button', text: 'Finish this section and continue →' });
      f.onclick = finishSection; pane.appendChild(f);
    }
    refreshNav();
  }

  async function finishSection() {
    if (!confirm('Finish this section? You will NOT be able to come back to it.')) return;
    const payload = {}; Object.keys(answers).forEach(id => payload[id] = answers[id]);
    try {
      const { status, body } = await api(D.urls.advance, { from: D.current, answers: payload });
      if (status === 409 && body.result_url) { location.href = body.result_url; return; }
      if (!body.ok) throw new Error('advance failed');
      dirty.clear(); await loadData(); window.scrollTo(0, 0);
    } catch (e) { toast('Could not move to the next section – check your connection and try again'); }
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
    if (D && D.transfer > 0 && remaining <= D.transfer) {
      const b = document.getElementById('transferBanner');
      if (b.classList.contains('hide')) { b.textContent = 'Transfer time: the audio has ended. Use the remaining time to check and complete your answers.'; b.classList.remove('hide'); }
      document.querySelectorAll('#qpane button.primary').forEach(x => { if (!x.classList.contains('finishSec')) { x.disabled = true; x.textContent = 'Audio ended'; } });
    }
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

  async function loadData() {
    const r = await fetch(DATA_URL, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
    if (!r.ok) { document.body.innerHTML = '<p style="padding:20px">This attempt is no longer active. <a href="/exams">Back</a></p>'; return false; }
    D = await r.json(); remaining = D.remaining;
    Object.entries(D.answers || {}).forEach(([id, v]) => { if (!answers[id]) answers[id] = v; });
    const tabs = document.getElementById('tabs'); tabs.innerHTML = '';
    D.sections.forEach((s, i) => {
      const locked = D.lock && i !== D.current;
      const b = el('button', { type: 'button', text: (D.lock && i < D.current ? '✓ ' : '') + s.title, class: locked ? 'locked' : '' });
      if (locked) b.title = i < D.current ? 'Section finished' : 'Locked until you finish the current section';
      else b.onclick = () => renderSection(i);
      tabs.appendChild(b);
    });
    renderSection(D.lock ? D.current : curSection); return true;
  }

  (async function init() {
    if (!(await loadData())) return;
    tick();
    setInterval(tick, 1000); setInterval(save, 8000);
    document.getElementById('submitBtn').onclick = () => doSubmit(false);
    window.addEventListener('beforeunload', e => { if (dirty.size) { e.preventDefault(); e.returnValue = ''; } });
  })();
})();
</script>
</body></html>
