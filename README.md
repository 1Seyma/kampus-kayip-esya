# Kampüs Kayıp Eşya Web Uygulaması

Saf PHP (PDO) ve MySQL kullanılarak geliştirilmiş, framework içermeyen **Kampüs Kayıp Eşya** yönetim uygulamasıdır.

## Özellikler

- **İki Rol:** `ogrenci` ve `yonetici` (her yönetici sayfası ve POST endpoint'i başında sunucu tarafında `requireAdmin()` rol kontrolü).
- **Eşya Durumları:** Yalnızca `bekliyor`, `talep var`, `teslim edildi`.
- **İş Akışı:** Öğrenci "Bu benim" talebi gönderdiğinde eşya `talep var` durumuna geçer; yalnızca yönetici onayladığında `teslim edildi` olur ve aynı eşyadaki diğer bekleyen talepler otomatik `reddedildi` olarak güncellenir. Yönetici talebi reddederse ve başka bekleyen talep kalmadıysa eşya tekrar `bekliyor` durumuna döner.
- **Güvenlik:** PDO prepared statements, `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` XSS koruması, `password_hash()` / `password_verify()`, oturum tabanlı CSRF token doğrulaması, `finfo_file` gerçek MIME tipi + uzantı (`jpg`, `jpeg`, `png`, `webp`) + 5 MB boyut kontrollü fotoğraf yükleme ve `uploads/.htaccess` ile PHP çalıştırma engeli.

---

## Kurulum (XAMPP / phpMyAdmin)

1. **Projeyi Kopyalayın:**
   - Klasörü `C:\xampp\htdocs\KayipEsya` dizinine yerleştirin.
   - XAMPP Control Panel üzerinden **Apache** ve **MySQL** servislerini başlatın.

2. **Veritabanını İçe Aktarın (`database.sql`):**
   - Tarayıcıdan `http://localhost/phpmyadmin` adresine gidin.
   - Üst menüden **İçe Aktar (Import)** sekmesine tıklayın.
   - `database.sql` dosyasını seçip **İçe Aktar** butonuna basın (`kampus_kayip_esya` veritabanı `utf8mb4_unicode_ci` ile oluşturulacaktır).

3. **Veritabanı Ayarlarını Kontrol Edin (`config/db.php`):**
   - XAMPP varsayılan ayarları (`host=127.0.0.1`, `dbname=kampus_kayip_esya`, `user=root`, `password=""`) tanımlıdır. Farklı bir kullanıcı veya şifre kullanıyorsanız `config/db.php` dosyasını düzenleyin.

4. **Örnek Verileri Yükleyin (`seed.php`):**
   - Tarayıcıdan `http://localhost/KayipEsya/seed.php` adresini açın veya proje klasöründe komut satırından çalıştırın:
     ```bash
     php seed.php
     ```
   - `seed.php` tekrar çalıştırıldığında mevcut kullanıcı, eşya ve talepleri çoğaltmadan atlar.
   - **Güvenlik Notu:** Kurulum tamamlandıktan sonra ve canlı/üretim ortamına geçmeden önce `seed.php` dosyasını silin veya erişime kapatın.

5. **PHP Yerleşik Sunucusu ile Çalıştırma (Alternatif):**
   - MySQL servisi çalışırken proje klasöründe:
     ```bash
     php -S localhost:8000
     ```
   - Tarayıcıdan `http://localhost:8000` adresine gidin.

---

## Demo Hesapları

| Rol | Ad Soyad | E-posta | Şifre |
| :--- | :--- | :--- | :--- |
| Yönetici | Güvenlik Amiri Orhan Bey | `yonetici@kampus.edu.tr` | `Yonetici123!` |
| Öğrenci 1 | Ayşe Yılmaz | `ayse.yilmaz@ogrenci.edu.tr` | `Ogrenci123!` |
| Öğrenci 2 | Mehmet Demir | `mehmet.demir@ogrenci.edu.tr` | `Ogrenci123!` |
