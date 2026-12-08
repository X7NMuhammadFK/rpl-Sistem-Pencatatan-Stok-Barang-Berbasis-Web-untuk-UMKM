<?php
require_once __DIR__ . '/includes/auth.php';

if (current_user()) { header('Location: dashboard.php'); exit; }

$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    if (login_check_throttle($ip)) {
        $error = 'Terlalu banyak percobaan masuk. Tunggu 15 menit lalu coba lagi.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        $st = db()->prepare('SELECT * FROM users WHERE username = ?');
        $st->execute([$username]);
        $u = $st->fetch();

        if ($u && !$u['status_aktif']) {
            login_record_fail();
            $error = 'Akun Anda telah dinonaktifkan. Hubungi Admin.';
        } elseif ($u && password_verify($password, $u['password'])) {
            login_reset_throttle();
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)$u['id_user'], 'nama' => $u['nama_user'], 'role' => $u['role']];
            $_SESSION['last'] = time();
            catat_log((int)$u['id_user'], 'Login');
            header('Location: dashboard.php');
            exit;
        } else {
            login_record_fail();
            $error = 'Username atau password salah.';
        }
    }
} elseif (($_GET['pesan'] ?? '') === 'timeout') {
    $error = 'Sesi berakhir. Silakan masuk kembali.';
}
?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk — Stok UMKM</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="login-body">
<div class="login">

  <section class="login-hero">
    <div class="login-hero-top">
      <div class="login-hero-logo">
        <div class="login-hero-logo-icon">
          <svg viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect x="2" y="6" width="16" height="12" rx="1.5" fill="#1a2332"/>
            <path d="M2 9h16" stroke="#e8a900" stroke-width="1.5"/>
            <path d="M7 6V4a3 3 0 0 1 6 0v2" stroke="#1a2332" stroke-width="1.5" stroke-linecap="round"/>
            <rect x="8" y="11" width="4" height="3" rx=".5" fill="#e8a900"/>
          </svg>
        </div>
        <div>
          <span class="login-hero-logo-text">Stok UMKM</span>
          <span class="login-hero-logo-sub">Manajemen Inventaris</span>
        </div>
      </div>
    </div>
    <div class="login-hero-bottom">
      <h1>Kelola stok barang UMKM Anda dengan mudah.</h1>
      <p class="sub">Catat barang masuk dan keluar, pantau stok, dan cetak laporan kapan saja.</p>
      <ul class="login-features" aria-hidden="true">
        <li>Pantau stok secara real-time</li>
        <li>Riwayat transaksi lengkap</li>
        <li>Laporan ekspor ke CSV</li>
        <li>Hak akses per peran pengguna</li>
      </ul>
    </div>
  </section>

  <section class="login-form">
    <form method="post" autocomplete="off" novalidate>
      <div class="login-brand-mobile">
        <div class="login-brand-mobile-icon">
          <svg viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect x="2" y="6" width="16" height="12" rx="1.5" fill="#1a2332"/>
            <path d="M2 9h16" stroke="#e8a900" stroke-width="1.5"/>
            <path d="M7 6V4a3 3 0 0 1 6 0v2" stroke="#1a2332" stroke-width="1.5" stroke-linecap="round"/>
            <rect x="8" y="11" width="4" height="3" rx=".5" fill="#e8a900"/>
          </svg>
        </div>
        Stok UMKM
      </div>

      <div class="login-form-head">
        <h2>Masuk ke akun Anda</h2>
        <p class="login-form-desc">Masukkan username dan password untuk melanjutkan.</p>
      </div>

      <?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>

      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

      <label>Username
        <input name="username" required autofocus autocomplete="username"
               value="<?= e($_POST['username'] ?? '') ?>" maxlength="50"
               placeholder="Masukkan username">
      </label>
      <label>Password
        <input name="password" type="password" required autocomplete="current-password"
               maxlength="255" placeholder="Masukkan password">
      </label>

      <button class="btn" type="submit" style="width:100%;justify-content:center;padding:.7rem 1.1rem">
        Masuk
      </button>

      <div class="login-divider"></div>
      <p class="login-hint">Hubungi Admin jika lupa password atau akun Anda dinonaktifkan.</p>
    </form>
  </section>

</div>
<script src="assets/js/app.js" defer></script>
</body>
</html>
