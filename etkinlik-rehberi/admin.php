<?php
require_once __DIR__ . '/baglanti.php';
$db = get_db();

$tablolar = [
    'sehirler' => 'Şehirler',
    'turler' => 'Etkinlik Türleri',
    'mekanlar' => 'Mekân Tipleri',
];

$tab = $_GET['tab'] ?? 'sehirler';
if (!isset($tablolar[$tab])) {
    $tab = 'sehirler';
}

// Yeni kayıt ekleme
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ad = trim($_POST['ad'] ?? '');
    if ($ad !== '') {
        $stmt = $db->prepare("INSERT INTO $tab (ad) VALUES (:ad)");
        $stmt->execute([':ad' => $ad]);
    }
    header("Location: yonetim.php?tab=$tab");
    exit;
}

// Kayıt silme
if (isset($_GET['sil'])) {
    $silId = (int) $_GET['sil'];
    if ($silId > 0) {
        $stmt = $db->prepare("DELETE FROM $tab WHERE id = :id");
        $stmt->execute([':id' => $silId]);
    }
    header("Location: yonetim.php?tab=$tab");
    exit;
}

$kayitlar = $db->query("SELECT * FROM $tab ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title><?= $tablolar[$tab] ?> Yönetimi</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="topbar">
        <strong>Etkinlik Kataloğu</strong>
        <div class="nav-links">
            <a href="index.php">Etkinlikler</a>
            <a href="yonetim.php?tab=sehirler" class="<?= $tab === 'sehirler' ? 'active' : '' ?>">Şehirler</a>
            <a href="yonetim.php?tab=turler" class="<?= $tab === 'turler' ? 'active' : '' ?>">Türler</a>
            <a href="yonetim.php?tab=mekanlar" class="<?= $tab === 'mekanlar' ? 'active' : '' ?>">Mekânlar</a>
        </div>
    </div>

    <div class="container" style="max-width:760px;">
        <div class="header-row">
            <h1><?= $tablolar[$tab] ?> Yönetimi</h1>
            <a class="btn btn-edit" href="index.php">Ana Sayfaya Dön</a>
        </div>

        <form class="filter-box" method="post" action="yonetim.php?tab=<?= $tab ?>">
            <div class="filter-group">
                <label>Yeni Kayıt Adı</label>
                <input type="text" name="ad" required placeholder="Yeni isim yazın...">
            </div>
            <button class="btn btn-primary" type="submit">+ Ekle</button>
        </form>

        <div class="table-card">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Ad</th>
                        <th style="width:100px;">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kayitlar as $k): ?>
                        <tr>
                            <td>#<?= (int) $k['id'] ?></td>
                            <td><strong><?= htmlspecialchars($k['ad']) ?></strong></td>
                            <td>
                                <a class="btn btn-delete" href="yonetim.php?tab=<?= $tab ?>&sil=<?= (int) $k['id'] ?>" onclick="return confirm('Silmek istediğine emin misin?')">Sil</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>