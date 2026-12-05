<?php
namespace App\Core;

class Hash
{
    public static function make(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public static function verify(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /** 是否为 bcrypt / argon2 哈希 */
    public static function isHash(string $stored): bool
    {
        return (bool)preg_match('/^\$2[aby]\$|^\$argon2(?:id|i)\$/', $stored);
    }

    public static function randomToken(int $bytes = 32): string
    {
        return bin2hex(random_bytes($bytes));
    }
}
