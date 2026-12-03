<?php
declare(strict_types=1);

namespace App\Infrastructure;

use App\Domain\Pengajuan;

final class PengajuanRepository
{
    public function __construct(private readonly string $file)
    {
        $folder = dirname($this->file);
        if (!is_dir($folder)) {
            mkdir($folder, 0775, true);
        }
        if (!file_exists($this->file)) {
            file_put_contents($this->file, '[]');
        }
    }

    public function simpan(Pengajuan $pengajuan): void
    {
        $daftar = $this->semua();
        $daftar[] = $pengajuan->toArray();
        file_put_contents(
            $this->file,
            json_encode($daftar, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );
    }

    public function semua(): array
    {
        $isi = file_get_contents($this->file);
        $data = json_decode($isi === false ? '[]' : $isi, true);
        return is_array($data) ? $data : [];
    }

    public function milikMahasiswa(string $nim): array
    {
        return array_values(array_filter(
            $this->semua(),
            static fn (array $item): bool => ($item['nim'] ?? '') === $nim
        ));
    }
}
