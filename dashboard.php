<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_role(['admin', 'pemilik', 'karyawan']);
$judul = 'Dashboard';
$pdo = db();

$hitung = fn(string $sql): int => (int)$pdo->query($sql)->fetchColumn();

// Kartu ringkasan, disesuaikan per peran
$totalBarang   = $hitung('SELECT COUNT(*) FROM barang');
$totalStok     = $hitung('SELECT COALESCE(SUM(stok),0) FROM barang');
$jumlahMin     = $hitung('SELECT COUNT(*) FROM barang WHERE stok <= stok_minimum');

$kartu = [
    ['Jenis Barang',   $totalBarang,  'item', false],
    ['Total Stok',     $totalStok,    'unit', false],
    ['Stok Minimum',   $jumlahMin,    'item', $jumlahMin > 0],
];

if (in_array($user['role'], ['admin', 'pemilik'], true)) {
    $txMasukBulanIni  = $hitung("SELECT COUNT(*) FROM barang_masuk WHERE MONTH(tanggal_masuk)=MONTH(CURDATE()) AND YEAR(tanggal_masuk)=YEAR(CURDATE())");
    $txKeluarBulanIni = $hitung("SELECT COUNT(*) FROM barang_keluar WHERE MONTH(tanggal_keluar)=MONTH(CURDATE()) AND YEAR(tanggal_keluar)=YEAR(CURDATE())");
    $kartu[] = ['Masuk Bulan Ini',  $txMasukBulanIni,  'transaksi', false];
    $kartu[] = ['Keluar Bulan Ini', $txKeluarBulanIni, 'transaksi', false];
}

// Barang stok minimum
$minim = $pdo->query(
    'SELECT kode_barang, nama_barang, satuan, stok, stok_minimum
     FROM barang WHERE stok <= stok_minimum ORDER BY (stok - stok_minimum) ASC LIMIT 10'
)->fetchAll();

// Aktivitas terakhir (10 baris)
$aktivitas = $pdo->query(
    'SELECT r.tanggal, r.jenis_transaksi, r.jumlah, b.nama_barang, u.nama_user
     FROM riwayat_stok r
     JOIN barang b ON b.id_barang = r.id_barang
     JOIN users u ON u.id_user = r.id_user
     ORDER BY r.id_riwayat DESC LIMIT 8'
)->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<section class="cards">
  <?php foreach ($kartu as [$lbl, $val, $unit, $warn]): ?>
    <article class="card <?= $warn ? 'warn' : '' ?>" data-card>
      <span class="card-num" data-count="<?= (int)$val ?>"><?= number_format((int)$val) ?></span>
      <span class="card-lbl"><?= e($lbl) ?></span>
      <span class="card-unit"><?= e($unit) ?></span>
    </article>
  <?php endforeach; ?>
</section>

<div class="dash-grid">
  <section class="panel" data-card>
    <h2>Barang Perlu Diisi Ulang</h2>
    <?php if (!$minim): ?>
      <p class="empty">Semua stok di atas batas minimum. Atur batas di menu Data Barang agar peringatan muncul di sini.</p>
    <?php else: ?>
      <div class="scroll">
        <table class="tbl">
          <thead><tr><th>Kode</th><th>Nama Barang</th><th class="r">Stok</th><th class="r">Minimum</th><th>Kurang</th></tr></thead>
          <tbody>
          <?php foreach ($minim as $b):
            $kurang = max(0, $b['stok_minimum'] - $b['stok']);
          ?>
            <tr class="lowrow">
              <td><?= e($b['kode_barang']) ?></td>
              <td><?= e($b['nama_barang']) ?></td>
              <td class="r"><strong class="text-red"><?= (int)$b['stok'] ?></strong> <?= e($b['satuan']) ?></td>
              <td class="r"><?= (int)$b['stok_minimum'] ?></td>
              <td><?= $kurang > 0 ? '<span class="badge low">–' . (int)$kurang . '</span>' : '<span class="badge ok">Pas</span>' ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="panel-foot"><a href="stok.php" class="link">Lihat semua stok &rarr;</a></p>
    <?php endif; ?>
  </section>

  <section class="panel" data-card>
    <h2>Aktivitas Terakhir</h2>
    <?php if (!$aktivitas): ?>
      <p class="empty">Belum ada transaksi. Mulai catat di menu Barang Masuk atau Barang Keluar.</p>
    <?php else: ?>
      <ul class="activity-list">
        <?php foreach ($aktivitas as $a): ?>
        <li class="activity-item <?= $a['jenis_transaksi'] === 'masuk' ? 'in' : 'out' ?>">
          <span class="activity-dot" aria-hidden="true"></span>
          <div class="activity-body">
            <span class="activity-name"><?= e($a['nama_barang']) ?></span>
            <span class="activity-meta">
              <?= $a['jenis_transaksi'] === 'masuk' ? '+ ' : '– ' ?><?= (int)$a['jumlah'] ?>
              &middot; <?= e($a['nama_user']) ?> &middot; <?= tgl($a['tanggal']) ?>
            </span>
          </div>
          <span class="badge <?= $a['jenis_transaksi'] === 'masuk' ? 'ok' : 'low' ?>">
            <?= $a['jenis_transaksi'] === 'masuk' ? 'Masuk' : 'Keluar' ?>
          </span>
        </li>
        <?php endforeach; ?>
      </ul>
      <p class="panel-foot"><a href="riwayat.php" class="link">Lihat semua riwayat &rarr;</a></p>
    <?php endif; ?>
  </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
