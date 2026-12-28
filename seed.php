<?php
/**
 * Örnek başlangıç verilerini (yönetici, öğrenci, eşya ve talep) veritabanına ekler.
 * Tarayıcıdan veya komut satırından (php seed.php) çalıştırılabilir.
 */

require_once __DIR__ . '/config/db.php';

$pdo = db_baglan();

header('Content-Type: text/plain; charset=utf-8');

try {
    $pdo->beginTransaction();

    // Mevcut kullanıcı yoksa örnek yönetici ve öğrenci ekle
    $kullanicilar = [
        [
            'ad_soyad' => 'Güvenlik Amiri Orhan Bey',
            'email' => 'yonetici@kampus.edu.tr',
            'sifre' => 'Yonetici123!',
            'rol' => 'yonetici',
        ],
        [
            'ad_soyad' => 'Ayşe Yılmaz',
            'email' => 'ayse.yilmaz@ogrenci.edu.tr',
            'sifre' => 'Ogrenci123!',
            'rol' => 'ogrenci',
        ],
        [
            'ad_soyad' => 'Mehmet Demir',
            'email' => 'mehmet.demir@ogrenci.edu.tr',
            'sifre' => 'Ogrenci123!',
            'rol' => 'ogrenci',
        ],
    ];

    $kullaniciIds = [];
    $stmtKontrol = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $stmtEkle = $pdo->prepare(
        'INSERT INTO users (ad_soyad, email, sifre_hash, rol) VALUES (?, ?, ?, ?)'
    );

    foreach ($kullanicilar as $k) {
        $stmtKontrol->execute([$k['email']]);
        $mevcut = $stmtKontrol->fetch();
        if ($mevcut) {
            $kullaniciIds[$k['email']] = (int) $mevcut['id'];
        } else {
            $hash = password_hash($k['sifre'], PASSWORD_DEFAULT);
            $stmtEkle->execute([$k['ad_soyad'], $k['email'], $hash, $k['rol']]);
            $kullaniciIds[$k['email']] = (int) $pdo->lastInsertId();
        }
    }

    $yoneticiId = $kullaniciIds['yonetici@kampus.edu.tr'];
    $ogrenci1Id = $kullaniciIds['ayse.yilmaz@ogrenci.edu.tr'];
    $ogrenci2Id = $kullaniciIds['mehmet.demir@ogrenci.edu.tr'];

    $yil = date('Y');

    // Müşteri kartındaki içerikle uyumlu örnek kayıp eşyalar
    $esyalar = [
        [
            'baslik' => 'Siyah sırt çantası',
            'kategori' => 'Cüzdan / Çanta',
            'aciklama' => 'Kütüphane 2. kat çalışma masalarının yanında bulundu. Ön gözünde küçük bir anahtarlık asılı.',
            'bulundugu_yer' => 'Kütüphane 2. kat',
            'bulunma_tarihi' => $yil . '-11-02',
            'fotograf_yolu' => 'uploads/ornek-sirt-cantasi.svg',
            'durum' => 'bekliyor',
        ],
        [
            'baslik' => 'AirPods kutusu',
            'kategori' => 'Elektronik',
            'aciklama' => 'Yemekhane çıkışındaki oturma alanında bulundu. Beyaz renkli ve şeffaf koruyucu kılıflı.',
            'bulundugu_yer' => 'Yemekhane',
            'bulunma_tarihi' => $yil . '-11-03',
            'fotograf_yolu' => 'uploads/ornek-airpods-kutusu.svg',
            'durum' => 'talep var',
        ],
        [
            'baslik' => 'Öğrenci kimlik kartı',
            'kategori' => 'Kimlik / Kart',
            'aciklama' => 'Otopark bariyeri yakınında bulundu. Mavi kart koruyucu içinde öğrenci kimlik kartı.',
            'bulundugu_yer' => 'Otopark',
            'bulunma_tarihi' => $yil . '-11-03',
            'fotograf_yolu' => 'uploads/ornek-kimlik-karti.svg',
            'durum' => 'teslim edildi',
        ],
    ];

    $stmtEsyaKontrol = $pdo->prepare(
        'SELECT id, durum, fotograf_yolu FROM items WHERE baslik = ? AND bulundugu_yer = ? AND bulunma_tarihi = ? LIMIT 1'
    );
    $stmtEsyaEkle = $pdo->prepare(
        'INSERT INTO items (baslik, kategori, aciklama, bulundugu_yer, bulunma_tarihi, fotograf_yolu, durum, olusturan_id)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmtFotoGuncelle = $pdo->prepare(
        'UPDATE items SET fotograf_yolu = ? WHERE id = ? AND (fotograf_yolu IS NULL OR fotograf_yolu = \'\')'
    );

    $esyaIds = [];
    foreach ($esyalar as $e) {
        $stmtEsyaKontrol->execute([$e['baslik'], $e['bulundugu_yer'], $e['bulunma_tarihi']]);
        $mevcutEsya = $stmtEsyaKontrol->fetch();

        if ($mevcutEsya) {
            $esyaIds[$e['baslik']] = (int) $mevcutEsya['id'];
            $stmtFotoGuncelle->execute([$e['fotograf_yolu'], $esyaIds[$e['baslik']]]);
        } else {
            $stmtEsyaEkle->execute([
                $e['baslik'],
                $e['kategori'],
                $e['aciklama'],
                $e['bulundugu_yer'],
                $e['bulunma_tarihi'],
                $e['fotograf_yolu'],
                $e['durum'],
                $yoneticiId,
            ]);
            $esyaIds[$e['baslik']] = (int) $pdo->lastInsertId();
        }
    }

    // Örnek talepler (tekrar çalıştırmada çoğaltmayı önlemek için kontrol edilir)
    $talepler = [
        [
            'item_id' => $esyaIds['AirPods kutusu'],
            'user_id' => $ogrenci1Id,
            'aciklama_notu' => 'Öğle yemeğinden sonra yemekhanede düşürmüşüm, şeffaf kılıfı vardı. Gerekirse telefonumdan bağlantısını da gösterebilirim.',
            'durum' => 'bekliyor',
            'karar_tarihi' => null,
        ],
        [
            'item_id' => $esyaIds['Öğrenci kimlik kartı'],
            'user_id' => $ogrenci2Id,
            'aciklama_notu' => 'Otopark çıkışında düşmüş, mavi kart koruyuculu olan benim kimliğim. Danışmadan teslim aldım.',
            'durum' => 'onaylandi',
            'karar_tarihi' => $yil . '-11-03 16:30:00',
        ],
    ];

    $stmtTalepKontrol = $pdo->prepare(
        'SELECT id FROM claims WHERE item_id = ? AND user_id = ? AND durum = ? LIMIT 1'
    );
    $stmtTalepEkle = $pdo->prepare(
        'INSERT INTO claims (item_id, user_id, aciklama_notu, durum, karar_tarihi)
         VALUES (?, ?, ?, ?, ?)'
    );

    foreach ($talepler as $t) {
        $stmtTalepKontrol->execute([$t['item_id'], $t['user_id'], $t['durum']]);
        if (!$stmtTalepKontrol->fetch()) {
            $stmtTalepEkle->execute([
                $t['item_id'],
                $t['user_id'],
                $t['aciklama_notu'],
                $t['durum'],
                $t['karar_tarihi'],
            ]);
        }
    }

    // Onaylanmış talebi olan eşyanın durumu mutlaka 'teslim edildi' kalsın
    $stmtTeslimKoruma = $pdo->prepare(
        "UPDATE items SET durum = 'teslim edildi' WHERE id = ?"
    );
    $stmtTeslimKoruma->execute([$esyaIds['Öğrenci kimlik kartı']]);

    $pdo->commit();

    echo "Başlangıç verileri başarıyla yüklendi.\n\n";
    echo "Test Hesapları:\n";
    echo "- Yönetici: yonetici@kampus.edu.tr / Yonetici123!\n";
    echo "- Öğrenci 1: ayse.yilmaz@ogrenci.edu.tr / Ogrenci123!\n";
    echo "- Öğrenci 2: mehmet.demir@ogrenci.edu.tr / Ogrenci123!\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo 'Örnek veriler yüklenirken hata oluştu: ' . $e->getMessage() . "\n";
}
