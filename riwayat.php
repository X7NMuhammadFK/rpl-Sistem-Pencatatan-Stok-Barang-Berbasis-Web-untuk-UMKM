<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_role(['admin', 'pemilik', 'karyawan']);
$judul = 'Riwayat Transaksi'; $pdo = db();

$jenis   = in_array($_GET['jenis'] ?? '', ['masuk', 'keluar'], true) ? $_GET['jenis'] : '';
$dari    = $_GET['dari'] ?? '';
$sampai  = $_GET['sampai'] ?? '';
$q       = trim($_GET['q'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1)); $per = 25;

$w = 'b.nama_barang LIKE ? AND r.tanggal BETWEEN ? AND ?';
$p = ["%$q%", $dari ?: '1000-01-01', $sampai ?: '9999-12-31'];
if ($jenis) { $w .= ' AND r.jenis_transaksi = ?'; $p[] = $jenis; }

$from = 'riwayat_stok r JOIN barang b ON b.id_barang = r.id_barang JOIN users u ON u.id_user = r.id_user';
$sc   = $pdo->prepare("SELECT COUNT(*) FROM $from WHERE $w"); $sc->execute($p);
$total = (int)$sc->fetchColumn();

$s = $pdo->prepare("SELECT r.*, b.kode_barang, b.nama_barang, b.satuan, u.nama_user FROM $from WHERE $w ORDER BY r.tanggal DESC, r.id_riwayat DESC LIMIT $per OFFSET " . (($page - 1) * $per));
$s->execute($p); $rows = $s->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<section class="panel" data-card>
  <form method="get" class="bar" aria-label="Filter riwayat">
    <label>Jenis
      <select name="jenis">
        <option value="">Semua</option>
        <option value="masuk"  <?= $jenis === 'masuk'  ? 'selected' : '' ?>>Barang Masuk</option>
        <option value="keluar" <?= $jenis === 'keluar' ? 'selected' : '' ?>>Barang Keluar</option>
      </select>
    </label>
    <label>Dari<input type="date" name="dari"   value="<?= e($dari) ?>"></label>
    <label>Sampai<input type="date" name="sampai" value="<?= e($sampai) ?>"></label>
    <label>Nama barang<input name="q" value="<?= e($q) ?>" placeholder="Cari nama barang..."></label>
    <button class="btn sm" type="submit">Saring</button>
    <?php if ($dari || $sampai || $q || $jenis): ?>
      <a href="riwayat.php" class="btn sm ghost-d">Reset</a>
    <?php endif; ?>
  </form>

  <?php if (!$rows): ?>
    <p class="empty">Belum ada riwayat pada filter ini. Riwayat terisi otomatis setiap ada transaksi.</p>
  <?php else: ?>
    <div class="scroll">
      <table class="tbl">
        <thead><tr>
          <th>Tanggal</th><th>Barang</th><th>Jenis</th>
          <th class="r">Jumlah</th>
          <th class="r">Stok Sebelum</th>
          <th class="r">Stok Sesudah</th>
          <th>Dicatat oleh</th>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= tgl($r['tanggal']) ?></td>
            <td>
              <span class="mono text-muted"><?= e($r['kode_barang']) ?></span>
              <?= e($r['nama_barang']) ?>
            </td>
            <td>
              <span class="badge <?= $r['jenis_transaksi'] === 'masuk' ? 'ok' : 'low' ?>">
                <?= $r['jenis_transaksi'] === 'masuk' ? '+ Masuk' : '– Keluar' ?>
              </span>
            </td>
            <td class="r"><?= number_format((int)$r['jumlah']) ?> <small><?= e($r['satuan']) ?></small></td>
            <td class="r"><?= number_format((int)$r['stok_sebelum']) ?></td>
            <td class="r"><strong><?= number_format((int)$r['stok_sesudah']) ?></strong></td>
            <td><?= e($r['nama_user']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= pager($total, $per, $page) ?>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
