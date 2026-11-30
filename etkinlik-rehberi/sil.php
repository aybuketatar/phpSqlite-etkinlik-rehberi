<?php
require_once __DIR__ . '/baglanti.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id > 0) {
    $stmt = get_db()->prepare("DELETE FROM etkinlikler WHERE id = :id");
    $stmt->execute([':id' => $id]);
}

header('Location: index.php');
exit;