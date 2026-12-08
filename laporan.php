<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_role(['admin', 'pemilik']);
$judul = 'Laporan'; $pdo = db();

$jenisList = [
    'stok'    => 'Stok Barang',
    'masuk'   => 'Barang Masuk',
    'keluar'  => 'Barang Keluar',
    'minimum' => 'Barang Stok Minimum',
];
$jenis   = array_key_exists($_GET['jenis'] ?? '', $jenisList) ? $_GET['jenis'] : 'stok';
$dari    = $_GET['dari'] ?? '';
$sampai  = $_GET['sampai'] ?? '';
$q       = trim($_GET['q'] ?? '');
$kat     = (int)($_GET['kat'] ?? 0);
$kats    = $pdo->query('SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori')->fetchAll(PDO::FETCH_KEY_PAIR);

$w = ['b.nama_barang LIKE ?']; $p = ["%$q%"];
if ($kat) { $w[] = 'b.id_kategori = ?'; $p[] = $kat; }

if ($jenis === 'stok' || $jenis === 'minimum') {
    if ($jenis === 'minimum') $w[] = 'b.stok <= b.stok_minimum';
    $head = ['Kode', 'Nama Barang', 'Kategori', 'Satuan', 'Stok', 'Min', 'Harga Beli', 'Harga Jual'];
    $sql  = 'SELECT b.kode_barang, b.nama_barang, k.nama_kategori, b.satuan, b.stok, b.stok_minimum, b.harga_beli, b.harga_jual
             FROM barang b JOIN kategori k ON k.id_kategori = b.id_kategori
             WHERE ' . implode(' AND ', $w) . ' ORDER BY b.nama_barang';
    $isDate = false;
} else {
    $tb = "barang_$jenis"; $kt = "tanggal_$jenis";
    $w[] = "t.$kt BETWEEN ? AND ?"; $p[] = $dari ?: '1000-01-01'; $p[] = $sampai ?: '9999-12-31';
    $head = ['Tanggal', 'Kode', 'Nama Barang', 'Kategori', 'Satuan', 'Jumlah', $jenis === 'masuk' ? 'Pemasok' : 'Keterangan'];
    $sql  = "SELECT t.$kt, b.kode_barang, b.nama_barang, k.nama_kategori, b.satuan, t.jumlah, "
          . ($jenis === 'masuk' ? 'p.nama_pemasok' : "COALESCE(t.keterangan,'-')")
          . " FROM $tb t
             JOIN barang b ON b.id_barang = t.id_barang
             JOIN kategori k ON k.id_kategori = b.id_kategori"
          . ($jenis === 'masuk' ? ' JOIN pemasok p ON p.id_pemasok = t.id_pemasok' : '')
          . ' WHERE ' . implode(' AND ', $w) . " ORDER BY t.$kt DESC";
    $isDate = true;
}

$s = $pdo->prepare($sql); $s->execute($p);
$rows = $s->fetchAll(PDO::FETCH_NUM);

// Ekspor CSV
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-' . $jenis . '-' . date('Ymd') . '.csv"');
    header('Cache-Control: no-cache');
    echo "\xEF\xBB\xBF"; // BOM agar Excel buka dengan benar
    $o = fopen('php://output', 'w');
    fputcsv($o, $head, ';'); // pakai ; agar kompatibel Excel Indonesia
    foreach ($rows as $r) {
        // Format nilai numerik untuk CSV
        $row = $r;
        if (!$isDate) {
            // kolom stok, min, harga_beli, harga_jual (index 4,5,6,7)
            foreach ([4, 5, 6, 7] as $i) {
                if (isset($row[$i])) $row[$i] = str_replace('.', ',', (string)$row[$i]);
            }
        } else {
            // Tanggal ke format Indonesia
            if (isset($row[0])) $row[0] = tgl($row[0]);
        }
        fputcsv($o, $row, ';');
    }
    exit;
}

require __DIR__ . '/includes/header.php';
?>
<section class="panel" data-card>
  <form method="get" class="bar noprint" aria-label="Filter laporan">
    <label>Jenis laporan
      <select name="jenis">
        <?php foreach ($jenisList as $k => $l): ?>
          <option value="<?= $k ?>" <?= $jenis === $k ? 'selected' : '' ?>><?= e($l) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <?php if ($jenis === 'masuk' || $jenis === 'keluar'): ?>
    <label>Dari<input type="date" name="dari" value="<?= e($dari) ?>"></label>
    <label>Sampai<input type="date" name="sampai" value="<?= e($sampai) ?>"></label>
    <?php endif; ?>
    <label>Kategori
      <select name="kat">
        <option value="0">Semua kategori</option>
        <?php foreach ($kats as $k => $l): ?>
          <option value="<?= $k ?>" <?= $kat === $k ? 'selected' : '' ?>><?= e($l) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Nama barang
      <input name="q" value="<?= e($q) ?>" placeholder="Cari nama...">
    </label>
    <div class="bar-actions">
      <button class="btn sm" type="submit">Tampilkan</button>
      <button class="btn sm ghost-d noprint" type="button" onclick="window.print()">Cetak</button>
      <button class="btn sm ghost-d noprint" type="submit" name="export" value="1">Unduh CSV</button>
    </div>
  </form>

  <div class="laporan-head">
    <h2><?= e($jenisList[$jenis]) ?></h2>
    <?php if ($isDate): ?>
    <p class="laporan-periode">
      Periode: <?= $dari ? tgl($dari) : 'Awal' ?> s/d <?= $sampai ? tgl($sampai) : 'Sekarang' ?>
    </p>
    <?php endif; ?>
    <?php if ($rows): ?>
    <p class="laporan-total"><?= number_format(count($rows)) ?> data ditemukan</p>
    <?php endif; ?>
  </div>

  <?php if (!$rows): ?>
    <p class="empty">Tidak ada data untuk laporan ini. Ubah filter atau catat transaksi terlebih dahulu.</p>
  <?php else: ?>
    <div class="scroll">
      <table class="tbl">
        <thead>
          <tr>
            <?php foreach ($head as $h): ?>
              <th><?= e($h) ?></th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <?php foreach ($r as $i => $v): ?>
              <?php if (!$isDate && in_array($i, [4, 5], true)): ?>
                <td class="r"><?= number_format((int)$v) ?></td>
              <?php elseif (!$isDate && in_array($i, [6, 7], true)): ?>
                <td class="r"><?= rp($v) ?></td>
              <?php elseif ($isDate && $i === 0): ?>
                <td><?= tgl($v) ?></td>
              <?php elseif ($isDate && $i === 5): ?>
                <td class="r"><?= number_format((int)$v) ?></td>
              <?php else: ?>
                <td><?= e($v) ?></td>
              <?php endif; ?>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
        </tbody>
        <?php if (!$isDate): ?>
        <tfoot>
          <tr class="tbl-foot">
            <td colspan="4"><strong>Total</strong></td>
            <td class="r"><strong><?= number_format(array_sum(array_column($rows, 4))) ?></strong></td>
            <td colspan="3"></td>
          </tr>
        </tfoot>
        <?php elseif ($jenis === 'masuk' || $jenis === 'keluar'): ?>
        <tfoot>
          <tr class="tbl-foot">
            <td colspan="5"><strong>Total</strong></td>
            <td class="r"><strong><?= number_format(array_sum(array_column($rows, 5))) ?></strong></td>
            <td></td>
          </tr>
        </tfoot>
        <?php endif; ?>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
