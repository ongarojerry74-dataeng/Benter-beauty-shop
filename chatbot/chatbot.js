(() => {
  const C = window.BENTER_CHAT;
  if (!C?.url || document.getElementById('bb-chat')) return;

  const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const fmt = t => esc(t).replace(/\*\*(.+?)\*\*/g, '<b>$1</b>').replace(/^[-*] /gm, '• ').replace(/\n/g, '<br>');

  let history = [];
  let conversationId = 0;
  try { sessionStorage.removeItem('bb_chat_v1'); } catch {}

  const style = document.createElement('style');
  style.textContent = `
  #bb-chat{position:fixed;right:18px;bottom:18px;z-index:9999;font-family:Montserrat,sans-serif}
  #bb-chat *{box-sizing:border-box}
  #bb-fab{width:58px;height:58px;border-radius:50%;border:0;background:linear-gradient(135deg,#9333ea,#6b21a8);color:#fff;font-size:26px;cursor:pointer;box-shadow:0 8px 24px rgba(107,33,168,.4);transition:transform .2s}
  #bb-fab:hover{transform:scale(1.07)}
  #bb-panel{position:absolute;right:0;bottom:72px;width:360px;max-width:calc(100vw - 24px);height:520px;max-height:calc(100dvh - 110px);background:#fff;border-radius:18px;box-shadow:0 12px 40px rgba(88,28,135,.3);border:1px solid #e9d5ff;display:none;flex-direction:column;overflow:hidden}
  #bb-panel.open{display:flex}
  .bb-head{background:#7e22ce;color:#fff;padding:14px 16px;display:flex;justify-content:space-between;align-items:center;font-family:'Century Gothic',Questrial,sans-serif;font-weight:700}
  .bb-head small{display:block;opacity:.85;font-size:11px;font-weight:400;font-family:Montserrat,sans-serif}
  .bb-head button{background:none;border:0;color:#fff;cursor:pointer;font-size:16px;margin-left:10px}
  #bb-msgs{flex:1;overflow-y:auto;overscroll-behavior:contain;padding:14px;background:#faf5ff;display:flex;flex-direction:column;gap:10px}
  .bb-m{max-width:86%;padding:10px 13px;border-radius:14px;font-size:13.5px;line-height:1.5;word-wrap:break-word}
  .bb-m.bot{background:#fff;border:1px solid #e9d5ff;align-self:flex-start;border-bottom-left-radius:4px;color:#374151}
  .bb-m.user{background:#7e22ce;color:#fff;align-self:flex-end;border-bottom-right-radius:4px}
  .bb-chips{display:flex;flex-wrap:wrap;gap:6px}
  .bb-chips button{border:1px solid #c084fc;background:#fff;color:#6b21a8;border-radius:999px;padding:6px 11px;font:inherit;font-size:12px;cursor:pointer}
  .bb-chips button:hover{background:#f3e8ff}
  .bb-form{display:flex;gap:8px;padding:10px;border-top:1px solid #f3e8ff;background:#fff}
  .bb-form input{flex:1;min-width:0;border:1px solid #d8b4fe;border-radius:12px;padding:10px 12px;font:inherit;font-size:13.5px;outline:none}
  .bb-form input:focus{border-color:#a855f7;box-shadow:0 0 0 2px #e9d5ff}
  .bb-form button{border:0;background:#7e22ce;color:#fff;border-radius:12px;padding:0 16px;font-weight:600;cursor:pointer}
  .bb-form button:disabled{opacity:.5;cursor:not-allowed}
  .bb-dots span{display:inline-block;width:7px;height:7px;margin:0 2px;border-radius:50%;background:#a855f7;animation:bb-b 1s infinite}
  .bb-dots span:nth-child(2){animation-delay:.15s}.bb-dots span:nth-child(3){animation-delay:.3s}
  @keyframes bb-b{0%,80%,100%{transform:translateY(0);opacity:.4}40%{transform:translateY(-5px);opacity:1}}
  @media(max-width:480px){
    #bb-chat{right:12px;bottom:max(12px,env(safe-area-inset-bottom))}
    #bb-panel{position:fixed;inset:0;width:100%;max-width:none;height:100dvh;max-height:none;border-radius:0;border:0}
    #bb-chat.open #bb-fab{display:none}
    .bb-form input{font-size:16px}
  }`;
  document.head.appendChild(style);

  const root = document.createElement('div');
  root.id = 'bb-chat';
  root.innerHTML = `
    <div id="bb-panel" role="dialog" aria-label="Benter Beauty assistant">
      <div class="bb-head"><div>💜 Benter Assistant<small>Ask about services, booking &amp; payments</small></div>
        <div><button id="bb-clear" title="New chat" aria-label="New chat">↺</button><button id="bb-close" aria-label="Close chat">✕</button></div></div>
      <div id="bb-msgs" aria-live="polite"></div>
      <form class="bb-form"><input id="bb-input" maxlength="500" placeholder="Type your question…" autocomplete="off" aria-label="Message"><button id="bb-send">Send</button></form>
    </div>
    <button id="bb-fab" aria-label="Open chat">💬</button>`;
  document.body.appendChild(root);

  const $ = s => root.querySelector(s);
  const panel = $('#bb-panel'), msgs = $('#bb-msgs'), input = $('#bb-input'), sendBtn = $('#bb-send');
  const fab = $('#bb-fab');
  let busy = false;

  function add(role, text) {
    const d = document.createElement('div');
    d.className = 'bb-m ' + role;
    d.innerHTML = fmt(text);
    msgs.appendChild(d);
    msgs.scrollTop = msgs.scrollHeight;
    return d;
  }

  function greet() {
    msgs.innerHTML = '';
    add('bot', `Hi${C.name ? ' ' + C.name : ''}! 💜 I'm Benter's virtual assistant. How can I help you today?`);
    const chips = document.createElement('div');
    chips.className = 'bb-chips';
    ['What services do you offer?', 'How do I book an appointment?', 'How does the deposit work?', 'Why do I need an OTP code?']
      .forEach(q => { const b = document.createElement('button'); b.type = 'button'; b.textContent = q; b.onclick = () => send(q); chips.appendChild(b); });
    msgs.appendChild(chips);
  }

  async function send(text) {
    text = (text || '').trim();
    if (!text || busy) return;
    const currentConversation = conversationId;
    busy = true; sendBtn.disabled = true; input.value = '';
    msgs.querySelector('.bb-chips')?.remove();
    add('user', text);

    const typing = document.createElement('div');
    typing.className = 'bb-m bot bb-dots'; typing.innerHTML = '<span></span><span></span><span></span>';
    msgs.appendChild(typing); msgs.scrollTop = msgs.scrollHeight;

    let reply, ok = false;
    try {
      const r = await fetch(C.url, {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf: C.csrf, message: text, history: history.slice(-12) })
      });
      const d = await r.json().catch(() => ({}));
      reply = d.message || (r.status === 404
        ? 'The assistant endpoint is unavailable. Refresh the page and try again.'
        : r.status === 502
          ? 'The assistant service is temporarily unavailable. Please try again shortly.'
          : 'Sorry, something went wrong. Please try again.');
      ok = !!d.ok;
    } catch { reply = 'Network problem. Please check your connection and try again.'; }

    if (currentConversation !== conversationId) return;
    typing.remove();
    add('bot', reply);
    if (ok) {
      history.push({ role: 'user', content: text }, { role: 'assistant', content: reply });
      if (history.length > 12) history.splice(0, history.length - 12);
    }
    busy = false; sendBtn.disabled = false; input.focus();
  }

  function resetConversation() {
    conversationId++;
    history = [];
    busy = false;
    sendBtn.disabled = false;
    input.value = '';
    greet();
  }

  const toggle = open => {
    if (!open && panel.classList.contains('open')) resetConversation();
    panel.classList.toggle('open', open);
    root.classList.toggle('open', open);
    fab.setAttribute('aria-expanded', String(open));
    if (open) { input.focus(); msgs.scrollTop = msgs.scrollHeight; }
  };
  fab.onclick = () => toggle(!panel.classList.contains('open'));
  $('#bb-close').onclick = () => toggle(false);
  $('#bb-clear').onclick = resetConversation;
  root.querySelector('form').addEventListener('submit', e => { e.preventDefault(); send(input.value); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && panel.classList.contains('open')) toggle(false); });

  greet();
})();