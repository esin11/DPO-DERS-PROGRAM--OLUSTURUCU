/** entities.js — hoca, ders, derslik ve grup için ortak CRUD ekranı */
const TYPE_LABEL = { classroom: 'Derslik', lab: 'Lab', auditorium: 'Amfi', theory: 'Teorik', seminar: 'Seminer' };
let lookups = { teachers: [], groups: [] };

const ENTITIES = {
  teachers: {
    title: 'Hoca',
    columns: [['Ad Soyad', (x) => x.name], ['E-posta', (x) => x.email], ['Bölüm', (x) => x.department]],
    fields: () => [['name', 'Ad Soyad'], ['email', 'E-posta', 'email'], ['department', 'Bölüm']],
  },
  courses: {
    title: 'Ders',
    columns: [['Kod', (x) => x.code], ['Ders', (x) => x.name],
      ['Hoca', (x) => lookups.teachers.find((t) => t.id === x.teacher_id)?.name ?? '-'],
      ['Grup', (x) => lookups.groups.find((g) => g.id === x.student_group_id)?.name ?? '-'],
      ['Saat', (x) => x.weekly_hours], ['Tür', (x) => TYPE_LABEL[x.course_type]]],
    fields: () => [['code', 'Ders Kodu'], ['name', 'Ders Adı'],
      ['teacher_id', 'Hoca', lookups.teachers.map((t) => [t.id, t.name])],
      ['student_group_id', 'Öğrenci Grubu', lookups.groups.map((g) => [g.id, g.name])],
      ['weekly_hours', 'Haftalık Saat (1-5)', 'number', 2], ['required_capacity', 'Gerekli Kapasite', 'number', 25],
      ['course_type', 'Tür', ['theory', 'lab', 'seminar'].map((v) => [v, TYPE_LABEL[v]])]],
  },
  rooms: {
    title: 'Derslik',
    columns: [['Ad', (x) => x.name], ['Kapasite', (x) => x.capacity], ['Bina', (x) => x.building], ['Tür', (x) => TYPE_LABEL[x.room_type]]],
    fields: () => [['name', 'Ad'], ['capacity', 'Kapasite', 'number', 30], ['building', 'Bina', 'text', '', true],
      ['room_type', 'Tür', ['classroom', 'lab', 'auditorium'].map((v) => [v, TYPE_LABEL[v]])]],
  },
  groups: {
    title: 'Grup',
    columns: [['Grup', (x) => x.name], ['Sınıf', (x) => x.grade], ['Öğrenci', (x) => x.student_count], ['Bölüm', (x) => x.department]],
    fields: () => [['name', 'Grup Adı'], ['grade', 'Sınıf (1-4)', 'number', 1],
      ['student_count', 'Öğrenci Sayısı', 'number', 25], ['department', 'Bölüm', 'text', '', true]],
  },
};

async function loadEntity(name) {
  const cfg = ENTITIES[name];
  if (name === 'courses') {
    [lookups.teachers, lookups.groups] = (await Promise.all([Api.get('/teachers'), Api.get('/groups')])).map((r) => r.data);
  }
  const search = $(`#tab-${name} .search`).value.trim();
  const type = name === 'courses' ? $('#course-type').value : '';
  let items = (await Api.get(name === 'courses'
    ? `/courses?${new URLSearchParams({ q: search, type })}` : `/${name}`)).data;
  if (name !== 'courses' && search) {
    const needle = search.toLocaleLowerCase('tr');
    items = items.filter((x) => Object.values(x).join(' ').toLocaleLowerCase('tr').includes(needle));
  }

  const table = $(`#tab-${name} table`);
  table.innerHTML = `<thead><tr>${cfg.columns.map(([h]) => `<th>${h}</th>`).join('')}<th class="admin-only">İşlem</th></tr></thead>
    <tbody>${items.map((x) => `<tr>${cfg.columns.map(([h, get]) => `<td data-label="${h}">${esc(get(x))}</td>`).join('')}
      <td class="admin-only actions" data-id="${x.id}">
        ${name === 'teachers' ? '<button class="btn btn-sm btn-secondary" data-act="availability">Müsaitlik</button>' : ''}
        <button class="btn btn-sm btn-primary" data-act="edit">Düzenle</button>
        <button class="btn btn-sm btn-danger" data-act="delete">Sil</button>
      </td></tr>`).join('') || `<tr><td colspan="${cfg.columns.length + 1}">Kayıt bulunamadı.</td></tr>`}</tbody>`;

  table.onclick = async (e) => {
    const btn = e.target.closest('[data-act]');
    if (!btn) return;
    const item = items.find((x) => x.id === Number(btn.parentElement.dataset.id));
    try {
      if (btn.dataset.act === 'edit') openEntityForm(name, item);
      if (btn.dataset.act === 'availability') await openAvailability(item);
      if (btn.dataset.act === 'delete' && confirm(`${cfg.title} silinsin mi?`)) {
        await Api.delete(`/${name}/${item.id}`);
        await loadEntity(name);
        showStatus(`${cfg.title} silindi.`, 'success');
      }
    } catch (err) {
      showError(err);
    }
  };
}

function openEntityForm(name, item = null) {
  const cfg = ENTITIES[name];
  const html = cfg.fields().map(([key, label, type = 'text', fallback = '', optional = false]) => {
    const value = item ? item[key] : fallback;
    const input = Array.isArray(type)
      ? `<select name="${key}">${type.map(([v, t]) => `<option value="${esc(v)}" ${v === value ? 'selected' : ''}>${esc(t)}</option>`).join('')}</select>`
      : `<input name="${key}" type="${type}" value="${esc(value)}" ${optional ? '' : 'required'}/>`;
    return `<div class="form-group"><label>${label}</label>${input}</div>`;
  }).join('');

  openModal(`${cfg.title} ${item ? 'Düzenle' : 'Ekle'}`, html, async (form) => {
    const data = Object.fromEntries(new FormData(form));
    await (item ? Api.put(`/${name}/${item.id}`, data) : Api.post(`/${name}`, data));
    await loadEntity(name);
    showStatus(`${cfg.title} kaydedildi.`, 'success');
  });
}

Object.keys(ENTITIES).forEach((name) => {
  $(`#tab-${name} .search`).addEventListener('input', () => loadEntity(name).catch(showError));
  $(`#tab-${name} .btn-add`).addEventListener('click', async () => {
    if (name === 'courses') await loadEntity(name);
    openEntityForm(name);
  });
});
$('#course-type').addEventListener('change', () => loadEntity('courses').catch(showError));
