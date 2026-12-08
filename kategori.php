<?php
require_once __DIR__ . '/includes/crud.php';
crud_page([
    'title' => 'Kategori Barang', 'table' => 'kategori', 'pk' => 'id_kategori',
    'from' => 'kategori', 'select' => '*', 'order' => 'nama_kategori', 'search' => ['nama_kategori'],
    'fields' => [
        ['name' => 'nama_kategori', 'label' => 'Nama kategori', 'req' => true],
        ['name' => 'keterangan', 'label' => 'Keterangan', 'type' => 'textarea'],
    ],
    'cols' => [['Nama kategori', 'nama_kategori'], ['Keterangan', 'keterangan']],
    'guard' => 'SELECT COUNT(*) FROM barang WHERE id_kategori = ?',
    'guard_msg' => 'Kategori masih dipakai oleh data barang, jadi tidak bisa dihapus.',
]);
