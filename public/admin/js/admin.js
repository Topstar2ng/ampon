/* AMPON Admin Panel — admin.js (helpers follow the Techdavez admin) */
const AM = {
  toast(msg, type = 'success', duration = 4000) {
    let c = document.querySelector('.am-toast-container');
    if (!c) { c = document.createElement('div'); c.className = 'am-toast-container'; document.body.appendChild(c); }
    const el = document.createElement('div');
    el.className = 'am-toast ' + type;
    el.innerHTML = '<strong>' + (type === 'error' ? '✕' : '✓') + '</strong><span></span>';
    el.querySelector('span').textContent = msg;
    c.appendChild(el);
    setTimeout(() => el.remove(), duration);
  },
  csrf() { return document.querySelector('meta[name="csrf-token"]')?.content || ''; },
  post(url, data) {
    const fd = data instanceof FormData ? data : Object.entries(data).reduce((f, [k, v]) => (f.append(k, v), f), new FormData());
    if (!fd.has('csrf_token')) fd.append('csrf_token', AM.csrf());
    return fetch(url, { method: 'POST', body: fd, headers: { Accept: 'application/json' } }).then((r) => r.json());
  },
  openModal(id) { document.getElementById(id)?.classList.add('open'); },
  closeModal(id) { document.getElementById(id)?.classList.remove('open'); },
  imagePreview(input) {
    const box = document.querySelector(input.dataset.preview);
    if (!box || !input.files[0]) return;
    const r = new FileReader();
    r.onload = (e) => { box.innerHTML = '<img alt="" src="' + e.target.result + '">'; };
    r.readAsDataURL(input.files[0]);
  },
};

document.addEventListener('click', (e) => {
  if (e.target.classList.contains('am-modal-backdrop')) e.target.classList.remove('open');
  const close = e.target.closest('[data-close-modal]');
  if (close) close.closest('.am-modal-backdrop').classList.remove('open');
  const open = e.target.closest('[data-open-modal]');
  if (open) AM.openModal(open.dataset.openModal);
  const confirmEl = e.target.closest('[data-confirm]');
  if (confirmEl && !window.confirm(confirmEl.dataset.confirm)) { e.preventDefault(); e.stopImmediatePropagation(); }
});

document.addEventListener('change', (e) => {
  if (e.target.matches('input[type=file][data-preview]')) AM.imagePreview(e.target);
  if (e.target.matches('[data-autosubmit]')) e.target.form.submit();
});

document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('amMenuToggle')?.addEventListener('click', () => document.querySelector('.am-sidebar').classList.toggle('open'));
  document.querySelectorAll('[data-slug-source]').forEach((src) => {
    const target = document.querySelector(src.dataset.slugSource);
    if (!target) return;
    let touched = target.value !== '';
    target.addEventListener('input', () => { touched = true; });
    src.addEventListener('input', () => {
      if (!touched) target.value = src.value.toLowerCase().normalize('NFKD').replace(/[^a-z0-9\s-]/g, '').trim().replace(/[\s-]+/g, '-');
    });
  });
  document.querySelectorAll('[data-count-chars]').forEach((el) => {
    const out = document.createElement('small');
    out.className = 'am-hint';
    el.after(out);
    const upd = () => { out.textContent = el.value.length + ' / ' + el.maxLength + ' characters'; };
    el.addEventListener('input', upd); upd();
  });
});

/* Rich-text editor: any [data-editor] div paired with a hidden input named in data-field. */
function amInitEditors() {
  document.querySelectorAll('[data-editor]').forEach((el) => {
    const field = document.querySelector(el.dataset.field);
    const quill = new Quill(el, {
      theme: 'snow',
      modules: { toolbar: { container: [[{ header: [2, 3, false] }], ['bold', 'italic', 'underline'], ['blockquote'], [{ list: 'ordered' }, { list: 'bullet' }], ['link', 'image'], ['clean']],
        handlers: { image() {
          const input = document.createElement('input');
          input.type = 'file'; input.accept = 'image/*';
          input.onchange = () => {
            const fd = new FormData(); fd.append('image', input.files[0]);
            AM.post('/admin/ajax/upload_image.php', fd).then((j) => {
              if (!j.ok) return AM.toast(j.message, 'error');
              const range = quill.getSelection(true);
              quill.insertEmbed(range.index, 'image', j.url);
            });
          };
          input.click();
        } } } },
    });
    el.closest('form').addEventListener('submit', () => { field.value = quill.root.innerHTML; });
  });
}
