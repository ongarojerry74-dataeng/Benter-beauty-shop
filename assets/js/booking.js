document.addEventListener('section:loaded', e => { if (e.detail === 'book') initBooking(); });

function initBooking() {
  const $ = s => document.querySelector(s);
  const form = $('#bookForm'), sal = $('#saloonist'), date = $('#date');
  const svcBox = $('#services'), slotBox = $('#slots'), timeInput = $('#time');
  const pct = Number(form.dataset.pct);
  const kes = n => 'KES ' + Number(n).toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const get = async url => (await fetch(`${APP.url}/api/${url}`, { credentials: 'same-origin' })).json();

  function summary() {
    const total = [...form.querySelectorAll('input[name="services[]"]:checked')].reduce((s, c) => s + Number(c.dataset.price), 0);
    const dep = total ? Math.max(1, Math.ceil(total * pct / 100)) : 0;
    $('#total').textContent = kes(total); $('#deposit').textContent = kes(dep); $('#balance').textContent = kes(total - dep);
  }

  async function loadServices() {
    summary();
    if (!sal.value) { svcBox.innerHTML = '<p class="text-gray-500">Pick a saloonist first.</p>'; return; }
    const d = await get(`services.php?saloonist_id=${sal.value}`);
    svcBox.innerHTML = d.services.map(s => `
      <label class="flex items-start gap-2 p-3 border border-brand-200 rounded-xl cursor-pointer hover:bg-brand-50">
        <input type="checkbox" name="services[]" value="${s.id}" data-price="${s.price}" class="mt-1">
        <span><b>${esc(s.name)}</b><br><span class="text-gray-500">${kes(s.price)} · ${s.duration_minutes} min</span></span>
      </label>`).join('') || '<p class="text-gray-500">No services for this saloonist.</p>';
    svcBox.querySelectorAll('input').forEach(i => i.addEventListener('change', summary));
  }

  async function loadSlots() {
    timeInput.value = '';
    if (!sal.value || !date.value) return;
    const d = await get(`slots.php?saloonist_id=${sal.value}&date=${date.value}`);
    slotBox.innerHTML = d.slots?.length
      ? d.slots.map(t => `<button type="button" class="slot px-4 py-2 rounded-xl border border-brand-300 text-sm font-medium hover:bg-brand-100" data-t="${t}">${t}</button>`).join('')
      : '<p class="text-sm text-gray-500">No free times on this day. Try another date.</p>';
    slotBox.querySelectorAll('.slot').forEach(b => b.addEventListener('click', () => {
      slotBox.querySelectorAll('.slot').forEach(x => x.classList.remove('bg-brand-600', 'text-white'));
      b.classList.add('bg-brand-600', 'text-white'); timeInput.value = b.dataset.t;
    }));
  }

  const togglePhone = () => $('#phone').classList.toggle('hidden', form.method.value !== 'mpesa');
  form.querySelectorAll('input[name="method"]').forEach(r => r.addEventListener('change', togglePhone));
  togglePhone();
  sal.addEventListener('change', () => { loadServices(); loadSlots(); });
  date.addEventListener('change', loadSlots);

  form.addEventListener('submit', async ev => {
    ev.preventDefault();
    if (!sal.value || !form.querySelector('input[name="services[]"]:checked')) return toast('Choose a saloonist and at least one service.', false);
    if (!date.value || !timeInput.value) return toast('Pick a date and time.', false);
    const btn = $('#payBtn'), msg = $('#payMsg');
    btn.disabled = true; btn.textContent = 'Processing…';
    const fd = new FormData(form); fd.append('csrf', APP.csrf);
    try {
      const d = await (await fetch(`${APP.url}/api/book_pay.php`, { method: 'POST', body: fd, credentials: 'same-origin' })).json();
      if (!d.ok) throw new Error(d.message);
      if (d.method === 'paystack') { location.href = d.redirect; return; }
      msg.classList.remove('hidden'); msg.textContent = '📱 ' + d.message;
      let tries = 0;
      const poll = setInterval(async () => {
        tries++;
        const s = await get(`payment_status.php?booking_id=${d.booking_id}`);
        if (s.status === 'success') { clearInterval(poll); toast('Payment received! Booking submitted. Check your email.'); location.hash = '#appointments'; }
        else if (s.status === 'failed' || tries > 30) { clearInterval(poll); toast('Payment was not completed. No booking was made.', false); btn.disabled = false; btn.textContent = 'Pay deposit & submit booking'; msg.classList.add('hidden'); loadSlots(); }
      }, 4000);
    } catch (err) {
      toast(err.message || 'Something went wrong.', false);
      btn.disabled = false; btn.textContent = 'Pay deposit & submit booking';
    }
  });
}