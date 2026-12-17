/**
 * PediaCare — PediaBot v2
 * Full AI chatbot with Claude backend, conversation memory,
 * streaming animation, markdown, quick replies, context awareness
 */
(function () {
  'use strict';

  // ── Config ──────────────────────────────────────────────────
  const API_URL = (function () {
    const p = window.location.pathname;
    // يعمل بشكل ديناميكي من أي عمق للمجلدات تحت مشروع العيادة
    const base = p.includes('/pediatric-clinic/') ? '/pediatric-clinic' : (p.includes('/parent/') || p.includes('/doctor/') || p.includes('/admin/') || p.includes('/auth/') ? '..' : '.');
    return base + '/api/chatbot.php';
  })();

  // ── State ───────────────────────────────────────────────────
  const state = {
    open:      false,
    typing:    false,
    history:   [],        // {role, content}
    sessionId:  genId(),
    msgCount:    0,
    greeted:     false,
    abortCtrl:   null,
    context:     gatherContext(),
  };

  function genId() { return 'pb_' + Math.random().toString(36).slice(2, 12) + '_' + Date.now(); }

  function gatherContext() {
    const ctx = {};
    const path = window.location.pathname;
    if (path.includes('/parent/'))  ctx.role = 'parent';
    if (path.includes('/doctor/'))  ctx.role = 'doctor';
    if (path.includes('/admin/'))   ctx.role = 'admin';
    
    // جلب اسم المستخدم من القائمة الجانبية (Sidebar) إن وجد
    const nameEl = document.querySelector('.user-name,[data-user-name]');
    if (nameEl) ctx.name = nameEl.textContent.trim();
    
    // جلب بيانات الأطفال من الميتا تاغ الخاصة بالصفحة
    try {
      const meta = document.querySelector('meta[name="user-context"]');
      if (meta) { const d = JSON.parse(meta.content); Object.assign(ctx, d); }
    } catch(e) {}
    ctx.page = document.title;
    return ctx;
  }

  // ── Boot ────────────────────────────────────────────────────
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }

  function boot() {
    injectUI();
    bindEvents();
    // لفت انتباه لطيف للمستخدم بعد 5 ثوانٍ من دخول الصفحة
    setTimeout(() => { if (!state.open) updateBadge('Hi! 👋'); }, 5000);
    window.PediaBot = { open: openChat, close: closeChat, send: externalSend, clear: clearConversation };
  }

  // ── Inject HTML & CSS ─────────────────────────────────────────────
  function injectUI() {
    if (document.getElementById('pb-trigger')) return;

    document.body.insertAdjacentHTML('beforeend', `
<button id="pb-trigger" class="pb-trigger" aria-label="Open AI Assistant">
  <span class="pb-trigger-icon">🤖</span>
  <span class="pb-trigger-label">Ask PediaBot</span>
  <span id="pb-badge" class="pb-badge" style="display:none"></span>
</button>

<div id="pb-window" class="pb-window" role="dialog" aria-label="PediaBot" aria-hidden="true">
  <div class="pb-header">
    <div class="pb-hdr-avatar">
      <div class="pb-hdr-icon">🤖</div>
      <span class="pb-online"></span>
    </div>
    <div class="pb-hdr-info">
      <div class="pb-hdr-name">PediaBot</div>
      <div class="pb-hdr-status" id="pb-status">AI Health Assistant · Online</div>
    </div>
    <div class="pb-hdr-btns">
      <button id="pb-clear" class="pb-hdr-btn" title="Clear chat">🗑️</button>
      <button id="pb-close" class="pb-hdr-btn pb-hdr-close" title="Close">✕</button>
    </div>
  </div>
  <div id="pb-msgs" class="pb-msgs" role="log" aria-live="polite"></div>
  <div id="pb-chips" class="pb-chips pb-chips-hidden">
    <div class="pb-chips-label">Quick topics:</div>
    <div class="pb-chips-row" id="pb-chips-row"></div>
  </div>
  <div class="pb-footer">
    <div class="pb-input-row">
      <textarea id="pb-input" class="pb-input" placeholder="Ask me anything about your child's health…" rows="1" maxlength="1000"></textarea>
      <button id="pb-send" class="pb-send" disabled aria-label="Send">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
      </button>
    </div>
    <div class="pb-disclaimer">Powered by Claude AI · Not a substitute for professional medical advice</div>
  </div>
</div>

<style>
/* ═══════════════════════════════════════════════
   PediaBot Styles — self-contained
   ═══════════════════════════════════════════════ */
.pb-trigger{position:fixed;bottom:24px;right:24px;z-index:9000;display:flex;align-items:center;gap:8px;background:linear-gradient(135deg,#5B9BD5,#4ECDC4);color:#fff;border:none;border-radius:50px;padding:13px 20px;cursor:pointer;font:700 14px/1 'Nunito',sans-serif;box-shadow:0 6px 24px rgba(91,155,213,.5);transition:all .3s cubic-bezier(.34,1.56,.64,1);animation:pb-pulse 3s ease-in-out infinite;}
.pb-trigger:hover{transform:translateY(-3px) scale(1.05);box-shadow:0 10px 32px rgba(91,155,213,.65);}
.pb-trigger.pb-open{border-radius:50%;padding:13px;width:50px;height:50px;justify-content:center;}
.pb-trigger.pb-open .pb-trigger-label{display:none;}
.pb-trigger-icon{font-size:22px;line-height:1;}
.pb-badge{position:absolute;top:-6px;right:-6px;background:#FC8181;color:#fff;font-size:10px;font-weight:800;font-family:'Nunito',sans-serif;padding:2px 7px;border-radius:10px;border:2px solid #fff;white-space:nowrap;animation:pb-pop .3s ease;}
@keyframes pb-pulse{0%,100%{box-shadow:0 6px 24px rgba(91,155,213,.5);}50%{box-shadow:0 8px 32px rgba(91,155,213,.7);transform:translateY(-2px);}}
@keyframes pb-pop{from{transform:scale(0);}to{transform:scale(1);}}

.pb-window{position:fixed;bottom:86px;right:24px;width:380px;max-height:600px;background:#fff;border-radius:22px;box-shadow:0 24px 60px rgba(0,0,0,.16),0 4px 20px rgba(91,155,213,.12);border:1px solid #e8f0fb;z-index:8999;display:flex;flex-direction:column;overflow:hidden;transform:translateY(20px) scale(.95);opacity:0;pointer-events:none;transition:all .35s cubic-bezier(.34,1.4,.64,1);}
.pb-window.pb-open{transform:translateY(0) scale(1);opacity:1;pointer-events:all;}

/* Header */
.pb-header{background:linear-gradient(135deg,#5B9BD5,#4ECDC4);padding:14px 16px;display:flex;align-items:center;gap:10px;flex-shrink:0;}
.pb-hdr-avatar{position:relative;flex-shrink:0;}
.pb-hdr-icon{width:40px;height:40px;background:rgba(255,255,255,.2);border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:20px;backdrop-filter:blur(6px);}
.pb-online{position:absolute;bottom:1px;right:1px;width:10px;height:10px;background:#68D391;border-radius:50%;border:2px solid #fff;animation:pb-blink 2s ease-in-out infinite;}
@keyframes pb-blink{0%,100%{transform:scale(1);}50%{transform:scale(1.3);}}
.pb-hdr-info{flex:1;min-width:0;}
.pb-hdr-name{color:#fff;font:800 15px/1 'Nunito',sans-serif;}
.pb-hdr-status{color:rgba(255,255,255,.85);font:600 11px/1.3 'Nunito',sans-serif;margin-top:2px;}
.pb-hdr-btns{display:flex;gap:4px;}
.pb-hdr-btn{width:30px;height:30px;border-radius:7px;background:rgba(255,255,255,.15);border:none;color:#fff;cursor:pointer;font-size:13px;display:flex;align-items:center;justify-content:center;transition:background .2s;}
.pb-hdr-btn:hover{background:rgba(255,255,255,.28);}

/* Messages */
.pb-msgs{flex:1;overflow-y:auto;padding:14px 12px;display:flex;flex-direction:column;gap:8px;background:#f8fbff;scroll-behavior:smooth;scroll-padding-bottom:12px;}
.pb-msgs::-webkit-scrollbar{width:3px;}
.pb-msgs::-webkit-scrollbar-thumb{background:#c3dafe;border-radius:3px;}

.pb-msg{display:flex;gap:7px;align-items:flex-end;max-width:92%;animation:pb-in .28s ease;}
.pb-msg.bot{align-self:flex-start;}
.pb-msg.user{align-self:flex-end;flex-direction:row-reverse;}
@keyframes pb-in{from{opacity:0;transform:translateY(8px);}to{opacity:1;transform:translateY(0);}}
.pb-avatar{width:28px;height:28px;border-radius:8px;background:linear-gradient(135deg,#5B9BD5,#4ECDC4);display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0;}
.pb-bubble{padding:9px 13px;border-radius:17px;font:400 13.5px/1.65 'Nunito',sans-serif;word-break:break-word;overflow-wrap:break-word;max-width:100%;box-sizing:border-box;}
.pb-msg.bot  .pb-bubble{background:#fff;color:#1A2B4A;border:1px solid #e2eef9;border-bottom-left-radius:4px;box-shadow:0 2px 6px rgba(91,155,213,.07);}
.pb-msg.user .pb-bubble{background:linear-gradient(135deg,#5B9BD5,#3A7DC9);color:#fff;border-bottom-right-radius:4px;}
.pb-msg.user .pb-bubble::selection{background:rgba(255,255,255,0.3);color:#fff;}

/* Markdown in bubbles */
.pb-bubble p{margin:0 0 8px 0;}
.pb-bubble p:last-child{margin-bottom:0;}
.pb-bubble strong{font-weight:800;}
.pb-bubble ul,.pb-bubble ol{padding-left:18px;margin:6px 0;}
.pb-bubble li{margin-bottom:4px;}
.pb-bubble h3,.pb-bubble h4{font-size:14px;font-weight:800;margin:10px 0 4px;color:#1A2B4A;}
.pb-bubble a{color:#3A7DC9;text-decoration:underline;font-weight:600;}
.pb-bubble .pb-emrg{background:#FEE2E2;border:1px solid #FCA5A5;border-radius:8px;padding:10px 12px;color:#C53030;margin:6px 0;font-weight:700;}
.pb-bubble code{background:#EBF4FF;padding:2px 5px;border-radius:4px;font-size:12px;font-family:monospace;color:#2B6CB0;}
.pb-bubble pre{background:#F0F4F8;padding:10px 14px;border-radius:8px;overflow-x:auto;margin:8px 0;border:1px solid #D2E3F7;}
.pb-bubble pre code{background:none;padding:0;font-size:12px;white-space:pre;color:#1A2B4A;}

.pb-ts{font-size:10px;color:#98B1CA;text-align:center;padding:5px 0;font-family:'Nunito',sans-serif;}

/* Typing */
.pb-typing-row{display:flex;gap:7px;align-items:flex-end;}
.pb-typing-dots{padding:10px 14px;background:#fff;border:1px solid #e2eef9;border-radius:17px;border-bottom-left-radius:4px;display:flex;gap:4px;align-items:center;box-shadow:0 2px 6px rgba(91,155,213,.04);}
.pb-typing-dots span{width:6px;height:6px;border-radius:50%;background:#98B1CA;animation:pb-dot 1.4s infinite ease-in-out;}
.pb-typing-dots span:nth-child(2){animation-delay:.2s;}
.pb-typing-dots span:nth-child(3){animation-delay:.4s;}
@keyframes pb-dot{0%,80%,100%{transform:scale(.7);opacity:.4;}40%{transform:scale(1);opacity:1;}}

/* Quick replies */
.pb-qr-row{display:flex;flex-wrap:wrap;gap:6px;padding:4px 0 2px;}
.pb-qr{padding:6px 14px;border-radius:19px;font:700 12px/1 'Nunito',sans-serif;border:1.5px solid #5B9BD5;color:#5B9BD5;background:#fff;cursor:pointer;transition:all .18s;white-space:nowrap;}
.pb-qr:hover{background:#5B9BD5;color:#fff;transform:translateY(-1px);box-shadow:0 4px 10px rgba(91,155,213,.25);}

/* Chips bar */
.pb-chips{padding:8px 12px 6px;background:#fff;border-top:1px solid #e2eef9;flex-shrink:0;transition:max-height .3s ease,padding .3s ease,opacity .3s ease;overflow:hidden;max-height:80px;opacity:1;}
.pb-chips.pb-chips-hidden{max-height:0;padding:0;opacity:0;pointer-events:none;}
.pb-chips-label{font:700 10px/1 'Nunito',sans-serif;color:#98B1CA;text-transform:uppercase;letter-spacing:.5px;margin-bottom:7px;}
.pb-chips-row{display:flex;flex-wrap:nowrap;overflow-x:auto;gap:6px;padding-bottom:4px;}
.pb-chips-row::-webkit-scrollbar{height:3px;}
.pb-chips-row::-webkit-scrollbar-thumb{background:#E2EEF9;border-radius:3px;}
.pb-chip{padding:6px 12px;border-radius:19px;font:700 11.5px/1 'Nunito',sans-serif;background:#EBF4FF;color:#5B9BD5;border:1px solid #C3DAFE;cursor:pointer;transition:all .18s;white-space:nowrap;flex-shrink:0;}
.pb-chip:hover{background:#5B9BD5;color:#fff;border-color:#5B9BD5;}

/* Footer / input */
.pb-footer{padding:10px 12px 8px;background:#fff;border-top:1px solid #e2eef9;flex-shrink:0;}
.pb-input-row{display:flex;gap:7px;align-items:flex-end;}
.pb-input{flex:1;padding:9px 13px;border-radius:19px;border:2px solid #e2eef9;font:400 13px/1.5 'Nunito',sans-serif;color:#1A2B4A;resize:none;max-height:90px;outline:none;transition:border-color .2s;background:#f8fbff;box-sizing:border-box;}
.pb-input:focus{border-color:#5B9BD5;background:#fff;}
.pb-input::placeholder{color:#98B1CA;}
.pb-send{width:38px;height:38px;border-radius:50%;flex-shrink:0;background:linear-gradient(135deg,#5B9BD5,#4ECDC4);border:none;color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all .2s;}
.pb-send:hover:not(:disabled){transform:scale(1.12);box-shadow:0 4px 12px rgba(91,155,213,.4);}
.pb-send:disabled{background:#e2eef9;color:#98B1CA;cursor:not-allowed;}
.pb-disclaimer{font:400 10px/1.4 'Nunito',sans-serif;color:#98B1CA;text-align:center;margin-top:6px;}

/* Mobile Adaptive */
@media(max-width:480px){
  .pb-window{right:10px;left:10px;width:auto;bottom:82px;max-height:75vh;}
  .pb-trigger{right:16px;bottom:18px;}
  .pb-trigger-label{display:none;}
  .pb-trigger{border-radius:50%;padding:13px;}
}
</style>`);
  }

  // ── Events Binding ──────────────────────────────────────────
  function bindEvents() {
    document.getElementById('pb-trigger').addEventListener('click', toggle);
    document.getElementById('pb-close').addEventListener('click', closeChat);
    document.getElementById('pb-clear').addEventListener('click', clearConversation);
    document.getElementById('pb-send').addEventListener('click', handleSend);

    const inp = document.getElementById('pb-input');
    inp.addEventListener('keydown', e => { if (e.key==='Enter' && !e.shiftKey) { e.preventDefault(); handleSend(); } });
    inp.addEventListener('input', () => {
      inp.style.height = 'auto';
      inp.style.height = Math.min(inp.scrollHeight, 90) + 'px';
      document.getElementById('pb-send').disabled = !inp.value.trim();
    });

    // Seed chip topics
    const chips = [
      ['📅 Book Appointment', 'How do I book an appointment?'],
      ['🌡️ Child Has Fever', 'My child has a fever, what should I do?'],
      ['💉 Vaccines', 'What vaccines does my child need?'],
      ['🏥 Departments', 'What departments do you have?'],
      ['😴 Sleep Help', 'How much sleep does my child need?'],
      ['🚨 Emergency', 'When should I go to the emergency room?'],
      ['👶 Milestones', 'What are normal developmental milestones?'],
      ['⏰ Clinic Hours', 'What are your clinic hours?'],
    ];
    const row = document.getElementById('pb-chips-row');
    chips.forEach(([label, msg]) => {
      const btn = document.createElement('button');
      btn.className = 'pb-chip';
      btn.textContent = label;
      btn.addEventListener('click', () => { hideChips(); externalSend(msg); });
      row.appendChild(btn);
    });
  }

  // ── Open / Close Controls ────────────────────────────────────
  function toggle() { state.open ? closeChat() : openChat(); }

  function openChat() {
    state.open = true;
    const win = document.getElementById('pb-window');
    win.classList.add('pb-open');
    win.setAttribute('aria-hidden', 'false');
    document.getElementById('pb-trigger').classList.add('pb-open');
    hideBadge();
    if (!state.greeted) { state.greeted = true; setTimeout(showWelcome, 350); }
    setTimeout(() => document.getElementById('pb-input').focus(), 400);
  }

  function closeChat() {
    state.open = false;
    document.getElementById('pb-window').classList.remove('pb-open');
    document.getElementById('pb-window').setAttribute('aria-hidden', 'true');
    document.getElementById('pb-trigger').classList.remove('pb-open');
  }

  function updateBadge(text) {
    if (state.open) return;
    const b = document.getElementById('pb-badge');
    b.textContent = text; b.style.display = 'block';
  }
  function hideBadge() { document.getElementById('pb-badge').style.display = 'none'; }

  function hideChips(hide = true) {
    const el = document.getElementById('pb-chips');
    if (el) el.classList.toggle('pb-chips-hidden', hide);
  }

  // ── Welcome Routine ─────────────────────────────────────────
  function showWelcome() {
    const hour = new Date().getHours();
    const g = hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening';
    const name = state.context.name ? `, **${state.context.name.split(' ')[0]}**` : '';

    addTimestamp();
    appendBot(`${g}${name}! 👋 I'm **PediaBot**, PediaCare's AI health assistant.\n\nI can help you with **anything** — from health questions and appointment booking to child development advice and general guidance. 😊\n\nWhat's on your mind today?`, false);
    hideChips(false); // إظهار التوبيكس السريعة عند الترحيب
  }

  // ── Messaging Logic ──────────────────────────────────────────
  function handleSend() {
    const inp  = document.getElementById('pb-input');
    const text = inp.value.trim();
    if (!text || state.typing) return;
    inp.value = ''; inp.style.height = 'auto';
    document.getElementById('pb-send').disabled = true;
    hideChips(true);
    appendUser(text);
    state.history.push({ role: 'user', content: text });
    state.msgCount++;
    callAPI(text);
  }

  function externalSend(text) {
    if (!state.open) openChat();
    setTimeout(() => {
      document.getElementById('pb-input').value = text;
      document.getElementById('pb-send').disabled = false;
      handleSend();
    }, state.greeted ? 300 : 800);
  }

  // ── Fetch Back-End API Call ──────────────────────────────────
  async function callAPI(userMessage) {
    state.typing = true;
    setStatus('Typing…');
    const typingEl = appendTyping();

    try {
      if (state.abortCtrl) state.abortCtrl.abort();
      state.abortCtrl = new AbortController();

      // تأخير ذكي خفيف ومحاكاة للتفكير البشري
      await sleep(400 + Math.random() * 500);

      const res = await fetch(API_URL, {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({
          message:    userMessage,
          history:    state.history.slice(-18), // إرسال آخر 9 حوارات كاملة للحفاظ على الجلسة
          context:    state.context,
          session_id: state.sessionId,
        }),
        signal: state.abortCtrl.signal,
      });

      removeTyping(typingEl);

      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const data = await res.json();
      if (!data.success || !data.reply) throw new Error(data.error || 'Empty reply');

      state.history.push({ role: 'assistant', content: data.reply });
      appendBot(data.reply, true);

      // الردود السريعة الذكية بناءً على الرد الحالي
      const qr = smartReplies(userMessage, data.reply);
      if (qr.length) appendQR(qr);

    } catch (err) {
      removeTyping(typingEl);
      if (err.name !== 'AbortError') {
        const fb = quickFallback(userMessage);
        state.history.push({ role: 'assistant', content: fb });
        appendBot(fb, false);
      }
    } finally {
      state.typing = false;
      state.abortCtrl = null;
      setStatus('AI Health Assistant · Online');
      document.getElementById('pb-input').focus();
    }
  }

  // ── Rendering Engine ──────────────────────────────────────────
  function appendUser(text) {
    const msgs = document.getElementById('pb-msgs');
    const div  = document.createElement('div');
    div.className = 'pb-msg user';
    div.innerHTML  = `<div class="pb-bubble">${esc(text)}</div>`;
    msgs.appendChild(div);
    scrollBottom();
  }

  // ── المطبخ الخاص بـ رندرة رسائل البوت (تعديل جذري لمنع تعليق الأكواد) ──
  function appendBot(md, animate = false) {
    const msgs = document.getElementById('pb-msgs');
    const div  = document.createElement('div');
    div.className = 'pb-msg bot';
    const html = renderMD(md);

    // إذا كانت الرسالة طويلة ونريد تشغيل حركة الكتابة السلسة
    if (animate && md.length > 50) {
      div.innerHTML = `<div class="pb-avatar">🤖</div><div class="pb-bubble" id="pb-stream"></div>`;
      msgs.appendChild(div);
      scrollBottom();
      streamReveal(div.querySelector('#pb-stream'), md, html);
    } else {
      // عرض فوري بدون أنيميشن (آمن تماماً)
      div.innerHTML = `<div class="pb-avatar">🤖</div><div class="pb-bubble">${html}</div>`;
      msgs.appendChild(div);
      scrollBottom();
    }
  }

  // دالة حركة الكتابة الذكية - تعرض نصاً نقياً أثناء الحركة ثم تستبدله بالـ HTML المنسق كاملاً
  function streamReveal(el, rawText, finalHtml) {
    // تنظيف النص من النجوم والرموز أثناء حركة الكتابة حتى لا تظهر للمستخدم بشكل مشوه
    const cleanText = rawText.replace(/[\*\`\#\_]/g, ''); 
    const words     = cleanText.split(/(\s+)/);
    const delay     = Math.max(5, Math.min(25, 400 / words.length)); // سرعة ديناميكية ذكية
    let i = 0;
    
    function next() {
      if (i >= words.length) {
        // الـ Magic Touch: عندما ينتهي الأنيميشن، نضع الـ HTML المترجم والكامل فوراً!
        el.innerHTML = finalHtml;
        el.removeAttribute('id');
        scrollBottom();
        return;
      }
      // عرض النص النقي خطوة بخطوة مع مؤشر الانتظار …
      el.textContent = words.slice(0, ++i).join('') + '…';
      scrollBottom();
      setTimeout(next, delay);
    }
    next();
  }

  function appendTyping() {
    const msgs = document.getElementById('pb-msgs');
    const div  = document.createElement('div');
    div.className = 'pb-typing-row';
    div.innerHTML  = `<div class="pb-avatar">🤖</div><div class="pb-typing-dots"><span></span><span></span><span></span></div>`;
    msgs.appendChild(div);
    scrollBottom();
    return div;
  }
  function removeTyping(el) { if (el && el.parentNode) el.remove(); }

  function addTimestamp() {
    const msgs = document.getElementById('pb-msgs');
    const div  = document.createElement('div');
    div.className  = 'pb-ts';
    div.textContent = new Date().toLocaleTimeString([], { hour:'2-digit', minute:'2-digit' });
    msgs.appendChild(div);
  }

  function appendQR(replies) {
    const msgs = document.getElementById('pb-msgs');
    const wrap = document.createElement('div');
    wrap.className = 'pb-msg bot';
    const row  = document.createElement('div');
    row.className  = 'pb-qr-row';
    replies.forEach(text => {
      const btn = document.createElement('button');
      btn.className   = 'pb-qr';
      btn.textContent = text;
      btn.addEventListener('click', () => { wrap.remove(); externalSend(text); });
      row.appendChild(btn);
    });
    wrap.appendChild(row);
    msgs.appendChild(wrap);
    scrollBottom();
  }

  // ── Markdown Compiler ────────────────────────────────────────
 function renderMD(text) {
    if (!text) return '';
    let html = text;

    // 1. معالجة البلوكات البرمجية الكبيرة أولاً
    html = html.replace(/```([\s\S]*?)```/g, (m, code) => `<pre><code>${esc(code.trim())}</code></pre>`);
    
    // 2. معالجة حالات الطوارئ والتنبيهات
    html = html.replace(/(🚨[^\n]+)/g, '<div class="pb-emrg">$1</div>');
    
    // 3. العناوين والتنسيقات
    html = html
      .replace(/^### (.+)$/gm, '<h4>$1</h4>')
      .replace(/^## (.+)$/gm,  '<h3>$1</h3>')
      .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
      .replace(/\*([^*\n]+)\*/g, '<em>$1</em>')
      .replace(/`([^`]+)`/g, '<code>$1</code>')
      .replace(/^[-•] (.+)$/gm, '<li>$1</li>')
      .replace(/^\d+\. (.+)$/gm, '<li>$1</li>')
      .replace(/\n{2,}/g, '</p><p>')
      .replace(/\n/g, '<br>');

    // تجميع عناصر القوائم
    html = html.replace(/(<li>.*?<\/li>(\s*<br>)?)+/gs, m => '<ul>' + m.replace(/<br>/g,'') + '</ul>');
    if (!/^<[hup]|^<div|^<pre/.test(html)) html = '<p>' + html + '</p>';
    return html;
  }

  // ── Smart Follow-up Logic ────────────────────────────────────
  function smartReplies(userMsg, botReply) {
    const u = userMsg.toLowerCase(), b = botReply.toLowerCase();
    if (u.includes('fever') || u.includes('sick') || u.includes('pain'))
      return ['📅 Book Appointment', '🚨 When is it an emergency?', '💊 What medications are safe?'];
    if (u.includes('book') || u.includes('appointment') || b.includes('book'))
      return ['🏥 What departments do you have?', '👨‍⚕️ Tell me about your doctors', '⏰ What are your hours?'];
    if (u.includes('vaccine') || u.includes('immuniz'))
      return ['📅 Book vaccination visit', '💉 Are vaccines safe?', '🗓️ Vaccine schedule'];
    if (u.includes('emergency') || u.includes('urgent'))
      return ['📅 Book urgent appointment', '📞 Clinic contact info', '🏥 Departments overview'];
    if (u.includes('hello') || u.includes('hi') || u.includes('hey'))
      return ['📅 Book an appointment', '🩺 I have a health question', '🏥 Tell me about the clinic'];
    if (u.includes('sleep') || u.includes('eat') || u.includes('food'))
      return ['📅 Book a check-up', '👶 Development milestones', '💊 Nutrition supplements'];
    if (state.msgCount % 4 === 0)
      return ['📅 Book Appointment', '🏥 Clinic Info', '🚨 Emergency Info'];
    return [];
  }

  // ── Quick Fallback Offline Engine ─────────────────────────────
  function quickFallback(msg) {
    const m = msg.toLowerCase();
    if (/emergency|cant breathe|not breathing|seizure|unconscious/.test(m))
      return '🚨 **EMERGENCY — Call 911 immediately!** Go to the nearest ER. Do not wait.';
    if (/book|appointment/.test(m))
      return '📅 To book: Log in → Dashboard → Book Appointment → select child, department, doctor & time. Need help? Ask me anything!';
    if (/hour|open|close/.test(m))
      return '⏰ **Hours**: Mon–Fri 8am–6pm | Sat 9am–2pm | Sun Closed. Phone: +1 (555) 123-4567';
    return "I'm having a brief connection hiccup, but I'm still here! 😊 Ask me about appointments, health questions, clinic info, or anything else. What do you need?";
  }

  // ── UI Utilities & Helpers ──────────────────────────────────────────────────
  function sleep(ms) { return new Promise(r => setTimeout(r, ms)); }
  function scrollBottom() { const m = document.getElementById('pb-msgs'); if (m) setTimeout(() => m.scrollTop = m.scrollHeight, 40); }
  function setStatus(t) { const el = document.getElementById('pb-status'); if (el) el.textContent = t; }
  function esc(s) { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

  function clearConversation() {
    if (!confirm('Clear this conversation?')) return;
    state.history = [];
    state.msgCount = 0;
    state.greeted  = false;
    document.getElementById('pb-msgs').innerHTML = '';
    hideChips(false);
    setTimeout(showWelcome, 100);
  }

})();