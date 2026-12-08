<?php
require_once __DIR__ . '/includes/crud.php';
crud_page([
    'title' => 'Data Pemasok', 'table' => 'pemasok', 'pk' => 'id_pemasok',
    'from' => 'pemasok', 'select' => '*', 'order' => 'nama_pemasok', 'search' => ['kode_pemasok', 'nama_pemasok'],
    'fields' => [
        ['name' => 'kode_pemasok', 'label' => 'Kode pemasok', 'req' => true],
        ['name' => 'nama_pemasok', 'label' => 'Nama pemasok', 'req' => true],
        ['name' => 'no_telepon', 'label' => 'No. telepon'],
        ['name' => 'email', 'label' => 'Email', 'type' => 'email'],
        ['name' => 'alamat', 'label' => 'Alamat', 'type' => 'textarea'],
        ['name' => 'keterangan', 'label' => 'Keterangan', 'type' => 'textarea'],
    ],
    'cols' => [['Kode', 'kode_pemasok'], ['Nama', 'nama_pemasok'], ['Telepon', 'no_telepon'], ['Email', 'email']],
    'guard' => 'SELECT COUNT(*) FROM barang_masuk WHERE id_pemasok = ?',
    'guard_msg' => 'Pemasok sudah dipakai dalam transaksi, jadi tidak bisa dihapus.',
]);
