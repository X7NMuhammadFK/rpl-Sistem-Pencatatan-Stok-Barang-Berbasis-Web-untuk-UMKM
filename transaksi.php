<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_role(['admin', 'karyawan']);
$masuk = ($_GET['jenis'] ?? '') !== 'keluar';
$jenis = $masuk ? 'masuk' : 'keluar';
$tbl = "barang_$jenis"; $kolTgl = "tanggal_$jenis"; $pk = "id_barang_$jenis";
$judul = $masuk ? 'Barang Masuk' : 'Barang Keluar';
$pdo = db(); $err = '';

$barang  = $pdo->query('SELECT id_barang, kode_barang, nama_barang, satuan, stok FROM barang ORDER BY nama_barang')->fetchAll();
$barangMap = [];
foreach ($barang as $b) $barangMap[$b['id_barang']] = $b;
$barangOpts = [];
foreach ($barang as $b) $barangOpts[$b['id_barang']] = $b['kode_barang'] . ' — ' . $b['nama_barang'];

$pemasok    = $masuk ? $pdo->query('SELECT id_pemasok, nama_pemasok FROM pemasok ORDER BY nama_pemasok')->fetchAll(PDO::FETCH_KEY_PAIR) : [];
$stokSebelum = null;

// Ambil stok real-time via AJAX sederhana
if (isset($_GET['stok_barang'])) {
    header('Content-Type: application/json');
    $idb = (int)($_GET['stok_barang']);
    $s = $pdo->prepare('SELECT stok, satuan FROM barang WHERE id_barang = ?');
    $s->execute([$idb]);
    $r = $s->fetch();
    echo json_encode($r ?: ['stok' => 0, 'satuan' => '']);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $tgl = (string)($_POST['tanggal'] ?? '');
    $idb = (int)($_POST['id_barang'] ?? 0);
    $jml = filter_var($_POST['jumlah'] ?? '', FILTER_VALIDATE_INT);
    $idp = (int)($_POST['id_pemasok'] ?? 0);
    $ket = trim((string)($_POST['keterangan'] ?? '')) ?: null;
    try {
        $dt = DateTime::createFromFormat('Y-m-d', $tgl);
        if (!$dt || $dt->format('Y-m-d') !== $tgl) throw new InvalidArgumentException('Tanggal transaksi tidak valid.');
        // Tanggal tidak boleh lebih dari hari ini
        if ($tgl > date('Y-m-d')) throw new InvalidArgumentException('Tanggal tidak boleh lebih dari hari ini.');
        if (!isset($barangMap[$idb])) throw new InvalidArgumentException('Pilih barang terlebih dahulu.');
        if ($masuk && !isset($pemasok[$idp])) throw new InvalidArgumentException('Pilih pemasok terlebih dahulu.');
        if ($jml === false || $jml <= 0) throw new InvalidArgumentException('Jumlah harus bilangan bulat lebih dari nol.');
        if ($jml > 9999999) throw new InvalidArgumentException('Jumlah terlalu besar.');

        $pdo->beginTransaction();
        $s = $pdo->prepare('SELECT stok FROM barang WHERE id_barang = ? FOR UPDATE');
        $s->execute([$idb]);
        $sebelum = (int)$s->fetchColumn();

        if (!$masuk && $jml > $sebelum) {
            throw new InvalidArgumentException(
                "Stok tidak cukup. Stok tersedia: {$sebelum} " . e($barangMap[$idb]['satuan']) . ", diminta: {$jml}."
            );
        }
        $sesudah = $masuk ? $sebelum + $jml : $sebelum - $jml;

        $pdo->prepare('UPDATE barang SET stok = ? WHERE id_barang = ?')->execute([$sesudah, $idb]);
        if ($masuk) {
            $pdo->prepare('INSERT INTO barang_masuk (tanggal_masuk, id_barang, id_pemasok, jumlah, keterangan, id_user) VALUES (?,?,?,?,?,?)')
                ->execute([$tgl, $idb, $idp, $jml, $ket, $user['id']]);
        } else {
            $pdo->prepare('INSERT INTO barang_keluar (tanggal_keluar, id_barang, jumlah, keterangan, id_user) VALUES (?,?,?,?,?)')
                ->execute([$tgl, $idb, $jml, $ket, $user['id']]);
        }
        $pdo->prepare('INSERT INTO riwayat_stok (id_barang, tanggal, jenis_transaksi, jumlah, stok_sebelum, stok_sesudah, id_user) VALUES (?,?,?,?,?,?,?)')
            ->execute([$idb, $tgl, $jenis, $jml, $sebelum, $sesudah, $user['id']]);
        $pdo->commit();

        $namaBarang = $barangMap[$idb]['nama_barang'];
        catat_log($user['id'], "Catat barang $jenis: $namaBarang jumlah $jml");
        flash("Transaksi berhasil disimpan. Stok {$namaBarang} sekarang {$sesudah} " . $barangMap[$idb]['satuan'] . '.');
        redirect($_SERVER['REQUEST_URI']);
    } catch (InvalidArgumentException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $err = $e->getMessage();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

// Riwayat (khusus admin)
$rows = [];
if ($user['role'] === 'admin') {
    $dari = $_GET['dari'] ?? ''; $sampai = $_GET['sampai'] ?? ''; $q = trim($_GET['q'] ?? '');
    $page = max(1, (int)($_GET['page'] ?? 1)); $per = 20;
    $sql = "SELECT t.$kolTgl AS tgl, b.kode_barang, b.nama_barang, t.jumlah, "
         . ($masuk ? 'p.nama_pemasok' : "COALESCE(t.keterangan,'-')")
         . " AS pihak, t.keterangan, u.nama_user
            FROM $tbl t
            JOIN barang b ON b.id_barang = t.id_barang
            JOIN users u ON u.id_user = t.id_user"
         . ($masuk ? ' JOIN pemasok p ON p.id_pemasok = t.id_pemasok' : '')
         . " WHERE b.nama_barang LIKE ? AND t.$kolTgl BETWEEN ? AND ?
            ORDER BY t.$kolTgl DESC, t.$pk DESC";
    $params = ["%$q%", $dari ?: '1000-01-01', $sampai ?: '9999-12-31'];
    $total = (int)$pdo->prepare("SELECT COUNT(*) FROM $tbl t JOIN barang b ON b.id_barang = t.id_barang" . ($masuk ? ' JOIN pemasok p ON p.id_pemasok = t.id_pemasok' : '') . " WHERE b.nama_barang LIKE ? AND t.$kolTgl BETWEEN ? AND ?")->execute($params) ? (int)$pdo->prepare("SELECT COUNT(*) FROM $tbl t JOIN barang b ON b.id_barang = t.id_barang" . ($masuk ? ' JOIN pemasok p ON p.id_pemasok = t.id_pemasok' : '') . " WHERE b.nama_barang LIKE ? AND t.$kolTgl BETWEEN ? AND ?")->execute($params) : 0;
    $sc = $pdo->prepare("SELECT COUNT(*) FROM $tbl t JOIN barang b ON b.id_barang = t.id_barang" . ($masuk ? ' JOIN pemasok p ON p.id_pemasok = t.id_pemasok' : '') . " WHERE b.nama_barang LIKE ? AND t.$kolTgl BETWEEN ? AND ?");
    $sc->execute($params); $total = (int)$sc->fetchColumn();
    $s = $pdo->prepare($sql . " LIMIT $per OFFSET " . (($page - 1) * $per));
    $s->execute($params); $rows = $s->fetchAll();
}

require __DIR__ . '/includes/header.php';
?>

<section class="panel tx-panel" data-card>
  <div class="tx-header">
    <div class="tx-tabs">
      <a href="transaksi.php?jenis=masuk" class="tx-tab <?= $masuk ? 'on' : '' ?>">
        <span class="tx-tab-icon in"></span> Barang Masuk
      </a>
      <a href="transaksi.php?jenis=keluar" class="tx-tab <?= !$masuk ? 'on' : '' ?>">
        <span class="tx-tab-icon out"></span> Barang Keluar
      </a>
    </div>
  </div>

  <?php if ($err): ?><p class="alert" role="alert"><?= e($err) ?></p><?php endif; ?>

  <?php if (!$barang || ($masuk && !$pemasok)): ?>
    <p class="empty">Data belum lengkap. Minta Admin mengisi
      <?= !$barang ? '<a href="barang.php">Data Barang</a>' : '<a href="pemasok.php">Data Pemasok</a>' ?>
      terlebih dahulu.</p>
  <?php else: ?>
  <form method="post" class="form tx-form" id="txForm"><?= csrf_field() ?>
    <label>Tanggal Transaksi
      <input type="date" name="tanggal" value="<?= e($_POST['tanggal'] ?? date('Y-m-d')) ?>"
             required max="<?= date('Y-m-d') ?>">
    </label>

    <label>Barang
      <select name="id_barang" required id="selectBarang">
        <option value="">Pilih barang...</option>
        <?php foreach ($barangOpts as $k => $l): ?>
          <option value="<?= $k ?>" <?= (int)($_POST['id_barang'] ?? 0) === $k ? 'selected' : '' ?>>
            <?= e($l) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>

    <div class="stok-info" id="stokInfo" aria-live="polite">
      <span class="stok-info-label">Stok tersedia:</span>
      <span class="stok-info-val" id="stokVal">—</span>
    </div>

    <?php if ($masuk): ?>
    <label>Pemasok
      <select name="id_pemasok" required>
        <option value="">Pilih pemasok...</option>
        <?php foreach ($pemasok as $k => $l): ?>
          <option value="<?= $k ?>" <?= (int)($_POST['id_pemasok'] ?? 0) === $k ? 'selected' : '' ?>>
            <?= e($l) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>
    <?php endif; ?>

    <label>Jumlah
      <input type="number" name="jumlah" min="1" max="9999999" step="1"
             value="<?= e($_POST['jumlah'] ?? '') ?>" required placeholder="0"
             id="inputJumlah">
    </label>

    <label class="wide">Keterangan<?= $masuk ? '' : ' / Tujuan pengeluaran' ?>
      <textarea name="keterangan" rows="2" placeholder="Opsional" maxlength="500"><?= e($_POST['keterangan'] ?? '') ?></textarea>
    </label>

    <div class="actions wide">
      <button class="btn" type="submit" id="btnSimpan">
        <span>Simpan Transaksi</span>
      </button>
      <?php if (!$masuk): ?>
      <div class="tx-warning" id="txWarning" aria-live="assertive" hidden>
        <span class="tx-warning-icon">⚠</span>
        <span id="txWarningMsg"></span>
      </div>
      <?php endif; ?>
    </div>
  </form>
  <?php endif; ?>
</section>

<?php if ($user['role'] === 'admin'): ?>
<section class="panel" data-card>
  <h2>Riwayat Barang <?= ucfirst($jenis) ?></h2>
  <form method="get" class="bar" aria-label="Filter riwayat">
    <input type="hidden" name="jenis" value="<?= $jenis ?>">
    <label>Dari<input type="date" name="dari" value="<?= e($dari ?? '') ?>"></label>
    <label>Sampai<input type="date" name="sampai" value="<?= e($sampai ?? '') ?>"></label>
    <label>Nama barang<input name="q" value="<?= e($q ?? '') ?>" placeholder="Cari nama barang..."></label>
    <button class="btn sm" type="submit">Saring</button>
    <?php if (($dari ?? '') || ($sampai ?? '') || ($q ?? '')): ?>
      <a href="transaksi.php?jenis=<?= $jenis ?>" class="btn sm ghost-d">Reset</a>
    <?php endif; ?>
  </form>
  <?php if (!$rows): ?>
    <p class="empty">Belum ada riwayat pada filter ini.</p>
  <?php else: ?>
    <div class="scroll">
      <table class="tbl">
        <thead><tr>
          <th>Tanggal</th><th>Kode</th><th>Barang</th>
          <th class="r">Jumlah</th>
          <?= $masuk ? '<th>Pemasok</th>' : '<th>Keterangan</th>' ?>
          <th>Dicatat oleh</th>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= tgl($r['tgl']) ?></td>
            <td class="mono"><?= e($r['kode_barang']) ?></td>
            <td><?= e($r['nama_barang']) ?></td>
            <td class="r"><?= number_format((int)$r['jumlah']) ?></td>
            <td><?= e($r['pihak']) ?></td>
            <td><?= e($r['nama_user']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= pager($total, $per, $page) ?>
  <?php endif; ?>
</section>

<script>
(function(){
  var sel = document.getElementById('selectBarang');
  var valEl = document.getElementById('stokVal');
  var warn = document.getElementById('txWarning');
  var warnMsg = document.getElementById('txWarningMsg');
  var inputJml = document.getElementById('inputJumlah');
  var isMasuk = <?= $masuk ? 'true' : 'false' ?>;

  function updateStok() {
    var id = sel.value;
    if (!id) { valEl.textContent = '—'; return; }
    fetch('transaksi.php?jenis=<?= $jenis ?>&stok_barang=' + id)
      .then(function(r){ return r.json(); })
      .then(function(d){
        valEl.textContent = d.stok + ' ' + d.satuan;
        checkWarn(d.stok);
      }).catch(function(){ valEl.textContent = '—'; });
  }

  function checkWarn(stok) {
    if (!isMasuk && warn && inputJml) {
      var jml = parseInt(inputJml.value, 10) || 0;
      if (jml > stok) {
        warnMsg.textContent = 'Jumlah melebihi stok tersedia (' + stok + ').';
        warn.hidden = false;
      } else {
        warn.hidden = true;
      }
    }
  }

  if (sel) {
    sel.addEventListener('change', updateStok);
    if (sel.value) updateStok();
  }
  if (inputJml) {
    inputJml.addEventListener('input', function(){
      var stokText = valEl.textContent.split(' ')[0];
      checkWarn(parseInt(stokText, 10) || 0);
    });
  }
})();
</script>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
