# DPO - Ders Programı Oluşturucu

Fakülte ve bölümler için çakışmasız haftalık ders programı oluşturan kısıt tabanlı web uygulaması.

## Proje Geliştirme Ekibi
* **Esin Göç** - Proje Yöneticisi
* **Berk Dinçer** - Mimar
* **Mustafa Nehoş** - Veritabanı ve Test Sorumlusu

## Proje Dokümantasyonu
Katmanlı mimari yapısı, UML sınıf ve sıralama diyagramları, ER veritabanı şeması ve risk analizi için **[Tasarım Belgesi (`docs/tasarim.md`)](docs/tasarim.md)** dosyasını inceleyebilirsiniz.

## Kurulum

**Gerekenler:** WampServer (PHP 8.2+, MySQL veya MariaDB). Uygulamayı çalıştırmak için Composer gerekmez.
**Veritabanı ayarı:** `127.0.0.1:3306`, kullanıcı `root`, şifre boş.

1. Projeyi indirin (`git clone` veya zip) ve WampServer'ı açın (simge yeşil olmalı).
2. phpMyAdmin > **İçe aktar** ile `database/kurulum.sql` dosyasını çalıştırın. `ders_programi` veritabanı ve örnek veri oluşur; dosyayı tekrar çalıştırmak tabloları sıfırlar.
3. Proje klasöründe sunucuyu başlatın:
   ```bash
   php -S localhost:8000 -t public public/router.php
   ```
4. Tarayıcıda `http://localhost:8000` adresini açın. Giriş bilgileri [`TEKNIK_KILAVUZ.md`](TEKNIK_KILAVUZ.md) içindeki "Demo Hesapları" bölümündedir.

### Testler (isteğe bağlı, Composer gerekir)

```bash
composer install
composer test
composer analyse
```
