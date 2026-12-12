/** schedule.js — haftalık çizelge, üretim, çakışma, elle taşıma */
const DAYS  = ['Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma'];
const SLOTS = { 1: '08:00', 2: '09:00', 3: '10:00', 4: '11:00', 5: '12:00', 6: '13:00', 7: '14:00', 8: '15:00', 9: '16:00' };
let currentVersion = 0;

function renderEntries(entries) {
  $('#schedule-body').innerHTML = Object.entries(SLOTS).map(([slot, time]) =>
    `<tr><td class="time-col">${time}</td>` + DAYS.map((day) => '<td class="schedule-cell">' +
      entries.filter((e) => e.day === day && e.slot === Number(slot)).map((e) => `
        <div class="cell-entry ${esc(e.type)}" title="${esc(e.course_name)}">
          <span class="entry-code">${esc(e.course_code)}</span>
          <button class="entry-edit admin-only" data-id="${e.entry_id}" title="Taşı">✏️</button>
          <div class="entry-teacher">${esc(e.teacher)}</div>
          <div class="entry-room">${esc(e.room)} · ${esc(e.group)}</div>
        </div>`).join('') + '</td>').join('') + '</tr>'
  ).join('');

  document.querySelectorAll('.entry-edit').forEach((btn) => btn.addEventListener('click', () =>
    openMoveModal(entries.find((e) => e.entry_id === Number(btn.dataset.id))).catch(showError)));
}

async function loadSchedule() {
  const version = (await Api.get('/schedule')).data.version;
  currentVersion = version;
  const by = $('#view-filter').value;
  const id = $('#view-filter-id').value;
  const query = by === 'all' || !id ? '' : `?by=${by}&id=${id}`;
  renderEntries((await Api.get('/schedule/view' + query)).data);
  const label = query ? $('#view-filter-id').selectedOptions[0].text : 'Tüm program';
  $('#print-title').textContent = label;
}

$('#view-filter').addEventListener('change', async (e) => {
  const path = { teacher: '/teachers', group: '/groups', room: '/rooms' }[e.target.value];
  const sel = $('#view-filter-id');
  sel.classList.toggle('hidden', !path);
  sel.innerHTML = path
    ? (await Api.get(path)).data.map((x) => `<option value="${x.id}">${esc(x.name)}</option>`).join('')
    : '';
  loadSchedule().catch(showError);
});
$('#view-filter-id').addEventListener('change', () => loadSchedule().catch(showError));

$('#btn-generate').addEventListener('click', async (e) => {
  const btn = e.currentTarget;
  btn.disabled = true;
  btn.textContent = 'Oluşturuluyor…';
  try {
    const res = await Api.post('/schedule/generate');
    await loadSchedule();
    showStatus(`✅ ${res.message} ${res.data.count} ders saati yerleştirildi.`, 'success');
  } catch (err) {
    showError(err);
  } finally {
    btn.disabled = false;
    btn.textContent = '⚡ Program Oluştur';
  }
});

$('#btn-conflicts').addEventListener('click', async () => {
  try {
    const { conflicts } = (await Api.get('/schedule/conflicts')).data;
    openModal('Çakışma Raporu', conflicts.length
      ? conflicts.map((c) => `<div class="conflict-item">${esc(c.message)}</div>`).join('')
      : '<div class="no-conflict">✅ Çakışma tespit edilmedi.</div>');
  } catch (err) {
    showError(err);
  }
});

$('#btn-print').addEventListener('click', () => window.print());

/* ── Elle taşıma: her değişiklikte anlık çakışma denetimi ── */
async function openMoveModal(entry) {
  const rooms = (await Api.get('/rooms')).data;
  const options = (list, selected) => list.map(([v, t]) =>
    `<option value="${esc(v)}" ${String(v) === String(selected) ? 'selected' : ''}>${esc(t)}</option>`).join('');

  openModal(`${entry.course_code} – ${entry.course_name}`, `
    <div class="form-group"><label>Gün</label><select name="day">${options(DAYS.map((d) => [d, d]), entry.day)}</select></div>
    <div class="form-group"><label>Saat</label><select name="slot">${options(Object.entries(SLOTS), entry.slot)}</select></div>
    <div class="form-group"><label>Derslik</label><select name="room_id">${options(rooms.map((r) => [r.id, `${r.name} (${r.capacity})`]), entry.room_id)}</select></div>
    <div id="move-check"></div>`,
  async (form) => {
    await Api.put(`/schedule/entry/${entry.entry_id}`, Object.fromEntries(new FormData(form)));
    await loadSchedule();
    showStatus('Ders taşındı.', 'success');
  });

  const form = $('#modal-form');
  let latest = 0;
  const check = async () => {
    const ticket = ++latest;
    const res = await Api.post('/schedule/check', { entry_id: entry.entry_id, ...Object.fromEntries(new FormData(form)) });
    if (ticket !== latest || !$('#move-check')) return; // eski yanıtı yok say
    const { conflicts } = res.data;
    $('#move-check').innerHTML = conflicts.length
      ? conflicts.map((c) => `<div class="conflict-item">⚠️ ${esc(c.message)}</div>`).join('')
      : '<div class="no-conflict">✅ Bu yer uygun.</div>';
    $('#modal-submit').disabled = conflicts.length > 0;
  };
  form.onchange = () => check().catch(showError);
  await check();
}
