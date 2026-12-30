# TemuBalik — PHP Native + MySQL

Aplikasi web pelaporan barang hilang dan barang temuan untuk lingkungan kampus.

## Kebutuhan
- XAMPP (Apache + MySQL)
- PHP 8.0+ (disarankan 8.1+)
- Ekstensi PDO MySQL, Fileinfo
- Browser modern

## Instalasi
1. Ekstrak folder `temubalik` ke `C:\xampp\htdocs\temubalik`.
2. Jalankan Apache dan MySQL dari XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`.
4. Pilih menu Import, lalu impor `database/temubalik.sql`.
5. Periksa `config/database.php`. Default XAMPP biasanya user `root` dan password kosong.
6. Buka `http://localhost/temubalik/`.

## Akun demo
- Admin: `admin@temubalik.test` / `password`
- Mahasiswa: `mahasiswa@temubalik.test` / `password`

Akun demo hanya untuk pengujian lokal. Ganti password sebelum aplikasi dipakai sungguhan.

## Alur penggunaan
1. Mahasiswa daftar atau masuk.
2. Mahasiswa membuat laporan jenis `hilang` atau `ditemukan`.
3. Laporan masuk dengan status `menunggu`.
4. Admin memverifikasi atau menolak laporan.
5. Laporan barang temuan yang terverifikasi dapat diklaim mahasiswa lain.
6. Admin memeriksa pesan dan bukti kepemilikan, lalu menyetujui atau menolak klaim.
7. Keputusan klaim dicatat di `claim_updates`.

## Struktur folder
- `assets/` — CSS
- `config/` — koneksi PDO
- `database/` — SQL schema dan data demo
- `includes/` — fungsi, header, footer
- `uploads/` — foto laporan
- file PHP di root — halaman aplikasi

## Catatan pengembangan
- Query database menggunakan PDO prepared statements.
- Password disimpan menggunakan `password_hash()`.
- Form POST dilindungi token CSRF.
- Upload hanya menerima JPG, PNG, WEBP dengan batas 3 MB.
- Role admin diperiksa pada halaman admin.
- Untuk produksi, tambahkan HTTPS, pembatasan percobaan login, validasi email kampus, audit log, backup, serta kebijakan retensi foto.
