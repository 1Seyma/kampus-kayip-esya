<?php
/**
 * Ortak HTML üst bölümü ve navigasyon menüsü.
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/helpers.php';

oturum_baslat();

$kokYol = $kokYol ?? '';
$sayfaBasligi = $sayfaBasligi ?? 'Kampüs Kayıp Eşya';
$mesajlar = mesajlari_al();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($sayfaBasligi) ?> - Kampüs Kayıp Eşya</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e($kokYol) ?>assets/css/style.css?v=5">
</head>
<body>
<header class="ust-bar">
    <div class="konteyner ust-bar-icerik">
        <a href="<?= e($kokYol) ?>index.php" class="marka">
            <span class="marka-simge">KE</span>
            <span>Kampüs Kayıp Eşya</span>
        </a>

        <nav class="menu">
            <a href="<?= e($kokYol) ?>index.php">Kayıp Eşyalar</a>

            <?php if (giris_yapti_mi()): ?>
                <?php if (ogrenci_mi()): ?>
                    <a href="<?= e($kokYol) ?>my_claims.php">Taleplerim</a>
                <?php endif; ?>

                <?php if (yonetici_mi()): ?>
                    <a href="<?= e($kokYol) ?>admin/index.php" class="menu-yonetici">Yönetici Paneli</a>
                <?php endif; ?>

                <span class="kullanici-bilgi">
                    <?= e($_SESSION['user_ad'] ?? '') ?>
                    (<?= yonetici_mi() ? 'Yönetici' : 'Öğrenci' ?>)
                </span>

                <form action="<?= e($kokYol) ?>logout.php" method="post" class="cikis-form">
                    <?= csrf_alan() ?>
                    <button type="submit" class="btn btn-ikincil btn-kucuk">Çıkış Yap</button>
                </form>
            <?php else: ?>
                <a href="<?= e($kokYol) ?>login.php">Giriş Yap</a>
                <a href="<?= e($kokYol) ?>register.php" class="btn btn-birincil btn-kucuk">Kayıt Ol</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="konteyner ana-icerik">
    <?php foreach ($mesajlar as $m): ?>
        <div class="uyari <?= $m['tip'] === 'basari' ? 'uyari-basari' : 'uyari-hata' ?>">
            <?= e($m['metin']) ?>
        </div>
    <?php endforeach; ?>
