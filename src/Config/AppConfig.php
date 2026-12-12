<?php
declare(strict_types=1);
namespace App\Config;

class AppConfig
{
    public const DAYS = ['Pazartesi','Salı','Çarşamba','Perşembe','Cuma'];

    public const TIME_SLOTS = [
        1 => '08:00', 2 => '09:00', 3 => '10:00',
        4 => '11:00', 5 => '12:00', 6 => '13:00',
        7 => '14:00', 8 => '15:00', 9 => '16:00',
    ];

    /** Bir ders günde bir kez konur; bu yüzden haftalık saat gün sayısını aşamaz */
    public const MAX_WEEKLY_HOURS = 5;

    public const ROOM_TYPES   = ['classroom', 'lab', 'auditorium'];
    public const COURSE_TYPES = ['theory', 'lab', 'seminar'];

    /** Backtracking iterasyon limiti */
    public const BACKTRACK_LIMIT = 500_000;

    /** Otomatik üretim zaman aşımı (saniye) */
    public const GENERATION_TIMEOUT = 10;

    public static function env(string $key, string $default): string
    {
        return $_ENV[$key] ?? $default;
    }

    /** Proje kökündeki .env dosyası varsa okur (isteğe bağlı) */
    public static function loadEnv(): void
    {
        $file = dirname(__DIR__, 2) . '/.env';
        if (!is_file($file)) {
            return;
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            if (str_starts_with(trim($line), '#')) {
                continue;
            }
            [$k, $v] = array_pad(explode('=', $line, 2), 2, '');
            $_ENV[trim($k)] = trim($v);
        }
    }

    /** JSON veri dizini (env'den override edilebilir) */
    public static function dataDir(): string
    {
        return $_ENV['DATA_DIR'] ?? dirname(__DIR__, 2) . '/data';
    }
}
