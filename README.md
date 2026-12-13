# DompetKu

> Keuangan pribadi & UMKM: kantong, transaksi, anggaran

DompetKu adalah aplikasi pencatat keuangan pribadi dan UMKM: uang ditempatkan pada beberapa kantong (tunai, rekening bank, e-wallet), setiap pemasukan/pengeluaran dicatat per kategori, dan anggaran bulanan dibandingkan otomatis terhadap realisasinya.

## Latar belakang & tujuan

Banyak orang dan warung mencampur uang tunai, transfer, dan e-wallet sehingga saldo hanya diketahui dengan menghitung manual dan anggaran bocor tanpa terasa. DompetKu memberi setiap tempat uangnya satu kantong bersaldo terhitung, seluruh arus masuk-keluar berkategori, dan perbandingan anggaran vs realisasi bulanan dengan indikator warna sehingga keterbatasan dana terlihat sebelum habis.

## Target pengguna

Individu pekerja dan keluarga, freelancer, serta pemilik UMKM yang membutuhkan kontrol arus kas sederhana.

## Fitur utama

- Banyak kantong uang: tunai, bank, dan e-wallet — saldo tiap kantong terhitung otomatis dari saldo awal ditambah pemasukan dikurangi pengeluaran.
- Transaksi pemasukan dan pengeluaran berkategori (makanan, transportasi, operasional toko, gaji, dan sebagainya) dengan tanggal dan keterangan.
- Anggaran bulanan per kategori pengeluaran dengan realisasi otomatis, sisa anggaran, dan indikator terpakai berwarna (hijau < 75%, kuning ≥ 75%, merah ≥ 100%).
- Dashboard keuangan: total saldo semua kantong, pemasukan dan pengeluaran bulan berjalan, sisa bulan ini, serta daftar transaksi terakhir.
- Laporan keuangan siap cetak: saldo per kantong, anggaran vs realisasi, dan pengeluaran terbesar per kategori.
- Seluruh nominal tampil terformat Rupiah dan hanya dapat diakses setelah login.
- Modul Kantong Uang: tambah, tampil daftar, cari, ubah, hapus data kantong. Tempat uang: dompet tunai, rekening, atau e-wallet.
- Modul Kategori: tambah, tampil daftar, cari, ubah, hapus data kategori. Pengelompokan pemasukan dan pengeluaran.
- Modul Transaksi: tambah, tampil daftar, cari, ubah, hapus data transaksi. Catatan arus uang masuk dan keluar.
- Modul Anggaran: tambah, tampil daftar, cari, ubah, hapus data anggaran. Batas pengeluaran bulanan per kategori (format bulan YYYY-MM).
- Laporan ringkasan semua data yang dapat dicetak dari browser (Ctrl+P).

## Teknologi

- PHP 8.4 (server aplikasi dan server bawaan `php -S`)
- PDO + SQLite (basis data lokal satu berkas, tanpa server basis data terpisah)
- HTML/CSS responsif (desktop & mobile), bahasa Indonesia.
- Pengujian otomatis: smoke test HTTP (`tests/smoke_test.py`) + screenshot browser asli (Playwright).

## Arsitektur

Aplikasi memakai pola MVC ringan: `public/index.php` adalah front controller/router, `modules/` berisi controller+view per domain (CRUD generik dan alur khusus), `core/` berisi layanan bersama (koneksi DB, keamanan, layout), dan data disimpan di SQLite melalui PDO. Pola ini sengaja dibuat tanpa dependensi eksternal agar instalasi sesederhana menjalankan `php -S`.

## Persyaratan sistem

- PHP 8.4+ dengan ekstensi PDO SQLite (`pdo_sqlite`) — atau Node.js 26+ untuk aplikasi Node.
- Browser modern (Chrome/Edge/Firefox). Tidak memerlukan server basis data terpisah dan tidak wajib memakai internet.

## Instalasi & menjalankan

```bash
php seed.php --force   # opsional: buat ulang database + data demo dari nol
php -S 127.0.0.1:8791 -t public
# buka http://127.0.0.1:8791
```
Database `database/app.sqlite` juga dibuat otomatis saat aplikasi pertama kali dibuka; `seed.php` dipakai bila ingin mengatur ulang ke data demo awal dari nol. Tidak ada `composer install` karena aplikasi tidak memakai dependensi eksternal.

## Akun demo awal

| Username | Kata sandi awal | Peran | Nama |
|---|---|---|---|
| `admin` | `admin123` | Pemilik | Pemilik Dompet |
| `staff` | `staff123` | Anggota Keluarga | Anggota Keluarga |

> Kata sandi di atas adalah kata sandi demo awal. Ganti sebelum dipakai dengan data nyata.

## Konfigurasi environment

Lihat `.env.example`. Aplikasi SQLite berjalan tanpa konfigurasi wajib; berkas `.env` tidak diperlukan untuk menjalankan demo. Jangan pernah meng-commit berkas `.env` atau kredensial nyata.

## Database setup

Skema dibuat otomatis saat pertama kali aplikasi dibuka (atau jalankan `php seed.php --force`). Struktur tabel:

Tabel `users`: `id`, `username` (unik), `password_hash`, `name`, `role`, `created_at`.
- `kantong` — Kantong Uang: `id`, `nama` (text), `tipe` (options), `saldo_awal` (money), `created_at`, `updated_at`.
- `kategori_transaksi` — Kategori: `id`, `nama` (text), `jenis` (options), `created_at`, `updated_at`.
- `transaksi` — Transaksi: `id`, `kantong_id` (ref), `kategori_id` (ref), `tanggal` (date), `keterangan` (text), `jumlah` (money), `jenis` (options), `created_at`, `updated_at`.
- `anggaran` — Anggaran: `id`, `kategori_id` (ref), `bulan` (text), `batas` (money), `keterangan` (text), `created_at`, `updated_at`.

Relasi antar tabel memakai foreign key logis pada field bertipe `ref` (mis. produk → kategori). Detail skema lengkap ada di `docs/Technical-Documentation.pdf`.

## Cara menggunakan (ringkas)

1. Buka aplikasi, masuk dengan akun demo di atas.
2. Mulai dari Dashboard untuk melihat ringkasan.
3. Kelola data lewat menu modul di sidebar; gunakan kotak pencarian untuk menyaring daftar.
4. Cetak laporan dari menu Laporan dengan tombol Cetak / Ctrl+P pada browser.

Panduan lengkap per fitur ada di `docs/User-Manual.pdf`.

## Testing

```bash
# terminal 1: jalankan server (sesuai bagian Instalasi)
# terminal 2:
python tests/smoke_test.py 8791
```

Smoke test memeriksa: akses tanpa login ditolak, kata sandi salah ditolak, login berhasil, dashboard tampil, tambah/ubah/hapus data pada modul utama, dan logout mengakhiri sesi. Hasil terakhir tersimpan di `tests/results.json`.

## Struktur direktori

```
public/index.php      front controller (router + halaman login)
public/assets/style.css  tema tampilan (warna utama per aplikasi)
core/db.php           koneksi PDO SQLite, skema, dan seed awal
core/config.php       konfigurasi aplikasi & definisi modul
core/helpers.php      escaping, CSRF, flash message, format Rupiah/tanggal
core/layout.php       sidebar, topbar, kartu statistik
modules/generic.php   CRUD generik (daftar/cari/tambah/ubah/hapus + laporan)
modules/dashboard.php dashboard khusus aplikasi ini
modules/custom.php    alur bisnis khusus aplikasi ini (bila ada)
seed.php              buat ulang database demo (CLI)
tests/                smoke_test.py + config.json + results.json
docs/screenshots/     screenshot aplikasi yang benar-benar berjalan
docs/*.pdf            user manual & dokumentasi teknis
spec.json             definisi produk (modul, field, pengguna demo)
database/             app.sqlite (dibuat otomatis, tidak di-commit)
```

## Screenshot

![01-login.png](docs/screenshots/01-login.png)
![02-dashboard.png](docs/screenshots/02-dashboard.png)
![03-kantong.png](docs/screenshots/03-kantong.png)
![04-kategori_transaksi.png](docs/screenshots/04-kategori_transaksi.png)
![05-transaksi.png](docs/screenshots/05-transaksi.png)
![06-anggaran.png](docs/screenshots/06-anggaran.png)
![07-form-tambah.png](docs/screenshots/07-form-tambah.png)
![08-laporan.png](docs/screenshots/08-laporan.png)
![99-mobile-dashboard.png](docs/screenshots/99-mobile-dashboard.png)

## Batasan yang diketahui

- S
- a
- l
- d
- o
-  
- a
- d
- a
- l
- a
- h
-  
- h
- a
- s
- i
- l
-  
- p
- e
- n
- j
- u
- m
- l
- a
- h
- a
- n
-  
- c
- a
- t
- a
- t
- a
- n
-  
- (
- b
- u
- k
- a
- n
-  
- r
- e
- k
- o
- n
- s
- i
- l
- i
- a
- s
- i
-  
- o
- t
- o
- m
- a
- t
- i
- s
-  
- d
- e
- n
- g
- a
- n
-  
- b
- a
- n
- k
- /
- e
- -
- w
- a
- l
- l
- e
- t
- )
- .
-  
- T
- r
- a
- n
- s
- f
- e
- r
-  
- a
- n
- t
- a
- r
- -
- k
- a
- n
- t
- o
- n
- g
-  
- d
- i
- c
- a
- t
- a
- t
-  
- s
- e
- b
- a
- g
- a
- i
-  
- d
- u
- a
-  
- t
- r
- a
- n
- s
- a
- k
- s
- i
-  
- (
- p
- e
- n
- g
- e
- l
- u
- a
- r
- a
- n
-  
- d
- i
-  
- k
- a
- n
- t
- o
- n
- g
-  
- a
- s
- a
- l
-  
- d
- a
- n
-  
- p
- e
- m
- a
- s
- u
- k
- a
- n
-  
- d
- i
-  
- k
- a
- n
- t
- o
- n
- g
-  
- t
- u
- j
- u
- a
- n
-  
- b
- e
- r
- k
- a
- t
- e
- g
- o
- r
- i
-  
- T
- r
- a
- n
- s
- f
- e
- r
- )
-  
- a
- g
- a
- r
-  
- s
- a
- l
- d
- o
-  
- t
- e
- t
- a
- p
-  
- a
- k
- u
- r
- a
- t
- .

## Status proyek

- Status: **berfungsi penuh untuk skala kecil-menengah** (MVP produksi ringan). Teruji dengan smoke test otomatis dan diverifikasi lewat screenshot aplikasi yang benar-benar berjalan.
- Dokumentasi: `docs/User-Manual.pdf` dan `docs/Technical-Documentation.pdf`.

## Lisensi

Penggunaan dan modifikasi bebas untuk keperluan internal dan pengembangan lanjutan. Sertakan atribusi bila didistribusikan ulang.
