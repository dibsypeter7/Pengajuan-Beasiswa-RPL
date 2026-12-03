<?php

declare(strict_types=1);

namespace Tests;

use App\Domain\Pengajuan;
use App\Infrastructure\PengajuanRepository;
use App\Service\PengajuanService;
use DomainException;
use PHPUnit\Framework\TestCase;

final class PengajuanServiceTest extends TestCase
{
    private string $file;
    private PengajuanService $service;

    protected function setUp(): void
    {
        $this->file = sys_get_temp_dir() . '/pengajuan-test-' . bin2hex(random_bytes(5)) . '.json';
        $this->service = new PengajuanService(new PengajuanRepository($this->file));
    }

    protected function tearDown(): void
    {
        if (is_file($this->file)) {
            unlink($this->file);
        }
    }

    private function dataValid(): array
    {
        return [
            'nim' => '254107060083', 'nama' => 'Rasya Pradipa Putra',
            'email' => 'rasya@example.test', 'program' => 'BS01',
            'ipk' => '3.75', 'alasan' => 'Memenuhi persyaratan akademik.'
        ];
    }

    private function berkasValid(): array
    {
        return ['ktm' => ['nama_simpan' => 'ktm-test.pdf'], 'transkrip' => ['nama_simpan' => 'transkrip-test.pdf'], 'krs' => ['nama_simpan' => 'krs-test.pdf']];
    }

    public function testMenyimpanPengajuanDenganDataDanBerkasValid(): void
    {
        $hasil = $this->service->buat($this->dataValid(), $this->berkasValid());
        self::assertInstanceOf(Pengajuan::class, $hasil);
        self::assertSame('254107060083', $hasil->nim);
        self::assertSame('Beasiswa Prestasi', $hasil->program);
        self::assertCount(1, $this->service->daftarMilik('254107060083'));
    }

    public function testMenolakEmailTidakValid(): void
    {
        $data = $this->dataValid();
        $data['email'] = 'email-salah';
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Nama, NIM, dan email wajib diisi dengan benar.');
        $this->service->buat($data, $this->berkasValid());
    }

    public function testMenolakJikaBerkasWajibTidakLengkap(): void
    {
        $berkas = $this->berkasValid();
        unset($berkas['krs']);
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Berkas KRS wajib diunggah.');
        $this->service->buat($this->dataValid(), $berkas);
    }

    public function testMenolakIpkDiLuarRentang(): void
    {
        $data = $this->dataValid();
        $data['ipk'] = '4.5';
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('IPK harus berupa angka dari 0 sampai 4.');
        $this->service->buat($data, $this->berkasValid());
    }
}
