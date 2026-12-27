<?php
/**
 * Güvenli fotoğraf yükleme modülü.
 * Uzantı, finfo ile gerçek MIME tipi, dosya boyutu ve rastgele dosya adı kontrollerini uygular.
 */

define('MAKS_FOTOGRAF_BOYUTU', 5 * 1024 * 1024); // 5 MB

/**
 * Yüklenen fotoğrafı doğrular ve güvenli bir adla hedef klasöre kaydeder.
 *
 * @return array{basarili: bool, yol: ?string, hata: ?string}
 */
function fotograf_yukle(array $dosya, string $kokDizin): array
{
    if (!isset($dosya['error']) || $dosya['error'] === UPLOAD_ERR_NO_FILE) {
        return ['basarili' => true, 'yol' => null, 'hata' => null];
    }

    if ($dosya['error'] !== UPLOAD_ERR_OK) {
        return [
            'basarili' => false,
            'yol' => null,
            'hata' => 'Fotoğraf yüklenirken bir hata oluştu. Lütfen tekrar deneyin.',
        ];
    }

    if (empty($dosya['tmp_name']) || !is_uploaded_file($dosya['tmp_name'])) {
        return [
            'basarili' => false,
            'yol' => null,
            'hata' => 'Geçersiz dosya yükleme isteği.',
        ];
    }

    if (($dosya['size'] ?? 0) <= 0 || $dosya['size'] > MAKS_FOTOGRAF_BOYUTU) {
        return [
            'basarili' => false,
            'yol' => null,
            'hata' => 'Fotoğraf boyutu en fazla 5 MB olabilir.',
        ];
    }

    // Uzantı kontrolü
    $orijinalAd = $dosya['name'] ?? '';
    $uzanti = strtolower(pathinfo($orijinalAd, PATHINFO_EXTENSION));
    $izinliUzantilar = ['jpg', 'jpeg', 'png', 'webp'];

    if (!in_array($uzanti, $izinliUzantilar, true)) {
        return [
            'basarili' => false,
            'yol' => null,
            'hata' => 'Yalnızca JPG, JPEG, PNG ve WEBP formatında fotoğraf yükleyebilirsiniz.',
        ];
    }

    // finfo ile dosya içeriğinden gerçek MIME tipini kontrol et (fileinfo kapalıysa getimagesize yedeği)
    $mimeTipi = false;
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $mimeTipi = finfo_file($finfo, $dosya['tmp_name']);
            finfo_close($finfo);
        }
    } else {
        $gorselBilgi = @getimagesize($dosya['tmp_name']);
        if (is_array($gorselBilgi) && !empty($gorselBilgi['mime'])) {
            $mimeTipi = $gorselBilgi['mime'];
        }
    }

    if ($mimeTipi === false) {
        return [
            'basarili' => false,
            'yol' => null,
            'hata' => 'Dosya tipi doğrulaması yapılamadı. Lütfen geçerli bir görsel yükleyin.',
        ];
    }

    $mimeUzantiHaritasi = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
    ];

    if (!isset($mimeUzantiHaritasi[$mimeTipi]) || !in_array($uzanti, $mimeUzantiHaritasi[$mimeTipi], true)) {
        return [
            'basarili' => false,
            'yol' => null,
            'hata' => 'Dosya içeriği izin verilen fotoğraf formatlarıyla (JPG, JPEG, PNG, WEBP) uyuşmuyor.',
        ];
    }

    $yuklemeKlasoru = rtrim($kokDizin, '/\\') . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($yuklemeKlasoru) && !mkdir($yuklemeKlasoru, 0755, true)) {
        return [
            'basarili' => false,
            'yol' => null,
            'hata' => 'Yükleme klasörü oluşturulamadı.',
        ];
    }

    // uploads/ içinde PHP çalıştırmayı engelleyen .htaccess yoksa oluştur
    $htaccessYolu = $yuklemeKlasoru . DIRECTORY_SEPARATOR . '.htaccess';
    if (!is_file($htaccessYolu)) {
        $htaccessIcerik = "Options -Indexes -ExecCGI\n"
            . "<IfModule mod_php.c>\n    php_flag engine off\n</IfModule>\n"
            . "<IfModule mod_php8.c>\n    php_flag engine off\n</IfModule>\n"
            . "<FilesMatch \"\\.(php|phtml|php3|php4|php5|php7|php8|phar|pl|py|jsp|asp|sh|cgi)$\">\n"
            . "    Require all denied\n</FilesMatch>\n";
        @file_put_contents($htaccessYolu, $htaccessIcerik);
    }

    // Rastgele güvenli dosya adı üret
    $yeniAd = bin2hex(random_bytes(16)) . '.' . $uzanti;
    $hedefYol = $yuklemeKlasoru . DIRECTORY_SEPARATOR . $yeniAd;

    if (!move_uploaded_file($dosya['tmp_name'], $hedefYol)) {
        return [
            'basarili' => false,
            'yol' => null,
            'hata' => 'Fotoğraf sunucuya kaydedilemedi.',
        ];
    }

    return [
        'basarili' => true,
        'yol' => 'uploads/' . $yeniAd,
        'hata' => null,
    ];
}

/**
 * Eski fotoğraf dosyasını güvenli şekilde siler.
 */
function eski_fotografi_sil(?string $goreliYol, string $kokDizin): void
{
    if (empty($goreliYol) || strpos($goreliYol, 'uploads/') !== 0) {
        return;
    }

    $dosyaAdi = basename($goreliYol);
    $tamYol = rtrim($kokDizin, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $dosyaAdi;

    if (is_file($tamYol)) {
        @unlink($tamYol);
    }
}
