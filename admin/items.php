<?php
/**
 * Yönetici: Tüm kayıp eşyaları listeleme ve silme sayfası.
 */

require_once __DIR__ . '/../includes/auth.php';
requireAdmin('../');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/upload.php';

$pdo = db_baglan();

// Eşya silme POST işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['islem'] ?? '') === 'sil') {
    csrf_dogrula();

    $silinecekId = (int) ($_POST['id'] ?? 0);
    if ($silinecekId > 0) {
        $stmtBul = $pdo->prepare('SELECT fotograf_yolu FROM items WHERE id = ? LIMIT 1');
        $stmtBul->execute([$silinecekId]);
        $kayit = $stmtBul->fetch();

        if ($kayit) {
            $stmtSil = $pdo->prepare('DELETE FROM items WHERE id = ?');
            $stmtSil->execute([$silinecekId]);
            eski_fotografi_sil($kayit['fotograf_yolu'], dirname(__DIR__));
            mesaj_ekle('basari', 'Eşya kaydı başarıyla silindi.');
        } else {
            mesaj_ekle('hata', 'Silinecek eşya bulunamadı.');
        }
    }

    header('Location: items.php');
    exit;
}

$esyalar = $pdo->query(
    'SELECT i.*, u.ad_soyad AS olusturan_ad
     FROM items i
     INNER JOIN users u ON u.id = i.olusturan_id
     ORDER BY i.id DESC'
)->fetchAll();

$kokYol = '../';
$sayfaBasligi = 'Eşya Yönetimi';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="sayfa-baslik sayfa-baslik-esnek">
    <div>
        <h1>Eşya Yönetimi</h1>
        <p>Sistemdeki tüm kayıp eşya kayıtlarını düzenleyebilir veya silebilirsiniz.</p>
    </div>
    <div class="buton-grubu">
        <a href="add_item.php" class="btn btn-birincil">+ Yeni İlan Ekle</a>
        <a href="index.php" class="btn btn-ikincil">Panele Dön</a>
    </div>
</section>

<?php if (empty($esyalar)): ?>
    <div class="bos-durum">
        <p>Henüz kayıtlı eşya bulunmuyor.</p>
    </div>
<?php else: ?>
    <div class="tablo-kapsayici">
        <table class="veri-tablosu">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Başlık</th>
                    <th>Kategori</th>
                    <th>Bulunduğu Yer</th>
                    <th>Bulunma Tarihi</th>
                    <th>Durum</th>
                    <th>İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($esyalar as $esya): ?>
                    <?php $durumBilgi = esya_durum_bilgisi($esya['durum']); ?>
                    <tr>
                        <td>#<?= (int) $esya['id'] ?></td>
                        <td><?= e($esya['baslik']) ?></td>
                        <td><?= e($esya['kategori']) ?></td>
                        <td><?= e($esya['bulundugu_yer']) ?></td>
                        <td><?= e(tarih_bicimle($esya['bulunma_tarihi'])) ?></td>
                        <td><span class="rozet <?= e($durumBilgi['sinif']) ?>"><?= e($durumBilgi['etiket']) ?></span></td>
                        <td class="tablo-islemler">
                            <a href="item_edit.php?id=<?= (int) $esya['id'] ?>" class="btn btn-ikincil btn-kucuk">Düzenle</a>
                            <form method="post" action="items.php" class="satir-ici-form" data-onay="Bu eşyayı silmek istediğinize emin misiniz?">
                                <?= csrf_alan() ?>
                                <input type="hidden" name="islem" value="sil">
                                <input type="hidden" name="id" value="<?= (int) $esya['id'] ?>">
                                <button type="submit" class="btn btn-tehlike btn-kucuk">Sil</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
