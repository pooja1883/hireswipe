/* HireSwipe Job Seeker progressive swipe & bell interactions */
(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const clamp = (v, a, b) => Math.min(b, Math.max(a, v));

  function toast(msg) {
    let t = $('.toast');
    if (!t) { t = document.createElement('div'); t.className = 'toast'; document.body.appendChild(t); }
    t.textContent = msg;
    t.classList.add('on');
    clearTimeout(t._t);
    t._t = setTimeout(() => t.classList.remove('on'), 1800);
  }

  // Notification bell dropdown popover
  const wrap = $('#bellwrap');
  if (wrap) {
    const btn = $('#bell'), pop = $('#npop');
    const set = open => { pop.hidden = !open; btn.setAttribute('aria-expanded', open); };
    btn.addEventListener('click', e => { e.stopPropagation(); set(pop.hidden); });
    document.addEventListener('click', e => { if (!pop.hidden && !wrap.contains(e.target)) set(false); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && !pop.hidden) { set(false); btn.focus(); } });
  }

  // Employer-posted jobs swipe deck on Job Seeker Home (submits Core PHP forms)
  const deck = $('#job-deck');
  if (deck && deck.dataset.phpJobSwipe === '1') {
    const topCard = deck.lastElementChild;
    const formSkip = $('#form-job-skip');
    const formApply = $('#form-job-apply');
    let busy = false;

    const triggerSwipe = (dir) => {
      if (busy || !topCard) return;
      busy = true;
      const stamp = $(dir > 0 ? '.stamp.yes' : '.stamp.no', topCard);
      if (stamp) stamp.style.opacity = 1;
      topCard.classList.remove('drag');
      topCard.style.transform = `translate(${dir * (window.innerWidth + 280)}px,-40px) rotate(${dir * 24}deg)`;
      topCard.style.opacity = 0;
      setTimeout(() => {
        if (dir > 0 && formApply) formApply.submit();
        else if (dir < 0 && formSkip) formSkip.submit();
      }, 240);
    };

    if (topCard) {
      const yes = $('.stamp.yes', topCard), no = $('.stamp.no', topCard);
      let sx = 0, sy = 0, dx = 0, down = false;
      topCard.addEventListener('pointerdown', e => {
        if (busy) return;
        down = true; sx = e.clientX; sy = e.clientY; dx = 0;
        topCard.setPointerCapture(e.pointerId);
        topCard.classList.add('drag');
      });
      topCard.addEventListener('pointermove', e => {
        if (!down) return;
        dx = e.clientX - sx;
        const dy = (e.clientY - sy) * 0.35;
        topCard.style.transform = `translate(${dx}px,${dy}px) rotate(${dx / 18}deg)`;
        if (yes) yes.style.opacity = clamp(dx / 90, 0, 1);
        if (no) no.style.opacity = clamp(-dx / 90, 0, 1);
      });
      const end = () => {
        if (!down) return;
        down = false;
        topCard.classList.remove('drag');
        if (Math.abs(dx) > 95) triggerSwipe(dx > 0 ? 1 : -1);
        else {
          topCard.style.transform = '';
          if (yes) yes.style.opacity = 0;
          if (no) no.style.opacity = 0;
        }
      };
      topCard.addEventListener('pointerup', end);
      topCard.addEventListener('pointercancel', end);
    }

    document.addEventListener('keydown', e => {
      if (e.target.matches('input,textarea,select')) return;
      if (e.key === 'ArrowRight') triggerSwipe(1);
      if (e.key === 'ArrowLeft') triggerSwipe(-1);
    });
  }

  document.addEventListener('click', e => {
    const j = e.target.closest('[data-join]');
    if (j) toast(`Joining live interview with ${j.dataset.join}…`);
  });
})();
