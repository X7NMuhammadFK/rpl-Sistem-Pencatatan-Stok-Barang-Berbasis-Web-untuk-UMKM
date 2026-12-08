# Rancang Bangun Sistem Pencatatan Stok Barang Berbasis Web untuk UMKM

Dokumen Rekayasa Perangkat Lunak (RPL), diajukan untuk memenuhi persyaratan memperoleh gelar Sarjana.

## Identitas

| No | Nama | NPM |
| :---: | --- | --- |
| 1 | M. Feri Kurniawan | 202343502365 |
| 2 | Wahyudin | 202343502344 |
| 3 | Farhan Eka Aditia | 202343502348 |

**Program Studi:** Teknik Informatika
**Fakultas:** Teknik dan Ilmu Komputer
**Universitas:** Universitas Indraprasta PGRI
**Kota/Tahun:** Jakarta, 2026

---

## Tentang Aplikasi

**Stok UMKM** adalah sistem pencatatan stok barang berbasis PHP dan MySQL. Aplikasi ini mencatat barang masuk dan keluar, memantau stok minimum, dan menyediakan laporan yang bisa dicetak atau diunduh sebagai CSV.

## Fitur

- **Dashboard:** ringkasan stok, barang yang perlu diisi ulang, dan aktivitas terbaru
- **Master data:** barang, kategori, dan pemasok
- **Transaksi:** barang masuk dan keluar (stok tidak bisa minus)
- **Stok dan riwayat:** stok terkini serta jejak setiap perubahan stok
- **Laporan:** stok, barang masuk, barang keluar, dan stok minimum (cetak atau CSV)
- **Pengguna:** kelola akun, peran, dan status aktif
- **Log aktivitas:** aksi penting tercatat otomatis

## Hak Akses

| Halaman | Admin | Pemilik | Karyawan |
| --- | :---: | :---: | :---: |
| Dashboard, Stok, Riwayat, Ganti Password | Ya | Ya | Ya |
| Barang, Kategori, Pemasok, Pengguna | Ya | - | - |
| Barang Masuk dan Keluar | Ya | - | Ya |
| Laporan | Ya | Ya | - |

## Teknologi

PHP (PDO, tanpa framework), MySQL/MariaDB, HTML, CSS, dan JavaScript murni.

## Struktur Proyek

```text
stok-umkm-redesign/
├── assets/            # CSS dan JavaScript
├── config/            # Konfigurasi database
├── database/          # schema.sql, stok_umkm_lengkap.sql, migration_v2.sql
├── includes/          # Auth, koneksi DB, layout, helper, CRUD generik
├── barang.php, kategori.php, pemasok.php
├── transaksi.php, stok.php, riwayat.php, laporan.php
├── pengguna.php, password.php, dashboard.php
├── login.php, logout.php, index.php
└── install.php        # Pembuat akun awal (hapus setelah dipakai)
```

## Instalasi

**Kebutuhan:** PHP 7.4+ dengan `pdo_mysql`, MySQL atau MariaDB, dan web server lokal (XAMPP, Laragon, atau sejenisnya).

1. Letakkan folder proyek di `htdocs/` (XAMPP) atau `www/` (Laragon).

2. Impor database, pilih salah satu:
   - `database/stok_umkm_lengkap.sql`: struktur dan data contoh. File ini menjalankan `DROP DATABASE`, jadi data lama bernama `stok_umkm` akan hilang.
   - `database/schema.sql`: struktur kosong. Setelah itu buka `/install.php` sekali untuk membuat akun, lalu hapus file tersebut.

3. (Opsional) Impor `database/migration_v2.sql` untuk menambah index. File ini hanya jalan di MariaDB.

4. Sesuaikan `config/config.php`:

   ```php
   const DB_HOST = 'localhost';
   const DB_NAME = 'stok_umkm';
   const DB_USER = 'root';
   const DB_PASS = '';
   ```

5. Buka `localhost/stok-umkm-redesign/` di browser, lalu login.

## Akun Contoh

| Peran | Username | Password |
| --- | --- | --- |
| Admin | `admin` | `admin123` |
| Pemilik | `pemilik` | `pemilik123` |
| Karyawan | `karyawan` | `karyawan123` |

Segera ganti password lewat menu Ganti Password sebelum dipakai sungguhan.

## Keamanan

- Password di-hash dengan bcrypt
- Prepared statements (PDO) dan token CSRF
- Output di-escape untuk mencegah XSS
- Cookie sesi HttpOnly dan SameSite, timeout sesi 30 menit
- Maksimal 5 percobaan login gagal per 15 menit
- Akses halaman dibatasi per peran
