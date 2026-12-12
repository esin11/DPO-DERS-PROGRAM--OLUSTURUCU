/** api.js — tüm istekler buradan geçer (CSRF anahtarı burada eklenir) */
const Api = {
  csrf: '',
  async request(method, path, body = null) {
    const opts = { method, headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': Api.csrf } };
    if (body) opts.body = JSON.stringify(body);
    // Göreli adres: proje alt klasörde de çalışır
    const res  = await fetch('api' + path, opts);
    const json = await res.json().catch(() => ({ success: false, message: 'Sunucu yanıtı okunamadı.' }));
    if (!res.ok || !json.success) {
      if (res.status === 401 && !path.startsWith('/auth/')) location.reload();
      throw { status: res.status, ...json };
    }
    return json;
  },
  get:    (path)       => Api.request('GET', path),
  post:   (path, body) => Api.request('POST', path, body),
  put:    (path, body) => Api.request('PUT', path, body),
  delete: (path)       => Api.request('DELETE', path),
};
