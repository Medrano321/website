document.addEventListener('DOMContentLoaded', () => {
  const t = document.querySelector('.menu-toggle');
  if (t) t.addEventListener('click', () => document.querySelector('.menu').classList.toggle('open'));

  // Multi-step application form
  const form = document.getElementById('applyForm');
  if (!form) return;
  const steps = [...form.querySelectorAll('.step')];
  const tabs = [...document.querySelectorAll('.steps span')];
  let cur = 0;
  const show = n => {
    cur = n;
    steps.forEach((s, i) => s.classList.toggle('on', i === n));
    tabs.forEach((s, i) => s.classList.toggle('on', i === n));
    if (n === steps.length - 1) buildReview();
    window.scrollTo({ top: form.offsetTop - 80, behavior: 'smooth' });
  };
  const validate = () => {
    let ok = true;
    steps[cur].querySelectorAll('input,select,textarea').forEach(el => {
      el.classList.remove('invalid');
      if (el.type === 'file') { if (el.files[0] && el.files[0].size > 3 * 1024 * 1024) { el.classList.add('invalid'); ok = false; alert('File "' + el.files[0].name + '" exceeds 3 MB.'); } return; }
      if (!el.checkValidity()) { el.classList.add('invalid'); ok = false; }
    });
    if (!ok) { const f = steps[cur].querySelector('.invalid'); if (f) { f.focus(); f.reportValidity(); } }
    return ok;
  };
  form.querySelectorAll('[data-next]').forEach(b => b.addEventListener('click', () => validate() && show(cur + 1)));
  form.querySelectorAll('[data-prev]').forEach(b => b.addEventListener('click', () => show(cur - 1)));

  // auto-compute age; PWD toggle; transferee education
  const dob = form.querySelector('[name=birth_date]'), age = document.getElementById('age');
  if (dob) dob.addEventListener('change', () => {
    const d = new Date(dob.value), n = new Date();
    let a = n.getFullYear() - d.getFullYear();
    if (n < new Date(n.getFullYear(), d.getMonth(), d.getDate())) a--;
    age.value = isNaN(a) ? '' : a;
  });
  const pwd = form.querySelectorAll('[name=is_pwd]'), dis = form.querySelector('[name=disability]');
  pwd.forEach(r => r.addEventListener('change', () => { const y = form.querySelector('[name=is_pwd]:checked').value === '1'; dis.disabled = !y; if (!y) dis.value = ''; }));
  const stype = form.querySelector('[name=student_type]'), col = document.getElementById('collegeEdu');
  const toggleCol = () => { col.style.display = ['Transferee', 'Shiftee'].includes(stype.value) ? 'block' : 'none'; };
  stype.addEventListener('change', toggleCol); toggleCol();

  function buildReview() {
    const box = document.getElementById('review'); const fd = new FormData(form); let h = '<table>';
    const skip = ['csrf', 'consent'];
    for (const [k, v] of fd.entries()) {
      if (skip.includes(k) || v === '' ) continue;
      if (v instanceof File) { if (v.name) h += `<tr><th>${label(k)}</th><td>${esc(v.name)}</td></tr>`; continue; }
      h += `<tr><th>${label(k)}</th><td>${esc(v)}</td></tr>`;
    }
    box.innerHTML = h + '</table>';
  }
  const label = k => { const el = form.querySelector(`[name="${k}"]`); const l = el && (el.closest('div')?.querySelector('label')); return esc(l ? l.textContent : k.replace(/_/g, ' ')); };
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  show(0);
});
