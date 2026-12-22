(() => {
  const X = window.BB_X;
  const root = document.getElementById('section-root');
  const side = document.getElementById('sidebar');
  const nav = side && side.querySelector('nav');
  if (!X || !X.user || !root || !nav || window.__bbProfile) return;
  window.__bbProfile = true;

  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const initials = n => n.trim().split(/\s+/).slice(0, 2).map(w => w[0]).join('').toUpperCase();
  const say = (m, ok = true) => (window.toast ? window.toast(m, ok) : alert(m));

  // ----- sidebar avatar card -----
  const card = document.createElement('a');
  card.href = '#profile';
  card.className = 'flex items-center gap-3 p-3 mb-4 rounded-2xl bg-brand-50 border border-brand-100 hover:bg-brand-100';
  side.prepend(card);
  function renderCard() {
    const u = X.user;
    const pic = u.avatar
      ? `<img src="${esc(u.avatar)}" alt="" class="w-11 h-11 rounded-full object-cover border-2 border-brand-200">`
      : `<div class="w-11 h-11 rounded-full bg-brand-600 text-white font-bold flex items-center justify-center">${esc(initials(u.name))}</div>`;
    card.innerHTML = `${pic}<div class="min-w-0"><p class="text-sm font-semibold text-brand-800 truncate">${esc(u.name)}</p><p class="text-xs text-gray-500">${esc(u.role[0].toUpperCase() + u.role.slice(1))} · View profile</p></div>`;
  }
  renderCard();

  // ----- sidebar link -----
  const link = document.createElement('a');
  link.href = '#profile';
  link.dataset.nav = 'profile';
  link.className = 'nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium text-gray-700 hover:bg-brand-100';
  link.innerHTML = '<span>👤</span>My Profile';
  nav.appendChild(link);

  // ----- section loader (wraps the existing loadSection, which stays untouched) -----
  function highlight() {
    document.querySelectorAll('.nav-link').forEach(a => {
      const on = a.dataset.nav === 'profile';
      a.classList.toggle('bg-brand-600', on); a.classList.toggle('text-white', on);
      a.classList.toggle('text-gray-700', !on); a.classList.toggle('hover:bg-brand-100', !on);
    });
    side.classList.add('-translate-x-full');
    const ov = document.getElementById('overlay'); ov && ov.classList.add('hidden');
  }
  async function loadProfile() {
    highlight();
    root.innerHTML = '<div class="flex justify-center py-20"><div class="w-10 h-10 border-4 border-brand-200 border-t-brand-600 rounded-full animate-spin"></div></div>';
    try {
      const r = await fetch(`${X.url}/account/section.php`, { credentials: 'same-origin' });
      if (r.status === 401) { location.href = X.url + '/login.php'; return; }
      root.innerHTML = await r.text();
    } catch { root.innerHTML = '<p class="text-red-600">Could not load your profile. Check your connection.</p>'; }
  }
  const original = window.loadSection;
  window.loadSection = name => (name === 'profile' ? loadProfile() : original(name));
  // if the page was opened directly on #profile, the original loader ran first: replace its result
  document.addEventListener('section:loaded', e => { if (e.detail === 'profile') loadProfile(); });

  // ----- keep header/sidebar in sync after edits -----
  function applyUser(patch) {
    Object.assign(X.user, patch);
    renderCard();
    const nm = document.querySelector('header span.text-sm.text-gray-600');
    if (nm && patch.name) nm.textContent = patch.name;
  }

  async function post(endpoint, fd) {
    fd.append('csrf', X.csrf);
    const r = await fetch(`${X.url}/account/${endpoint}`, { method: 'POST', body: fd, credentials: 'same-origin' });
    return r.json();
  }

  document.addEventListener('submit', async e => {
    const f = e.target.closest('form[data-pf]');
    if (!f) return;
    e.preventDefault();
    const btn = f.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;
    try {
      const d = await post(f.dataset.pf, new FormData(f));
      say(d.message || (d.ok ? 'Saved' : 'Something went wrong'), d.ok);
      if (d.login) { location.href = X.url + '/login.php'; return; }
      if (d.ok) {
        if (d.user) applyUser(d.user);
        if (f.hasAttribute('data-reset')) f.reset();
        if (d.refresh) loadProfile();
      }
    } catch { say('Network error. Please try again.', false); }
    finally { if (btn) btn.disabled = false; }
  });

  document.addEventListener('click', async e => {
    const b = e.target.closest('[data-pf-btn]');
    if (!b) return;
    if (b.dataset.confirm && !confirm(b.dataset.confirm)) return;
    try {
      const d = await post(b.dataset.pfBtn, new FormData());
      say(d.message, d.ok);
      if (d.ok) { if (d.user) applyUser(d.user); if (d.refresh) loadProfile(); }
    } catch { say('Network error. Please try again.', false); }
  });

  // instant photo preview + size check
  document.addEventListener('change', e => {
    if (e.target.id !== 'pf-photo') return;
    const file = e.target.files[0];
    if (!file) return;
    if (file.size > 2 * 1024 * 1024) { say('Photo must be 2 MB or smaller.', false); e.target.value = ''; return; }
    const holder = document.getElementById('pf-avatar');
    if (holder) holder.innerHTML = `<img src="${URL.createObjectURL(file)}" alt="Preview" class="w-full h-full object-cover">`;
  });
})();