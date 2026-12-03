<?php
declare(strict_types=1);

namespace App\Domain;

final class Pengajuan
{
    public function __construct(
        public readonly string $id,
        public readonly string $nim,
        public readonly string $nama,
        public readonly string $email,
        public readonly string $program,
        public readonly float $ipk,
        public readonly string $alasan,
        public readonly array $berkas,
        public readonly string $tanggal
    ) {
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nim' => $this->nim,
            'nama' => $this->nama,
            'email' => $this->email,
            'program' => $this->program,
            'ipk' => $this->ipk,
            'alasan' => $this->alasan,
            'berkas' => $this->berkas,
            'tanggal' => $this->tanggal,
        ];
    }
}
