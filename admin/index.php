<?php
/**
 * Yönetici paneli özet sayfası: durum sayıları ve ilan listesi.
 */

require_once __DIR__ . '/../includes/auth.php';
requireAdmin('../');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/helpers.php';

$pdo = db_baglan();

$toplamEsya = (int) $pdo->query('SELECT COUNT(*) FROM items')->fetchColumn();
$bekleyenEsya = (int) $pdo->query("SELECT COUNT(*) FROM items WHERE durum = 'bekliyor'")->fetchColumn();
$talepVarEsya = (int) $pdo->query("SELECT COUNT(*) FROM items WHERE durum = 'talep var'")->fetchColumn();
$teslimEdilenEsya = (int) $pdo->query("SELECT COUNT(*) FROM items WHERE durum = 'teslim edildi'")->fetchColumn();
$bekleyenTalep = (int) $pdo->query("SELECT COUNT(*) FROM claims WHERE durum = 'bekliyor'")->fetchColumn();

$esyalar = $pdo->query(
    'SELECT id, baslik, kategori, bulundugu_yer, bulunma_tarihi, durum
     FROM items
     ORDER BY id DESC'
)->fetchAll();

$kokYol = '../';
$sayfaBasligi = 'Yönetici Paneli';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="sayfa-baslik sayfa-baslik-esnek">
    <div>
        <h1>Yönetici Paneli</h1>
        <p>Kayıp eşyaları ve öğrenci taleplerini bu panelden yönetebilirsiniz.</p>
    </div>
    <div class="buton-grubu">
        <a href="add_item.php" class="btn btn-birincil">+ Yeni İlan Ekle</a>
        <a href="items.php" class="btn btn-ikincil">Eşya Yönetimi</a>
        <a href="claims.php" class="btn btn-ikincil">Talepleri İncele (<?= $bekleyenTalep ?>)</a>
    </div>
</section>

<section class="ozet-izgara" style="margin-bottom: 24px;">
    <div class="ozet-kart">
        <span class="ozet-sayi"><?= $toplamEsya ?></span>
        <span class="ozet-etiket">Toplam İlan</span>
    </div>
    <div class="ozet-kart">
        <span class="ozet-sayi"><?= $bekleyenEsya ?></span>
        <span class="ozet-etiket">Bekliyor</span>
    </div>
    <div class="ozet-kart ozet-uyari">
        <span class="ozet-sayi"><?= $talepVarEsya ?></span>
        <span class="ozet-etiket">Talep Var</span>
    </div>
    <div class="ozet-kart ozet-basari">
        <span class="ozet-sayi"><?= $teslimEdilenEsya ?></span>
        <span class="ozet-etiket">Teslim Edildi</span>
    </div>
    <div class="ozet-kart ozet-vurgu">
        <span class="ozet-sayi"><?= $bekleyenTalep ?></span>
        <span class="ozet-etiket">Bekleyen Talep</span>
    </div>
</section>

<section>
    <h2 style="margin-bottom: 12px;">İlan Listesi</h2>
    <?php if (empty($esyalar)): ?>
        <div class="bos-durum">
            <p>Henüz kayıtlı ilan bulunmuyor.</p>
        </div>
    <?php else: ?>
        <div class="tablo-kapsayici">
            <table class="veri-tablosu">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Eşya Adı</th>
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
                                <form method="post" action="items.php" class="satir-ici-form" data-onay="Bu ilanı silmek istediğinize emin misiniz?">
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
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
