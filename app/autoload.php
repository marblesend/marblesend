<?php

declare(strict_types=1);

// Minimal PSR-4-ish autoloader. No Composer/`vendor/autoload.php` in
// production — this is the only autoloading
// mechanism the app ever uses at runtime. Uses an explicit namespace-prefix
// -> directory map rather than a generic string transform, so on-disk
// casing is pinned deliberately: this matters on case-sensitive filesystems
// (Linux, both the Docker dev container and real shared hosting) where a
// naive `App\Lib\Db` -> `app/Lib/Db.php` guess would 500 if the real path is
// `app/lib/Db.php`.

spl_autoload_register(static function (string $class): void {
    static $prefixes = [
        'App\\' => __DIR__ . '/',
        'PHPMailer\\PHPMailer\\' => __DIR__ . '/../vendor-lite/phpmailer/src/',
    ];

    foreach ($prefixes as $prefix => $baseDir) {
        if (!str_starts_with($class, $prefix)) {
            continue;
        }

        $relative = substr($class, strlen($prefix));
        // App\Lib\Db -> app/lib/Db.php, App\Controllers\AuthController ->
        // app/controllers/AuthController.php: every namespace segment
        // except the final class name maps to a lowercase directory.
        $segments = explode('\\', $relative);
        $className = array_pop($segments);
        $dirSegments = array_map(static fn (string $s): string => strtolower($s), $segments);
        $path = $baseDir . implode('/', $dirSegments);
        $path = $path === $baseDir ? $baseDir . $className . '.php' : $path . '/' . $className . '.php';

        if (is_file($path)) {
            require $path;
            return;
        }
    }
});
