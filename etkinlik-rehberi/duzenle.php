<?php
require_once __DIR__ . '/baglanti.php';
$db = get_db();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM etkinlikler WHERE id = :id");
$stmt->execute([':id' => $id]);
$etkinlik = $stmt->fetch();

if (!$etkinlik) {
    header('Location: index.php');
    exit;
}

$sehirler = $db->query("SELECT * FROM sehirler ORDER BY ad")->fetchAll();
$turler = $db->query("SELECT * FROM turler ORDER BY ad")->fetchAll();
$mekanTurleri = $db->query("SELECT * FROM mekanlar ORDER BY ad")->fetchAll();

$hata = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $baslik = trim($_POST['baslik'] ?? '');
    $mekanAdi = trim($_POST['mekan_adi'] ?? '');
    $sehirId = (int) ($_POST['sehir_id'] ?? 0);
    $turId = (int) ($_POST['tur_id'] ?? 0);
    $mekanTurId = (int) ($_POST['mekan_tur_id'] ?? 0);
    $tarih = trim($_POST['tarih'] ?? '');
    $fiyat = (float) ($_POST['fiyat'] ?? 0);
    $durum = trim($_POST['durum'] ?? 'Aktif');

    if ($baslik === '' || $mekanAdi === '') {
        $hata = 'Etkinlik başlığı ve mekân adı boş bırakılamaz.';
    } else {
        $guncelle = $db->prepare("
            UPDATE etkinlikler
            SET baslik = :baslik,
                mekan_adi = :mekan_adi,
                sehir_id = :sehir_id,
                tur_id = :tur_id,
                mekan_tur_id = :mekan_tur_id,
                tarih = :tarih,
                fiyat = :fiyat,
                durum = :durum
            WHERE id = :id
        ");
        $guncelle->execute([
            ':baslik' => $baslik,
            ':mekan_adi' => $mekanAdi,
            ':sehir_id' => $sehirId,
            ':tur_id' => $turId,
            ':mekan_tur_id' => $mekanTurId,
            ':tarih' => $tarih,
            ':fiyat' => $fiyat,
            ':durum' => $durum,
            ':id' => $id,
        ]);
        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Etkinlik Düzenle</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="topbar">
        <strong>Etkinlik Kataloğu</strong>
        <a class="btn btn-edit" href="index.php">Listeye Dön</a>
    </div>

    <div class="container">
        <div class="card">
            <h2 style="margin-top:0;">Etkinlik Düzenle (#<?= (int) $etkinlik['id'] ?>)</h2>
            <?php if ($hata !== ''): ?>
                <p style="color:#dc2626; font-weight:bold;"><?= htmlspecialchars($hata) ?></p>
            <?php endif; ?>

            <form method="post" action="duzenle.php" style="display:grid; grid-template-columns: repeat(2, 1fr); gap:16px;">
                <input type="hidden" name="id" value="<?= (int) $etkinlik['id'] ?>">

                <div class="filter-group">
                    <label>Etkinlik Adı *</label>
                    <input type="text" name="baslik" required value="<?= htmlspecialchars($etkinlik['baslik']) ?>">
                </div>
                <div class="filter-group">
                    <label>Mekân Adı *</label>
                    <input type="text" name="mekan_adi" required value="<?= htmlspecialchars($etkinlik['mekan_adi']) ?>">
                </div>
                <div class="filter-group">
                    <label>Şehir *</label>
                    <select name="sehir_id" required>
                        <?php foreach ($sehirler as $s): ?>
                            <option value="<?= $s['id'] ?>" <?= (int)$etkinlik['sehir_id'] === (int)$s['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($s['ad']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Tür *</label>
                    <select name="tur_id" required>
                        <?php foreach ($turler as $t): ?>
                            <option value="<?= $t['id'] ?>" <?= (int)$etkinlik['tur_id'] === (int)$t['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($t['ad']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Mekân Tipi *</label>
                    <select name="mekan_tur_id" required>
                        <?php foreach ($mekanTurleri as $m): ?>
                            <option value="<?= $m['id'] ?>" <?= (int)$etkinlik['mekan_tur_id'] === (int)$m['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($m['ad']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Tarih</label>
                    <input type="date" name="tarih" value="<?= htmlspecialchars((string) $etkinlik['tarih']) ?>">
                </div>
                <div class="filter-group">
                    <label>Ücret (₺)</label>
                    <input type="number" step="0.01" min="0" name="fiyat" value="<?= htmlspecialchars((string) $etkinlik['fiyat']) ?>">
                </div>
                <div class="filter-group">
                    <label>Durum</label>
                    <select name="durum">
                        <?php foreach (['Aktif', 'Yaklaşıyor', 'Tamamlandı'] as $d): ?>
                            <option value="<?= $d ?>" <?= $etkinlik['durum'] === $d ? 'selected' : '' ?>><?= $d ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="grid-column: span 2; display:flex; gap:10px; margin-top:8px;">
                    <button class="btn btn-primary" type="submit">Değişiklikleri Kaydet</button>
                    <a class="btn btn-edit" href="index.php">Vazgeç</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>