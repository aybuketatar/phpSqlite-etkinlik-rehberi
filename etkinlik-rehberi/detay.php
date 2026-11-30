<?php
require_once __DIR__ . '/baglanti.php';
$db = get_db();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $db->prepare("
    SELECT e.*, s.ad AS sehir_ad, t.ad AS tur_ad, m.ad AS mekan_tur_ad
    FROM etkinlikler e
    LEFT JOIN sehirler s ON e.sehir_id = s.id
    LEFT JOIN turler t ON e.tur_id = t.id
    LEFT JOIN mekanlar m ON e.mekan_tur_id = m.id
    WHERE e.id = :id
");
$stmt->execute([':id' => $id]);
$e = $stmt->fetch();

if (!$e) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($e['baslik']) ?> | Etkinlik Detayı</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="topbar">
        <strong>Etkinlik Kataloğu</strong>
        <div class="nav-links">
            <a href="index.php">← Listeye Dön</a>
        </div>
    </div>

    <div class="container" style="max-width:800px;">
        <div class="card">
            <div style="display:flex; gap:8px; margin-bottom:12px;">
                <span class="badge"><?= htmlspecialchars((string) $e['sehir_ad']) ?></span>
                <span class="badge"><?= htmlspecialchars((string) $e['tur_ad']) ?></span>
                <span class="badge"><?= htmlspecialchars((string) $e['durum']) ?></span>
            </div>

            <h1 style="margin:0 0 16px;"><?= htmlspecialchars($e['baslik']) ?></h1>

            <table style="margin-bottom:20px;">
                <tr><th>Etkinlik ID</th><td>#<?= (int) $e['id'] ?></td></tr>
                <tr><th>Mekân</th><td><?= htmlspecialchars($e['mekan_adi']) ?> (<?= htmlspecialchars((string) $e['mekan_tur_ad']) ?>)</td></tr>
                <tr><th>Şehir</th><td><?= htmlspecialchars((string) $e['sehir_ad']) ?></td></tr>
                <tr><th>Kategori / Tür</th><td><?= htmlspecialchars((string) $e['tur_ad']) ?></td></tr>
                <tr><th>Tarih</th><td><?= htmlspecialchars((string) $e['tarih']) ?></td></tr>
                <tr><th>Ücret</th><td><strong><?= (float)$e['fiyat'] == 0 ? 'Ücretsiz' : number_format((float)$e['fiyat'], 2, ',', '.') . ' ₺' ?></strong></td></tr>
            </table>

            <div style="display:flex; gap:10px;">
                <a class="btn btn-primary" href="duzenle.php?id=<?= (int) $e['id'] ?>">Etkinliği Düzenle</a>
                <a class="btn btn-delete" href="sil.php?id=<?= (int) $e['id'] ?>" onclick="return confirm('Bu etkinliği silmek istediğine emin misin?')">Sil</a>
                <a class="btn btn-edit" href="index.php">Geri Dön</a>
            </div>
        </div>
    </div>
</body>
</html>