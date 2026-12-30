/* HireSwipe UI progressive enhancements (Core PHP compatible) */
document.addEventListener('DOMContentLoaded', () => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];

  // Login tabs (Email / Mobile OTP)
  $$('.tab').forEach(t => t.addEventListener('click', () => {
    $$('.tab').forEach(x => x.classList.toggle('on', x === t));
    $$('.panel').forEach(p => p.classList.toggle('on', p.id === t.dataset.target));
    $$('.auth-main .alert').forEach(a => { a.style.display = 'none'; });
  }));

  // Password show/hide
  $$('.pw button').forEach(b => b.addEventListener('click', () => {
    const i = $('input', b.parentElement);
    if (i) i.type = i.type === 'password' ? 'text' : 'password';
  }));

  // Password strength meter
  const pwm = $('.pw-meter'), bar = $('.meter i');
  if (pwm && bar) pwm.addEventListener('input', () => {
    const v = pwm.value; let s = 0;
    if (v.length >= 8) s++; if (/[A-Z]/.test(v)) s++; if (/\d/.test(v)) s++; if (/[^A-Za-z0-9]/.test(v)) s++;
    bar.style.width = s * 25 + '%';
    bar.style.background = ['#ef4444', '#ef4444', '#f59e0b', '#3445d1', '#10b981'][s];
  });

  // Onboarding role cards synced with radio inputs
  const cards = $$('.role');
  cards.forEach(c => {
    const pick = () => {
      cards.forEach(x => x.classList.remove('on'));
      c.classList.add('on');
      const radio = c.querySelector('input[type="radio"]');
      if (radio) radio.checked = true;
    };
    c.addEventListener('click', pick);
    c.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pick(); } });
  });
});
