<?php
/**
 * Yönetici talep onay/ret POST endpoint'i.
 * Yalnızca yönetici onaylarsa eşya durumu 'teslim edildi' olur.
 */

require_once __DIR__ . '/../includes/auth.php';
requireAdmin('../');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: claims.php');
    exit;
}

csrf_dogrula();

$claimId = (int) ($_POST['claim_id'] ?? 0);
$karar = trim((string) ($_POST['karar'] ?? ''));

if ($claimId <= 0 || !in_array($karar, ['onayla', 'reddet'], true)) {
    mesaj_ekle('hata', 'Geçersiz talep veya işlem türü.');
    header('Location: claims.php');
    exit;
}

$pdo = db_baglan();

try {
    $pdo->beginTransaction();

    $stmtBul = $pdo->prepare('SELECT id, item_id, durum FROM claims WHERE id = ? FOR UPDATE');
    $stmtBul->execute([$claimId]);
    $talep = $stmtBul->fetch();

    if (!$talep) {
        $pdo->rollBack();
        mesaj_ekle('hata', 'İlgili talep bulunamadı.');
        header('Location: claims.php');
        exit;
    }

    if ($talep['durum'] !== 'bekliyor') {
        $pdo->rollBack();
        mesaj_ekle('hata', 'Bu talep için daha önce karar verilmiş.');
        header('Location: claims.php');
        exit;
    }

    $itemId = (int) $talep['item_id'];

    if ($karar === 'onayla') {
        // Seçilen talebi onayla
        $stmtOnay = $pdo->prepare(
            "UPDATE claims SET durum = 'onaylandi', karar_tarihi = NOW() WHERE id = ?"
        );
        $stmtOnay->execute([$claimId]);

        // Eşya durumunu yalnızca yönetici onayı ile 'teslim edildi' yap
        $stmtEsya = $pdo->prepare(
            "UPDATE items SET durum = 'teslim edildi' WHERE id = ?"
        );
        $stmtEsya->execute([$itemId]);

        // Aynı eşyadaki diğer bekleyen talepleri reddet
        $stmtDiger = $pdo->prepare(
            "UPDATE claims SET durum = 'reddedildi', karar_tarihi = NOW()
             WHERE item_id = ? AND id <> ? AND durum = 'bekliyor'"
        );
        $stmtDiger->execute([$itemId, $claimId]);

        $pdo->commit();
        mesaj_ekle('basari', 'Talep onaylandı ve eşya "Teslim Edildi" durumuna güncellendi.');
    } else {
        // Talebi reddet
        $stmtRed = $pdo->prepare(
            "UPDATE claims SET durum = 'reddedildi', karar_tarihi = NOW() WHERE id = ?"
        );
        $stmtRed->execute([$claimId]);

        // Aynı eşya için başka bekleyen talep kaldı mı kontrol et
        $stmtKalan = $pdo->prepare(
            "SELECT COUNT(*) FROM claims WHERE item_id = ? AND durum = 'bekliyor'"
        );
        $stmtKalan->execute([$itemId]);
        $kalanSayi = (int) $stmtKalan->fetchColumn();

        if ($kalanSayi === 0) {
            $stmtEsyaBekliyor = $pdo->prepare(
                "UPDATE items SET durum = 'bekliyor' WHERE id = ? AND durum <> 'teslim edildi'"
            );
            $stmtEsyaBekliyor->execute([$itemId]);
        }

        $pdo->commit();
        mesaj_ekle('basari', 'Talep reddedildi.');
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    mesaj_ekle('hata', 'Talep güncellenirken bir hata oluştu.');
}

header('Location: claims.php');
exit;
