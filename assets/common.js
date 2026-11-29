/* Shared helpers: notification preferences, image resize, toasts (front-end only) */
window.HS = (() => {
  const ss = sessionStorage;
  const J = (k, d) => { try { const v = JSON.parse(ss.getItem(k)); return v == null ? d : v; } catch { return d; } };
  const CATS = {
    employer: [['match', 'Candidate matches', 'When candidates accept your interest or fit your role'], ['interview', 'Interview reminders', 'Before live and upcoming interviews'],
               ['job', 'Job post updates', 'When your job posts go live or need attention'], ['profile', 'Profile & company views', 'Activity on your company profile']],
    seeker: [['job', 'Job recommendations', 'New roles that match your skills and preferences'], ['app', 'Application updates', 'Shortlists and status changes from employers'],
             ['interview', 'Interview reminders', 'Before live and upcoming interviews'], ['message', 'Messages from employers', 'When an employer contacts you'],
             ['profile', 'Profile views & tips', 'Who viewed your profile and ways to improve it']]
  };
  const prefs = () => { const p = J('hs_prefs', {}); return { inapp: p.inapp !== false, cats: p.cats || {}, email: p.email !== false, sms: p.sms === true, remind: p.remind || '30' }; };
  const savePrefs = p => ss.setItem('hs_prefs', JSON.stringify(p));
  const visible = list => { const p = prefs(); return p.inapp ? list.filter(n => p.cats[n.type] !== false) : []; };
  const size = b => b < 1024 ? b + ' B' : b < 1048576 ? Math.round(b / 1024) + ' KB' : (b / 1048576).toFixed(1) + ' MB';
  const dateFmt = iso => iso ? new Date(iso).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) : '';
  function resize(file, max, cb) {
    const img = new Image();
    img.onload = () => { const k = Math.min(1, max / Math.max(img.width, img.height)), c = document.createElement('canvas');
      c.width = Math.round(img.width * k); c.height = Math.round(img.height * k); c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
      URL.revokeObjectURL(img.src); cb(c.toDataURL('image/jpeg', .85)); };
    img.onerror = () => cb(null); img.src = URL.createObjectURL(file);
  }
  function toast(msg) {
    let t = document.querySelector('.toast'); if (!t) { t = document.createElement('div'); t.className = 'toast'; document.body.appendChild(t); }
    t.textContent = msg; t.classList.add('on'); clearTimeout(t._t); t._t = setTimeout(() => t.classList.remove('on'), 2000);
  }
  const checkImage = f => !/^image\/(png|jpe?g|webp)$/.test(f.type) ? 'Please choose a PNG, JPG or WebP image.' : f.size > 5 * 1048576 ? 'Image must be 5 MB or smaller.' : '';
  const checkCV = f => !/\.(pdf|docx?)$/i.test(f.name) ? 'Please upload a PDF, DOC or DOCX file.' : f.size > 5 * 1048576 ? 'CV must be 5 MB or smaller.' : f.size === 0 ? 'This file is empty.' : '';
  /* quick photo change from a profile screen */
  function bindAvatar(btn, input, avatar) {
    const b = document.querySelector(btn), i = document.querySelector(input), a = document.querySelector(avatar); if (!b || !i) return;
    b.addEventListener('click', () => i.click());
    i.addEventListener('change', () => { const f = i.files[0]; if (!f) return; const e = checkImage(f); if (e) return toast(e);
      resize(f, 320, d => { if (!d) return toast('Could not read that image.'); try { ss.setItem('hs_logo', d); } catch (_) { return toast('Image is too large to keep.'); } a.style.backgroundImage = `url(${d})`; toast('Profile picture updated'); }); i.value = ''; });
  }
  document.addEventListener('DOMContentLoaded', () => { const m = ss.getItem('hs_flash'); if (m) { ss.removeItem('hs_flash'); toast(m); } });
  return { ss, J, CATS, prefs, savePrefs, visible, size, dateFmt, resize, toast, checkImage, checkCV, bindAvatar };
})();
