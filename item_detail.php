<?php
/**
 * Geriye dönük uyumluluk için item.php sayfasına yönlendirir.
 */

$id = (int) ($_GET['id'] ?? 0);
header('Location: item.php' . ($id > 0 ? '?id=' . $id : ''));
exit;
