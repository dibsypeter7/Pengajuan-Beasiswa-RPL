# Dokumentasi Antarmuka Pengajuan Beasiswa

Versi ini menggunakan PHP Native dengan form HTML dan session, bukan REST API terpisah. Dokumen ini menjelaskan kontrak request yang benar-benar tersedia pada `public/index.php`.

## Base URL lokal

`http://localhost:8000`

## Autentikasi

Login menggunakan `POST /` dengan `Content-Type: application/x-www-form-urlencoded`.

| Field | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `aksi` | string | Ya | Nilai `login` |
| `nim` | string | Ya | NIM akun demo |
| `password` | string | Ya | Kata sandi akun demo |
| `csrf` | string | Ya | Token CSRF dari form halaman |

Jika berhasil, server membuat session mahasiswa dan mengarahkan kembali ke halaman utama. Jika gagal, pesan kesalahan ditampilkan.

## Membuat pengajuan (FR-02)

`POST /` dengan `Content-Type: multipart/form-data` dan session login aktif.

| Field | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `aksi` | string | Ya | Nilai `pengajuan` |
| `csrf` | string | Ya | Token CSRF dari form |
| `nama` | string | Ya | Nama lengkap mahasiswa |
| `email` | email | Ya | Email mahasiswa yang valid |
| `program` | string | Ya | Kode program: `BS01`, `BS02`, atau `BS03` |
| `ipk` | decimal | Ya | Nilai 0 sampai 4 |
| `alasan` | string | Ya | Alasan pengajuan |
| `ktm` | file | Ya | KTM, PDF/JPG/PNG, maksimal 2 MB |
| `transkrip` | file | Ya | Transkrip nilai, PDF/JPG/PNG, maksimal 2 MB |
| `krs` | file | Ya | KRS, PDF/JPG/PNG, maksimal 2 MB |

**Respons berhasil:** redirect ke `/` dan pesan konfirmasi berisi ID pengajuan. Data disimpan pada `storage/pengajuan.json`; berkas disimpan pada `storage/uploads/`.

**Respons gagal:** halaman menampilkan pesan validasi, misalnya email tidak valid, IPK di luar rentang, program tidak tersedia, atau berkas wajib belum diunggah.

## Keluar

`POST /` dengan `aksi=logout` dan token `csrf`. Session dihapus dan pengguna kembali ke halaman login.

## Keamanan dan batasan

- Semua form POST memerlukan token CSRF.
- File diperiksa berdasarkan MIME, ekstensi penyimpanan ditentukan server, dan ukuran dibatasi 2 MB.
- Data demo disimpan dalam JSON. Untuk produksi, gunakan database, pengelolaan akun aman, kontrol akses petugas, dan penyimpanan file di luar direktori publik.
- Versi ini mencakup FR-01 Login, FR-02 Isi formulir, dan FR-03 Unggah berkas. Verifikasi petugas dan notifikasi belum diimplementasikan.
