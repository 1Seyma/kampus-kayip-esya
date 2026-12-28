<?php
/**
 * Mevcut items tablosuna zarar vermeden (TRUNCATE/DROP yapmadan)
 * 10 adet gerçekçi kampüs kayıp eşya ilanı ekleyen idempotent betik.
 *
 * Kullanım: php seed_extra_items.php
 */

require_once __DIR__ . '/config/db.php';

$pdo = db_baglan();

if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
}

try {
    $pdo->beginTransaction();

    // Mevcut users tablosundan yönetici veya öğrenci ID'si al
    $yoneticiId = $pdo->query("SELECT id FROM users WHERE rol = 'yonetici' ORDER BY id ASC LIMIT 1")->fetchColumn();
    $ogrenciId = $pdo->query("SELECT id FROM users WHERE rol = 'ogrenci' ORDER BY id ASC LIMIT 1")->fetchColumn();

    $olusturanId = $yoneticiId ?: $ogrenciId;
    if (!$olusturanId) {
        $pdo->rollBack();
        exit("Hata: users tablosunda hiç kullanıcı bulunamadı. Önce seed.php çalıştırın veya bir kullanıcı oluşturun.\n");
    }
    $olusturanId = (int) $olusturanId;
    $talepEdenOgrenciId = $ogrenciId ? (int) $ogrenciId : $olusturanId;

    $yil = date('Y');

    // 10 adet gerçekçi kampüs kayıp eşya ilanı (kategoriler ve durumlar şemayla birebir uyumlu)
    $ekEsyalar = [
        [
            'baslik' => 'Casio Bilimsel Hesap Makinesi',
            'kategori' => 'Elektronik',
            'aciklama' => 'Mühendislik Fakültesi Z-12 amfisinde sıra üzerinde unutulmuş siyah kapaklı bilimsel hesap makinesi.',
            'bulundugu_yer' => 'Mühendislik Fakültesi Z-12',
            'bulunma_tarihi' => $yil . '-11-04',
            'durum' => 'bekliyor',
        ],
        [
            'baslik' => 'Gri Çelik Termos (500 ml)',
            'kategori' => 'Kişisel Eşya',
            'aciklama' => 'Merkez Kütüphane sessiz çalışma salonu girişindeki dolapların yanında bulundu.',
            'bulundugu_yer' => 'Merkez Kütüphane',
            'bulunma_tarihi' => $yil . '-11-05',
            'durum' => 'talep var',
            'talep_notu' => 'Sessiz salon girişindeki dolapta unutmuşum. Kapağında ufak bir çizik var, benim termosum.',
        ],
        [
            'baslik' => 'Kahverengi Deri Kartlık',
            'kategori' => 'Cüzdan / Çanta',
            'aciklama' => 'Öğrenci İşleri önündeki bankta bulundu. İçinde banka kartı ve ulaşım kartı mevcut.',
            'bulundugu_yer' => 'Öğrenci İşleri Önü',
            'bulunma_tarihi' => $yil . '-11-05',
            'durum' => 'teslim edildi',
            'talep_notu' => 'Öğrenci İşleri önündeki bankta düşürdüğüm kartlık, içinde banka ve ulaşım kartım vardı. Aldım, teşekkürler.',
        ],
        [
            'baslik' => 'KYK Yurt ve Oda Anahtarlığı',
            'kategori' => 'Anahtar',
            'aciklama' => 'Spor Salonu soyunma odası koridorunda bulundu. Mavi plastik etiketli iki adet anahtar içeriyor.',
            'bulundugu_yer' => 'Kapalı Spor Salonu',
            'bulunma_tarihi' => $yil . '-11-06',
            'durum' => 'bekliyor',
        ],
        [
            'baslik' => 'Lineer Cebir Ders Kitabı',
            'kategori' => 'Kırtasiye / Kitap',
            'aciklama' => 'Fen-Edebiyat Fakültesi kantin masasında unutulmuş, içinde sarı fosforlu işaretlemeler bulunan kitap.',
            'bulundugu_yer' => 'Fen-Edebiyat Kantini',
            'bulunma_tarihi' => $yil . '-11-07',
            'durum' => 'bekliyor',
        ],
        [
            'baslik' => 'Lacivert Kapüşonlu Sweatshirt',
            'kategori' => 'Giyim / Aksesuar',
            'aciklama' => 'Konferans Salonu arka koltuklarında bırakılmış M beden lacivert fermuarlı sweatshirt.',
            'bulundugu_yer' => 'Merkez Konferans Salonu',
            'bulunma_tarihi' => $yil . '-11-08',
            'durum' => 'talep var',
            'talep_notu' => 'Konferansta arka sırada unutmuşum, M beden lacivert fermuarlı olan benimki.',
        ],
        [
            'baslik' => 'USB-C Şarj Adaptörü ve Kablosu',
            'kategori' => 'Elektronik',
            'aciklama' => 'Bilgisayar Laboratuvarı 3. masada prizde takılı halde bulundu. Beyaz renkli hızlı şarj adaptörü.',
            'bulundugu_yer' => 'Bilgisayar Laboratuvarı',
            'bulunma_tarihi' => $yil . '-11-09',
            'durum' => 'bekliyor',
        ],
        [
            'baslik' => 'Siyah Çerçeveli Numaralı Gözlük',
            'kategori' => 'Giyim / Aksesuar',
            'aciklama' => 'İİBF 205 nolu derslikte kürsü yakınında gri bez kılıfıyla birlikte bulundu.',
            'bulundugu_yer' => 'İİBF 205 Nolu Derslik',
            'bulunma_tarihi' => $yil . '-11-10',
            'durum' => 'teslim edildi',
            'talep_notu' => '205’te dersten sonra kürsünün yanında kalmış, gri bez kılıfıyla birlikte teslim aldım.',
        ],
        [
            'baslik' => 'Kampüs Bisiklet Kilidi Anahtarı',
            'kategori' => 'Anahtar',
            'aciklama' => 'Ana kapı bisiklet park alanında yerde bulundu. Üzerinde küçük kırmızı ip bağlı.',
            'bulundugu_yer' => 'Ana Kapı Bisiklet Parkı',
            'bulunma_tarihi' => $yil . '-11-11',
            'durum' => 'bekliyor',
        ],
        [
            'baslik' => 'Şeffaf Katlanır Şemsiye',
            'kategori' => 'Diğer',
            'aciklama' => 'Rektörlük binası girişindeki şemsiyelikte unutulmuş otomatik açılır şeffaf şemsiye.',
            'bulundugu_yer' => 'Rektörlük Girişi',
            'bulunma_tarihi' => $yil . '-11-12',
            'durum' => 'talep var',
            'talep_notu' => 'Rektörlük girişindeki şemsiyeliğe bırakıp çıkmışım, otomatik açılan şeffaf olan benimki.',
        ],
    ];

    $stmtKontrol = $pdo->prepare(
        'SELECT id FROM items WHERE baslik = ? AND bulundugu_yer = ? AND bulunma_tarihi = ? LIMIT 1'
    );
    $stmtEkle = $pdo->prepare(
        'INSERT INTO items (baslik, kategori, aciklama, bulundugu_yer, bulunma_tarihi, fotograf_yolu, durum, olusturan_id)
         VALUES (?, ?, ?, ?, ?, NULL, ?, ?)'
    );
    $stmtTalepKontrol = $pdo->prepare(
        'SELECT id FROM claims WHERE item_id = ? AND user_id = ? AND durum = ? LIMIT 1'
    );
    $stmtTalepEkle = $pdo->prepare(
        'INSERT INTO claims (item_id, user_id, aciklama_notu, durum, karar_tarihi)
         VALUES (?, ?, ?, ?, ?)'
    );

    $eklenenSayisi = 0;
    $atlananSayisi = 0;

    foreach ($ekEsyalar as $esya) {
        $stmtKontrol->execute([$esya['baslik'], $esya['bulundugu_yer'], $esya['bulunma_tarihi']]);
        $mevcutId = $stmtKontrol->fetchColumn();

        if ($mevcutId) {
            $atlananSayisi++;
            $esyaId = (int) $mevcutId;
        } else {
            $stmtEkle->execute([
                $esya['baslik'],
                $esya['kategori'],
                $esya['aciklama'],
                $esya['bulundugu_yer'],
                $esya['bulunma_tarihi'],
                $esya['durum'],
                $olusturanId,
            ]);
            $esyaId = (int) $pdo->lastInsertId();
            $eklenenSayisi++;
        }

        // 'talep var' veya 'teslim edildi' durumundaki ilanlar için tutarlı talep kaydı ekle
        if ($esya['durum'] === 'talep var') {
            $stmtTalepKontrol->execute([$esyaId, $talepEdenOgrenciId, 'bekliyor']);
            if (!$stmtTalepKontrol->fetchColumn()) {
                $stmtTalepEkle->execute([
                    $esyaId,
                    $talepEdenOgrenciId,
                    $esya['talep_notu'],
                    'bekliyor',
                    null,
                ]);
            }
        } elseif ($esya['durum'] === 'teslim edildi') {
            $stmtTalepKontrol->execute([$esyaId, $talepEdenOgrenciId, 'onaylandi']);
            if (!$stmtTalepKontrol->fetchColumn()) {
                $stmtTalepEkle->execute([
                    $esyaId,
                    $talepEdenOgrenciId,
                    $esya['talep_notu'],
                    'onaylandi',
                    date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    $pdo->commit();

    echo "İşlem tamamlandı.\n";
    echo "Yeni eklenen ilan sayısı: {$eklenenSayisi}\n";
    echo "Mevcut olduğu için atlanan ilan sayısı: {$atlananSayisi}\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo 'İlanlar eklenirken hata oluştu: ' . $e->getMessage() . "\n";
}
