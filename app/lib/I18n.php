<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * Locale loading + string lookup. `en` is always loaded as the fallback
 * (English is the source of truth); any locale can be
 * missing a key without breaking the UI, it just falls back to `en` and
 * logs the gap.
 *
 * Locale resolution order (first that resolves to an existing locale file
 * wins): explicit $forceLocale param (used by the installer wizard, which
 * tracks the chosen language in its own session state — see
 * public/migrate-web.php) -> cm_settings['admin_language'] (read
 * defensively — must tolerate no DB/no table, e.g. before install) -> 'en'.
 * Deliberately does NOT fall back to a ?lang= query param on ordinary
 * requests: that would let anyone flip the rendered language of every
 * admin/public page per-request (and public pages like
 * unsubscribe/signup/confirm must always render in the installation
 * default regardless of query string).
 *
 * Plural entries are nested arrays in the lang files:
 *   'campaign.queued' => ['one' => ':count email queued', 'other' => ':count emails queued']
 * looked up via __n(), never __().
 */
final class I18n
{
    public const RTL_LOCALES = ['ar'];
    private const DEFAULT_LOCALE = 'en';

    /**
     * @var array<string, array{name: string, autonym: string, rtl: bool}>
     */
    public const SUPPORTED_LANGUAGES = [
        'af' => ['name' => 'Afrikaans', 'autonym' => 'Afrikaans', 'rtl' => false],
        'ar' => ['name' => 'Arabic', 'autonym' => 'العربية', 'rtl' => true],
        'id' => ['name' => 'Indonesian', 'autonym' => 'Bahasa Indonesia', 'rtl' => false],
        'nl' => ['name' => 'Dutch', 'autonym' => 'Nederlands', 'rtl' => false],
        'hi' => ['name' => 'Hindi', 'autonym' => 'हिन्दी', 'rtl' => false],
        'en' => ['name' => 'English', 'autonym' => 'English', 'rtl' => false],
        'it' => ['name' => 'Italian', 'autonym' => 'Italiano', 'rtl' => false],
        'ja' => ['name' => 'Japanese', 'autonym' => '日本語', 'rtl' => false],
        'de' => ['name' => 'German', 'autonym' => 'Deutsch', 'rtl' => false],
        'ko' => ['name' => 'Korean', 'autonym' => '한국어', 'rtl' => false],
        'zh' => ['name' => 'Mandarin Chinese', 'autonym' => '汉语', 'rtl' => false],
        'mi' => ['name' => 'Maori', 'autonym' => 'Māori', 'rtl' => false],
        'pl' => ['name' => 'Polish', 'autonym' => 'Polski', 'rtl' => false],
        'pt' => ['name' => 'Portuguese', 'autonym' => 'Português', 'rtl' => false],
        'fr' => ['name' => 'French', 'autonym' => 'Français', 'rtl' => false],
        'rm' => ['name' => 'Romansh', 'autonym' => 'Rumantsch', 'rtl' => false],
        'ru' => ['name' => 'Russian', 'autonym' => 'Русский', 'rtl' => false],
        'es' => ['name' => 'Spanish', 'autonym' => 'Español', 'rtl' => false],
        'tr' => ['name' => 'Turkish', 'autonym' => 'Türkçe', 'rtl' => false],
        'xh' => ['name' => 'Xhosa', 'autonym' => 'isiXhosa', 'rtl' => false],
        'zu' => ['name' => 'Zulu', 'autonym' => 'isiZulu', 'rtl' => false],
    ];

    private static string $locale = self::DEFAULT_LOCALE;

    /** @var array<string, string|array<string,string>> */
    private static array $strings = [];

    /** @var array<string, string|array<string,string>> */
    private static array $enStrings = [];

    public static function init(?string $forceLocale = null): void
    {
        self::$enStrings = self::loadLocaleFile(self::DEFAULT_LOCALE) ?? [];

        $requested = $forceLocale
            ?? self::readAdminLanguageSafely()
            ?? self::DEFAULT_LOCALE;

        self::$locale = self::resolveLocaleCode($requested);
        self::$strings = self::$locale === self::DEFAULT_LOCALE
            ? self::$enStrings
            : (self::loadLocaleFile(self::$locale) ?? []);
    }

    public static function resolveLocaleCode(string $code): string
    {
        $code = trim($code);
        if (self::localeExists($code)) {
            return $code;
        }

        // BCP 47 normalization (e.g. "de-DE", "pt-BR", "fr-FR", "it-IT", "nl-NL", "hi-IN", "es-ES", "ja-JP", "ru-RU", "pl-PL", "de-CH", "fr-CH", "it-CH", "tr-TR" -> base code)
        $normalized = str_replace('_', '-', $code);
        $parts = explode('-', $normalized);
        $primary = strtolower($parts[0]);

        if (self::localeExists($primary)) {
            return $primary;
        }

        return self::DEFAULT_LOCALE;
    }

    /**
     * @param array<string, scalar> $params
     */
    public static function __(string $key, array $params = []): string
    {
        $value = self::resolve($key);

        if ($value === null) {
            error_log(sprintf("[i18n] missing key '%s' in locale '%s' (and en fallback)", $key, self::$locale));

            return $key;
        }

        if (is_array($value)) {
            // __() was called on what turned out to be a plural key — degrade
            // gracefully to the 'other' form instead of crashing a view.
            $value = $value['other'] ?? $key;
        }

        return self::substitute($value, $params);
    }

    /**
     * @param array<string, scalar> $params
     */
    public static function __n(string $key, int $count, array $params = []): string
    {
        $variant = $count === 1 ? 'one' : 'other';
        $entry = self::resolve($key);
        $template = is_array($entry) ? ($entry[$variant] ?? $entry['other'] ?? null) : null;

        if ($template === null) {
            error_log(sprintf("[i18n] missing plural key '%s.%s' in locale '%s' (and en fallback)", $key, $variant, self::$locale));

            return $key;
        }

        return self::substitute($template, [...$params, 'count' => $count]);
    }

    public static function isRtl(): bool
    {
        return in_array(self::$locale, self::RTL_LOCALES, true);
    }

    public static function locale(): string
    {
        return self::$locale;
    }

    /**
     * @return string|array<string,string>|null
     */
    private static function resolve(string $key): string|array|null
    {
        return self::$strings[$key] ?? self::$enStrings[$key] ?? null;
    }

    /**
     * @param array<string, scalar> $params
     */
    private static function substitute(string $value, array $params): string
    {
        foreach ($params as $k => $v) {
            $value = str_replace(':' . $k, (string) $v, $value);
        }

        return $value;
    }

    private static function localeExists(string $locale): bool
    {
        return preg_match('/^[a-zA-Z]{2,3}(-[a-zA-Z]{2,4})?$/', $locale) === 1 && is_file(self::localeFilePath($locale));
    }

    private static function localeFilePath(string $locale): string
    {
        return __DIR__ . "/../lang/{$locale}.php";
    }

    /**
     * @return array<string, string|array<string,string>>|null
     */
    private static function loadLocaleFile(string $locale): ?array
    {
        $path = self::localeFilePath($locale);

        return is_file($path) ? require $path : null;
    }

    private static function readAdminLanguageSafely(): ?string
    {
        if (!Db::isConfigured()) {
            return null;
        }

        try {
            $stmt = Db::pdo()->prepare("SELECT `value` FROM cm_settings WHERE `key` = 'admin_language'");
            $stmt->execute();
            $row = $stmt->fetch();

            if ($row === false) {
                return null;
            }

            $decoded = Json::decode((string) $row['value']);

            return is_string($decoded) ? $decoded : null;
        } catch (\Throwable) {
            return null; // no DB / no cm_settings table yet (pre-install), or any other transient failure
        }
    }
}
