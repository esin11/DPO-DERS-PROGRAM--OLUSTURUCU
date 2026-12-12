/** extras.js — hoca müsaitliği, raporlar, CSV içe aktarma */
async function openAvailability(teacher) {
  const blocked = new Set((await Api.get(`/teachers/${teacher.id}/availability`)).data.map((b) => `${b.day}|${b.slot}`));
  const grid = `<p>İşaretli saatlerde hoca <strong>müsait değil</strong>.</p>
    <table class="avail-table"><tr><th></th>${DAYS.map((d) => `<th>${d.slice(0, 3)}</th>`).join('')}</tr>
    ${Object.entries(SLOTS).map(([slot, time]) => `<tr><th>${time}</th>${DAYS.map((d) =>
      `<td><input type="checkbox" value="${d}|${slot}" aria-label="${d} ${time}" ${blocked.has(`${d}|${slot}`) ? 'checked' : ''}/></td>`).join('')}</tr>`).join('')}
    </table>`;
  openModal(`Müsaitlik – ${teacher.name}`, grid, async (form) => {
    const list = [...form.querySelectorAll('input:checked')].map((c) => {
      const [day, slot] = c.value.split('|');
      return { day, slot: Number(slot) };
    });
    await Api.put(`/teachers/${teacher.id}/availability`, { blocked: list });
    showStatus('Müsaitlik kaydedildi. Programı yeniden oluşturun.', 'success');
  });
}

async function loadReports() {
  const { teachers, rooms, groups } = (await Api.get('/reports')).data;
  const table = (title, heads, rows) => `<div class="card report"><h3>${title}</h3><table class="data-table">
    <thead><tr>${heads.map((h) => `<th>${h}</th>`).join('')}</tr></thead>
    <tbody>${rows.map((r) => `<tr>${r.map((v, i) => `<td data-label="${heads[i]}">${esc(v)}</td>`).join('')}</tr>`).join('')}</tbody></table></div>`;
  $('#report-body').innerHTML =
    table('Hoca ders yükü', ['Hoca', 'Ders', 'Saat'], teachers.map((t) => [t.name, t.courses, t.hours])) +
    table('Derslik doluluğu', ['Derslik', 'Kapasite', 'Saat', 'Doluluk'],
      rooms.map((r) => [r.name, r.capacity, r.hours, `%${Math.round((r.hours / 45) * 100)}`])) +
    table('Grup haftalık yükü', ['Grup', 'Saat', 'Gün sayısı'], groups.map((g) => [g.name, g.hours, g.days]));
}

$('#csv-file').addEventListener('change', async (e) => {
  const file = e.target.files[0];
  if (!file) return;
  try {
    if (!file.name.toLowerCase().endsWith('.csv') || file.size > 100_000) {
      throw { message: 'En fazla 100 KB bir .csv dosyası seçin.' };
    }
    const res = await Api.post('/courses/import', { csv: await file.text() });
    await loadEntity('courses');
    showStatus(res.message, 'success');
  } catch (err) {
    showError(err);
  } finally {
    e.target.value = '';
  }
});
