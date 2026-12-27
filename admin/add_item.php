<?php
/**
 * Yönetici: Yeni kayıp eşya ilanı ekleme sayfası (admin/add_item.php).
 */

require_once __DIR__ . '/../includes/auth.php';
requireAdmin('../');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/upload.php';

$hatalar = [];
$baslik = '';
$kategori = '';
$aciklama = '';
$bulunduguYer = '';
$bulunmaTarihi = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();

    $baslik = trim((string) ($_POST['baslik'] ?? ''));
    $kategori = trim((string) ($_POST['kategori'] ?? ''));
    $aciklama = trim((string) ($_POST['aciklama'] ?? ''));
    $bulunduguYer = trim((string) ($_POST['bulundugu_yer'] ?? ''));
    $bulunmaTarihi = trim((string) ($_POST['bulunma_tarihi'] ?? ''));

    if ($baslik === '' || mb_strlen($baslik, 'UTF-8') < 3) {
        $hatalar[] = 'Eşya başlığı en az 3 karakter olmalıdır.';
    }

    if (!in_array($kategori, esya_kategorileri(), true)) {
        $hatalar[] = 'Lütfen geçerli bir kategori seçin.';
    }

    if ($aciklama === '' || mb_strlen($aciklama, 'UTF-8') < 5) {
        $hatalar[] = 'Açıklama alanı en az 5 karakter olmalıdır.';
    }

    if ($bulunduguYer === '') {
        $hatalar[] = 'Bulunduğu yer alanı zorunludur.';
    }

    if ($bulunmaTarihi === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $bulunmaTarihi)) {
        $hatalar[] = 'Lütfen geçerli bir bulunma tarihi seçin.';
    }

    $fotografYolu = null;
    if (empty($hatalar) && isset($_FILES['fotograf'])) {
        $yukleme = fotograf_yukle($_FILES['fotograf'], dirname(__DIR__));
        if (!$yukleme['basarili']) {
            $hatalar[] = $yukleme['hata'];
        } else {
            $fotografYolu = $yukleme['yol'];
        }
    }

    if (empty($hatalar)) {
        $pdo = db_baglan();
        $stmt = $pdo->prepare(
            "INSERT INTO items (baslik, kategori, aciklama, bulundugu_yer, bulunma_tarihi, fotograf_yolu, durum, olusturan_id)
             VALUES (?, ?, ?, ?, ?, ?, 'bekliyor', ?)"
        );
        $stmt->execute([
            $baslik,
            $kategori,
            $aciklama,
            $bulunduguYer,
            $bulunmaTarihi,
            $fotografYolu,
            mevcut_kullanici_id(),
        ]);

        mesaj_ekle('basari', 'Yeni kayıp eşya ilanı başarıyla eklendi.');
        header('Location: index.php');
        exit;
    }
}

$kokYol = '../';
$sayfaBasligi = 'Yeni İlan Ekle';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="form-kutu form-kutu-genis">
    <h1>Yeni Kayıp Eşya İlanı Ekle</h1>
    <p class="form-alt-yazi">Bulunan eşyanın bilgilerini ve varsa fotoğrafını yükleyin.</p>

    <?php if (!empty($hatalar)): ?>
        <div class="uyari uyari-hata">
            <ul>
                <?php foreach ($hatalar as $h): ?>
                    <li><?= e($h) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="add_item.php" enctype="multipart/form-data" class="dikey-form">
        <?= csrf_alan() ?>

        <div class="form-grup">
            <label for="baslik">Başlık</label>
            <input type="text" id="baslik" name="baslik" value="<?= e($baslik) ?>" required>
        </div>

        <div class="form-iki-sutun">
            <div class="form-grup">
                <label for="kategori">Kategori</label>
                <select id="kategori" name="kategori" required>
                    <option value="">Kategori Seçin</option>
                    <?php foreach (esya_kategorileri() as $kat): ?>
                        <option value="<?= e($kat) ?>" <?= $kategori === $kat ? 'selected' : '' ?>>
                            <?= e($kat) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-grup">
                <label for="bulunma_tarihi">Bulunma Tarihi</label>
                <input type="date" id="bulunma_tarihi" name="bulunma_tarihi" value="<?= e($bulunmaTarihi) ?>" required>
            </div>
        </div>

        <div class="form-grup">
            <label for="bulundugu_yer">Bulunduğu Yer</label>
            <input type="text" id="bulundugu_yer" name="bulundugu_yer" value="<?= e($bulunduguYer) ?>" required>
        </div>

        <div class="form-grup">
            <label for="aciklama">Açıklama</label>
            <textarea id="aciklama" name="aciklama" rows="4" required><?= e($aciklama) ?></textarea>
        </div>

        <div class="form-grup">
            <label for="fotograf">Eşya Fotoğrafı (JPG, JPEG, PNG, WEBP - En fazla 5 MB)</label>
            <input type="file" id="fotograf" name="fotograf" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
        </div>

        <div class="buton-grubu">
            <button type="submit" class="btn btn-birincil">İlanı Kaydet</button>
            <a href="index.php" class="btn btn-ikincil">İptal</a>
        </div>
    </form>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
