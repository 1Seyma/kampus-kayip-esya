<?php
/**
 * Genel yardımcı fonksiyonlar: XSS kaçış, durum etiketleri ve tarih biçimlendirme.
 */

/**
 * XSS saldırılarına karşı HTML çıktısını güvenli hale getirir.
 */
function e(?string $deger): string
{
    return htmlspecialchars((string) $deger, ENT_QUOTES, 'UTF-8');
}

/**
 * Geçerli eşya durumları listesini döndürür.
 */
function gecerli_esya_durumlari(): array
{
    return ['bekliyor', 'talep var', 'teslim edildi'];
}

/**
 * Sabit eşya kategorilerini döndürür.
 */
function esya_kategorileri(): array
{
    return [
        'Elektronik',
        'Kimlik / Kart',
        'Anahtar',
        'Cüzdan / Çanta',
        'Giyim / Aksesuar',
        'Kırtasiye / Kitap',
        'Kişisel Eşya',
        'Diğer',
    ];
}

/**
 * Eşya durumu için Türkçe etiket ve CSS sınıfı döndürür.
 */
function esya_durum_bilgisi(string $durum): array
{
    $harita = [
        'bekliyor' => ['etiket' => 'Bekliyor', 'sinif' => 'rozet-bekliyor'],
        'talep var' => ['etiket' => 'Talep Var', 'sinif' => 'rozet-talep'],
        'teslim edildi' => ['etiket' => 'Teslim Edildi', 'sinif' => 'rozet-teslim'],
    ];

    return $harita[$durum] ?? ['etiket' => 'Bilinmiyor', 'sinif' => 'rozet-bekliyor'];
}

/**
 * Talep durumu için Türkçe etiket ve CSS sınıfı döndürür.
 */
function talep_durum_bilgisi(string $durum): array
{
    $harita = [
        'bekliyor' => ['etiket' => 'İnceleniyor', 'sinif' => 'rozet-bekliyor'],
        'onaylandi' => ['etiket' => 'Onaylandı', 'sinif' => 'rozet-teslim'],
        'reddedildi' => ['etiket' => 'Reddedildi', 'sinif' => 'rozet-red'],
    ];

    return $harita[$durum] ?? ['etiket' => 'Bilinmiyor', 'sinif' => 'rozet-bekliyor'];
}

/**
 * Tarih değerini Türkçe okunabilir biçime dönüştürür.
 */
function tarih_bicimle(?string $tarih, bool $saatDahil = false): string
{
    if (empty($tarih)) {
        return '-';
    }

    $zaman = strtotime($tarih);
    if ($zaman === false) {
        return e($tarih);
    }

    return $saatDahil ? date('d.m.Y H:i', $zaman) : date('d.m.Y', $zaman);
}
