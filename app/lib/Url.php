<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * Base-path awareness for a subfolder install (the supported installation shapes list
 * `https://<domain>/<subfolder-or-root>` as a first-class production
 * deployment shape, and installerBuildConfig()/config.example.php already
 * document APP_URL as e.g. `https://domain.com/campaign`).
 *
 * Deliberately derives the base path from `$_SERVER['SCRIPT_NAME']` on every
 * request rather than from the stored `APP_URL` config value: it needs to
 * work identically in public/migrate-web.php (which runs before
 * app/config/config.php exists) and in public/index.php, and it can never
 * drift out of sync with where the app actually sits on disk/URL space —
 * unlike APP_URL, which is user-editable after install.
 *
 * Added here because Router::dispatch()
 * needs to strip this prefix before matching routes, and every generated
 * link/redirect/asset reference needs it prepended.
 */
final class Url
{
    private static ?string $basePath = null;

    public static function basePath(): string
    {
        if (self::$basePath === null) {
            if (php_sapi_name() === 'cli-server') {
                self::$basePath = '';

                return self::$basePath;
            }

            $scriptName = (string) ($_SERVER['SCRIPT_NAME'] ?? '');

            // An entrypoint script must contain a .php extension. If missing, SCRIPT_NAME is
            // a misreported request URI rather than an executable script file.
            $pos = stripos($scriptName, '.php');
            if ($pos !== false) {
                $scriptName = substr($scriptName, 0, $pos + 4);
            } else {
                self::$basePath = '';

                return self::$basePath;
            }

            $dir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
            if ($dir === '/public' || $dir === 'public') {
                $dir = '';
            }
            self::$basePath = ($dir === '' || $dir === '.') ? '' : $dir;
        }

        return self::$basePath;
    }

    /**
     * Prefixes an app-relative path (e.g. '/login', '/assets/app.css')
     * with the base path so links/redirects/asset refs work whether the
     * app is installed at the domain root or in a subfolder.
     */
    public static function to(string $path): string
    {
        if (str_starts_with($path, '/docs#') || $path === '/docs') {
            $anchor = str_starts_with($path, '/docs#') ? substr($path, 6) : '';

            return self::doc($anchor);
        }

        return self::basePath() . '/' . ltrim($path, '/');
    }

    /**
     * Like to(), for a static file under public/ (e.g. '/assets/app.css'): appends ?v=<mtime> so browsers
     * (assets are served with a 7-day max-age) fetch a changed stylesheet immediately after a deploy.
     */
    public static function asset(string $path): string
    {
        $mtime = @filemtime(dirname(__DIR__, 2) . '/public/' . ltrim($path, '/'));

        return self::to($path) . ($mtime !== false ? '?v=' . $mtime : '');
    }

    /**
     * Returns canonical documentation URL on marblesend.com in the user's active locale.
     * Fallbacks to 'en' if the current language is not in the site's 8 supported locales.
     */
    public static function doc(string $anchor = ''): string
    {
        $locale = I18n::locale();
        $supported = ['en', 'id', 'es', 'fr', 'de', 'pt', 'zh', 'ja'];
        $lang = in_array($locale, $supported, true) ? $locale : 'en';
        $hash = $anchor !== '' ? '#' . ltrim($anchor, '#') : '';

        return 'https://marblesend.com/' . $lang . '/docs/' . $hash;
    }

    /**
     * Official WordPress.org Plugin Directory listing for MarbleSend Forms.
     */
    public static function pluginWordPressOrg(): string
    {
        return 'https://wordpress.org/plugins/marblesend-forms/';
    }

    /**
     * Where the free WordPress companion plugin (marblesend-forms.zip) is downloaded from.
     * Not tied to a release of this application: the file is published with the marblesend.com site.
     */
    public static function pluginDownload(): string
    {
        return 'https://marblesend.com/download/marblesend-forms.zip';
    }

    /**
     * Strips the base path prefix from an incoming request path, so
     * Router::dispatch() can match against canonical app-relative patterns
     * like '/login' regardless of subfolder placement.
     */
    public static function stripBasePath(string $requestPath): string
    {
        $basePath = self::basePath();

        // Boundary-checked: a plain str_starts_with() would also strip
        // '/campaign' off a sibling path like '/campaign-archive/login',
        // silently misrouting it. Only strip when the base path is the
        // whole request path or is immediately followed by '/'.
        if ($basePath !== '' && ($requestPath === $basePath || str_starts_with($requestPath, $basePath . '/'))) {
            $requestPath = substr($requestPath, strlen($basePath));
        }

        return $requestPath === '' ? '/' : $requestPath;
    }

    /**
     * Test-only: drop the cached base path so it's re-derived from a fresh
     * $_SERVER['SCRIPT_NAME'] on next use.
     */
    public static function reset(): void
    {
        self::$basePath = null;
    }
}
