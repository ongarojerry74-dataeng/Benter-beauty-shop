(() => {
  const root = document.getElementById('section-root');
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('overlay');
  const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  window.esc = esc;

  window.toast = (msg, ok = true) => {
    const t = document.createElement('div');
    t.className = `px-4 py-3 rounded-xl shadow-lg text-sm text-white ${ok ? 'bg-brand-700' : 'bg-red-600'}`;
    t.textContent = msg;
    document.getElementById('toast').appendChild(t);
    setTimeout(() => t.remove(), 4000);
  };

  const toggleMenu = open => {
    sidebar.classList.toggle('-translate-x-full', !open);
    overlay.classList.toggle('hidden', !open);
  };
  document.getElementById('menuBtn')?.addEventListener('click', () => toggleMenu(sidebar.classList.contains('-translate-x-full')));
  overlay?.addEventListener('click', () => toggleMenu(false));

  let current = 'overview';
  window.loadSection = async (name) => {
    current = name;
    document.querySelectorAll('.nav-link').forEach(a => {
      const on = a.dataset.nav === name;
      a.classList.toggle('bg-brand-600', on); a.classList.toggle('text-white', on);
      a.classList.toggle('text-gray-700', !on); a.classList.toggle('hover:bg-brand-100', !on);
    });
    root.innerHTML = '<div class="flex justify-center py-20"><div class="w-10 h-10 border-4 border-brand-200 border-t-brand-600 rounded-full animate-spin"></div></div>';
    toggleMenu(false);
    try {
      const r = await fetch(`${APP.url}/api/section.php?r=${APP.role}&s=${name}`, { credentials: 'same-origin' });
      if (r.status === 401) { location.href = APP.url + '/login.php'; return; }
      root.innerHTML = await r.text();
      document.dispatchEvent(new CustomEvent('section:loaded', { detail: name }));
    } catch { root.innerHTML = '<p class="text-red-600">Could not load this section. Check your connection.</p>'; }
  };

  const route = () => loadSection((location.hash || '#overview').slice(1));
  window.addEventListener('hashchange', route);
  route();

  async function send(api, fd, form) {
    fd.append('csrf', APP.csrf);
    try {
      const r = await fetch(`${APP.url}/api/${api}`, { method: 'POST', body: fd, credentials: 'same-origin' });
      const d = await r.json();
      toast(d.message || (d.ok ? 'Done' : 'Something went wrong'), d.ok);
      if (d.ok && d.reset && form) form.reset();
      if (d.ok && d.reload) loadSection(current);
    } catch { toast('Network error. Try again.', false); }
  }

  document.addEventListener('submit', e => {
    const f = e.target.closest('form[data-api]');
    if (!f) return;
    e.preventDefault();
    send(f.dataset.api, new FormData(f), f);
  });

  document.addEventListener('click', e => {
    const b = e.target.closest('[data-act]');
    if (!b) return;
    if (b.dataset.confirm && !confirm(b.dataset.confirm)) return;
    const fd = new FormData();
    Object.entries(b.dataset).forEach(([k, v]) => { if (!['act', 'confirm'].includes(k)) fd.append(k, v); });
    send(b.dataset.act, fd);
  });

  document.addEventListener('input', e => {
    const id = e.target.dataset?.filter;
    if (!id) return;
    const q = e.target.value.toLowerCase();
    document.querySelectorAll(`#${id} tbody tr`).forEach(tr => tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none');
  });
})();