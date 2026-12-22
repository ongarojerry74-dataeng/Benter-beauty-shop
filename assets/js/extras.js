(() => {
  const X = window.BB_X || {};
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];

  // ---------- 1) Show/hide (eye) on every password field, including your existing pages ----------
  function addEye(inp) {
    if (inp.dataset.eye || inp.closest('.password-field') || inp.hasAttribute('data-password-toggle')) return;
    inp.dataset.eye = '1';
    const wrap = document.createElement('div');
    wrap.style.position = 'relative';
    inp.parentNode.insertBefore(wrap, inp);
    wrap.appendChild(inp);
    inp.style.paddingRight = '2.75rem';
    const b = document.createElement('button');
    b.type = 'button';
    b.title = 'Show / hide password';
    b.setAttribute('aria-label', 'Show password');
    b.textContent = '👁';
    b.style.cssText = 'position:absolute;right:.6rem;top:50%;transform:translateY(-50%);background:none;border:0;cursor:pointer;font-size:1.1rem;line-height:1;opacity:.7';
    b.onclick = () => {
      const show = inp.type === 'password';
      inp.type = show ? 'text' : 'password';
      b.textContent = show ? '🙈' : '👁';
      b.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    };
    wrap.appendChild(b);
  }
  const scan = () => $$('input[type="password"]').forEach(addEye);
  scan();
  new MutationObserver(scan).observe(document.body, { childList: true, subtree: true });

  // ---------- 2) "Forgot password?" link on the login page ----------
  if (X.page === 'login.php' && !X.user) {
    const pw = document.querySelector('main input[name="password"]');
    if (pw && !document.getElementById('bb-forgot')) {
      const a = document.createElement('a');
      a.id = 'bb-forgot';
      a.href = X.url + '/forgot_password.php';
      a.textContent = 'Forgot password?';
      a.className = 'block text-right text-sm text-brand-700 font-semibold hover:underline';
      pw.parentElement.after(a);
    }
  }

  // ---------- 3) Honeypot + Cloudflare Turnstile on register / login / forgot-password ----------
  const guarded = ['register.php', 'login.php', 'forgot_password.php'];
  if (guarded.includes(X.page) && !X.user) {
    const forms = $$('main form');
    forms.forEach(f => {
      const hp = document.createElement('input');
      hp.type = 'text'; hp.name = 'hp_website'; hp.tabIndex = -1; hp.autocomplete = 'off';
      hp.setAttribute('aria-hidden', 'true');
      hp.style.cssText = 'position:absolute;left:-9999px;opacity:0;height:0;width:0';
      f.appendChild(hp);
    });

    if (X.turnstileKey) {
      const s = document.createElement('script');
      s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
      s.async = true;
      document.head.appendChild(s);

      forms.forEach(f => {
        const btn = f.querySelector('button:not([type]), button[type="submit"]');
        if (!btn) return;
        const holder = document.createElement('div');
        holder.style.minHeight = '65px';
        btn.before(holder);
        btn.disabled = true;
        const t = setInterval(() => {
          if (!window.turnstile) return;
          clearInterval(t);
          window.turnstile.render(holder, {
            sitekey: X.turnstileKey,
            callback: () => { btn.disabled = false; },
            'expired-callback': () => { btn.disabled = true; },
            'error-callback': () => { btn.disabled = false; }   // the server still rejects bad/missing tokens
          });
        }, 200);
      });
    }
  }

  // ---------- 4) Swahili quick-reply chips for the chatbot ----------
  const SW = ['Mnatoa huduma gani?', 'Naweza kuweka miadi vipi?', 'Malipo ya awali yanafanyaje kazi?', 'Kwa nini nahitaji msimbo wa OTP?'];
  const wait = setInterval(() => {
    const msgs = document.getElementById('bb-msgs');
    if (!msgs) return;
    clearInterval(wait);
    const addChips = () => {
      const chips = msgs.querySelector('.bb-chips');
      if (!chips || chips.dataset.sw) return;
      chips.dataset.sw = '1';
      SW.forEach(q => {
        const b = document.createElement('button');
        b.type = 'button';
        b.textContent = '🇰🇪 ' + q;
        b.onclick = () => {
          const input = document.getElementById('bb-input');
          input.value = q;
          input.form.requestSubmit();
        };
        chips.appendChild(b);
      });
    };
    new MutationObserver(addChips).observe(msgs, { childList: true });
    addChips();
  }, 300);
})();