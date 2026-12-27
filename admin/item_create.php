<?php
/**
 * Geriye dönük uyumluluk için admin/add_item.php sayfasına yönlendirir.
 */

require_once __DIR__ . '/../includes/auth.php';
requireAdmin('../');

header('Location: add_item.php');
exit;
