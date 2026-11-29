/* Edit profile: details, profile picture and CV upload (both roles) */
(() => {
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const role = document.body.dataset.role, ss = sessionStorage, p = HS.J('hs_profile', {});
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const EMP = ['Full Time', 'Part Time', 'Contract', 'Internship'], EXP = ['Fresher', '1 - 3 Years', '3 - 5 Years', '5+ Years'];
  const CFG = {
    employer: [
      ['Contact person', [{k:'Full name',req:1,ph:'Your full name'},{k:'Email',type:'email',req:1,ph:'you@company.com'},{k:'Mobile',type:'phone',req:1}]],
      ['Company', [{k:'Company name',req:1,ph:'Acme Technologies Ltd.'},{k:'Industry',req:1,ph:'Information Technology'},{k:'Location',req:1,ph:'Bengaluru, Karnataka'},{k:'Website',type:'url',ph:'https://company.com'},{k:'About the company',type:'textarea',ph:'A short overview of your mission and culture…'}]],
      ['Hiring role', [{k:'Position title',req:1,ph:'Senior Full-Stack Developer'},{k:'Employment type',type:'select',opts:EMP},{k:'Salary (per annum)',type:'number',ph:'900000',hint:'Annual amount in ₹. Leave blank if undisclosed.'},{k:'Job details',type:'textarea',ph:'Responsibilities, skills and qualifications…'}]]
    ],
    seeker: [
      ['Personal details', [{k:'Full name',req:1,ph:'Your full name'},{k:'Email',type:'email',req:1,ph:'you@example.com'},{k:'Mobile',type:'phone',req:1},{k:'Date of birth',type:'date'},{k:'Nationality',ph:'Indian'},{k:'Current city',req:1,ph:'Ahmedabad, Gujarat'}]],
      ['Education & experience', [{k:'Highest qualification',req:1,ph:'BCA / MCA / B.Tech'},{k:'Experience',type:'select',opts:EXP}]],
      ['Career preferences', [{k:'Expected annual CTC',type:'number',ph:'600000',hint:'Annual amount in ₹.'},{k:'Employment type',type:'select',opts:EMP},{k:'Target industry',ph:'Web Development, SaaS'},{k:'Skills',ph:'PHP, MySQL, React',hint:'Separate skills with commas.'}]],
      ['About me', [{k:'Professional summary',type:'textarea',ph:'Your strengths and what you are looking for…'}]]
    ]
  }[role];
  const val = k => k === 'Full name' ? (ss.getItem('hs_name') || p[k] || '') : k === 'Email' ? (p['Email'] || p['Email address'] || '') : (p[k] || '');
  const idOf = k => 'f_' + k.replace(/\W/g, '');
  function field(f) {
    const id = idOf(f.k), v = val(f.k); let inp;
    if (f.type === 'textarea') inp = `<textarea id="${id}" rows="4" placeholder="${esc(f.ph || '')}">${esc(v)}</textarea>`;
    else if (f.type === 'select') inp = `<select id="${id}">${f.opts.map(o => `<option${(v || f.opts[0]) === o ? ' selected' : ''}>${o}</option>`).join('')}</select>`;
    else if (f.type === 'phone') inp = `<div class="phone"><select id="cc" aria-label="Country code">${['+91', '+1', '+44', '+65', '+971'].map(c => `<option${(p.cc || '+91') === c ? ' selected' : ''}>${c}</option>`).join('')}</select><input id="${id}" type="tel" inputmode="numeric" value="${esc(v)}" placeholder="9876543210"></div>`;
    else inp = `<input id="${id}" type="${f.type || 'text'}" value="${esc(v)}" placeholder="${esc(f.ph || '')}"${f.type === 'number' ? ' min="0"' : ''}>`;
    return `<div class="field" data-k="${esc(f.k)}"><label for="${id}">${f.k}${f.req ? ' <span class="req">*</span>' : ''}</label>${inp}${f.hint ? `<span class="hint">${f.hint}</span>` : ''}<div class="ferr hidden"></div></div>`;
  }
  let photo; // undefined = unchanged, string = new image, null = removed
  let cv = p['Resume'] ? { name: p['Resume'], size: +p['Resume size'] || 0, date: p['Resume date'] || '' } : null;
  $$('[data-ic]').forEach(e => e.innerHTML = '<svg class="i" viewBox="0 0 24 24"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>');
  const defAvatar = IMG + (role === 'employer' ? 'company.svg' : 'user.svg');
  const avatarSrc = () => photo === null ? defAvatar : (photo || ss.getItem('hs_logo') || defAvatar);

  $('#ef').innerHTML = `
    <div class="editphoto"><div class="pavatar" id="eav"></div><div class="pbtns"><button type="button" class="btn btn-ghost sm" id="chg">${role === 'employer' ? 'Change logo' : 'Change photo'}</button><button type="button" class="btn btn-ghost sm" id="rmv">Remove</button></div>
      <input type="file" id="pfile" hidden accept="image/png,image/jpeg,image/webp"><div class="ferr hidden" id="perr"></div></div>
    ${CFG.map(([t, fs]) => `<div class="sec-t">${t}</div><div class="ecard">${fs.map(field).join('')}</div>`).join('')}
    ${role === 'seeker' ? `<div class="sec-t">Resume / CV</div><div class="ecard"><div id="cvbox"></div><input type="file" id="cvfile" hidden accept=".pdf,.doc,.docx"><div class="ferr hidden" id="cverr"></div>
      <div class="cvbtns"><button type="button" class="btn btn-ghost sm" id="cvup"></button><button type="button" class="btn btn-ghost sm" id="cvrm" style="color:var(--err)">Remove</button></div><span class="hint">PDF, DOC or DOCX, up to 5 MB.</span></div>` : ''}
    <div class="savebar"><a class="btn btn-ghost" href="${role}-profile.html" style="padding:.8rem">Cancel</a><button class="btn btn-primary" style="padding:.8rem">Save changes</button></div>`;

  const showErr = (box, msg) => { box.textContent = msg; box.classList.toggle('hidden', !msg); };
  function paint() {
    $('#eav').style.backgroundImage = `url(${avatarSrc()})`;
    if (role === 'seeker') {
      $('#cvbox').innerHTML = cv ? `<div class="cvrow"><span class="fileic"><svg class="i" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></span><div><b>${esc(cv.name)}</b><small>${[cv.size ? HS.size(cv.size) : '', cv.date ? 'Uploaded ' + HS.dateFmt(cv.date) : ''].filter(Boolean).join(' · ')}</small></div></div>` : `<p class="nocv">No CV uploaded yet.</p>`;
      $('#cvup').textContent = cv ? 'Replace CV' : 'Upload CV'; $('#cvrm').classList.toggle('hidden', !cv);
    }
  }
  paint();
  $('#chg').addEventListener('click', () => $('#pfile').click());
  $('#rmv').addEventListener('click', () => { photo = null; showErr($('#perr'), ''); paint(); });
  $('#pfile').addEventListener('change', e => { const f = e.target.files[0]; if (!f) return; const m = HS.checkImage(f); showErr($('#perr'), m); if (m) return;
    HS.resize(f, 320, d => { if (!d) return showErr($('#perr'), 'Could not read that image.'); photo = d; paint(); }); e.target.value = ''; });
  if (role === 'seeker') {
    $('#cvup').addEventListener('click', () => $('#cvfile').click());
    $('#cvrm').addEventListener('click', () => { cv = null; showErr($('#cverr'), ''); paint(); });
    $('#cvfile').addEventListener('change', e => { const f = e.target.files[0]; if (!f) return; const m = HS.checkCV(f); showErr($('#cverr'), m); if (m) return;
      cv = { name: f.name, size: f.size, date: new Date().toISOString() }; paint(); e.target.value = ''; });
  }

  $('#ef').addEventListener('submit', e => {
    e.preventDefault(); let bad = null; const out = {};
    CFG.forEach(([, fs]) => fs.forEach(f => {
      const wrap = $(`.field[data-k="${f.k}"]`), el = $('#' + idOf(f.k)), v = el.value.trim(); let msg = '';
      if (f.req && !v) msg = 'This field is required.';
      else if (v && f.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) msg = 'Enter a valid email address.';
      else if (v && f.type === 'url' && !/^https?:\/\/\S+\.\S+/.test(v)) msg = 'Enter a full link, e.g. https://company.com';
      else if (v && f.type === 'number' && !(+v >= 0)) msg = 'Enter a valid amount.';
      else if (v && f.type === 'phone') { const cc = $('#cc').value; msg = cc === '+91' ? (/^[6-9]\d{9}$/.test(v) ? '' : 'Indian numbers have 10 digits and start with 6–9.') : (/^\d{6,14}$/.test(v) ? '' : 'Enter a valid mobile number.'); }
      showErr($('.ferr', wrap), msg); el.classList.toggle('invalid', !!msg); if (msg && !bad) bad = el; out[f.k] = v;
    }));
    if (bad) { bad.scrollIntoView({ behavior: 'smooth', block: 'center' }); bad.focus({ preventScroll: true }); return; }
    const d = HS.J('hs_profile', {}); d.cc = $('#cc').value;
    Object.entries(out).forEach(([k, v]) => { if (v) d[k] = v; else delete d[k]; });
    delete d['Email address']; delete d['Resume']; delete d['Resume size']; delete d['Resume date'];
    if (cv) { d['Resume'] = cv.name; d['Resume size'] = cv.size; d['Resume date'] = cv.date; }
    ss.setItem('hs_profile', JSON.stringify(d)); ss.setItem('hs_name', out['Full name']);
    try { if (typeof photo === 'string') ss.setItem('hs_logo', photo); else if (photo === null) ss.removeItem('hs_logo'); } catch (_) {}
    ss.setItem('hs_flash', 'Profile updated'); location.href = role + '-profile.php';
  });
})();
