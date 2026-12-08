<?php
// Jalankan SEKALI setelah import database/schema.sql, lalu HAPUS file ini.
require_once __DIR__ . '/includes/db.php';
$pdo = db();
if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
    exit('Akun sudah ada. Hapus file install.php.');
}
$akun = [
    ['admin',    'admin123',    'Administrator',  'admin'],
    ['pemilik',  'pemilik123',  'Pemilik UMKM',   'pemilik'],
    ['karyawan', 'karyawan123', 'Petugas Gudang', 'karyawan'],
];
$st = $pdo->prepare('INSERT INTO users (username, password, nama_user, role) VALUES (?,?,?,?)');
foreach ($akun as [$u, $p, $n, $r]) $st->execute([$u, password_hash($p, PASSWORD_BCRYPT), $n, $r]);
echo 'Selesai. Akun contoh dibuat (admin/admin123, pemilik/pemilik123, karyawan/karyawan123). Hapus install.php, lalu ganti password.';
