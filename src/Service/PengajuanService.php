<?php
declare(strict_types=1);

namespace App\Service;

use App\Domain\Pengajuan;
use App\Infrastructure\PengajuanRepository;
use DomainException;

final class PengajuanService
{
    private const PROGRAM = [
        'BS01' => 'Beasiswa Prestasi',
        'BS02' => 'Beasiswa Unggulan',
        'BS03' => 'Bantuan Studi',
    ];

    public function __construct(private readonly PengajuanRepository $repository)
    {
    }

    public function daftarProgram(): array
    {
        return self::PROGRAM;
    }

    public function buat(array $data, array $berkas): Pengajuan
    {
        $nama = trim((string) ($data['nama'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $nim = trim((string) ($data['nim'] ?? ''));
        $program = (string) ($data['program'] ?? '');
        $ipk = $data['ipk'] ?? null;
        $alasan = trim((string) ($data['alasan'] ?? ''));

        if ($nama === '' || $nim === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Nama, NIM, dan email wajib diisi dengan benar.');
        }
        if (!isset(self::PROGRAM[$program])) {
            throw new DomainException('Silakan pilih program beasiswa yang tersedia.');
        }
        if (!is_numeric($ipk) || (float) $ipk < 0 || (float) $ipk > 4) {
            throw new DomainException('IPK harus berupa angka dari 0 sampai 4.');
        }
        if ($alasan === '') {
            throw new DomainException('Alasan pengajuan wajib diisi.');
        }
        foreach (['ktm', 'transkrip', 'krs'] as $jenis) {
            if (empty($berkas[$jenis])) {
                throw new DomainException('Berkas ' . strtoupper($jenis) . ' wajib diunggah.');
            }
        }

        $pengajuan = new Pengajuan(
            'PM-' . strtoupper(bin2hex(random_bytes(4))),
            $nim,
            $nama,
            $email,
            self::PROGRAM[$program],
            (float) $ipk,
            $alasan,
            $berkas,
            date('Y-m-d H:i:s')
        );

        $this->repository->simpan($pengajuan);
        return $pengajuan;
    }

    public function daftarMilik(string $nim): array
    {
        return $this->repository->milikMahasiswa($nim);
    }
}
