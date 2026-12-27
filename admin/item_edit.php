<?php
/**
 * Yönetici: Mevcut kayıp eşyayı düzenleme sayfası.
 */

require_once __DIR__ . '/../includes/auth.php';
requireAdmin('../');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/upload.php';

$esyaId = (int) ($_GET['id'] ?? 0);
if ($esyaId <= 0) {
    mesaj_ekle('hata', 'Geçersiz eşya numarası.');
    header('Location: items.php');
    exit;
}

$pdo = db_baglan();
$stmt = $pdo->prepare('SELECT * FROM items WHERE id = ? LIMIT 1');
$stmt->execute([$esyaId]);
$esya = $stmt->fetch();

if (!$esya) {
    mesaj_ekle('hata', 'Düzenlenecek eşya bulunamadı.');
    header('Location: items.php');
    exit;
}

$hatalar = [];
$baslik = $esya['baslik'];
$kategori = $esya['kategori'];
$aciklama = $esya['aciklama'];
$bulunduguYer = $esya['bulundugu_yer'];
$bulunmaTarihi = $esya['bulunma_tarihi'];
$durum = $esya['durum'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();

    $baslik = trim((string) ($_POST['baslik'] ?? ''));
    $kategori = trim((string) ($_POST['kategori'] ?? ''));
    $aciklama = trim((string) ($_POST['aciklama'] ?? ''));
    $bulunduguYer = trim((string) ($_POST['bulundugu_yer'] ?? ''));
    $bulunmaTarihi = trim((string) ($_POST['bulunma_tarihi'] ?? ''));
    $durum = trim((string) ($_POST['durum'] ?? ''));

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

    if (!in_array($durum, gecerli_esya_durumlari(), true)) {
        $hatalar[] = 'Geçersiz eşya durumu seçildi.';
    }

    $yeniFotografYolu = $esya['fotograf_yolu'];
    if (empty($hatalar) && isset($_FILES['fotograf']) && $_FILES['fotograf']['error'] !== UPLOAD_ERR_NO_FILE) {
        $yukleme = fotograf_yukle($_FILES['fotograf'], dirname(__DIR__));
        if (!$yukleme['basarili']) {
            $hatalar[] = $yukleme['hata'];
        } elseif ($yukleme['yol'] !== null) {
            eski_fotografi_sil($esya['fotograf_yolu'], dirname(__DIR__));
            $yeniFotografYolu = $yukleme['yol'];
        }
    }

    if (empty($hatalar)) {
        $stmtGuncelle = $pdo->prepare(
            'UPDATE items
             SET baslik = ?, kategori = ?, aciklama = ?, bulundugu_yer = ?, bulunma_tarihi = ?, fotograf_yolu = ?, durum = ?
             WHERE id = ?'
        );
        $stmtGuncelle->execute([
            $baslik,
            $kategori,
            $aciklama,
            $bulunduguYer,
            $bulunmaTarihi,
            $yeniFotografYolu,
            $durum,
            $esyaId,
        ]);

        mesaj_ekle('basari', 'Eşya bilgileri başarıyla güncellendi.');
        header('Location: items.php');
        exit;
    }
}

$kokYol = '../';
$sayfaBasligi = 'Eşya Düzenle';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="form-kutu form-kutu-genis">
    <h1>Eşya Düzenle (#<?= (int) $esya['id'] ?>)</h1>

    <?php if (!empty($hatalar)): ?>
        <div class="uyari uyari-hata">
            <ul>
                <?php foreach ($hatalar as $h): ?>
                    <li><?= e($h) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="item_edit.php?id=<?= (int) $esya['id'] ?>" enctype="multipart/form-data" class="dikey-form">
        <?= csrf_alan() ?>

        <div class="form-grup">
            <label for="baslik">Eşya Başlığı</label>
            <input type="text" id="baslik" name="baslik" value="<?= e($baslik) ?>" required>
        </div>

        <div class="form-iki-sutun">
            <div class="form-grup">
                <label for="kategori">Kategori</label>
                <select id="kategori" name="kategori" required>
                    <?php foreach (esya_kategorileri() as $kat): ?>
                        <option value="<?= e($kat) ?>" <?= $kategori === $kat ? 'selected' : '' ?>>
                            <?= e($kat) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-grup">
                <label for="durum">Eşya Durumu</label>
                <select id="durum" name="durum" required>
                    <?php foreach (gecerli_esya_durumlari() as $d): ?>
                        <?php $bilgi = esya_durum_bilgisi($d); ?>
                        <option value="<?= e($d) ?>" <?= $durum === $d ? 'selected' : '' ?>>
                            <?= e($bilgi['etiket']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-iki-sutun">
            <div class="form-grup">
                <label for="bulundugu_yer">Bulunduğu Yer</label>
                <input type="text" id="bulundugu_yer" name="bulundugu_yer" value="<?= e($bulunduguYer) ?>" required>
            </div>

            <div class="form-grup">
                <label for="bulunma_tarihi">Bulunma Tarihi</label>
                <input type="date" id="bulunma_tarihi" name="bulunma_tarihi" value="<?= e($bulunmaTarihi) ?>" required>
            </div>
        </div>

        <div class="form-grup">
            <label for="aciklama">Açıklama</label>
            <textarea id="aciklama" name="aciklama" rows="4" required><?= e($aciklama) ?></textarea>
        </div>

        <?php if (!empty($esya['fotograf_yolu'])): ?>
            <div class="form-grup">
                <label>Mevcut Fotoğraf</label>
                <img src="../<?= e($esya['fotograf_yolu']) ?>" alt="<?= e($esya['baslik']) ?>" class="onizleme-kucuk">
            </div>
        <?php endif; ?>

        <div class="form-grup">
            <label for="fotograf">Yeni Fotoğraf Yükle (İsteğe bağlı, JPG/JPEG/PNG/WEBP - En fazla 5 MB)</label>
            <input type="file" id="fotograf" name="fotograf" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
        </div>

        <div class="buton-grubu">
            <button type="submit" class="btn btn-birincil">Değişiklikleri Kaydet</button>
            <a href="items.php" class="btn btn-ikincil">İptal</a>
        </div>
    </form>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
