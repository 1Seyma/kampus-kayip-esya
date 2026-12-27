<?php
/**
 * Güvenli oturum kapatma endpoint'i (POST + CSRF).
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

oturum_baslat();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

csrf_dogrula();

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'] ?? '',
        $params['secure'] ?? false,
        $params['httponly'] ?? true
    );
}

session_destroy();

oturum_baslat();
mesaj_ekle('basari', 'Oturumunuz güvenli şekilde kapatıldı.');
header('Location: login.php');
exit;
