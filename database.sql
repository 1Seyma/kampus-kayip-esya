-- Kampüs Kayıp Eşya Veritabanı Şeması
-- Türkçe karakter desteği için utf8mb4 ve utf8mb4_unicode_ci kullanılır.

CREATE DATABASE IF NOT EXISTS `kampus_kayip_esya`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `kampus_kayip_esya`;

-- Kullanıcılar tablosu (ogrenci ve yonetici rolleri)
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ad_soyad` VARCHAR(120) NOT NULL,
    `email` VARCHAR(190) NOT NULL,
    `sifre_hash` VARCHAR(255) NOT NULL,
    `rol` ENUM('ogrenci', 'yonetici') NOT NULL DEFAULT 'ogrenci',
    `olusturma_tarihi` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Kayıp eşyalar tablosu
CREATE TABLE IF NOT EXISTS `items` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `baslik` VARCHAR(150) NOT NULL,
    `kategori` VARCHAR(80) NOT NULL,
    `aciklama` TEXT NOT NULL,
    `bulundugu_yer` VARCHAR(150) NOT NULL,
    `bulunma_tarihi` DATE NOT NULL,
    `fotograf_yolu` VARCHAR(255) NULL DEFAULT NULL,
    `durum` ENUM('bekliyor', 'talep var', 'teslim edildi') NOT NULL DEFAULT 'bekliyor',
    `olusturan_id` INT UNSIGNED NOT NULL,
    `olusturma_tarihi` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_items_durum` (`durum`),
    KEY `idx_items_kategori` (`kategori`),
    KEY `idx_items_bulunma_tarihi` (`bulunma_tarihi`),
    CONSTRAINT `fk_items_olusturan`
        FOREIGN KEY (`olusturan_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Eşya talepleri tablosu
CREATE TABLE IF NOT EXISTS `claims` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `item_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `aciklama_notu` TEXT NOT NULL,
    `durum` ENUM('bekliyor', 'onaylandi', 'reddedildi') NOT NULL DEFAULT 'bekliyor',
    `olusturma_tarihi` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `karar_tarihi` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_claims_item_id` (`item_id`),
    KEY `idx_claims_user_id` (`user_id`),
    KEY `idx_claims_durum` (`durum`),
    CONSTRAINT `fk_claims_item`
        FOREIGN KEY (`item_id`) REFERENCES `items` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_claims_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
