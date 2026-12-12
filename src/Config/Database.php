<?php
declare(strict_types=1);
namespace App\Config;

use PDO;

/** Tek PDO bağlantısı. Varsayılan: 127.0.0.1:3306, root, şifresiz. */
class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        return self::$pdo ??= self::connect(AppConfig::env('DB_NAME', 'ders_programi'));
    }

    /** $database null ise veritabanı seçmeden bağlanır (kurulum betiği için). */
    public static function connect(?string $database): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;charset=utf8mb4',
            AppConfig::env('DB_HOST', '127.0.0.1'),
            AppConfig::env('DB_PORT', '3306'),
        );
        if ($database !== null) {
            $dsn .= ";dbname={$database}";
        }

        return new PDO($dsn, AppConfig::env('DB_USER', 'root'), AppConfig::env('DB_PASS', ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
}
