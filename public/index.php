<?php
declare(strict_types=1);

session_start();
date_default_timezone_set('Asia/Jakarta');

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (str_starts_with($class, $prefix)) {
        $relative = substr($class, strlen($prefix));
        $path = __DIR__ . '/../src/' . str_replace('\\', '/', $relative) . '.php';
        if (is_file($path)) {
            require $path;
        }
    }
});

use App\Infrastructure\AkunDemo;
use App\Infrastructure\PengajuanRepository;
use App\Service\AuthService;
use App\Service\PengajuanService;

$auth = new AuthService(new AkunDemo());
$repository = new PengajuanRepository(__DIR__ . '/../storage/pengajuan.json');
$pengajuanService = new PengajuanService($repository);

if (!isset($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf'];
$pesan = '';
$jenisPesan = 'success';

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url = '/'): never
{
    header('Location: ' . $url);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) {
        $pesan = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
        $jenisPesan = 'error';
    } else {
        $aksi = (string) ($_POST['aksi'] ?? '');

        if ($aksi === 'login') {
            $nim = trim((string) ($_POST['nim'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            if ($auth->login($nim, $password)) {
                session_regenerate_id(true);
                $_SESSION['nim'] = $nim;
                $_SESSION['nama'] = $auth->nama($nim);
                redirect('/');
            }
            $pesan = 'NIM atau kata sandi tidak sesuai.';
            $jenisPesan = 'error';
        } elseif ($aksi === 'logout') {
            $_SESSION = [];
            session_destroy();
            redirect('/');
        } elseif ($aksi === 'pengajuan' && isset($_SESSION['nim'])) {
            try {
                $nim = (string) $_SESSION['nim'];
                $data = [
                    'nim' => $nim,
                    'nama' => $_POST['nama'] ?? '',
                    'email' => $_POST['email'] ?? '',
                    'program' => $_POST['program'] ?? '',
                    'ipk' => $_POST['ipk'] ?? null,
                    'alasan' => $_POST['alasan'] ?? '',
                ];

                $folderUpload = __DIR__ . '/../storage/uploads';
                if (!is_dir($folderUpload)) {
                    mkdir($folderUpload, 0775, true);
                }
                $berkas = [];
                foreach (['ktm' => 'KTM', 'transkrip' => 'Transkrip Nilai', 'krs' => 'KRS'] as $key => $label) {
                    if (!isset($_FILES[$key]) || $_FILES[$key]['error'] !== UPLOAD_ERR_OK) {
                        throw new DomainException('Berkas ' . $label . ' wajib dipilih.');
                    }
                    $file = $_FILES[$key];
                    if ($file['size'] > 2 * 1024 * 1024) {
                        throw new DomainException($label . ' melebihi batas ukuran 2 MB.');
                    }
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($file['tmp_name']);
                    $allowed = [
                        'application/pdf' => 'pdf',
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                    ];
                    if (!isset($allowed[$mime])) {
                        throw new DomainException($label . ' harus berformat PDF, JPG, JPEG, atau PNG.');
                    }
                    $namaSimpan = $key . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
                    if (!move_uploaded_file($file['tmp_name'], $folderUpload . '/' . $namaSimpan)) {
                        throw new DomainException('Gagal menyimpan berkas ' . $label . '.');
                    }
                    $berkas[$key] = [
                        'label' => $label,
                        'nama_asli' => basename((string) $file['name']),
                        'nama_simpan' => $namaSimpan,
                        'ukuran_byte' => (int) $file['size'],
                        'tipe' => $mime,
                    ];
                }

                $hasil = $pengajuanService->buat($data, $berkas);
                $_SESSION['flash'] = 'Pengajuan berhasil disimpan. ID pengajuan: ' . $hasil->id;
                redirect('/');
            } catch (DomainException $exception) {
                $pesan = $exception->getMessage();
                $jenisPesan = 'error';
            } catch (Throwable $exception) {
                $pesan = 'Terjadi kesalahan saat memproses pengajuan. Periksa kembali data dan berkas.';
                $jenisPesan = 'error';
            }
        }
    }
}

if (isset($_SESSION['flash'])) {
    $pesan = (string) $_SESSION['flash'];
    unset($_SESSION['flash']);
}
$login = isset($_SESSION['nim']);
$daftar = $login ? $pengajuanService->daftarMilik((string) $_SESSION['nim']) : [];
$program = $pengajuanService->daftarProgram();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PENGAJUAN MAHASISWA</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<header class="topbar">
    <div class="brand-mark">PM</div>
    <div class="brand-copy">
        <strong>PENGAJUAN MAHASISWA</strong>
        <span>Sistem Pengajuan Beasiswa Mahasiswa</span>
    </div>
    <?php if ($login): ?>
        <form method="post" class="logout-form">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="aksi" value="logout">
            <button class="button button-outline" type="submit">Keluar</button>
        </form>
    <?php endif; ?>
</header>

<main class="container">
    <?php if ($pesan !== ''): ?>
        <div class="alert <?= $jenisPesan === 'error' ? 'alert-error' : 'alert-success' ?>"><?= e($pesan) ?></div>
    <?php endif; ?>

    <?php if (!$login): ?>
        <section class="login-layout">
            <div class="intro-panel">
                <span class="eyebrow">LAYANAN AKADEMIK</span>
                <h1>Mulai pengajuan beasiswa kamu.</h1>
                <p>Masuk untuk mengisi formulir dan mengunggah berkas persyaratan beasiswa.</p>
                <div class="feature-mini">
                    <span>01</span><div><b>Login mahasiswa</b><small>Akses akun pengajuan</small></div>
                </div>
                <div class="feature-mini">
                    <span>02</span><div><b>Isi formulir</b><small>Lengkapi data pengajuan</small></div>
                </div>
                <div class="feature-mini">
                    <span>03</span><div><b>Unggah berkas</b><small>Kirim dokumen persyaratan</small></div>
                </div>
            </div>
            <section class="card login-card">
                <span class="pill">FR-01 · LOGIN</span>
                <h2>Selamat datang</h2>
                <p class="muted">Masukkan NIM dan kata sandi akun demo.</p>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="aksi" value="login">
                    <label for="nim">Nomor Induk Mahasiswa (NIM)</label>
                    <input id="nim" name="nim" placeholder="Masukkan NIM" autocomplete="username" required>
                    <label for="password">Kata sandi</label>
                    <input id="password" name="password" type="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
                    <button class="button button-primary button-full" type="submit">Masuk ke akun</button>
                </form>
                <div class="demo-box"><b>Akun demonstrasi</b><span>NIM: 254107060083</span><span>Password: 12345678</span></div>
            </section>
        </section>
    <?php else: ?>
        <section class="welcome">
            <div>
                <span class="eyebrow">DASHBOARD MAHASISWA</span>
                <h1>Halo, <?= e((string) $_SESSION['nama']) ?>!</h1>
                <p>Lengkapi formulir dan dokumen untuk mengajukan beasiswa.</p>
            </div>
            <div class="student-chip"><span>NIM</span><b><?= e((string) $_SESSION['nim']) ?></b></div>
        </section>

        <section class="steps">
            <div class="step active"><span>1</span><div><b>Login</b><small>FR-01</small></div></div>
            <div class="step active"><span>2</span><div><b>Isi formulir</b><small>FR-02</small></div></div>
            <div class="step active"><span>3</span><div><b>Unggah berkas</b><small>FR-03</small></div></div>
        </section>

        <section class="card form-card">
            <div class="section-heading">
                <div><span class="pill">FR-02 · ISI FORMULIR</span><h2>Formulir pengajuan beasiswa</h2><p class="muted">Isi data dengan benar sebelum mengirim pengajuan.</p></div>
                <span class="section-number">01 / 02</span>
            </div>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="aksi" value="pengajuan">
                <div class="form-grid">
                    <div><label for="nim-readonly">NIM</label><input id="nim-readonly" value="<?= e((string) $_SESSION['nim']) ?>" readonly></div>
                    <div><label for="nama">Nama lengkap</label><input id="nama" name="nama" placeholder="Nama sesuai identitas" required></div>
                    <div><label for="email">Email mahasiswa</label><input id="email" name="email" type="email" placeholder="nama@email.com" required></div>
                    <div><label for="ipk">IPK terakhir</label><input id="ipk" name="ipk" type="number" min="0" max="4" step="0.01" placeholder="Contoh: 3.75" required></div>
                    <div class="full"><label for="program">Program beasiswa</label><select id="program" name="program" required><option value="">Pilih program beasiswa</option><?php foreach ($program as $kode => $namaProgram): ?><option value="<?= e($kode) ?>"><?= e($kode . ' — ' . $namaProgram) ?></option><?php endforeach; ?></select></div>
                    <div class="full"><label for="alasan">Alasan mengajukan beasiswa</label><textarea id="alasan" name="alasan" rows="3" placeholder="Tuliskan alasan dan tujuan pengajuan beasiswa..." required></textarea></div>
                </div>

                <div class="section-heading upload-heading">
                    <div><span class="pill">FR-03 · UNGGAH BERKAS</span><h2>Dokumen persyaratan</h2><p class="muted">Format PDF, JPG, JPEG, atau PNG. Maksimal 2 MB per berkas.</p></div>
                    <span class="section-number">02 / 02</span>
                </div>
                <div class="upload-grid">
                    <div class="upload-box"><label for="ktm">Kartu Tanda Mahasiswa (KTM) <i>*</i></label><input id="ktm" name="ktm" type="file" accept=".pdf,.jpg,.jpeg,.png" required><small>Wajib diunggah · Maks. 2 MB</small></div>
                    <div class="upload-box"><label for="transkrip">Transkrip nilai <i>*</i></label><input id="transkrip" name="transkrip" type="file" accept=".pdf,.jpg,.jpeg,.png" required><small>Wajib diunggah · Maks. 2 MB</small></div>
                    <div class="upload-box"><label for="krs">Kartu Rencana Studi (KRS) <i>*</i></label><input id="krs" name="krs" type="file" accept=".pdf,.jpg,.jpeg,.png" required><small>Wajib diunggah · Maks. 2 MB</small></div>
                </div>
                <div class="form-footer"><p>Pastikan seluruh data dan berkas sudah benar.</p><button class="button button-primary" type="submit">Kirim pengajuan</button></div>
            </form>
        </section>

        <section class="card history-card">
            <div class="section-heading"><div><span class="pill pill-muted">DATA TERSIMPAN</span><h2>Pengajuan yang pernah dikirim</h2></div><span class="count"><?= count($daftar) ?> pengajuan</span></div>
            <?php if ($daftar === []): ?>
                <p class="empty">Belum ada pengajuan yang dikirim dari akun ini.</p>
            <?php else: ?>
                <?php foreach (array_reverse($daftar) as $item): ?>
                    <div class="history-item"><div><b><?= e((string) $item['program']) ?></b><small><?= e((string) $item['id']) ?> · <?= e((string) $item['tanggal']) ?></small></div><span class="status">Tersimpan</span></div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    <footer>Proyek Praktikum Rekayasa Perangkat Lunak · Implementasi FR-01, FR-02, dan FR-03</footer>
</main>
</body>
</html>
