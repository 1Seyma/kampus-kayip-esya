<?php
/**
 * Yönetici: Öğrenci taleplerini listeleme, onaylama ve reddetme sayfası.
 */

require_once __DIR__ . '/../includes/auth.php';
requireAdmin('../');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/helpers.php';

$pdo = db_baglan();

$talepler = $pdo->query(
    'SELECT c.id, c.item_id, c.aciklama_notu, c.durum AS talep_durum, c.olusturma_tarihi, c.karar_tarihi,
            i.baslik AS esya_baslik, i.durum AS esya_durum,
            u.ad_soyad AS ogrenci_ad, u.email AS ogrenci_email
     FROM claims c
     INNER JOIN items i ON i.id = c.item_id
     INNER JOIN users u ON u.id = c.user_id
     ORDER BY FIELD(c.durum, \'bekliyor\', \'onaylandi\', \'reddedildi\'), c.olusturma_tarihi DESC'
)->fetchAll();

$kokYol = '../';
$sayfaBasligi = 'Talep Yönetimi';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="sayfa-baslik sayfa-baslik-esnek">
    <div>
        <h1>Öğrenci Talepleri</h1>
        <p>Gelen talepleri inceleyip onaylayabilir veya reddedebilirsiniz. Onaylanan eşyalar otomatik olarak "Teslim Edildi" olur.</p>
    </div>
    <div class="buton-grubu">
        <a href="index.php" class="btn btn-ikincil">Panele Dön</a>
    </div>
</section>

<?php if (empty($talepler)): ?>
    <div class="bos-durum">
        <p>Henüz hiç talep bulunmamaktadır.</p>
    </div>
<?php else: ?>
    <div class="tablo-kapsayici">
        <table class="veri-tablosu">
            <thead>
                <tr>
                    <th>Eşya</th>
                    <th>Öğrenci</th>
                    <th>Açıklama Notu</th>
                    <th>Talep Durumu</th>
                    <th>Eşya Durumu</th>
                    <th>Tarih</th>
                    <th>Karar İşlemleri</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($talepler as $t): ?>
                    <?php
                    $talepBilgi = talep_durum_bilgisi($t['talep_durum']);
                    $esyaBilgi = esya_durum_bilgisi($t['esya_durum']);
                    ?>
                    <tr>
                        <td>
                            <a href="../item.php?id=<?= (int) $t['item_id'] ?>">
                                <?= e($t['esya_baslik']) ?>
                            </a>
                        </td>
                        <td>
                            <?= e($t['ogrenci_ad']) ?><br>
                            <small><?= e($t['ogrenci_email']) ?></small>
                        </td>
                        <td><?= e($t['aciklama_notu']) ?></td>
                        <td><span class="rozet <?= e($talepBilgi['sinif']) ?>"><?= e($talepBilgi['etiket']) ?></span></td>
                        <td><span class="rozet <?= e($esyaBilgi['sinif']) ?>"><?= e($esyaBilgi['etiket']) ?></span></td>
                        <td><?= e(tarih_bicimle($t['olusturma_tarihi'], true)) ?></td>
                        <td class="tablo-islemler">
                            <?php if ($t['talep_durum'] === 'bekliyor'): ?>
                                <form method="post" action="claim_action.php" class="satir-ici-form" data-onay="Bu talebi onaylayıp eşyayı teslim edildi olarak işaretlemek istiyor musunuz?">
                                    <?= csrf_alan() ?>
                                    <input type="hidden" name="claim_id" value="<?= (int) $t['id'] ?>">
                                    <input type="hidden" name="karar" value="onayla">
                                    <button type="submit" class="btn btn-basari btn-kucuk">Onayla</button>
                                </form>
                                <form method="post" action="claim_action.php" class="satir-ici-form" data-onay="Bu talebi reddetmek istediğinize emin misiniz?">
                                    <?= csrf_alan() ?>
                                    <input type="hidden" name="claim_id" value="<?= (int) $t['id'] ?>">
                                    <input type="hidden" name="karar" value="reddet">
                                    <button type="submit" class="btn btn-tehlike btn-kucuk">Reddet</button>
                                </form>
                            <?php else: ?>
                                <small>Karar: <?= e(tarih_bicimle($t['karar_tarihi'], true)) ?></small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
