<?php
/**
 * Eşya detay sayfası (item.php) ve öğrenci "Bu benim" talep gönderme işlemi.
 * Öğrenci talep gönderdiğinde eşya durumu 'talep var' olur; asla 'teslim edildi' olmaz.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';

oturum_baslat();

$esyaId = (int) ($_GET['id'] ?? 0);
if ($esyaId <= 0) {
    mesaj_ekle('hata', 'Geçersiz eşya numarası.');
    header('Location: index.php');
    exit;
}

$pdo = db_baglan();

$stmt = $pdo->prepare(
    'SELECT i.*, u.ad_soyad AS olusturan_ad
     FROM items i
     INNER JOIN users u ON u.id = i.olusturan_id
     WHERE i.id = ?
     LIMIT 1'
);
$stmt->execute([$esyaId]);
$esya = $stmt->fetch();

if (!$esya) {
    mesaj_ekle('hata', 'Aradığınız kayıp eşya bulunamadı.');
    header('Location: index.php');
    exit;
}

$hatalar = [];
$aciklamaNotu = '';

// Öğrencinin bu eşya için açık (bekliyor) talebi var mı önceden kontrol et
$acikTalebiVar = false;
if (ogrenci_mi()) {
    $stmtAcik = $pdo->prepare(
        "SELECT id FROM claims WHERE item_id = ? AND user_id = ? AND durum = 'bekliyor' LIMIT 1"
    );
    $stmtAcik->execute([$esyaId, mevcut_kullanici_id()]);
    $acikTalebiVar = (bool) $stmtAcik->fetch();
}

// Öğrenci "Bu benim" talep gönderme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();
    giris_zorunlu('');

    if (!ogrenci_mi()) {
        mesaj_ekle('hata', 'Yalnızca öğrenci hesapları eşya talebi oluşturabilir.');
        header('Location: item.php?id=' . $esyaId);
        exit;
    }

    if ($esya['durum'] === 'teslim edildi') {
        $hatalar[] = 'Bu eşya zaten sahibine teslim edildiği için talep oluşturulamaz.';
    }

    if ($acikTalebiVar) {
        $hatalar[] = 'Bu eşya için zaten incelenmekte olan açık bir talebiniz bulunmaktadır.';
    }

    $aciklamaNotu = trim((string) ($_POST['aciklama_notu'] ?? ''));
    if (mb_strlen($aciklamaNotu, 'UTF-8') < 10) {
        $hatalar[] = 'Lütfen eşyanın size ait olduğunu açıklayan en az 10 karakterlik bir not yazın.';
    }

    $kullaniciId = mevcut_kullanici_id();

    if (empty($hatalar)) {
        try {
            $pdo->beginTransaction();

            // 1. Talebi 'bekliyor' durumunda oluştur
            $stmtTalep = $pdo->prepare(
                "INSERT INTO claims (item_id, user_id, aciklama_notu, durum) VALUES (?, ?, ?, 'bekliyor')"
            );
            $stmtTalep->execute([$esyaId, $kullaniciId, $aciklamaNotu]);

            // 2. Eşya durumunu 'talep var' yap (asla 'teslim edildi' yapma!)
            $stmtGuncelle = $pdo->prepare(
                "UPDATE items SET durum = 'talep var' WHERE id = ? AND durum <> 'teslim edildi'"
            );
            $stmtGuncelle->execute([$esyaId]);

            $pdo->commit();

            mesaj_ekle('basari', 'Talebiniz başarıyla gönderildi. Yönetici onayından sonra sizinle iletişime geçilecektir.');
            header('Location: item.php?id=' . $esyaId);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $hatalar[] = 'Talep kaydedilirken beklenmeyen bir hata oluştu.';
        }
    }
}

$hassasEsyaMi = ($esya['kategori'] === 'Kimlik / Kart') || (mb_stripos($esya['baslik'], 'kimlik', 0, 'UTF-8') !== false);
$durumBilgisi = esya_durum_bilgisi($esya['durum']);
$sayfaBasligi = $esya['baslik'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="geri-don">
    <a href="index.php">&larr; Tüm Kayıp Eşyalara Dön</a>
</div>

<section class="detay-duzen">
    <div class="detay-gorsel">
        <?php if (!empty($esya['fotograf_yolu'])): ?>
            <img src="<?= e($esya['fotograf_yolu']) ?>" alt="<?= e($esya['baslik']) ?>">
        <?php else: ?>
            <div class="gorsel-yok gorsel-yok-buyuk">Fotoğraf Eklenmemiş</div>
        <?php endif; ?>
    </div>

    <div class="detay-bilgi">
        <div class="detay-ust">
            <span class="esya-kategori"><?= e($esya['kategori']) ?></span>
            <span class="rozet <?= e($durumBilgisi['sinif']) ?>"><?= e($durumBilgisi['etiket']) ?></span>
        </div>

        <h1><?= e($esya['baslik']) ?></h1>

        <dl class="bilgi-listesi">
            <dt>Bulunduğu Yer</dt>
            <dd><?= e($esya['bulundugu_yer']) ?></dd>

            <dt>Bulunma Tarihi</dt>
            <dd><?= e(tarih_bicimle($esya['bulunma_tarihi'])) ?></dd>

            <dt>Kayıt Tarihi</dt>
            <dd><?= e(tarih_bicimle($esya['olusturma_tarihi'], true)) ?></dd>

            <dt>Açıklama</dt>
            <dd><?= nl2br(e($esya['aciklama'])) ?></dd>
        </dl>

        <hr class="ayrac">

        <h2>Bu Eşya Size mi Ait?</h2>

        <?php if (!empty($hatalar)): ?>
            <div class="uyari uyari-hata">
                <ul>
                    <?php foreach ($hatalar as $h): ?>
                        <li><?= e($h) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($esya['durum'] === 'teslim edildi'): ?>
            <div class="uyari uyari-bilgi">
                Bu eşya yönetici onayı ile sahibine teslim edilmiştir. Yeni talep oluşturulamaz.
            </div>
        <?php elseif (!giris_yapti_mi()): ?>
            <div class="uyari uyari-bilgi">
                "Bu benim" talebi göndermek için <a href="login.php">giriş yapmanız</a> veya <a href="register.php">öğrenci kaydı oluşturmanız</a> gerekir.
            </div>
        <?php elseif (ogrenci_mi()): ?>
            <?php if ($acikTalebiVar): ?>
                <div class="uyari uyari-bilgi">
                    Bu eşya için zaten incelenmekte olan bir talebiniz bulunmaktadır. Durumu <a href="my_claims.php">Taleplerim</a> sayfasından takip edebilirsiniz.
                </div>
            <?php else: ?>
                <?php if ($hassasEsyaMi): ?>
                    <div class="uyari uyari-bilgi">
                        <strong>Hassas Eşya Hatırlatması:</strong> Öğrenci kimlik kartı gibi hassas eşyalarda teslim doğrulaması için lütfen kartın fakülte/bölüm bilgisi veya kart üzerindeki ayırt edici detayı talep notunuzda belirtin.
                    </div>
                <?php endif; ?>

                <form method="post" action="item.php?id=<?= (int) $esya['id'] ?>" class="dikey-form">
                    <?= csrf_alan() ?>

                    <div class="form-grup">
                        <label for="aciklama_notu">Sahiplik Açıklama Notu</label>
                        <textarea id="aciklama_notu" name="aciklama_notu" rows="4" required
                                  placeholder="Eşyanın size ait olduğunu kanıtlayan ayırt edici detayları (renk, içerik, kaybettiğiniz saat vb.) yazın..."><?= e($aciklamaNotu) ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-birincil">Bu benim</button>
                </form>
            <?php endif; ?>
        <?php else: ?>
            <div class="uyari uyari-bilgi">
                Yönetici hesabıyla talep oluşturamazsınız. Talepleri yönetmek için <a href="admin/claims.php">Talepler</a> sayfasını kullanın.
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
