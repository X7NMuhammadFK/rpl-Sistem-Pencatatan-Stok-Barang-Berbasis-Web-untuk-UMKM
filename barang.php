<?php
require_once __DIR__ . '/includes/crud.php';
$kat = db()->query('SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori')->fetchAll(PDO::FETCH_KEY_PAIR);
crud_page([
    'title' => 'Data Barang', 'table' => 'barang', 'pk' => 'id_barang',
    'from' => 'barang b JOIN kategori k ON k.id_kategori = b.id_kategori',
    'select' => 'b.*, k.nama_kategori', 'order' => 'b.nama_barang', 'search' => ['b.kode_barang', 'b.nama_barang'],
    'fields' => [
        ['name' => 'kode_barang', 'label' => 'Kode barang', 'req' => true],
        ['name' => 'nama_barang', 'label' => 'Nama barang', 'req' => true],
        ['name' => 'id_kategori', 'label' => 'Kategori', 'type' => 'select', 'options' => $kat, 'req' => true],
        ['name' => 'satuan', 'label' => 'Satuan (pcs, kg, dus)', 'req' => true],
        ['name' => 'harga_beli', 'label' => 'Harga beli (Rp)', 'type' => 'number'],
        ['name' => 'harga_jual', 'label' => 'Harga jual (Rp)', 'type' => 'number'],
        ['name' => 'stok_awal', 'label' => 'Stok awal', 'type' => 'number', 'on' => 'create'],
        ['name' => 'stok_minimum', 'label' => 'Stok minimum', 'type' => 'number'],
        ['name' => 'keterangan', 'label' => 'Keterangan', 'type' => 'textarea'],
    ],
    'hook' => fn($d, $new) => $new ? $d + ['stok' => $d['stok_awal'], 'tanggal_pencatatan' => date('Y-m-d')] : $d,
    'cols' => [['Kode', 'kode_barang'], ['Nama', 'nama_barang'], ['Kategori', 'nama_kategori'], ['Satuan', 'satuan'],
               ['Harga beli', 'harga_beli', 'rp'], ['Harga jual', 'harga_jual', 'rp'], ['Stok', 'stok'], ['Min', 'stok_minimum']],
    'guard' => 'SELECT COUNT(*) FROM riwayat_stok WHERE id_barang = ?',
    'guard_msg' => 'Barang sudah punya riwayat transaksi, jadi tidak bisa dihapus.',
]);
