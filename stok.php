<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_role(['admin', 'pemilik', 'karyawan']);
$judul = 'Stok Barang'; $pdo = db();

$q   = trim($_GET['q'] ?? '');
$kat = (int)($_GET['kat'] ?? 0);
$status = $_GET['status'] ?? ''; // 'low' atau ''
$page = max(1, (int)($_GET['page'] ?? 1)); $per = 20;

$kats = $pdo->query('SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori')->fetchAll(PDO::FETCH_KEY_PAIR);

$w = ['(b.kode_barang LIKE ? OR b.nama_barang LIKE ?)'];
$p = ["%$q%", "%$q%"];
if ($kat) { $w[] = 'b.id_kategori = ?'; $p[] = $kat; }
if ($status === 'low') { $w[] = 'b.stok <= b.stok_minimum'; }

$where = implode(' AND ', $w);
$sc = $pdo->prepare("SELECT COUNT(*) FROM barang b JOIN kategori k ON k.id_kategori = b.id_kategori WHERE $where");
$sc->execute($p); $total = (int)$sc->fetchColumn();

$s = $pdo->prepare("SELECT b.*, k.nama_kategori FROM barang b JOIN kategori k ON k.id_kategori = b.id_kategori WHERE $where ORDER BY b.nama_barang LIMIT $per OFFSET " . (($page - 1) * $per));
$s->execute($p); $rows = $s->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<section class="panel" data-card>
  <form method="get" class="bar" aria-label="Filter stok">
    <label>Cari kode / nama
      <input name="q" value="<?= e($q) ?>" placeholder="Cari...">
    </label>
    <label>Kategori
      <select name="kat">
        <option value="0">Semua kategori</option>
        <?php foreach ($kats as $k => $l): ?>
          <option value="<?= $k ?>" <?= $kat === $k ? 'selected' : '' ?>><?= e($l) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Status
      <select name="status">
        <option value="">Semua status</option>
        <option value="low" <?= $status === 'low' ? 'selected' : '' ?>>Perlu diisi ulang</option>
      </select>
    </label>
    <button class="btn sm" type="submit">Tampilkan</button>
    <?php if ($q || $kat || $status): ?>
      <a href="stok.php" class="btn sm ghost-d">Reset</a>
    <?php endif; ?>
  </form>

  <?php if (!$rows): ?>
    <p class="empty">Tidak ada barang yang cocok dengan filter ini.</p>
  <?php else: ?>
    <div class="scroll">
      <table class="tbl">
        <thead>
          <tr>
            <th>Kode</th><th>Nama Barang</th><th>Kategori</th>
            <th class="r">Stok</th><th class="r">Min</th>
            <th class="r">Harga Jual</th><th>Status</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $b):
          $low = $b['stok'] <= $b['stok_minimum'];
        ?>
          <tr class="<?= $low ? 'lowrow' : '' ?>">
            <td class="mono"><?= e($b['kode_barang']) ?></td>
            <td><?= e($b['nama_barang']) ?></td>
            <td><?= e($b['nama_kategori']) ?></td>
            <td class="r"><strong <?= $low ? 'class="text-red"' : '' ?>><?= number_format((int)$b['stok']) ?></strong> <small><?= e($b['satuan']) ?></small></td>
            <td class="r"><?= number_format((int)$b['stok_minimum']) ?></td>
            <td class="r"><?= rp($b['harga_jual']) ?></td>
            <td><?= status_badge($low) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= pager($total, $per, $page) ?>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
