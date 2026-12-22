<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $test->title }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<style>
:root{--p:#0a1a8c;--p2:#1736d6;--pl:#eef1ff;--ink:#0b1530;--line:#e8ebf5;--g:#f6f7fb}
*{box-sizing:border-box}html,body{height:100%;margin:0}
body{font:15px/1.6 "Plus Jakarta Sans",system-ui,Segoe UI,Roboto,sans-serif;color:#1f2a44;background:#fff;display:flex;flex-direction:column;-webkit-font-smoothing:antialiased;
  @if($attempt->mode==='exam') user-select:none; @endif}
#bar{background:#fff;border-bottom:1px solid var(--line);display:flex;align-items:center;padding:0 24px;height:68px;gap:18px;flex-shrink:0}
#bar .brand{display:flex;align-items:center;gap:10px;font-weight:800;color:var(--p);font-size:19px;padding-right:18px;border-right:1px solid var(--line);height:38px;white-space:nowrap}
#bar .brand img{width:34px;height:34px;border-radius:9px}
#skillTitle{font-weight:700;color:var(--ink);font-size:17px;min-width:0;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
#bar .sp{flex:1}
#timerBox{display:flex;align-items:center;gap:8px;font-weight:700;color:var(--ink)}
#timer{font:700 18px "Plus Jakarta Sans",system-ui,sans-serif;letter-spacing:.02em}
#timerBox.low #timer{color:#d92d20}#timerBox.low svg{stroke:#d92d20;animation:pulse 1s infinite}@keyframes pulse{50%{opacity:.5}}
.ib{display:flex;align-items:center;gap:6px;background:none;border:0;cursor:pointer;color:var(--p);font:600 12.5px inherit;padding:6px;border-radius:9px;line-height:1.1;text-align:center}
.ib:hover{background:var(--pl)}.ib svg{flex-shrink:0}
#submitBtn{background:var(--p);color:#fff;border:0;border-radius:11px;padding:11px 26px;cursor:pointer;font:700 15px inherit}
#submitBtn:hover{background:var(--p2)}
#tabs{display:flex;gap:8px;background:#fff;border-bottom:1px solid var(--line);padding:8px 24px;overflow:auto;flex-shrink:0}
#tabs:empty{display:none}
#tabs button{border:0;background:var(--g);border-radius:10px;padding:7px 18px;cursor:pointer;font:600 13.5px inherit;color:#1f2a44;white-space:nowrap}
#tabs button.on{background:var(--p);color:#fff}
#tabs button.locked{opacity:.45;cursor:not-allowed}
#transferBanner{background:#fff7e0;border-bottom:1px solid #f1d28a;color:#6b4e00;padding:9px 24px;font-weight:600;font-size:14px;flex-shrink:0}
#transferBanner.hide{display:none}
.finishSec{margin:22px 0 8px}
#main{flex:1;display:flex;min-height:0;gap:14px;padding:12px 16px;background:#f6f7fb}
.pane{flex:1;overflow:auto;padding:26px 34px;background:#fff;scrollbar-width:thin;border:1px solid var(--line);border-radius:16px}
#passage{max-width:50%;background:#fff}#passage.hide{display:none}
#cover{position:fixed;left:0;right:0;top:128px;bottom:56px;background:rgba(255,255,255,.55);backdrop-filter:blur(7px);z-index:30;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;cursor:pointer;font-weight:700;color:#0b1530}
#cover .go{width:84px;height:84px;border-radius:50%;background:#fff;box-shadow:0 8px 30px rgba(11,21,48,.18);display:grid;place-items:center}
#notes{width:300px;border:1px solid var(--line);border-radius:16px;background:#fff;padding:18px;display:none;flex-direction:column;gap:10px;flex-shrink:0}#notes.open{display:flex}
#notes h4{margin:0;color:var(--ink)}#notes textarea{flex:1;min-height:200px;border:1px solid var(--line);border-radius:12px;padding:12px;resize:none;font:inherit}
.ph{margin:0 0 18px;padding-bottom:12px;border-bottom:1px solid var(--line)}.ph small{display:block;font-weight:700;letter-spacing:.08em;color:#5b6784;font-size:12px;text-transform:uppercase}
.ph h2{margin:6px 0 0;font-size:23px;line-height:1.25;color:var(--ink);letter-spacing:-.01em}
#passage{font-size:16px;line-height:1.95;color:#1f2a44}#passage p{margin:0 0 14px}
.grange{font-weight:800;color:var(--ink);font-size:17px;margin:22px 0 8px}.grange:first-child{margin-top:0}
.chip{display:inline-block;background:var(--pl);color:var(--p2);border-radius:99px;padding:3px 13px;font-size:12.5px;font-weight:700;margin-left:10px;vertical-align:middle}
.gins{color:#1f2a44;margin:0 0 14px;line-height:1.7}.gins p{margin:0 0 4px}
.blank{display:inline-block;vertical-align:middle}
.optrow{display:flex;gap:10px;flex-wrap:wrap;margin:8px 0 0 52px}.optrow button{width:40px;height:40px;border-radius:50%;border:1.5px solid #cfd5e6;background:#fff;color:#1f2a44;font:700 14px inherit;cursor:pointer}
.optrow button:hover{border-color:var(--p2);color:var(--p2)}.optrow button.on{background:var(--p2);border-color:var(--p2);color:#fff}
.q input[type=text].inl{width:140px;height:32px;padding:3px 10px;margin:0 4px;background:#fff;border:1.5px solid #cfd5e6;border-radius:9px}
.q input[type=text].inl:focus{border-color:var(--p2)}
.qh{display:flex;gap:12px;align-items:flex-start;line-height:1.75}.qh .n{margin-top:1px}.qh .n{flex-shrink:0}.qh .pt{flex:1;min-width:0}
.partpill{display:inline-block;background:var(--g);border-radius:10px;padding:8px 16px;font-weight:700;color:var(--ink);margin:6px 0 14px}
.qrange{font-weight:700;color:var(--ink);margin-bottom:10px}
.partbox{margin-bottom:18px}
#nav{background:#fff;border-top:1px solid var(--line);padding:10px 24px;display:flex;gap:18px;align-items:center;flex-shrink:0;position:relative}
#navq{display:flex;flex-wrap:wrap;gap:12px;align-items:center;flex:1;min-width:0;overflow:auto}
.pgroup{display:flex;align-items:center;gap:8px}.pgroup b{color:var(--ink);font-size:14px}
.pgroup button.qb{min-width:32px;height:32px;border:1px solid transparent;background:none;border-radius:8px;cursor:pointer;font:600 14px inherit;color:#1f2a44;padding:0 4px}
.pgroup button.qb:hover{background:var(--pl)}
.pgroup button.qb.cur{border:2px solid var(--p2);color:var(--p)}
.pgroup button.qb.done{background:var(--pl);color:var(--p);font-weight:800}.pgroup button.qb.flag{box-shadow:inset 0 -3px 0 #f79009}
.pgroup button.sum{border:0;background:none;cursor:pointer;font:600 14px inherit;color:#1f2a44;padding:6px 4px}
.pgroup button.sum:hover{color:var(--p)}
.arrows{display:flex;gap:10px}.arrows button{width:44px;height:40px;border:0;border-radius:11px;background:var(--g);cursor:pointer;font-size:20px;color:var(--ink)}
.arrows button:hover{background:var(--pl)}.arrows button:last-child{background:var(--g)}
.q{padding:12px 0}.q .n{display:inline-block;min-width:30px;text-align:center;background:var(--pl);border-radius:8px;font-weight:700;color:var(--p);padding:2px 8px;margin-right:8px}
.q label{display:block;padding:8px 12px;border-radius:10px;cursor:pointer;border:1px solid transparent}.q label:hover{background:var(--g)}
.q input[type=text]{width:240px;max-width:100%;padding:9px 13px;border:1px solid var(--line);border-radius:10px;font:inherit;background:var(--g)}
.q input[type=text]:focus,textarea:focus{outline:none;border-color:var(--p2);background:#fff;box-shadow:0 0 0 4px rgba(23,54,214,.1)}
.q.act{background:#fafbff;border-radius:12px;box-shadow:-3px 0 0 var(--p2)}
.ins{background:none;padding:0;margin:0 0 14px;color:#1f2a44;line-height:1.7}
.flagbtn{font-size:14px;margin-left:8px;border:0;background:none;color:#b54708;cursor:pointer;font-weight:600;opacity:0;transition:.15s}.q:hover .flagbtn,.flagbtn.on{opacity:1}.flagbtn.on{color:#f79009}
button.primary{background:var(--p);color:#fff;border:0;border-radius:10px;padding:9px 20px;cursor:pointer;font:700 14px inherit}
button.primary:hover{background:var(--p2)}button.primary:disabled{opacity:.55;cursor:default}
audio{width:100%;margin:8px 0}#toast{position:fixed;bottom:80px;right:18px;background:var(--ink);color:#fff;padding:10px 16px;border-radius:11px;display:none;font-weight:600;box-shadow:0 10px 30px rgba(11,21,48,.3)}
textarea{font-family:inherit;border:1px solid var(--line);border-radius:12px;padding:12px;line-height:1.6;background:var(--g)}
.q select{font:inherit;border:1px solid var(--line);border-radius:10px;padding:8px 10px;background:var(--g);max-width:100%}
@media(max-width:800px){#main{flex-direction:column}#passage{max-width:100%;border-right:0}.pane{padding:18px}#bar{padding:0 12px;gap:10px}#bar .brand span,.ib span{display:none}#nav{padding:8px 12px}#notes{width:auto}}
</style>
</head>
<body>
<div id="bar">
  <span class="brand"><img src="{{ asset('assets/frontend/default/image/mns-logo.png') }}" alt=""><span>MNS Institute</span></span>
  <span id="skillTitle">{{ $test->title }}@if($attempt->mode==='practice') (practice)@endif</span>
  <span class="sp"></span>
  <span id="timerBox"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0b1530" stroke-width="2"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2M9 3h6"/></svg><span id="timer">--:--</span></span>
  <button class="ib" id="notesBtn" type="button" title="My notes"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#0a1a8c" stroke-width="2.2" stroke-linejoin="round"><path d="M5 3h14v12l-6 6H5z"/><path d="M13 21v-6h6M8 8h8M8 12h5"/></svg></button>
  <button class="ib" id="fsBtn" type="button"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0a1a8c" stroke-width="2.4"><path d="M4 9V4h5M15 4h5v5M20 15v5h-5M9 20H4v-5"/></svg><span>Full<br>Screen</span></button>
  <button id="submitBtn" type="button">Finish</button>
</div>
<div id="transferBanner" class="hide"></div>
<div id="tabs"></div>
<div id="main"><div id="passage" class="pane hide"></div><div id="qpane" class="pane"></div>
<div id="notes"><h4>My Notes</h4><textarea id="notesText" placeholder="Jot down anything here. Notes stay on this device and are not marked."></textarea></div></div>
<div id="nav"><div id="navq"></div><div class="arrows"><button type="button" id="prevQ" aria-label="Previous question">‹</button><button type="button" id="nextQ" aria-label="Next question">›</button></div></div>
<div id="toast"></div>

<script>
(function () {
  'use strict';
  const DATA_URL = @json(route('exam.data', $attempt->id));
  const CSRF = document.querySelector('meta[name=csrf-token]').content;
  const EXAM_MODE = @json($attempt->mode === 'exam');
  let startedAt = 0, curQ = null, D = null, answers = {}, dirty = new Set(), blur = 0, remaining = null, curSection = 0, submitting = false;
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
    const promptEl = el('span', { html: q.prompt || '' });
    promptEl.className = 'pt';
    const head = el('div', { class: 'qh' }, [el('span', { class: 'n', text: q.number }), promptEl]);
    const fl = el('button', { class: 'flagbtn' + (answers[q.id]?.f ? ' on' : ''), type: 'button', title: 'Flag for review', text: '⚑' });
    fl.onclick = () => { const row = answers[q.id] || { a: null, f: false, t: 0 }; row.f = !row.f; answers[q.id] = row; dirty.add(q.id); fl.classList.toggle('on', row.f); refreshNav(); };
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
      const opts = g.options || q.options || [];
      if (opts.length && opts.every(o => String(o).length <= 3)) {   // A-E style: round letter buttons like Gurully's grid
        const row = el('div', { class: 'optrow' });
        opts.forEach(o => { const b = el('button', { type: 'button', text: o, title: 'Choose ' + o });
          if (cur === o) b.classList.add('on');
          b.onclick = () => { const on = !b.classList.contains('on'); row.querySelectorAll('button').forEach(x => x.classList.remove('on')); if (on) b.classList.add('on'); setAnswer(q.id, on ? o : null); };
          row.appendChild(b); });
        wrap.appendChild(row);
      } else {
        const s = el('select', {}); s.appendChild(el('option', { value: '', text: '— choose —' }));
        opts.forEach(o => { const op = el('option', { value: o, text: o }); if (cur === o) op.selected = true; s.appendChild(op); });
        s.onchange = () => setAnswer(q.id, s.value); wrap.appendChild(s);
      }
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
      i.oninput = () => setAnswer(q.id, i.value);
      if (g.word_limit) i.title = 'Maximum ' + g.word_limit + ' word' + (g.word_limit == 1 ? '' : 's');
      const blank = /_{3,}/.test(promptEl.textContent) ? promptEl.innerHTML.replace(/_{3,}/, '<span class="blank"></span>') : null;
      if (blank !== null) { promptEl.innerHTML = blank; i.classList.add('inl'); promptEl.querySelector('.blank').appendChild(i); }
      else { wrap.appendChild(i); }
      if (g.word_limit && blank === null) wrap.appendChild(el('small', { style: 'color:#5b6784;margin-left:4px', text: '(max ' + g.word_limit + ' word' + (g.word_limit == 1 ? '' : 's') + ')' }));
    }
    return wrap;
  }

  function renderSection(idx) {
    curSection = idx; const s = D.sections[idx];
    document.getElementById('skillTitle').textContent = s.title + (EXAM_MODE ? '' : ' (practice)');
    curQ = null;
    document.querySelectorAll('#tabs button').forEach((b, i) => b.classList.toggle('on', i === idx));
    const pane = document.getElementById('qpane'), pass = document.getElementById('passage');
    pane.innerHTML = ''; pass.innerHTML = '';
    if (s.instructions) pane.appendChild(el('div', { class: 'ins', html: s.instructions }));
    let hasPassage = false;
    const QT = { tfng: 'True / False / Not Given', ynng: 'Yes / No / Not Given', mcq_single: 'Multiple Choice', mcq_multi: 'Multiple Choice (more than one)', matching: 'Matching', completion: 'Completion', short_answer: 'Short Answer', essay: 'Writing', speaking_prompt: 'Speaking' };
    const skillLabel = (D.skill && D.skill !== 'full') ? D.skill : '';
    s.parts.forEach((p, pi) => {
      const nums = p.groups.flatMap(g => g.questions.map(q => q.number));
      if (p.passage) {
        hasPassage = true;
        const ph = el('div', { class: 'ph' }, [el('small', { text: (skillLabel ? skillLabel + ' · ' : '') + (s.title || '') }), p.title ? el('h2', { text: p.title }) : null]);
        pass.appendChild(ph); pass.appendChild(el('div', { html: p.passage }));
      } else if (nums.length) {
        pane.appendChild(el('div', { class: 'partpill', id: 'part' + p.id, text: p.title || ('Part - ' + (pi + 1)) }));
      }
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
        const gn = g.questions.map(q => q.number);
        if (gn.length) {
          const t = gn.length > 1 ? 'Questions ' + Math.min(...gn) + '—' + Math.max(...gn) : 'Question ' + gn[0];
          pane.appendChild(el('div', { class: 'grange' }, [document.createTextNode(t), el('span', { class: 'chip', text: QT[g.qtype] || g.qtype.replace(/_/g, ' ') })]));
        }
        if (g.instruction) pane.appendChild(el('div', { class: 'gins', html: g.instruction }));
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
  function goTo(q, si) {
    if (si !== curSection) renderSection(si);
    curQ = q.id;
    const t = document.getElementById('q' + q.id);
    if (t) { t.scrollIntoView({ behavior: 'smooth', block: 'center' }); const i = t.querySelector('input,textarea,select'); if (i) i.focus({ preventScroll: true }); }
    refreshNav();
  }
  function refreshNav() {
    const nav = document.getElementById('navq'); nav.innerHTML = '';
    const all = allQuestions(); if (!all.length) return;
    if (curQ === null || !all.find(x => x.q.id === curQ)) curQ = all[0].q.id;
    document.querySelectorAll('.q.act').forEach(x => x.classList.remove('act'));
    document.getElementById('q' + curQ)?.classList.add('act');
    const curPartId = (() => { for (const s of D.sections) for (const p of s.parts) if (p.groups.some(g => g.questions.some(q => q.id === curQ))) return p.id; })();
    D.sections.forEach((s, si) => s.parts.forEach((p, pi) => {
      const qs = p.groups.flatMap(g => g.questions); if (!qs.length) return;
      const grp = el('div', { class: 'pgroup' });
      const label = (p.title || ('Part ' + (pi + 1)));
      if (p.id === curPartId) {
        grp.appendChild(el('b', { text: label + ' :' }));
        qs.forEach(q => { const b = el('button', { type: 'button', class: 'qb', text: q.number });
          if (isDone(q.id)) b.classList.add('done'); if (answers[q.id]?.f) b.classList.add('flag'); if (q.id === curQ) b.classList.add('cur');
          b.onclick = () => goTo(q, si); grp.appendChild(b); });
      } else {
        const done = qs.filter(q => isDone(q.id)).length;
        const b = el('button', { type: 'button', class: 'sum', text: label + ' :' + done + '/' + qs.length });
        b.onclick = () => goTo(qs[0], si); grp.appendChild(b);
      }
      nav.appendChild(grp);
    }));
  }
  function step(d) { const all = allQuestions(); const i = all.findIndex(x => x.q.id === curQ); const n = all[Math.max(0, Math.min(all.length - 1, i + d))]; if (n) goTo(n.q, n.si); }

  function fmt(s) { const m = Math.floor(s / 60), r = s % 60; return String(m).padStart(2, '0') + ':' + String(r).padStart(2, '0'); }
  function tick() {
    const t = document.getElementById('timer');
    if (remaining === null) {
      if (D && D.part) { if (startedAt) { const e = Math.floor((Date.now() - startedAt) / 1000); t.textContent = fmt(e); } else t.textContent = '00:00'; return; }
      t.textContent = 'Practice'; return;
    }
    remaining = Math.max(0, remaining - 1); t.textContent = fmt(remaining); document.getElementById('timerBox').classList.toggle('low', remaining <= 300);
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
    if (D.part) {
      const c = el('div', { id: 'cover' }, [el('div', { class: 'go', html: '<svg width="34" height="34" viewBox="0 0 24 24" fill="#0b1530"><path d="M7 4l13 8-13 8z"/></svg>' }), el('div', { text: 'Click to Start' })]);
      c.onclick = () => { startedAt = Date.now(); c.remove(); };
      document.body.appendChild(c);
    }
    tick();
    setInterval(tick, 1000); setInterval(save, 8000);
    document.getElementById('submitBtn').onclick = () => doSubmit(false);
    document.getElementById('prevQ').onclick = () => step(-1); document.getElementById('nextQ').onclick = () => step(1);
    document.getElementById('fsBtn').onclick = () => { if (document.fullscreenElement) document.exitFullscreen(); else document.documentElement.requestFullscreen && document.documentElement.requestFullscreen(); };
    const nk = 'notes_' + D.urls.save, nt = document.getElementById('notesText');
    nt.value = localStorage.getItem(nk) || ''; nt.oninput = () => localStorage.setItem(nk, nt.value);
    document.getElementById('notesBtn').onclick = () => document.getElementById('notes').classList.toggle('open');
    document.getElementById('qpane').addEventListener('focusin', e => { const w = e.target.closest('.q'); if (w && w.id) { const id = +w.id.slice(1); if (id !== curQ) { curQ = id; refreshNav(); } } });
    window.addEventListener('beforeunload', e => { if (dirty.size) { e.preventDefault(); e.returnValue = ''; } });
  })();
})();
</script>
</body></html>
