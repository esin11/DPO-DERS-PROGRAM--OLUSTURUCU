/** app.js — ortak yardımcılar, giriş, sekmeler */
const $ = (sel) => document.querySelector(sel);

/** Kullanıcı verisi HTML'e yazılmadan önce mutlaka buradan geçer (XSS koruması) */
const esc = (v) => String(v ?? '').replace(/[&<>"']/g,
  (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

let currentUser = null;
let statusTimer = null;

function showStatus(msg, type = 'info') {
  const bar = $('#status-bar');
  bar.textContent = msg;
  bar.className = `status-bar ${type}`;
  clearTimeout(statusTimer);
  if (type !== 'error') statusTimer = setTimeout(() => bar.classList.add('hidden'), 6000);
}
const showError = (err) => showStatus([err.message, ...(err.reasons ?? []).map((r) => '• ' + r)].join('\n'), 'error');

/* ── Pencere (modal) ── Hata olursa pencere açık kalır, girilenler silinmez */
function openModal(title, html, onSubmit, submitLabel = 'Kaydet') {
  $('#modal-title').textContent = title;
  $('#modal-form').innerHTML = `${html}<p class="form-error" id="modal-error"></p>
    <div class="form-actions">
      <button type="button" class="btn btn-secondary" data-close>${onSubmit ? 'İptal' : 'Kapat'}</button>
      ${onSubmit ? `<button type="submit" class="btn btn-primary" id="modal-submit">${esc(submitLabel)}</button>` : ''}
    </div>`;
  $('#modal-form').onsubmit = async (e) => {
    e.preventDefault();
    if (!onSubmit) return;
    try {
      await onSubmit(e.target);
      closeModal();
    } catch (err) {
      $('#modal-error').textContent = [err.message, ...(err.conflicts ?? []).map((c) => c.message)].join('\n');
    }
  };
  $('#modal').classList.remove('hidden');
}
const closeModal = () => $('#modal').classList.add('hidden');
$('#modal').addEventListener('click', (e) => {
  if (e.target.id === 'modal' || e.target.closest('[data-close]')) closeModal();
});

/* ── Sekmeler ── */
function openTab(name) {
  document.querySelectorAll('.tab-btn').forEach((b) => b.classList.toggle('active', b.dataset.tab === name));
  document.querySelectorAll('.tab-panel').forEach((p) => p.classList.toggle('active', p.id === `tab-${name}`));
  $('#status-bar').classList.add('hidden');
  if (name === 'schedule') loadSchedule().catch(showError);
  else if (name === 'reports') loadReports().catch(showError);
  else loadEntity(name).catch(showError);
}
document.querySelectorAll('.tab-btn').forEach((b) => b.addEventListener('click', () => openTab(b.dataset.tab)));

/* ── Giriş / kayıt / çıkış ── */
function applySession(data) {
  Api.csrf = data.csrf;
  currentUser = data.user;
  document.body.classList.toggle('logged-in', !!currentUser);
  document.body.classList.toggle('is-admin', currentUser?.role === 'admin');
  if (!currentUser) return;
  $('#user-name').textContent = `${currentUser.name} (${currentUser.role === 'admin' ? 'yönetici' : 'izleyici'})`;
  openTab('schedule');
}

let registering = false;
$('#auth-toggle').addEventListener('click', () => {
  registering = !registering;
  $('#auth-name-group').classList.toggle('hidden', !registering);
  $('#auth-title').textContent = registering ? 'Kayıt Ol' : 'Giriş Yap';
  $('#auth-submit').textContent = registering ? 'Kayıt Ol' : 'Giriş Yap';
  $('#auth-toggle').textContent = registering ? 'Hesabım var, giriş yap' : 'Hesabım yok, kayıt ol';
  $('#auth-error').textContent = '';
});
$('#auth-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const data = Object.fromEntries(new FormData(e.target));
  try {
    const res = await Api.post(registering ? '/auth/register' : '/auth/login', data);
    e.target.reset();
    $('#auth-error').textContent = '';
    applySession(res.data);
  } catch (err) {
    $('#auth-error').textContent = err.message;
  }
});
$('#btn-logout').addEventListener('click', async () => {
  await Api.post('/auth/logout');
  location.reload();
});

window.addEventListener('DOMContentLoaded', async () => {
  try {
    applySession((await Api.get('/auth/me')).data);
  } catch (err) {
    $('#auth-error').textContent = err.message;
  }
});
