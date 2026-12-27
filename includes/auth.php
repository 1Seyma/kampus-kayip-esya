<?php
/**
 * Oturum yönetimi ve sunucu tarafı rol kontrolü fonksiyonları.
 * Her yönetici sayfası ve yönetici POST endpoint'i başında mutlaka çağrılmalıdır.
 */

/**
 * Güvenli oturum ayarlarıyla oturumu başlatır.
 */
function oturum_baslat(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $guvenliCookie = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'secure' => $guvenliCookie,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/**
 * Kullanıcının oturum açıp açmadığını döndürür.
 */
function giris_yapti_mi(): bool
{
    oturum_baslat();
    return !empty($_SESSION['user_id']) && !empty($_SESSION['user_rol']);
}

/**
 * Kullanıcının yönetici rolüne sahip olup olmadığını döndürür.
 */
function yonetici_mi(): bool
{
    return giris_yapti_mi() && ($_SESSION['user_rol'] === 'yonetici');
}

/**
 * Kullanıcının öğrenci rolüne sahip olup olmadığını döndürür.
 */
function ogrenci_mi(): bool
{
    return giris_yapti_mi() && ($_SESSION['user_rol'] === 'ogrenci');
}

/**
 * Oturum açmış kullanıcının kimlik numarasını döndürür.
 */
function mevcut_kullanici_id(): ?int
{
    return giris_yapti_mi() ? (int) $_SESSION['user_id'] : null;
}

/**
 * Tek seferlik bildirim (flash) mesajı ekler.
 */
function mesaj_ekle(string $tip, string $metin): void
{
    oturum_baslat();
    $_SESSION['flash_mesajlar'][] = [
        'tip' => $tip,
        'metin' => $metin,
    ];
}

/**
 * Birikmiş bildirim mesajlarını alır ve oturumdan temizler.
 */
function mesajlari_al(): array
{
    oturum_baslat();
    $mesajlar = $_SESSION['flash_mesajlar'] ?? [];
    unset($_SESSION['flash_mesajlar']);
    return $mesajlar;
}

/**
 * Oturum açmamış kullanıcıyı giriş sayfasına yönlendirir ve işlemi sonlandırır.
 */
function giris_zorunlu(string $kok = ''): void
{
    if (!giris_yapti_mi()) {
        mesaj_ekle('hata', 'Bu işlem için önce giriş yapmalısınız.');
        header('Location: ' . $kok . 'login.php');
        exit;
    }
}

/**
 * Sunucu tarafı yönetici rol kontrolü (requireAdmin).
 * Yetkisiz kullanıcıları (giriş yapmamış veya ogrenci) yönlendirir ve exit; ile durdurur.
 */
function requireAdmin(string $kok = '../'): void
{
    giris_zorunlu($kok);

    if (($_SESSION['user_rol'] ?? '') !== 'yonetici') {
        mesaj_ekle('hata', 'Bu sayfaya erişim yetkiniz bulunmamaktadır.');
        header('Location: ' . $kok . 'index.php');
        exit;
    }
}

/**
 * requireAdmin için Türkçe takma ad.
 */
function yonetici_zorunlu(string $kok = '../'): void
{
    requireAdmin($kok);
}
