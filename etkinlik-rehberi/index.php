<?php
require_once __DIR__ . '/baglanti.php';
$db = get_db();

// Filtre ve görünüm parametreleri
$q = trim($_GET['q'] ?? '');
$sehirId = (int) ($_GET['sehir_id'] ?? 0);
$turId = (int) ($_GET['tur_id'] ?? 0);
$mekanTurId = (int) ($_GET['mekan_tur_id'] ?? 0);
$hizli = $_GET['hizli'] ?? '';
$sirala = $_GET['sirala'] ?? 'yeni';
$gorunum = ($_GET['gorunum'] ?? 'tablo') === 'kart' ? 'kart' : 'tablo';
$sayfa = max(1, (int) ($_GET['sayfa'] ?? 1));
$limit = 15;
$offset = ($sayfa - 1) * $limit;

// Yardımcı tablolar ve sayaçlar
$sehirler = $db->query("SELECT * FROM sehirler ORDER BY ad")->fetchAll();
$turler = $db->query("SELECT * FROM turler ORDER BY ad")->fetchAll();
$mekanTurleri = $db->query("SELECT * FROM mekanlar ORDER BY ad")->fetchAll();

$toplamEtkinlik = (int) $db->query("SELECT COUNT(*) FROM etkinlikler")->fetchColumn();
$toplamSehir = (int) $db->query("SELECT COUNT(*) FROM sehirler")->fetchColumn();
$toplamTur = (int) $db->query("SELECT COUNT(*) FROM turler")->fetchColumn();
$toplamMekan = (int) $db->query("SELECT COUNT(*) FROM mekanlar")->fetchColumn();

// Ortak WHERE koşulları
$where = " WHERE 1=1";
$params = [];

if ($q !== '') {
    $where .= " AND (e.baslik LIKE :q OR e.mekan_adi LIKE :q OR s.ad LIKE :q OR t.ad LIKE :q)";
    $params[':q'] = '%' . $q . '%';
}
if ($sehirId > 0) {
    $where .= " AND e.sehir_id = :sehir_id";
    $params[':sehir_id'] = $sehirId;
}
if ($turId > 0) {
    $where .= " AND e.tur_id = :tur_id";
    $params[':tur_id'] = $turId;
}
if ($mekanTurId > 0) {
    $where .= " AND e.mekan_tur_id = :mekan_tur_id";
    $params[':mekan_tur_id'] = $mekanTurId;
}
if ($hizli === 'ucretsiz') {
    $where .= " AND e.fiyat = 0";
} elseif ($hizli === 'yaklasan') {
    $where .= " AND e.durum = 'Yaklaşıyor'";
}

// Sıralama seçenekleri
$orderMap = [
    'yeni' => 'e.id DESC',
    'tarih_artan' => 'e.tarih ASC',
    'fiyat_artan' => 'e.fiyat ASC',
    'fiyat_azalan' => 'e.fiyat DESC',
];
$orderBy = $orderMap[$sirala] ?? 'e.id DESC';

// Filtrelenmiş toplam kayıt sayısı (sayfalama için)
$countSql = "SELECT COUNT(*)
             FROM etkinlikler e
             LEFT JOIN sehirler s ON e.sehir_id = s.id
             LEFT JOIN turler t ON e.tur_id = t.id
             $where";
$countStmt = $db->prepare($countSql);
$countStmt->execute($params);
$filtrelenenToplam = (int) $countStmt->fetchColumn();
$toplamSayfa = max(1, (int) ceil($filtrelenenToplam / $limit));

// Sayfadaki kayıtları çek
$sql = "SELECT
            e.id, e.baslik, e.mekan_adi, e.tarih, e.fiyat, e.durum,
            s.ad AS sehir_ad, t.ad AS tur_ad, m.ad AS mekan_tur_ad
        FROM etkinlikler e
        LEFT JOIN sehirler s ON e.sehir_id = s.id
        LEFT JOIN turler t ON e.tur_id = t.id
        LEFT JOIN mekanlar m ON e.mekan_tur_id = m.id
        $where
        ORDER BY $orderBy
        LIMIT $limit OFFSET $offset";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$etkinlikler = $stmt->fetchAll();

// Mevcut URL parametrelerini koruyarak link üretme yardımcısı
function url_olustur(array $ekstra = []): string {
    $mevcut = $_GET;
    $birlesik = array_merge($mevcut, $ekstra);
    return 'index.php?' . http_build_query($birlesik);
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Etkinlik Kataloğu</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="topbar">
        <strong>Etkinlik Kataloğu</strong>
        <div class="nav-links">
            <a href="index.php" class="active">Etkinlikler (<?= $toplamEtkinlik ?>)</a>
            <a href="yonetim.php?tab=sehirler">Şehirler (<?= $toplamSehir ?>)</a>
            <a href="yonetim.php?tab=turler">Türler (<?= $toplamTur ?>)</a>
            <a href="yonetim.php?tab=mekanlar">Mekânlar (<?= $toplamMekan ?>)</a>
        </div>
    </div>

    <div class="container">
        <div class="header-row">
            <div>
                <h1 style="margin:0;">Etkinlik Kataloğu</h1>
                <p style="margin:4px 0 0; color:#64748b;">Etkinlikleri arayın, filtreleyin, detayları inceleyin veya yeni kayıt ekleyin.</p>
            </div>
            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <a class="btn btn-edit" href="disa_aktar.php?<?= htmlspecialchars(http_build_query($_GET)) ?>">CSV İndir</a>
                <a class="btn btn-primary" href="ekle.php">+ Yeni Etkinlik Ekle</a>
            </div>
        </div>

        <div class="stats">
            <div class="card"><small>TOPLAM ETKİNLİK</small><strong><?= $toplamEtkinlik ?></strong></div>
            <div class="card"><small>ŞEHİRLER</small><strong><?= $toplamSehir ?></strong></div>
            <div class="card"><small>TÜRLER</small><strong><?= $toplamTur ?></strong></div>
            <div class="card"><small>MEKÂN TİPLERİ</small><strong><?= $toplamMekan ?></strong></div>
        </div>

        <form class="filter-box" method="get" action="index.php">
            <input type="hidden" name="gorunum" value="<?= htmlspecialchars($gorunum) ?>">
            <div class="filter-group">
                <label>Arama</label>
                <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Etkinlik adı, mekân...">
            </div>
            <div class="filter-group">
                <label>Şehir</label>
                <select name="sehir_id">
                    <option value="0">Tüm Şehirler</option>
                    <?php foreach ($sehirler as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= $sehirId === (int)$s['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['ad']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label>Tür</label>
                <select name="tur_id">
                    <option value="0">Tüm Türler</option>
                    <?php foreach ($turler as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= $turId === (int)$t['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($t['ad']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label>Sıralama</label>
                <select name="sirala">
                    <option value="yeni" <?= $sirala === 'yeni' ? 'selected' : '' ?>>Yeni Eklenenler</option>
                    <option value="tarih_artan" <?= $sirala === 'tarih_artan' ? 'selected' : '' ?>>En Yakın Tarih</option>
                    <option value="fiyat_artan" <?= $sirala === 'fiyat_artan' ? 'selected' : '' ?>>Fiyat (Artan)</option>
                    <option value="fiyat_azalan" <?= $sirala === 'fiyat_azalan' ? 'selected' : '' ?>>Fiyat (Azalan)</option>
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Uygula</button>
            <a class="btn btn-edit" href="index.php">Sıfırla</a>
        </form>

        <div class="toolbar">
            <div class="quick-filters">
                <a class="chip <?= $hizli === '' ? 'active' : '' ?>" href="<?= htmlspecialchars(url_olustur(['hizli' => '', 'sayfa' => 1])) ?>">Tümü (<?= $filtrelenenToplam ?>)</a>
                <a class="chip <?= $hizli === 'ucretsiz' ? 'active' : '' ?>" href="<?= htmlspecialchars(url_olustur(['hizli' => 'ucretsiz', 'sayfa' => 1])) ?>">Sadece Ücretsiz</a>
                <a class="chip <?= $hizli === 'yaklasan' ? 'active' : '' ?>" href="<?= htmlspecialchars(url_olustur(['hizli' => 'yaklasan', 'sayfa' => 1])) ?>">Yaklaşanlar</a>
            </div>
            <div class="view-actions">
                <a class="chip <?= $gorunum === 'tablo' ? 'active' : '' ?>" href="<?= htmlspecialchars(url_olustur(['gorunum' => 'tablo'])) ?>">Tablo Görünümü</a>
                <a class="chip <?= $gorunum === 'kart' ? 'active' : '' ?>" href="<?= htmlspecialchars(url_olustur(['gorunum' => 'kart'])) ?>">Kart Görünümü</a>
            </div>
        </div>

        <?php if ($gorunum === 'kart'): ?>
            <div class="event-grid">
                <?php foreach ($etkinlikler as $e): ?>
                    <div class="event-card">
                        <div>
                            <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                <span class="badge"><?= htmlspecialchars((string) $e['sehir_ad']) ?></span>
                                <span class="badge"><?= htmlspecialchars((string) $e['tur_ad']) ?></span>
                            </div>
                            <h3><a href="detay.php?id=<?= (int) $e['id'] ?>"><?= htmlspecialchars($e['baslik']) ?></a></h3>
                            <div class="event-meta">
                                <span>Mekân: <?= htmlspecialchars($e['mekan_adi']) ?> (<?= htmlspecialchars((string) $e['mekan_tur_ad']) ?>)</span>
                                <span>Tarih: <?= htmlspecialchars((string) $e['tarih']) ?> • Durum: <?= htmlspecialchars((string) $e['durum']) ?></span>
                            </div>
                        </div>
                        <div class="event-footer">
                            <strong><?= (float)$e['fiyat'] == 0 ? 'Ücretsiz' : number_format((float)$e['fiyat'], 2, ',', '.') . ' ₺' ?></strong>
                            <div style="display:flex; gap:6px;">
                                <a class="btn btn-edit" href="detay.php?id=<?= (int) $e['id'] ?>">Detay</a>
                                <a class="btn btn-edit" href="duzenle.php?id=<?= (int) $e['id'] ?>">Düzenle</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Etkinlik</th>
                            <th>Şehir</th>
                            <th>Tür</th>
                            <th>Mekân</th>
                            <th>Tarih / Ücret</th>
                            <th>Durum</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($etkinlikler as $e): ?>
                            <tr>
                                <td>#<?= (int) $e['id'] ?></td>
                                <td>
                                    <strong><a href="detay.php?id=<?= (int) $e['id'] ?>"><?= htmlspecialchars($e['baslik']) ?></a></strong><br>
                                    <small style="color:#64748b;"><?= htmlspecialchars($e['mekan_adi']) ?></small>
                                </td>
                                <td><span class="badge"><?= htmlspecialchars((string) $e['sehir_ad']) ?></span></td>
                                <td><span class="badge"><?= htmlspecialchars((string) $e['tur_ad']) ?></span></td>
                                <td><?= htmlspecialchars((string) $e['mekan_tur_ad']) ?></td>
                                <td>
                                    <?= htmlspecialchars((string) $e['tarih']) ?><br>
                                    <small><?= (float)$e['fiyat'] == 0 ? 'Ücretsiz' : number_format((float)$e['fiyat'], 2, ',', '.') . ' ₺' ?></small>
                                </td>
                                <td><?= htmlspecialchars((string) $e['durum']) ?></td>
                                <td>
                                    <a class="btn btn-edit" href="duzenle.php?id=<?= (int) $e['id'] ?>">Düzenle</a>
                                    <a class="btn btn-delete" href="sil.php?id=<?= (int) $e['id'] ?>" onclick="return confirm('Bu kaydı silmek istediğine emin misin?')">Sil</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if ($toplamSayfa > 1): ?>
            <div class="pagination">
                <?php if ($sayfa > 1): ?>
                    <a class="page-link" href="<?= htmlspecialchars(url_olustur(['sayfa' => $sayfa - 1])) ?>">« Önceki</a>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $toplamSayfa; $i++): ?>
                    <a class="page-link <?= $i === $sayfa ? 'active' : '' ?>" href="<?= htmlspecialchars(url_olustur(['sayfa' => $i])) ?>"><?= $i ?></a>
                <?php endfor; ?>

                <?php if ($sayfa < $toplamSayfa): ?>
                    <a class="page-link" href="<?= htmlspecialchars(url_olustur(['sayfa' => $sayfa + 1])) ?>">Sonraki »</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>