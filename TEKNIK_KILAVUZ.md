# MDB Fakültesi – Ders Programı Oluşturucu

Mühendislik ve Doğa Bilimleri Fakültesi için **kısıt tabanlı (backtracking)** otomatik ders programı üretici.

## Proje Yapısı

```
public/        router.php (tek giriş noktası), index.html, css, js
src/Controller HTTP isteği → yanıt
src/Service    iş kuralları (backtracking, çakışma, doğrulama, oturum)
src/Repository veri erişimi; Storage/ altında MySQL ve JSON uygulamaları
src/Entity     veri sınıfları
database/      schema.sql, seed.sql, cozumsuz.sql, ornek_dersler.csv
tests/         PHPUnit testleri
```

## Tasarım Desenleri

- **Repository:** servisler SQL bilmez.
- **Strategy:** `StorageInterface` → `PdoStorage` (uygulama) / `JsonStorage` (testler).
- **Front Controller:** tüm istekler `router.php` üzerinden geçer; oturum, yetki ve CSRF tek yerde.

## Kurulum

```bash
composer install
composer db:setup   # veritabanı + tablolar + örnek veri (mevcut tabloları sıfırlar)
```

MySQL/MariaDB varsayılanı: `127.0.0.1:3306`, kullanıcı `root`, şifre boş.
Farklı bir ayar için `.env.example` dosyasını `.env` olarak kopyalayın.
phpMyAdmin'den elle kurmak için: `ders_programi` veritabanını açıp önce
`database/schema.sql`, sonra `database/seed.sql` dosyasını içe aktarın.

## Çalıştırma

```bash
# PHP built-in server (geliştirme)
php -S localhost:8000 -t public public/router.php
```

Tarayıcıda: `http://localhost:8000`

## Demo Hesapları (yalnızca yerel sunum için)

| Rol | E-posta | Şifre |
|-----|---------|-------|
| Yönetici | admin@mdb.edu.tr | Yonetici123 |
| İzleyici | izleyici@mdb.edu.tr | Izleyici123 |

Yeni kayıt olanlar izleyicidir.

## Sunum Akışı

1. Yönetici girişi → **Program Oluştur** → phpMyAdmin'de `v_program` görünümü.
2. ✏️ ile dersi dolu bir saate taşımayı dene → anlık çakışma uyarısı.
3. Hoca / grup / derslik görünümü ve **Yazdır**.
4. Dersler → CSV içe aktar (`database/ornek_dersler.csv`); Rapor sekmesi.
5. Çözümsüz veri: `php bin/setup-db.php --cozumsuz` → Program Oluştur → neden listesi.
   Normale dönmek için `composer db:setup`.

## Testler ve Statik Analiz

```bash
composer test
composer analyse
```

## Algoritma

1. Aritmetik olarak imkânsız veri (kapasite, müsaitlik, saat) baştan raporlanır.
2. Her dersin haftalık saati kadar atama üretilir; az derslik seçeneği olan önce yerleştirilir.
3. Geri izleme: grubun en boş günü önce denenir; hoca, derslik, grup, kapasite ve müsaitlik denetlenir.
4. Bir ders günde en fazla bir kez konur (haftalık en fazla 5 saat).

## API

`/api/auth/{me,login,register,logout}`, `/api/{teachers,courses,rooms,groups}` (CRUD),
`/api/teachers/{id}/availability`, `/api/courses/import`, `/api/reports`,
`/api/schedule` (`generate`, `conflicts`, `check`, `view`, `entry/{id}`).

Okuma için giriş, değiştirme için yönetici rolü ve `X-CSRF-Token` başlığı gerekir.
