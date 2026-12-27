<?php
/**
 * Ana sayfa: Kampüs kayıp eşya listesi, arama ve filtreleme.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = db_baglan();

// Arama ve filtre parametrelerini al
$arama = trim((string) ($_GET['q'] ?? ''));
$seciliKategori = trim((string) ($_GET['kategori'] ?? ''));
$seciliDurum = trim((string) ($_GET['durum'] ?? ''));

$kosullar = [];
$parametreler = [];

if ($arama !== '') {
    $kosullar[] = '(baslik LIKE ? OR aciklama LIKE ? OR bulundugu_yer LIKE ?)';
    $kalip = '%' . $arama . '%';
    $parametreler[] = $kalip;
    $parametreler[] = $kalip;
    $parametreler[] = $kalip;
}

if ($seciliKategori !== '') {
    $kosullar[] = 'kategori = ?';
    $parametreler[] = $seciliKategori;
}

if ($seciliDurum !== '' && in_array($seciliDurum, gecerli_esya_durumlari(), true)) {
    $kosullar[] = 'durum = ?';
    $parametreler[] = $seciliDurum;
} else {
    $seciliDurum = '';
}

$sql = 'SELECT id, baslik, kategori, aciklama, bulundugu_yer, bulunma_tarihi, fotograf_yolu, durum, olusturma_tarihi
        FROM items';

if (!empty($kosullar)) {
    $sql .= ' WHERE ' . implode(' AND ', $kosullar);
}

$sql .= ' ORDER BY bulunma_tarihi DESC, id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($parametreler);
$esyalar = $stmt->fetchAll();

// Özet istatistikler (tüm ilanlar üzerinden)
$istatistikStmt = $pdo->query("
    SELECT
        COUNT(*) AS toplam,
        SUM(CASE WHEN durum = 'bekliyor' THEN 1 ELSE 0 END) AS bekleyen,
        SUM(CASE WHEN durum = 'teslim edildi' THEN 1 ELSE 0 END) AS teslim_edilen
    FROM items
");
$istatistik = $istatistikStmt->fetch() ?: [];
$toplamIlan = (int) ($istatistik['toplam'] ?? 0);
$bekleyenIlan = (int) ($istatistik['bekleyen'] ?? 0);
$teslimEdilenIlan = (int) ($istatistik['teslim_edilen'] ?? 0);

// Hızlı kategori hapları (mevcut q ve durum parametrelerini korur)
$hizliKategoriler = [
    '' => 'Tümü',
    'Elektronik' => 'Elektronik',
    'Anahtar' => 'Anahtar',
    'Cüzdan / Çanta' => 'Cüzdan / Çanta',
    'Kırtasiye / Kitap' => 'Kırtasiye / Kitap',
    'Kimlik / Kart' => 'Kimlik / Kart',
    'Diğer' => 'Diğer',
];

$sayfaBasligi = 'Kayıp Eşyalar';
require_once __DIR__ . '/includes/header.php';
?>

<section class="sayfa-baslik hero-kart">
    <div class="hero-icerik">
        <h1>Kampüs Kayıp Eşya Listesi</h1>
        <p>Kampüste bulunan eşyaları inceleyebilir, size ait olanlar için talep oluşturabilirsiniz.</p>
    </div>
    <div class="hero-istatistikler" aria-label="İlan İstatistikleri">
        <div class="hero-stat-rozet">
            <span class="hero-stat-sayi"><?= $toplamIlan ?></span>
            <span class="hero-stat-etiket">Toplam İlan</span>
        </div>
        <div class="hero-stat-rozet">
            <span class="hero-stat-sayi"><?= $bekleyenIlan ?></span>
            <span class="hero-stat-etiket">Bekleyen</span>
        </div>
        <div class="hero-stat-rozet">
            <span class="hero-stat-sayi"><?= $teslimEdilenIlan ?></span>
            <span class="hero-stat-etiket">Teslim Edildi</span>
        </div>
    </div>
</section>

<section class="filtre-kutu">
    <form method="get" action="index.php" class="filtre-form">
        <div class="form-grup">
            <label for="q">Arama</label>
            <div class="arama-girdi-kapsayici">
                <svg class="arama-ikon" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" id="q" name="q" value="<?= e($arama) ?>" placeholder="Eşya adı, yer veya açıklama...">
            </div>
        </div>

        <div class="form-grup">
            <label for="kategori">Kategori</label>
            <select id="kategori" name="kategori">
                <option value="">Tüm Kategoriler</option>
                <?php foreach (esya_kategorileri() as $kat): ?>
                    <option value="<?= e($kat) ?>" <?= $seciliKategori === $kat ? 'selected' : '' ?>>
                        <?= e($kat) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-grup">
            <label for="durum">Durum</label>
            <select id="durum" name="durum">
                <option value="">Tüm Durumlar</option>
                <?php foreach (gecerli_esya_durumlari() as $durum): ?>
                    <?php $bilgi = esya_durum_bilgisi($durum); ?>
                    <option value="<?= e($durum) ?>" <?= $seciliDurum === $durum ? 'selected' : '' ?>>
                        <?= e($bilgi['etiket']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filtre-butonlar">
            <button type="submit" class="btn btn-birincil">Filtrele</button>
            <a href="index.php" class="btn btn-ikincil">Temizle</a>
        </div>
    </form>

    <div class="kategori-haplar" aria-label="Hızlı Kategori Filtreleri">
        <?php foreach ($hizliKategoriler as $katDeger => $katEtiket): ?>
            <?php
            $hapParametreleri = [];
            if ($arama !== '') {
                $hapParametreleri['q'] = $arama;
            }
            if ($katDeger !== '') {
                $hapParametreleri['kategori'] = $katDeger;
            }
            if ($seciliDurum !== '') {
                $hapParametreleri['durum'] = $seciliDurum;
            }
            $hapUrl = 'index.php' . (!empty($hapParametreleri) ? '?' . http_build_query($hapParametreleri) : '');
            $aktifMi = ($seciliKategori === $katDeger);
            ?>
            <a href="<?= e($hapUrl) ?>" class="kategori-hap <?= $aktifMi ? 'aktif' : '' ?>">
                <?= e($katEtiket) ?>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<?php if (empty($esyalar)): ?>
    <div class="bos-durum">
        <div class="bos-durum-ikon" aria-hidden="true">
            <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                <line x1="8" y1="11" x2="14" y2="11"></line>
            </svg>
        </div>
        <h2>Aradığınız kriterde eşya bulunamadı</h2>
        <p>Farklı bir anahtar kelime deneyebilir veya tüm filtreleri temizleyebilirsiniz.</p>
        <a href="index.php" class="btn btn-birincil">Filtreleri Temizle</a>
    </div>
<?php else: ?>
    <section class="esya-izgara">
        <?php foreach ($esyalar as $esya): ?>
            <?php $durumBilgisi = esya_durum_bilgisi($esya['durum']); ?>
            <article class="esya-kart">
                <div class="esya-gorsel">
                    <?php if (!empty($esya['fotograf_yolu'])): ?>
                        <img src="<?= e($esya['fotograf_yolu']) ?>" alt="<?= e($esya['baslik']) ?>">
                    <?php else: ?>
                        <div class="gorsel-yok">Fotoğraf Yok</div>
                    <?php endif; ?>
                    <span class="rozet <?= e($durumBilgisi['sinif']) ?>">
                        <?= e($durumBilgisi['etiket']) ?>
                    </span>
                </div>

                <div class="esya-govde">
                    <span class="esya-kategori"><?= e($esya['kategori']) ?></span>
                    <h2><?= e($esya['baslik']) ?></h2>
                    <p class="esya-meta">
                        <svg class="meta-ikon" xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                            <circle cx="12" cy="10" r="3"></circle>
                        </svg>
                        <span><strong>Bulunduğu Yer:</strong> <?= e($esya['bulundugu_yer']) ?></span>
                    </p>
                    <p class="esya-meta">
                        <svg class="meta-ikon" xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        <span><strong>Bulunma Tarihi:</strong> <?= e(tarih_bicimle($esya['bulunma_tarihi'])) ?></span>
                    </p>

                    <div class="esya-alt">
                        <a href="item.php?id=<?= (int) $esya['id'] ?>" class="btn btn-birincil btn-tam">
                            Detayı Gör
                        </a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
