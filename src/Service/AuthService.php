<?php
declare(strict_types=1);

namespace App\Service;

use App\Infrastructure\AkunDemo;

final class AuthService
{
    public function __construct(private readonly AkunDemo $akun)
    {
    }

    public function login(string $nim, string $password): bool
    {
        return $this->akun->cocok(trim($nim), $password);
    }

    public function nama(string $nim): string
    {
        return $this->akun->nama($nim);
    }
}
