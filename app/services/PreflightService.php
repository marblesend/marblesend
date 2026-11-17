<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\SsrfGuard;

/**
 * Deterministic, no-network checks run immediately before a campaign send.
 * Warnings are advisory: callers decide whether to continue sending.
 */
class PreflightService
{
    /** Redirects followed per link; every hop is validated again. */
    private const MAX_REDIRECTS = 3;
    /** Wall-clock budget for one scan of up to 15 links, so a slow or hostile target cannot hold the request open. */
    private const SCAN_BUDGET_SEC = 20.0;

    private const MAX_SUBJECT_LENGTH = 60;
    private const MIN_BODY_TEXT_LENGTH = 20;
    private const TEXT_CHARS_PER_IMAGE = 100;

    /**
     * @var array<string, string[]>
     */
    private const SPAM_WORDS = [
        'en' => ['free', 'winner', 'win', 'cash', 'bonus', 'urgent', 'act now', 'buy now', 'limited time', 'click here', 'guarantee', 'congratulations'],
        'id' => ['gratis', 'menang', 'uang tunai', 'bonus', 'segera', 'beli sekarang', 'waktu terbatas', 'klik di sini', 'jaminan', 'selamat'],
        'af' => ['gratis', 'wenner', 'kontant', 'bonus', 'dringend', 'koop nou', 'beperkte tyd', 'klik hier', 'waarborg'],
        'ar' => ['مجاني', 'اربح', 'نقدا', 'مكافأة', 'عاجل', 'اشتر الآن', 'لفترة محدودة', 'اضغط هنا', 'تهانينا'],
        'de' => ['kostenlos', 'gewinner', 'gewinnen', 'bargeld', 'bonus', 'dringend', 'jetzt kaufen', 'begrenzte zeit', 'hier klicken', 'garantie'],
        'es' => ['gratis', 'ganador', 'ganar', 'dinero', 'bono', 'urgente', 'compra ahora', 'tiempo limitado', 'haga clic aquí', 'garantía'],
        'fr' => ['gratuit', 'gagnant', 'gagner', 'argent', 'bonus', 'urgent', 'achetez maintenant', 'temps limité', 'cliquez ici', 'garantie'],
        'hi' => ['मुफ्त', 'जीतें', 'नकद', 'बोनस', 'तुरंत', 'अभी खरीदें', 'सीमित समय', 'यहां क्लिक करें'],
        'it' => ['gratis', 'vincitore', 'vincere', 'contanti', 'bonus', 'urgente', 'compra ora', 'tempo limitato', 'clicca qui', 'garanzia'],
        'ja' => ['無料', '当選', '現金', 'ボーナス', '緊急', '今すぐ購入', '期間限定', 'ここをクリック'],
        'ko' => ['무료', '당첨', '현금', '보너스', '긴급', '지금 구매', '기간 한정', '여기를 클릭'],
        'mi' => ['kore kore', 'toa', 'moni', 'utu', 'hōhoro', 'hoko ināianei'],
        'nl' => ['gratis', 'winnaar', 'winnen', 'contant', 'bonus', 'dringend', 'koop nu', 'beperkte tijd', 'klik hier', 'garantie'],
        'pl' => ['darmowy', 'wygraj', 'gotówka', 'bonus', 'pilne', 'kup teraz', 'ograniczony czas', 'kliknij tutaj', 'gwarancja'],
        'pt' => ['grátis', 'vencedor', 'ganhe', 'dinheiro', 'bônus', 'urgente', 'compre agora', 'tempo limitado', 'clique aqui', 'garantia'],
        'rm' => ['gratuit', 'victur', 'contant', 'bonus', 'urgent', 'cumprar ussa', 'temp limità', 'cliccar qua'],
        'ru' => ['бесплатно', 'выигрыш', 'наличные', 'бонус', 'срочно', 'купить сейчас', 'ограниченное время', 'нажмите здесь', 'гарантия'],
        'tr' => ['ücretsiz', 'kazanan', 'nakit', 'bonus', 'acil', 'şimdi satın al', 'sınırlı süre', 'buraya tıklayın', 'garanti'],
        'xh' => ['simahla', 'ophumeleleyo', 'imali', 'ibhonasi', 'ngxamisekile', 'thenga ngoku', 'cofa apha'],
        'zh' => ['免费', '中奖', '现金', '奖金', '紧急', '立即购买', '限时', '点击这里', '保证'],
        'zu' => ['mahhala', 'ophumelele', 'imali', 'ibhonasi', 'phuthuma', 'thenga manje', 'chofoza lapha'],
    ];

    /**
     * @return array<int, array{code: string, message: string, hint: string}>
     */
    public function check(string $subject, string $html, string $locale): array
    {
        $warnings = [];
        $subject = trim($subject);
        $visibleText = $this->visibleText($html);

        if (mb_strlen($subject, 'UTF-8') > self::MAX_SUBJECT_LENGTH) {
            $warnings[] = $this->warning(
                'SUBJECT_TOO_LONG',
                'The subject is longer than 60 characters.',
                'Shorten the subject so more of it remains visible in inbox previews.',
            );
        }

        if ($this->isAllCaps($subject)) {
            $warnings[] = $this->warning(
                'SUBJECT_ALL_CAPS',
                'The subject is written almost entirely in capital letters.',
                'Use normal sentence casing to make the message feel more trustworthy and readable.',
            );
        }

        if (preg_match('/!{2,}/', $subject) === 1) {
            $warnings[] = $this->warning(
                'SUBJECT_EXCESSIVE_EXCLAMATION',
                'The subject uses repeated exclamation marks.',
                'Remove repeated exclamation marks because they can look promotional or aggressive.',
            );
        }

        $matchedSpamWords = $this->matchedSpamWords($subject, $locale);
        if ($matchedSpamWords !== []) {
            $warnings[] = $this->warning(
                'SPAM_WORD',
                'The subject contains language commonly associated with spam: ' . implode(', ', $matchedSpamWords) . '.',
                'Review the wording and keep the subject specific, honest, and relevant to the recipient.',
            );
        }

        $imageTags = $this->imageTags($html);
        $imageCount = count($imageTags);
        $textLength = mb_strlen($visibleText, 'UTF-8');
        if ($imageCount > 0 && $imageCount * self::TEXT_CHARS_PER_IMAGE > max(1, $textLength)) {
            $warnings[] = $this->warning(
                'IMAGE_TEXT_RATIO_HIGH',
                'The email contains too many images for the amount of text.',
                'Add useful text and keep images from dominating the message, especially for recipients who block images.',
            );
        }

        if (preg_match('/\bhttp:\/\//i', $html) === 1) {
            $warnings[] = $this->warning(
                'HTTP_LINK',
                'The email contains a non-secure http:// link.',
                'Replace http:// links with https:// links so recipients are sent to encrypted destinations.',
            );
        }

        // Placeholder or example links
        if (preg_match('/<a\b[^>]*\bhref\s*=\s*["\']\s*(?:#|https?:\/\/(?:www\.)?example\.(?:com|org)[^\s"\']*|)\s*["\']/i', $html) === 1) {
            $warnings[] = $this->warning(
                'PLACEHOLDER_LINK',
                'The email contains placeholder or sample links (such as "#" or "example.com").',
                'Replace placeholder links with real, working destination URLs before sending.',
            );
        }

        // Dummy unsubscribe links not wired to MarbleSend tokens
        if (preg_match('/<a\b[^>]*\bhref\s*=\s*["\']\s*(?:#unsubscribe|unsubscribe|\/?unsubscribe(?:\.php)?)[^"\'>\s]*\s*["\'][^>]*>/i', $html, $dummyMatch) === 1) {
            if (stripos($dummyMatch[0], '{{unsubscribe_url}}') === false && stripos($dummyMatch[0], '{{unsubscribe_link}}') === false) {
                $warnings[] = $this->warning(
                    'DUMMY_UNSUBSCRIBE_LINK',
                    'The email contains a dummy unsubscribe link (e.g. href="#unsubscribe") that is not connected to MarbleSend\'s unsubscribe handler.',
                    'Use {{unsubscribe_url}} in the href or replace with {{unsubscribe_link}} so clicks properly unsubscribe recipients.',
                );
            }
        }

        $missingAlt = false;
        foreach ($imageTags as $imageTag) {
            if (preg_match('/\balt\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $imageTag, $matches) !== 1) {
                $missingAlt = true;
                break;
            }

            $alt = trim((string) $matches[1]);
            if ($alt === '' && array_key_exists(2, $matches)) {
                $alt = trim((string) $matches[2]);
            }
            if ($alt === '' && array_key_exists(3, $matches)) {
                $alt = trim((string) $matches[3]);
            }
            if ($alt === '') {
                $missingAlt = true;
                break;
            }
        }

        if ($missingAlt) {
            $warnings[] = $this->warning(
                'IMAGE_MISSING_ALT',
                'One or more images do not have alternative text.',
                'Add concise alt text so the image meaning is available when images cannot be seen.',
            );
        }

        // A manual campaign has no post source (fills these tokens only for posts-mode schedules);
        // TemplateEngine blanks them at send time, so the author must know before sending.
        if (preg_match('/\{\{\s*news_(?:posts|posts_count|latest_post_title)\s*\}\}/i', $subject . ' ' . $html) === 1) {
            $warnings[] = $this->warning(
                'NEWS_PLACEHOLDER_WITHOUT_POSTS',
                'The email uses a {{news_posts}} placeholder, but this send has no news post source.',
                'News placeholders are filled only by a Newsletter schedule set to "News posts". Remove them or send through such a schedule; otherwise they are replaced with empty text.',
            );
        }

        // Anything else between double braces that nothing fills is sent exactly as written, so the author sees it first.
        $unknown = TemplateEngine::unknownPlaceholders($subject . ' ' . $html);
        if ($unknown !== []) {
            $shown = array_map(static fn (string $key): string => '{{' . $key . '}}', array_slice($unknown, 0, 5));
            $warnings[] = $this->warning(
                'UNKNOWN_PLACEHOLDER',
                'The email uses placeholders that are not replaced: ' . implode(', ', $shown) . (count($unknown) > 5 ? ', …' : '') . '.',
                'Each recipient gets {{name}}, {{email}}, {{custom_field.<name>}} and {{unsubscribe_link}} filled in. Check the spelling or remove the placeholder; otherwise recipients see it as written.',
            );
        }

        if (preg_match('/\{\{\s*unsubscribe_(?:link|url)\s*\}\}/i', $html) !== 1) {
            $warnings[] = $this->warning(
                'MISSING_UNSUBSCRIBE_PLACEHOLDER',
                'The email does not contain an unsubscribe link placeholder.',
                'Add {{unsubscribe_link}} to the body so recipients can opt out of future marketing emails.',
            );
        }

        if ($textLength === 0) {
            $warnings[] = $this->warning(
                'BODY_EMPTY',
                'The email body is empty.',
                'Add meaningful content before sending the campaign.',
            );
        } elseif ($textLength < self::MIN_BODY_TEXT_LENGTH) {
            $warnings[] = $this->warning(
                'BODY_TOO_SHORT',
                'The email body contains very little text.',
                'Add enough context for recipients to understand the message without relying on images or links.',
            );
        }

        return $warnings;
    }

    private function isAllCaps(string $subject): bool
    {
        $letters = preg_replace('/[^\p{L}]/u', '', $subject) ?? '';

        return mb_strlen($letters, 'UTF-8') >= 6
            && mb_strtoupper($letters, 'UTF-8') === $letters;
    }

    /**
     * @return string[]
     */
    private function matchedSpamWords(string $subject, string $locale): array
    {
        $locale = strtolower(str_replace('_', '-', trim($locale)));
        $locale = explode('-', $locale)[0];
        $translatedWords = __('preflight.spamwords');
        $words = $translatedWords !== 'preflight.spamwords'
            ? array_values(array_filter(array_map('trim', explode('|', $translatedWords))))
            : (self::SPAM_WORDS[$locale] ?? self::SPAM_WORDS['en']);
        $matches = [];

        foreach ($words as $word) {
            $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($word, '/') . '(?![\p{L}\p{N}])/iu';
            if (preg_match($pattern, $subject) === 1) {
                $matches[] = $word;
            }
        }

        return $matches;
    }

    /**
     * @return string[]
     */
    private function imageTags(string $html): array
    {
        preg_match_all('/<img\b[^>]*>/i', $html, $matches);

        return $matches[0];
    }

    private function visibleText(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    /**
     * @return array{code: string, message: string, hint: string}
     */
    private function warning(string $code, string $message, string $hint): array
    {
        return ['code' => $code, 'message' => $message, 'hint' => $hint];
    }

    /**
     * Extracts up to 15 unique http(s) URLs from HTML anchor tags.
     *
     * @return string[]
     */
    public function extractLinks(string $html): array
    {
        preg_match_all('/<a\b[^>]*\bhref\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $html, $matches);
        $rawUrls = array_merge($matches[1], $matches[2], $matches[3]);
        $urls = [];

        foreach ($rawUrls as $raw) {
            $url = trim($raw);
            if ($url === '') {
                continue;
            }
            if (str_starts_with($url, '#') || str_starts_with($url, 'mailto:') || str_starts_with($url, 'tel:') || str_starts_with($url, 'javascript:')) {
                continue;
            }
            if (str_contains($url, '{{') || str_contains($url, '}}')) {
                continue;
            }
            if (!preg_match('#^https?://#i', $url)) {
                continue;
            }
            if (!in_array($url, $urls, true)) {
                $urls[] = $url;
            }
            if (count($urls) >= 15) {
                break;
            }
        }

        return $urls;
    }

    public static function isSafePublicIp(string $ip): bool
    {
        return !SsrfGuard::isPrivateOrReservedIp($ip);
    }

    /**
     * Returns null if safe, or an error string if rejected.
     */
    public static function checkHostSsrf(string $url): ?string
    {
        return (new self())->inspectUrl($url)['error'];
    }

    /**
     * DNS records (A and AAAA) of a host name. Protected so a test can script the network.
     *
     * @return string[]
     */
    protected function lookup(string $host): array
    {
        return SsrfGuard::lookupAddresses($host);
    }

    /**
     * Decides whether a URL may be contacted and, if so, at which addresses. Same rules as the feed fetcher
     * (SsrfGuard): http/https only, no credentials, the standard web ports only (a scanner that reports "connection
     * refused" for any port is a port scanner), no local names, and EVERY resolved address (IPv4, IPv6, IPv4-mapped,
     * carrier-grade NAT, link-local, metadata) must be public.
     *
     * @return array{error: ?string, ips: string[]}
     */
    protected function inspectUrl(string $url): array
    {
        $reject = static fn (string $why): array => ['error' => $why, 'ips' => []];
        $parts = parse_url($url);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host']) || $parts['host'] === '') {
            return $reject('Invalid host');
        }

        $scheme = strtolower((string) $parts['scheme']);
        if ($scheme !== 'http' && $scheme !== 'https') {
            return $reject('Only http and https links are scanned');
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            return $reject('Links with credentials are not scanned');
        }
        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
        if ($port !== 80 && $port !== 443) {
            return $reject('Only the standard web ports are scanned');
        }

        $host = strtolower(trim((string) $parts['host'], '[]'));
        if ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return $reject('Internal or local domain blocked (SSRF guard)');
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return SsrfGuard::isPrivateOrReservedIp($host)
                ? $reject('Private or reserved IP blocked (SSRF guard)')
                : ['error' => null, 'ips' => [$host]];
        }

        $ips = $this->lookup($host);
        if ($ips === []) {
            return $reject('DNS resolution failed');
        }
        foreach ($ips as $ip) {
            if (SsrfGuard::isPrivateOrReservedIp($ip)) {
                return $reject('Resolved to private or reserved IP (SSRF guard)');
            }
        }

        return ['error' => null, 'ips' => $ips];
    }

    /**
     * One request, redirects NOT followed, connection pinned to $pinnedIp (the address that was validated), body
     * discarded (a GET is aborted after a few KB). Protected so a test can script the network.
     *
     * @return array{code: int, location: ?string, error: string}
     */
    protected function httpRequest(string $url, string $pinnedIp, bool $get): array
    {
        $parts = parse_url($url);
        $host = (string) ($parts['host'] ?? '');
        $scheme = strtolower((string) ($parts['scheme'] ?? 'http'));
        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
        $location = null;
        $received = 0;

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_TIMEOUT => 4,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; MarbleSend Preflight Scanner/1.0)',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_RESOLVE => ["{$host}:{$port}:" . (str_contains($pinnedIp, ':') ? "[{$pinnedIp}]" : $pinnedIp)],
            CURLOPT_HEADERFUNCTION => static function ($c, string $line) use (&$location): int {
                if (stripos($line, 'location:') === 0) {
                    $location = trim(substr($line, 9));
                }

                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => static function ($c, string $data) use (&$received): int {
                $received += strlen($data);

                return $received > 8192 ? -1 : strlen($data); // the body is never needed: stop after a few KB
            },
        ]);
        if ($get) {
            curl_setopt($ch, CURLOPT_HTTPGET, true);
            curl_setopt($ch, CURLOPT_RANGE, '0-1023');
        } else {
            curl_setopt($ch, CURLOPT_NOBODY, true);
        }

        curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        return ['code' => $code, 'location' => $location, 'error' => $error];
    }

    /**
     * Follows at most MAX_REDIRECTS hops by hand, validating every hop (scheme, port, credentials, all addresses) and
     * pinning each request to the address that was validated.
     *
     * @return array{status: string, http_code: int, error: ?string}
     */
    private function probe(string $url, float $deadline): array
    {
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            if (microtime(true) > $deadline) {
                return ['status' => 'error', 'http_code' => 0, 'error' => 'Time budget exceeded'];
            }

            $inspect = $this->inspectUrl($url);
            if ($inspect['error'] !== null) {
                return ['status' => 'rejected', 'http_code' => 0, 'error' => $inspect['error']];
            }

            $ip = $inspect['ips'][0];
            $r = $this->httpRequest($url, $ip, false);
            if ($r['code'] === 405 || $r['code'] === 501) {
                $r = $this->httpRequest($url, $ip, true);
            }

            if ($r['code'] >= 300 && $r['code'] < 400 && $r['location'] !== null && $r['location'] !== '') {
                $location = $r['location'];
                if (preg_match('#^[a-z][a-z0-9+.\-]*:#i', $location) === 1 && preg_match('#^https?://#i', $location) !== 1) {
                    return ['status' => 'rejected', 'http_code' => 0, 'error' => 'Redirect to a non-web address blocked'];
                }
                $url = SsrfGuard::resolveRedirectUrl($url, $location);
                continue;
            }

            if ($r['code'] >= 200 && $r['code'] < 400) {
                return ['status' => 'ok', 'http_code' => $r['code'], 'error' => null];
            }
            if ($r['code'] >= 400) {
                return ['status' => 'broken', 'http_code' => $r['code'], 'error' => 'HTTP ' . $r['code']];
            }

            return ['status' => 'error', 'http_code' => 0, 'error' => $r['error'] !== '' ? $r['error'] : 'Connection failed'];
        }

        return ['status' => 'error', 'http_code' => 0, 'error' => 'Too many redirects'];
    }

    /**
     * @return array{results: array<int, array{url: string, status: string, http_code: int, error: ?string}>, total: int, broken: int}
     */
    public function checkLinks(string $html, bool $simulateOnly = false): array
    {
        $urls = $this->extractLinks($html);
        if ($urls === []) {
            return ['results' => [], 'total' => 0, 'broken' => 0];
        }

        $results = [];

        if ($simulateOnly) {
            foreach ($urls as $url) {
                $ssrfError = $this->inspectUrl($url)['error'];
                $results[] = $ssrfError !== null
                    ? ['url' => $url, 'status' => 'rejected', 'http_code' => 0, 'error' => $ssrfError]
                    : ['url' => $url, 'status' => 'ok', 'http_code' => 200, 'error' => null];
            }
        } else {
            // One link after the other: every hop is validated and pinned, and a wall-clock budget bounds the whole scan.
            $deadline = microtime(true) + self::SCAN_BUDGET_SEC;
            foreach ($urls as $url) {
                $results[] = ['url' => $url] + $this->probe($url, $deadline);
            }
        }

        $broken = count(array_filter($results, static fn (array $r): bool => $r['status'] !== 'ok'));

        return ['results' => $results, 'total' => count($results), 'broken' => $broken];
    }
}
