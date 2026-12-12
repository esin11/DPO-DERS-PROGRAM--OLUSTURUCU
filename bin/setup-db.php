<?php
declare(strict_types=1);

/**
 * Veritabanını oluşturur, tabloları kurar ve örnek veriyi yükler.
 * DİKKAT: mevcut tabloları silip baştan kurar. Kullanım: php bin/setup-db.php
 */
require __DIR__ . '/../src/Config/AppConfig.php';
require __DIR__ . '/../src/Config/Database.php';

use App\Config\AppConfig;
use App\Config\Database;

AppConfig::loadEnv();
$name = AppConfig::env('DB_NAME', 'ders_programi');
if (!preg_match('/^\w+$/', $name)) {
    exit("Geçersiz DB_NAME\n");
}

$pdo = Database::connect(null);
$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci");
$pdo->exec("USE `{$name}`");

$files = ['schema.sql', 'seed.sql'];
if (in_array('--cozumsuz', $argv, true)) {
    $files[] = 'cozumsuz.sql';
}

foreach ($files as $file) {
    $sql = preg_replace('/^--.*$/m', '', file_get_contents(__DIR__ . "/../database/{$file}"));
    // Her ifade satır sonundaki ';' ile biter
    foreach (preg_split('/;\s*$/m', $sql) as $statement) {
        if (trim($statement) !== '') {
            $pdo->exec($statement);
        }
    }
    echo "{$file} yüklendi.\n";
}
echo "Hazır: {$name}\n";
