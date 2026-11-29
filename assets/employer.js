/* HireSwipe Employer progressive swipe, map preview, skill chips & New Post Job validation */
(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const clamp = (v, a, b) => Math.min(b, Math.max(a, v));

  function toast(msg) {
    let t = $('.toast');
    if (!t) { t = document.createElement('div'); t.className = 'toast'; document.body.appendChild(t); }
    t.textContent = msg;
    t.classList.add('on');
    clearTimeout(t._t);
    t._t = setTimeout(() => t.classList.remove('on'), 1800);
  }

  // Quick skill chip insertion & client-side validation on New Post Job form
  const postForm = $('#newPostJobForm');
  if (postForm) {
    const skillsInp = $('#required_skills');
    const addSkillBtn = $('#add_skill_btn');
    const skillDrop = $('#skill_dropdown');
    if (addSkillBtn && skillDrop && skillsInp) {
      addSkillBtn.addEventListener('click', () => {
        const sk = (skillDrop.value || '').trim();
        if (!sk) return;
        const cur = skillsInp.value.split(',').map(s => s.trim()).filter(Boolean);
        if (!cur.some(x => x.toLowerCase() === sk.toLowerCase())) {
          cur.push(sk);
          skillsInp.value = cur.join(', ');
        }
        skillDrop.value = '';
        skillsInp.classList.remove('invalid');
        const errEl = $('#err_required_skills');
        if (errEl) errEl.textContent = '';
      });
    }
    $$('.spick').forEach(btn => {
      btn.addEventListener('click', () => {
        if (!skillsInp) return;
        const sk = btn.dataset.skill || btn.textContent.replace(/^\+\s*/, '').trim();
        const cur = skillsInp.value.split(',').map(s => s.trim()).filter(Boolean);
        if (!cur.some(x => x.toLowerCase() === sk.toLowerCase())) {
          cur.push(sk);
          skillsInp.value = cur.join(', ');
        }
        skillsInp.classList.remove('invalid');
        const errEl = $('#err_required_skills');
        if (errEl) errEl.textContent = '';
      });
    });

    postForm.addEventListener('submit', e => {
      let firstInvalid = null;
      const setErr = (id, msg) => {
        const el = document.getElementById(id);
        const err = document.getElementById('err_' + id);
        if (el) el.classList.toggle('invalid', Boolean(msg));
        if (err) err.textContent = msg || '';
        if (msg && !firstInvalid && el) firstInvalid = el;
      };

      const title = ($('#job_title')?.value || '').trim();
      setErr('job_title', !title ? 'Job title is required.' : (title.length < 2 ? 'Job title must be at least 2 characters.' : ''));
      setErr('company_name', !($('#company_name')?.value || '').trim() ? 'Company name is required.' : '');

      const desc = ($('#job_description')?.value || '').trim();
      setErr('job_description', !desc ? 'Job description is required.' : (desc.length < 15 ? 'Please enter at least 15 characters describing the role.' : ''));

      setErr('job_location', !($('#job_location')?.value || '').trim() ? 'Job location is required.' : '');
      setErr('employment_type', !($('#employment_type')?.value || '').trim() ? 'Please select an employment type.' : '');
      setErr('experience', !($('#experience')?.value || '').trim() ? 'Please select required experience.' : '');

      const sal = ($('#salary')?.value || '').trim();
      setErr('salary', (!sal || Number.isNaN(Number(sal)) || Number(sal) <= 0) ? 'Salary must be a positive number (in LPA).' : '');

      setErr('required_skills', !($('#required_skills')?.value || '').trim() ? 'Please enter at least one required skill.' : '');
      setErr('qualification', !($('#qualification')?.value || '').trim() ? 'Please select required qualification.' : '');

      const vac = ($('#vacancies')?.value || '').trim();
      setErr('vacancies', (!vac || !/^\d+$/.test(vac) || parseInt(vac, 10) < 1) ? 'Number of vacancies must be at least 1.' : '');

      const dl = ($('#application_deadline')?.value || '').trim();
      const today = new Date().toISOString().slice(0, 10);
      setErr('application_deadline', !dl ? 'Application deadline is required.' : (dl < today ? 'Deadline must be today or a future date.' : ''));

      if (firstInvalid) {
        e.preventDefault();
        firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
        firstInvalid.focus();
      }
    });
  }

  // Candidate swipe deck on Employer Home (submits Core PHP forms)
  const deck = $('#deck');
  if (deck && deck.dataset.phpSwipe === '1') {
    const topCard = deck.lastElementChild;
    const formReject = $('#form-reject');
    const formAccept = $('#form-accept');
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
        if (dir > 0 && formAccept) formAccept.submit();
        else if (dir < 0 && formReject) formReject.submit();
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

  // Google Map toggle on Posted Job cards
  const jobsList = $('#jobs');
  if (jobsList) {
    jobsList.addEventListener('click', e => {
      const b = e.target.closest('[data-map]');
      if (!b) return;
      const box = $('#map' + b.dataset.map);
      if (!box) return;
      const open = box.classList.toggle('hidden') === false;
      b.textContent = open ? 'Hide map' : 'View on map';
      if (open && !box.firstChild) {
        const q = encodeURIComponent(b.dataset.loc || 'India');
        box.innerHTML = `<iframe loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Map" src="https://www.google.com/maps?q=${q}&z=12&output=embed"></iframe>`;
      }
    });
  }

  // Live candidate search filter on employer-search.php
  const results = $('#results');
  if (results) {
    const q = $('#q'), loc = $('#loc'), indSel = $('#ind-select'), expSel = $('#exp-select'), chips = $('#chips');
    let ind = 'All';
    const filterCards = () => {
      const term = (q?.value || '').trim().toLowerCase();
      const city = loc?.value || '';
      const expVal = expSel?.value || '';
      let visible = 0;
      $$('.cand', results).forEach(card => {
        const okInd = ind === 'All' || card.dataset.ind === ind;
        const okLoc = !city || (card.dataset.loc || '').startsWith(city);
        const okExp = !expVal || (card.dataset.exp || '') === expVal;
        const hay = `${card.dataset.name} ${card.dataset.role} ${card.dataset.loc} ${card.dataset.ind} ${card.dataset.skills}`;
        const okQ = !term || hay.includes(term);
        const show = okInd && okLoc && okExp && okQ;
        card.classList.toggle('hidden', !show);
        if (show) visible++;
      });
      const cnt = $('#count');
      if (cnt) cnt.textContent = `${visible} employee${visible === 1 ? '' : 's'} found`;
    };
    q?.addEventListener('input', filterCards);
    loc?.addEventListener('change', filterCards);
    expSel?.addEventListener('change', filterCards);
    indSel?.addEventListener('change', () => {
      ind = indSel.value || 'All';
      if (chips) $$('.chip', chips).forEach(x => x.classList.toggle('on', x.dataset.i === ind));
      filterCards();
    });
    chips?.addEventListener('click', e => {
      const b = e.target.closest('.chip');
      if (!b) return;
      ind = b.dataset.i;
      if (indSel) indSel.value = ind;
      $$('.chip', chips).forEach(x => x.classList.toggle('on', x === b));
      filterCards();
    });
  }

  document.addEventListener('click', e => {
    const j = e.target.closest('[data-join]');
    if (j) toast(`Joining interview with ${j.dataset.join}…`);
  });
})();
