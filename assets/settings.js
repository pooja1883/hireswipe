/* Notification settings (both roles) — saved instantly for this browser session */
(() => {
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const role = document.body.dataset.role, p = HS.J('hs_profile', {}), esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const row = (attr, title, desc, on, extra = '') => `<label class="setrow${extra}"><span class="st"><b>${esc(title)}</b><small>${esc(desc)}</small></span><span class="switch"><input type="checkbox" ${attr} ${on ? 'checked' : ''}><i></i></span></label>`;
  function draw() {
    const pr = HS.prefs(), dim = pr.inapp ? '' : ' dim';
    $('#set').innerHTML = `
      <div class="sec-t">In-app notifications</div>
      <div class="ecard setlist">${row('data-k="inapp"', 'Show in-app notifications', 'Bell badge, notification list and home updates', pr.inapp)}</div>
      <div class="sec-t">Notify me about</div>
      <div class="ecard setlist">${HS.CATS[role].map(([k, t, d]) => row(`data-cat="${k}"`, t, d, pr.cats[k] !== false, dim)).join('')}</div>
      <div class="sec-t">Also send me</div>
      <div class="ecard setlist">${row('data-k="email"', 'Email', 'To ' + (p['Email'] || p['Email address'] || 'your email address'), pr.email)}${row('data-k="sms"', 'SMS', 'To ' + ((p.cc || '+91') + ' ' + (p['Mobile'] || 'your mobile number')), pr.sms)}</div>
      <div class="sec-t">Interview reminders</div>
      <div class="ecard"><div class="field"><label for="rem">Remind me before an interview</label><select id="rem">${[['0', 'At the start time'], ['15', '15 minutes before'], ['30', '30 minutes before'], ['60', '1 hour before'], ['1440', '1 day before']].map(([v, l]) => `<option value="${v}"${pr.remind === v ? ' selected' : ''}>${l}</option>`).join('')}</select></div></div>
      <button class="btn btn-ghost btn-block" id="reset" style="margin-top:1.1rem;padding:.8rem">Reset to defaults</button>`;
  }
  draw();
  $('#set').addEventListener('change', e => {
    const t = e.target, pr = HS.prefs();
    if (t.dataset.cat) pr.cats[t.dataset.cat] = t.checked; else if (t.dataset.k) pr[t.dataset.k] = t.checked; else if (t.id === 'rem') pr.remind = t.value; else return;
    HS.savePrefs(pr); if (t.dataset.k === 'inapp') draw(); HS.toast('Settings saved');
  });
  $('#set').addEventListener('click', e => { if (e.target.id === 'reset') { HS.ss.removeItem('hs_prefs'); draw(); HS.toast('Settings reset'); } });
  $('[data-back]').addEventListener('click', e => { e.preventDefault(); history.length > 1 ? history.back() : (location.href = role + '-profile.php'); });
  $$('[data-ic]').forEach(e => e.innerHTML = '<svg class="i" viewBox="0 0 24 24"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>');
})();
