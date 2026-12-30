/* HireSwipe Step-by-Step Setup Wizard, Map Pin Picker, Typeable Nationality & Square Image Cropper */
(() => {
  // Typeable live-filtering Nationality dropdown (shared across setup & edit profile)
  const natWrap = document.getElementById('nat-wrap');
  const natInput = document.getElementById('nat-input');
  const natMenu = document.getElementById('nat-menu');
  if (natWrap && natInput && natMenu) {
    const nationalities = [
      ['Indian', 'india'], ['American', 'united states usa america'], ['Australian', 'australia'],
      ['Austrian', 'austria'], ['Bangladeshi', 'bangladesh'], ['Belgian', 'belgium'],
      ['Brazilian', 'brazil'], ['British', 'united kingdom uk england britain scotland'],
      ['Canadian', 'canada'], ['Chinese', 'china'], ['Danish', 'denmark'],
      ['Dutch', 'netherlands holland'], ['Egyptian', 'egypt'], ['Emirati', 'united arab emirates uae dubai'],
      ['Filipino', 'philippines'], ['Finnish', 'finland'], ['French', 'france'],
      ['German', 'germany'], ['Greek', 'greece'], ['Indonesian', 'indonesia'],
      ['Irish', 'ireland'], ['Israeli', 'israel'], ['Italian', 'italy'],
      ['Japanese', 'japan'], ['Kenyan', 'kenya'], ['Malaysian', 'malaysia'],
      ['Mexican', 'mexico'], ['Nepalese', 'nepal'], ['New Zealander', 'new zealand'],
      ['Nigerian', 'nigeria'], ['Norwegian', 'norway'], ['Omani', 'oman'],
      ['Pakistani', 'pakistan'], ['Polish', 'poland'], ['Portuguese', 'portugal'],
      ['Qatari', 'qatar'], ['Russian', 'russia'], ['Saudi', 'saudi arabia'],
      ['Singaporean', 'singapore'], ['South African', 'south africa'], ['South Korean', 'south korea korea'],
      ['Spanish', 'spain'], ['Sri Lankan', 'sri lanka'], ['Swedish', 'sweden'],
      ['Swiss', 'switzerland'], ['Taiwanese', 'taiwan'], ['Thai', 'thailand'],
      ['Turkish', 'turkey'], ['Vietnamese', 'vietnam']
    ];
    const renderNat = (q) => {
      const term = (q || '').trim().toLowerCase();
      const matches = nationalities
        .filter(([nat, alias]) => !term || nat.toLowerCase().includes(term) || alias.includes(term))
        .sort(([a], [b]) => (a.toLowerCase().startsWith(term) ? 0 : 1) - (b.toLowerCase().startsWith(term) ? 0 : 1));
      if (!matches.length) { natMenu.hidden = true; return; }
      natMenu.innerHTML = matches.map(([nat]) => `<button type="button" style="display:block;width:100%;text-align:left;padding:.55rem .85rem;border:0;background:none;cursor:pointer;font:inherit;font-size:.92rem;color:var(--ink)" data-val="${nat}">${nat}</button>`).join('');
      natMenu.hidden = false;
    };
    natInput.addEventListener('input', () => renderNat(natInput.value));
    natInput.addEventListener('focus', () => renderNat(natInput.value));
    natMenu.addEventListener('mousedown', e => {
      const btn = e.target.closest('button[data-val]');
      if (!btn) return;
      e.preventDefault();
      natInput.value = btn.dataset.val;
      natMenu.hidden = true;
    });
    document.addEventListener('click', e => {
      if (!natWrap.contains(e.target)) natMenu.hidden = true;
    });
  }

  // Preset avatar picker (shared across setup & edit profile)
  const presetInput = document.getElementById('preset-photo-input');
  const presetBtns = [...document.querySelectorAll('.preset-av-btn')];
  const photoInpEl = document.getElementById('crop-photo-input');
  const photoPrevEl = document.getElementById('crop-photo-preview');
  if (presetInput && presetBtns.length) {
    presetBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        presetInput.value = btn.dataset.path || '';
        presetBtns.forEach(b => { b.style.outline = b === btn ? '3px solid var(--brand)' : '1px solid var(--line)'; });
        if (photoInpEl) photoInpEl.value = '';
        if (photoPrevEl && btn.dataset.url) {
          photoPrevEl.src = btn.dataset.url;
          photoPrevEl.style.display = 'block';
        }
      });
    });
    if (photoInpEl) {
      photoInpEl.addEventListener('change', () => {
        if (photoInpEl.files && photoInpEl.files.length) {
          presetInput.value = '';
          presetBtns.forEach(b => { b.style.outline = '1px solid var(--line)'; });
        }
      });
    }
  }

  const wizard = document.querySelector('[data-wizard]');
  if (!wizard) return;

  const steps = [...wizard.querySelectorAll('.wstep')];
  const prevBtn = document.getElementById('wprev');
  const nextBtn = document.getElementById('wnext');
  const finishBtn = document.getElementById('wfinish');
  const progressBar = document.getElementById('wbar');
  const stepLabel = document.getElementById('wlabel');
  const errBox = document.getElementById('werr');
  let idx = 0;

  function showErr(msg) {
    if (!errBox) return;
    errBox.textContent = msg || '';
    errBox.style.display = msg ? 'block' : 'none';
  }

  const isDesktop = () => window.matchMedia('(min-width: 768px)').matches;

  function showStep(n) {
    if (isDesktop()) {
      steps.forEach(s => { s.hidden = false; });
      if (window._hsMap) setTimeout(() => window._hsMap.invalidateSize(), 120);
      return;
    }
    idx = Math.max(0, Math.min(steps.length - 1, n));
    steps.forEach((s, i) => { s.hidden = i !== idx; });
    if (prevBtn) prevBtn.style.visibility = idx === 0 ? 'hidden' : 'visible';
    if (nextBtn) nextBtn.style.display = idx === steps.length - 1 ? 'none' : 'inline-flex';
    if (finishBtn) finishBtn.style.display = idx === steps.length - 1 ? 'inline-flex' : 'none';
    if (progressBar) progressBar.style.width = Math.round(((idx + 1) / steps.length) * 100) + '%';
    if (stepLabel) stepLabel.textContent = `Step ${idx + 1} of ${steps.length}`;
    showErr('');
    if (steps[idx].querySelector('#map-picker') && window._hsMap) {
      setTimeout(() => window._hsMap.invalidateSize(), 120);
    }
  }

  function validateStep(step) {
    const rule = step.dataset.validate || '';
    if (rule === 'tickets') {
      const vals = [...step.querySelectorAll('input[name="ticket_names[]"]')].map(i => i.value.trim()).filter(Boolean);
      if (vals.length < 1) {
        showErr('Please enter at least one ticket value.');
        return false;
      }
      return true;
    }
    if (rule === 'industries') {
      const checked = step.querySelectorAll('input[name="industries[]"]:checked');
      if (checked.length < 1) {
        showErr('Please select at least one industry.');
        return false;
      }
      return true;
    }
    if (rule === 'experience') {
      const expEl = step.querySelector('input[name="experience"]');
      const ageEl = wizard.querySelector('input[name="age"]');
      const exp = parseInt((expEl?.value || '').trim(), 10);
      const age = parseInt((ageEl?.value || '').trim(), 10);
      if (Number.isNaN(exp) || exp < 0) {
        showErr('Enter a valid experience.');
        return false;
      }
      if (!Number.isNaN(age) && exp >= age) {
        showErr('Experience should be less than age.');
        return false;
      }
      return true;
    }

    const required = [...step.querySelectorAll('[data-req="1"]')];
    for (const el of required) {
      if (el.type === 'file') {
        const hasSaved = el.dataset.hasSaved === '1';
        const presetInp = step.querySelector('#preset-photo-input');
        const hasPreset = presetInp && presetInp.value.trim() !== '';
        if (!hasSaved && !hasPreset && (!el.files || el.files.length === 0)) {
          showErr(el.dataset.msg || 'Please upload the required file.');
          return false;
        }
      } else if (!el.value || !el.value.trim()) {
        showErr(el.dataset.msg || 'This field is required.');
        el.focus();
        return false;
      } else if (el.type === 'number') {
        const num = Number(el.value);
        const min = el.min !== '' ? Number(el.min) : -Infinity;
        if (Number.isNaN(num) || num < min) {
          showErr(el.dataset.msg || 'Enter a valid number.');
          el.focus();
          return false;
        }
      }
    }
    return true;
  }

  function validateCurrentStep() {
    if (isDesktop()) {
      for (const s of steps) {
        if (!validateStep(s)) {
          if (errBox) errBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
          return false;
        }
      }
      return true;
    }
    return validateStep(steps[idx]);
  }

  if (prevBtn) prevBtn.addEventListener('click', () => showStep(idx - 1));
  if (nextBtn) nextBtn.addEventListener('click', () => {
    if (validateCurrentStep()) showStep(idx + 1);
  });
  window.addEventListener('resize', () => showStep(idx));
  wizard.addEventListener('submit', e => {
    if (!validateCurrentStep()) e.preventDefault();
  });

  // Map picker (Leaflet + graceful fallback)
  const mapEl = document.getElementById('map-picker');
  const latInp = document.getElementById('lat-inp');
  const lngInp = document.getElementById('lng-inp');
  const coordsText = document.getElementById('coords-text');
  if (mapEl && latInp && lngInp) {
    const initLat = parseFloat(latInp.value) || 23.0225;
    const initLng = parseFloat(lngInp.value) || 72.5714;
    const cityInp = wizard.querySelector('input[name="city"], input[name="location"]');
    const natInp = wizard.querySelector('input[name="nationality"]');
    const reverseGeocode = async (la, ln) => {
      try {
        if (coordsText) coordsText.textContent = `Pinned: ${Number(la).toFixed(6)}, ${Number(ln).toFixed(6)} (looking up address…)`;
        const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${encodeURIComponent(la)}&lon=${encodeURIComponent(ln)}&accept-language=en`);
        if (!res.ok) return;
        const data = await res.json();
        const addr = data.address || {};
        const city = (addr.city || addr.state_district || addr.town || addr.village || addr.county || '').replace(/\s+District$/i, '').trim();
        const state = (addr.state || '').trim();
        const locText = city && state && city.toLowerCase() !== state.toLowerCase() ? `${city}, ${state}` : (city || state || data.display_name || '');
        if (cityInp && locText) cityInp.value = locText;
        if (natInp && addr.country) {
          const c2n = {
            'india':'Indian','united states':'American','united states of america':'American','usa':'American',
            'united kingdom':'British','uk':'British','australia':'Australian','canada':'Canadian',
            'china':'Chinese','france':'French','germany':'German','japan':'Japanese','singapore':'Singaporean',
            'united arab emirates':'Emirati','uae':'Emirati','pakistan':'Pakistani','bangladesh':'Bangladeshi',
            'nepal':'Nepalese','sri lanka':'Sri Lankan','indonesia':'Indonesian','malaysia':'Malaysian',
            'philippines':'Filipino','thailand':'Thai','vietnam':'Vietnamese','south korea':'South Korean',
            'italy':'Italian','spain':'Spanish','portugal':'Portuguese','netherlands':'Dutch','switzerland':'Swiss',
            'sweden':'Swedish','norway':'Norwegian','denmark':'Danish','finland':'Finnish','ireland':'Irish',
            'new zealand':'New Zealander','south africa':'South African','nigeria':'Nigerian','kenya':'Kenyan',
            'egypt':'Egyptian','brazil':'Brazilian','mexico':'Mexican','russia':'Russian','turkey':'Turkish',
            'saudi arabia':'Saudi','qatar':'Qatari','oman':'Omani','poland':'Polish','greece':'Greek','austria':'Austrian','belgium':'Belgian','israel':'Israeli'
          };
          const mapped = c2n[addr.country.trim().toLowerCase()] || addr.country;
          natInp.value = mapped;
          const natMenu = document.getElementById('nat-menu');
          if (natMenu) natMenu.hidden = true;
        }
        if (coordsText) coordsText.textContent = `Pinned: ${Number(la).toFixed(6)}, ${Number(ln).toFixed(6)}${locText ? ' · ' + locText : ''}`;
      } catch (_) {
        // Keep manual input if offline
      }
    };
    const setCoords = (la, ln, doGeocode = false) => {
      latInp.value = Number(la).toFixed(6);
      lngInp.value = Number(ln).toFixed(6);
      if (coordsText) coordsText.textContent = `Pinned: ${latInp.value}, ${lngInp.value}`;
      if (doGeocode) reverseGeocode(la, ln);
    };
    setCoords(initLat, initLng, false);
    if (window.L) {
      const map = L.map(mapEl).setView([initLat, initLng], 12);
      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(map);
      const marker = L.marker([initLat, initLng], { draggable: true }).addTo(map);
      marker.on('dragend', () => { const p = marker.getLatLng(); setCoords(p.lat, p.lng, true); });
      map.on('click', e => { marker.setLatLng(e.latlng); setCoords(e.latlng.lat, e.latlng.lng, true); });
      window._hsMap = map;
    } else {
      mapEl.innerHTML = '<div style="padding:1rem;text-align:center;color:#64748b;font-size:.85rem">Interactive map pin ready (click anywhere here to adjust coordinates)</div>';
      mapEl.addEventListener('click', e => {
        const r = mapEl.getBoundingClientRect();
        const la = 23.0225 + ((0.5 - (e.clientY - r.top) / r.height) * 0.1);
        const ln = 72.5714 + (((e.clientX - r.left) / r.width - 0.5) * 0.1);
        setCoords(la, ln);
      });
    }
  }

  // Profile picture square crop + compress to <= 1 MB
  const photoInp = document.getElementById('crop-photo-input');
  const photoPreview = document.getElementById('crop-photo-preview');
  if (photoInp) {
    photoInp.addEventListener('change', () => {
      const file = photoInp.files && photoInp.files[0];
      if (!file || !file.type.startsWith('image/')) return;
      const img = new Image();
      img.onload = () => {
        const size = Math.min(img.width, img.height, 600);
        const canvas = document.createElement('canvas');
        canvas.width = size;
        canvas.height = size;
        const ctx = canvas.getContext('2d');
        const minSide = Math.min(img.width, img.height);
        const sx = (img.width - minSide) / 2;
        const sy = (img.height - minSide) / 2;
        ctx.drawImage(img, sx, sy, minSide, minSide, 0, 0, size, size);
        canvas.toBlob(blob => {
          if (!blob) return;
          const cropped = new File([blob], 'profile.jpg', { type: 'image/jpeg' });
          const dt = new DataTransfer();
          dt.items.add(cropped);
          photoInp.files = dt.files;
          if (photoPreview) {
            photoPreview.src = URL.createObjectURL(blob);
            photoPreview.style.display = 'block';
          }
        }, 'image/jpeg', 0.85);
      };
      img.src = URL.createObjectURL(file);
    });
  }

  // CV PDF file name + size display (C8)
  const cvInp = document.getElementById('cv-pdf-input');
  const cvMeta = document.getElementById('cv-pdf-meta');
  if (cvInp && cvMeta) {
    cvInp.addEventListener('change', () => {
      const f = cvInp.files && cvInp.files[0];
      if (!f) return;
      const kb = f.size / 1024;
      const sz = kb >= 1024 ? (kb / 1024).toFixed(2) + ' MB' : Math.round(kb) + ' KB';
      cvMeta.textContent = `${f.name} (${sz})`;
    });
  }

  showStep(0);
})();
