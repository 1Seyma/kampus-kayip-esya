<?php
/**
 * Öğrencinin kendi oluşturduğu talepleri ve karar durumlarını listelediği sayfa.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

giris_zorunlu('');

if (!ogrenci_mi()) {
    mesaj_ekle('hata', 'Bu sayfa yalnızca öğrenciler içindir.');
    header('Location: index.php');
    exit;
}

$pdo = db_baglan();
$stmt = $pdo->prepare(
    'SELECT c.id, c.item_id, c.aciklama_notu, c.durum AS talep_durum, c.olusturma_tarihi, c.karar_tarihi,
            i.baslik AS esya_baslik, i.bulundugu_yer, i.durum AS esya_durum
     FROM claims c
     INNER JOIN items i ON i.id = c.item_id
     WHERE c.user_id = ?
     ORDER BY c.olusturma_tarihi DESC, c.id DESC'
);
$stmt->execute([mevcut_kullanici_id()]);
$talepler = $stmt->fetchAll();

$sayfaBasligi = 'Taleplerim';
require_once __DIR__ . '/includes/header.php';
?>

<section class="sayfa-baslik">
    <div>
        <h1>Taleplerim</h1>
        <p>Gönderdiğiniz eşya taleplerinin güncel onay durumlarını buradan takip edebilirsiniz.</p>
    </div>
</section>

<?php if (empty($talepler)): ?>
    <div class="bos-durum">
        <p>Henüz hiç eşya talebi göndermediniz.</p>
        <a href="index.php" class="btn btn-birincil">Kayıp Eşyaları İncele</a>
    </div>
<?php else: ?>
    <div class="tablo-kapsayici">
        <table class="veri-tablosu">
            <thead>
                <tr>
                    <th>Eşya</th>
                    <th>Bulunduğu Yer</th>
                    <th>Açıklama Notunuz</th>
                    <th>Talep Durumu</th>
                    <th>Eşya Durumu</th>
                    <th>Talep Tarihi</th>
                    <th>Karar Tarihi</th>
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
                            <a href="item.php?id=<?= (int) $t['item_id'] ?>">
                                <?= e($t['esya_baslik']) ?>
                            </a>
                        </td>
                        <td><?= e($t['bulundugu_yer']) ?></td>
                        <td><?= e($t['aciklama_notu']) ?></td>
                        <td><span class="rozet <?= e($talepBilgi['sinif']) ?>"><?= e($talepBilgi['etiket']) ?></span></td>
                        <td><span class="rozet <?= e($esyaBilgi['sinif']) ?>"><?= e($esyaBilgi['etiket']) ?></span></td>
                        <td><?= e(tarih_bicimle($t['olusturma_tarihi'], true)) ?></td>
                        <td><?= e(tarih_bicimle($t['karar_tarihi'], true)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
