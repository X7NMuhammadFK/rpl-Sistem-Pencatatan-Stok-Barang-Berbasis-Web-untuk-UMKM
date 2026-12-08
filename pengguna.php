<?php
require_once __DIR__ . '/includes/crud.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'reset') {
    $u = require_role(['admin']); csrf_check();
    $pw = (string)($_POST['password'] ?? ''); $id = (int)($_POST['id'] ?? 0);
    if (strlen($pw) < 6) flash('Password minimal 6 karakter.');
    else {
        db()->prepare('UPDATE users SET password = ? WHERE id_user = ?')->execute([password_hash($pw, PASSWORD_BCRYPT), $id]);
        catat_log($u['id'], "Reset password pengguna #$id");
        flash('Password berhasil direset.');
    }
    redirect($_SERVER['REQUEST_URI']);
}
crud_page([
    'title' => 'Manajemen Pengguna', 'table' => 'users', 'pk' => 'id_user', 'no_delete' => true,
    'from' => 'users', 'select' => '*', 'order' => 'username', 'search' => ['username', 'nama_user'],
    'fields' => [
        ['name' => 'username', 'label' => 'Username', 'req' => true, 'on' => 'create'],
        ['name' => 'nama_user', 'label' => 'Nama lengkap', 'req' => true],
        ['name' => 'role', 'label' => 'Peran', 'type' => 'select', 'req' => true,
         'options' => ['admin' => 'Admin', 'pemilik' => 'Pemilik UMKM', 'karyawan' => 'Karyawan']],
        ['name' => 'status_aktif', 'label' => 'Status', 'type' => 'select', 'req' => true, 'on' => 'edit',
         'options' => ['1' => 'Aktif', '0' => 'Nonaktif']],
        ['name' => 'password', 'label' => 'Password (min. 6 karakter)', 'type' => 'password', 'req' => true, 'on' => 'create'],
    ],
    'hook' => function ($d, $new, $id, $u) {
        if ($new) {
            if (strlen($d['password']) < 6) return 'Password minimal 6 karakter.';
            $d['password'] = password_hash($d['password'], PASSWORD_BCRYPT);
        } elseif ($id === $u['id'] && ($d['status_aktif'] !== '1' || $d['role'] !== 'admin')) {
            return 'Anda tidak bisa menonaktifkan atau menurunkan peran akun sendiri.';
        }
        return $d;
    },
    'cols' => [['Username', 'username'], ['Nama', 'nama_user'], ['Peran', 'role', fn($v) => ucfirst($v)],
               ['Status', 'status_aktif', fn($v) => $v ? 'Aktif' : 'Nonaktif']],
    'row_extra' => fn($r) => '<form method="post" class="inline">' . csrf_field()
        . '<input type="hidden" name="action" value="reset"><input type="hidden" name="id" value="' . (int)$r['id_user'] . '">'
        . '<input type="password" name="password" placeholder="Password baru" minlength="6" required>'
        . '<button class="btn sm" type="submit">Reset</button></form>',
]);
