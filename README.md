# Pengajuan Beasiswa Rasya

Aplikasi PHP Native untuk proses pengajuan beasiswa mahasiswa. Implementasi saat ini mencakup tiga kebutuhan fungsional dari Jobsheet 12:

- **FR-01 – Login:** autentikasi akun demo mahasiswa menggunakan NIM dan password, session, serta regenerasi session ID.
- **FR-02 – Isi formulir:** mahasiswa mengisi identitas, program beasiswa, IPK, dan alasan pengajuan.
- **FR-03 – Unggah berkas:** KTM, transkrip nilai, dan KRS wajib diunggah dengan pemeriksaan MIME dan batas 2 MB per berkas.

Fokus fitur untuk tugas Pertemuan 14 adalah alur **FR-02 Isi Formulir Pengajuan**, yang terhubung dengan validasi data dan FR-03 sebagai prasyarat berkas. Unit test menguji keberhasilan pengajuan, email tidak valid, berkas wajib yang tidak lengkap, dan IPK di luar rentang.

## Teknologi

- PHP 8.1+
- HTML dan CSS
- PHP Session untuk autentikasi
- JSON untuk penyimpanan data demo
- PHPUnit untuk unit test
- GitHub Actions untuk CI (lint, test, build)

## Menjalankan aplikasi

1. Pastikan PHP tersedia: `php -v`.
2. Buka folder proyek ini di terminal.
3. Jalankan `php -S localhost:8000 -t public`.
4. Buka `http://localhost:8000`.

## Akun demo

- NIM: `254107060083`
- Password: `12345678`

Akun ini hanya untuk demonstrasi praktikum.

## Instalasi dependensi dan pengujian

```bash
composer install
composer lint
composer test
composer build
```

Atau jalankan seluruh tahap: `composer ci`.

## Dokumentasi API / kontrak form

Lihat [`docs/API.md`](docs/API.md). Aplikasi saat ini memakai form HTML berbasis session, bukan REST API terpisah. Dokumentasi menjelaskan endpoint halaman, field request, format unggahan, dan respons yang memang tersedia.

## Struktur proyek

```text
.github/workflows/ci.yml  Pipeline CI
public/                   Halaman web dan aset CSS
src/Domain/               Entitas domain
src/Service/               Aturan bisnis dan autentikasi
src/Infrastructure/        Repository JSON dan akun demo
src/test/                  Unit test PHPUnit
docs/API.md                Dokumentasi kontrak form
scripts/build.sh           Alur lint, test, build
storage/                   Data dan berkas unggahan demo
```

## Alur Git untuk tugas Pertemuan 14

```bash
git checkout -b feature/pengajuan-beasiswa
git add .
git commit -m "feat: implementasi formulir pengajuan beasiswa"
git push -u origin feature/pengajuan-beasiswa
```

Buat Pull Request dari `feature/pengajuan-beasiswa` ke `develop` (atau branch utama yang ditentukan dosen), pastikan pipeline CI lulus, lakukan review, lalu merge.

## Batasan ruang lingkup

Fitur verifikasi petugas, perubahan status oleh petugas, notifikasi, dan pencairan dana belum menjadi bagian aplikasi ini. Data masih menggunakan JSON untuk keperluan demonstrasi, bukan penggunaan produksi.
