<?php
/**
 * Oturum tabanlı CSRF token üretimi ve doğrulama yardımcıları.
 */

require_once __DIR__ . '/auth.php';

/**
 * Oturum için CSRF token üretir veya mevcut olanı döndürür.
 */
function csrf_token(): string
{
    oturum_baslat();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * HTML formları için gizli CSRF input alanını döndürür.
 */
function csrf_alan(): string
{
    $token = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

/**
 * POST isteklerinde CSRF token doğrulaması yapar.
 * Geçersiz token durumunda isteği reddeder ve sonlandırır.
 */
function csrf_dogrula(): void
{
    oturum_baslat();

    $beklenen = $_SESSION['csrf_token'] ?? '';
    $gelen = $_POST['csrf_token'] ?? '';

    if (!is_string($gelen) || $beklenen === '' || !hash_equals($beklenen, $gelen)) {
        http_response_code(403);
        exit('Güvenlik doğrulaması (CSRF) başarısız oldu. Lütfen sayfayı yenileyip tekrar deneyin.');
    }
}
