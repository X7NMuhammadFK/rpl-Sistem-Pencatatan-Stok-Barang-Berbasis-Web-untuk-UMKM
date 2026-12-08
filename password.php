<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login(); $judul = 'Ganti Password'; $err = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $lama = (string)($_POST['lama'] ?? ''); $baru = (string)($_POST['baru'] ?? ''); $ulang = (string)($_POST['ulang'] ?? '');
    $s = db()->prepare('SELECT password FROM users WHERE id_user = ?'); $s->execute([$user['id']]);
    if (!password_verify($lama, (string)$s->fetchColumn())) $err = 'Password lama salah.';
    elseif (strlen($baru) < 6) $err = 'Password baru minimal 6 karakter.';
    elseif ($baru !== $ulang) $err = 'Konfirmasi password tidak sama.';
    else {
        db()->prepare('UPDATE users SET password = ? WHERE id_user = ?')->execute([password_hash($baru, PASSWORD_BCRYPT), $user['id']]);
        catat_log($user['id'], 'Ganti password');
        flash('Password berhasil diganti.');
        redirect('password.php');
    }
}
require __DIR__ . '/includes/header.php';
?>
<section class="panel" data-card>
  <?php if ($err): ?><p class="alert" role="alert"><?= e($err) ?></p><?php endif; ?>
  <form method="post" class="form"><?= csrf_field() ?>
    <label>Password lama<input type="password" name="lama" required></label>
    <label>Password baru<input type="password" name="baru" minlength="6" required></label>
    <label>Ulangi password baru<input type="password" name="ulang" minlength="6" required></label>
    <div class="actions"><button class="btn" type="submit">Simpan password</button></div>
  </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
