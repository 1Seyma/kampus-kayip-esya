<?php
/**
 * Öğrenci kayıt sayfası.
 * Yeni kayıt olan kullanıcılar yalnızca 'ogrenci' rolüyle oluşturulur.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';

oturum_baslat();

if (giris_yapti_mi()) {
    header('Location: index.php');
    exit;
}

$hatalar = [];
$adSoyad = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();

    $adSoyad = trim((string) ($_POST['ad_soyad'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $sifre = (string) ($_POST['sifre'] ?? '');
    $sifreTekrar = (string) ($_POST['sifre_tekrar'] ?? '');

    if ($adSoyad === '' || mb_strlen($adSoyad, 'UTF-8') < 3) {
        $hatalar[] = 'Ad soyad alanı en az 3 karakter olmalıdır.';
    }

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $hatalar[] = 'Lütfen geçerli bir e-posta adresi girin.';
    }

    if (strlen($sifre) < 6) {
        $hatalar[] = 'Şifreniz en az 6 karakter olmalıdır.';
    }

    if ($sifre !== $sifreTekrar) {
        $hatalar[] = 'Girdiğiniz şifreler birbiriyle uyuşmuyor.';
    }

    if (empty($hatalar)) {
        $pdo = db_baglan();
        $stmtKontrol = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmtKontrol->execute([$email]);

        if ($stmtKontrol->fetch()) {
            $hatalar[] = 'Bu e-posta adresi ile zaten bir kayıt mevcut.';
        } else {
            $sifreHash = password_hash($sifre, PASSWORD_DEFAULT);
            $stmtEkle = $pdo->prepare(
                'INSERT INTO users (ad_soyad, email, sifre_hash, rol) VALUES (?, ?, ?, ?)'
            );
            $stmtEkle->execute([$adSoyad, $email, $sifreHash, 'ogrenci']);

            mesaj_ekle('basari', 'Kaydınız başarıyla oluşturuldu. Şimdi giriş yapabilirsiniz.');
            header('Location: login.php');
            exit;
        }
    }
}

$sayfaBasligi = 'Kayıt Ol';
require_once __DIR__ . '/includes/header.php';
?>

<section class="form-kutu">
    <h1>Öğrenci Kaydı</h1>
    <p class="form-alt-yazi">Kayıp eşyalar için talep oluşturmak üzere öğrenci hesabı açın.</p>

    <?php if (!empty($hatalar)): ?>
        <div class="uyari uyari-hata">
            <ul>
                <?php foreach ($hatalar as $h): ?>
                    <li><?= e($h) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="register.php" class="dikey-form">
        <?= csrf_alan() ?>

        <div class="form-grup">
            <label for="ad_soyad">Ad Soyad</label>
            <input type="text" id="ad_soyad" name="ad_soyad" value="<?= e($adSoyad) ?>" required>
        </div>

        <div class="form-grup">
            <label for="email">E-posta Adresi</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" required>
        </div>

        <div class="form-grup">
            <label for="sifre">Şifre (En az 6 karakter)</label>
            <input type="password" id="sifre" name="sifre" required minlength="6">
        </div>

        <div class="form-grup">
            <label for="sifre_tekrar">Şifre Tekrar</label>
            <input type="password" id="sifre_tekrar" name="sifre_tekrar" required minlength="6">
        </div>

        <button type="submit" class="btn btn-birincil btn-tam">Kayıt Ol</button>
    </form>

    <p class="form-alt-link">
        Zaten hesabınız var mı? <a href="login.php">Giriş Yap</a>
    </p>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
