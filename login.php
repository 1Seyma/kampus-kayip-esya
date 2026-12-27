<?php
/**
 * Kullanıcı giriş sayfası (öğrenci ve yönetici).
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';

oturum_baslat();

if (giris_yapti_mi()) {
    header('Location: ' . (yonetici_mi() ? 'admin/index.php' : 'index.php'));
    exit;
}

$hatalar = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();

    $email = trim((string) ($_POST['email'] ?? ''));
    $sifre = (string) ($_POST['sifre'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $hatalar[] = 'Lütfen geçerli bir e-posta adresi girin.';
    }

    if ($sifre === '') {
        $hatalar[] = 'Lütfen şifrenizi girin.';
    }

    if (empty($hatalar)) {
        $pdo = db_baglan();
        $stmt = $pdo->prepare('SELECT id, ad_soyad, email, sifre_hash, rol FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $kullanici = $stmt->fetch();

        if ($kullanici && password_verify($sifre, $kullanici['sifre_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $kullanici['id'];
            $_SESSION['user_ad'] = $kullanici['ad_soyad'];
            $_SESSION['user_email'] = $kullanici['email'];
            $_SESSION['user_rol'] = $kullanici['rol'];

            mesaj_ekle('basari', 'Hoş geldiniz, ' . $kullanici['ad_soyad'] . '.');
            header('Location: ' . ($kullanici['rol'] === 'yonetici' ? 'admin/index.php' : 'index.php'));
            exit;
        }

        $hatalar[] = 'E-posta adresi veya şifre hatalı.';
    }
}

$sayfaBasligi = 'Giriş Yap';
require_once __DIR__ . '/includes/header.php';
?>

<section class="form-kutu">
    <h1>Giriş Yap</h1>
    <p class="form-alt-yazi">Öğrenci veya yönetici hesabınızla oturum açın.</p>

    <?php if (!empty($hatalar)): ?>
        <div class="uyari uyari-hata">
            <ul>
                <?php foreach ($hatalar as $h): ?>
                    <li><?= e($h) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="login.php" class="dikey-form">
        <?= csrf_alan() ?>

        <div class="form-grup">
            <label for="email">E-posta Adresi</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email">
        </div>

        <div class="form-grup">
            <label for="sifre">Şifre</label>
            <input type="password" id="sifre" name="sifre" required autocomplete="current-password">
        </div>

        <button type="submit" class="btn btn-birincil btn-tam">Giriş Yap</button>
    </form>

    <p class="form-alt-link">
        Hesabınız yok mu? <a href="register.php">Öğrenci Kaydı Oluştur</a>
    </p>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
