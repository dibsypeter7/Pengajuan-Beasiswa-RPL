<?php
declare(strict_types=1);

namespace App\Infrastructure;

final class AkunDemo
{
    public function cocok(string $nim, string $password): bool
    {
        return $nim === '254107060083' && password_verify($password, password_hash('12345678', PASSWORD_DEFAULT));
    }

    public function nama(string $nim): string
    {
        return $nim === '254107060083' ? 'Rasya Pradipa Putra' : '';
    }
}
