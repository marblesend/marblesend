<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * Helpers for the cron setup guide on /docs (section settings-system-worker). The guide's step lists are stored as one
 * translation string per list, one step per line; this turns them into escaped HTML. /docs is public, so nothing here
 * ever reads the real cron command, folder or token: the guide only points at Settings → System, which shows them.
 */
final class CronGuide
{
    /**
     * Hosting providers in the guide: name, how its steps are written (its own list, or the generic cPanel list),
     * the translation key of its own list or of the line that leads into the cPanel list, and the key of its limit note.
     *
     * @var list<array{name:string, steps:?string, access:?string, limit:string}>
     */
    public const HOSTS = [
        ['name' => 'Hostinger (hPanel)', 'steps' => 'docs.m6_2.h_hostinger', 'access' => null, 'limit' => 'docs.m6_2.l_hostinger'],
        ['name' => 'Namecheap', 'steps' => null, 'access' => 'docs.m6_2.a_namecheap', 'limit' => 'docs.m6_2.l_namecheap'],
        ['name' => 'Bluehost', 'steps' => 'docs.m6_2.h_bluehost', 'access' => null, 'limit' => 'docs.m6_2.l_bluehost'],
        ['name' => 'HostGator', 'steps' => null, 'access' => 'docs.m6_2.a_hostgator', 'limit' => 'docs.m6_2.l_hostgator'],
        ['name' => 'GoDaddy', 'steps' => null, 'access' => 'docs.m6_2.a_godaddy', 'limit' => 'docs.m6_2.l_godaddy'],
        ['name' => 'DreamHost', 'steps' => 'docs.m6_2.h_dreamhost', 'access' => null, 'limit' => 'docs.m6_2.l_dreamhost'],
        ['name' => 'SiteGround', 'steps' => 'docs.m6_2.h_siteground', 'access' => null, 'limit' => 'docs.m6_2.l_siteground'],
    ];

    /** The steps shared by every cPanel host. */
    public const CPANEL_STEPS = 'docs.m6_2.h_cpanel';

    /**
     * @return list<string> the non-empty lines of a translation value
     */
    public static function lines(string $text): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", $text)), static fn (string $line): bool => $line !== ''));
    }

    /**
     * An ordered (or bulleted) list of the lines of a translation key, escaped for HTML.
     */
    public static function list(string $translationKey, string $listClass = 'list-decimal'): string
    {
        $items = array_map(
            static fn (string $line): string => '<li>' . htmlspecialchars($line, ENT_QUOTES, 'UTF-8') . '</li>',
            self::lines(__($translationKey)),
        );

        return '<' . ($listClass === 'list-disc' ? 'ul' : 'ol') . ' class="' . $listClass . ' pl-4 space-y-1">' . implode('', $items) . '</' . ($listClass === 'list-disc' ? 'ul' : 'ol') . '>';
    }

    /**
     * A one-paragraph note (a host's limit), escaped for HTML.
     */
    public static function note(string $translationKey): string
    {
        return '<p class="text-[11px] leading-relaxed text-amber-300">' . htmlspecialchars(__($translationKey), ENT_QUOTES, 'UTF-8') . '</p>';
    }
}
