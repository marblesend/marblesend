<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Edition;

final class EmailCompiler
{
    public const DEFAULT_CONTAINER_WIDTH = 600;

    /** Block types of the editor that every edition can use. */
    public const CORE_BLOCK_TYPES = ['header', 'heading', 'text', 'image', 'button', 'divider', 'footer'];

    /** Block types that need the Pro edition. */
    public const PRO_BLOCK_TYPES = ['hero', 'columns'];

    /**
     * The theme values every edition may use; any other value needs the Pro edition. A key that is absent means "the
     * default" (compile() falls back to it), so only a PRESENT, different value counts as customising.
     *
     * @return array<string,string|int>
     */
    public static function defaultThemeValues(): array
    {
        return [
            'backdrop_color' => '#0f172a',
            'card_color' => '#ffffff',
            'accent_color' => '#4f46e5',
            'text_color' => '#334155',
            'font_family' => 'sans',
            'container_width' => self::DEFAULT_CONTAINER_WIDTH,
        ];
    }

    /**
     * The Pro-only block types found in a list of blocks, looking into blocks nested under `blocks` or `children`.
     *
     * @param array<mixed> $blocks
     * @return list<string> distinct types, in order of appearance
     */
    public static function proBlockTypesIn(array $blocks): array
    {
        $found = [];
        foreach ($blocks as $block) {
            if (!is_array($block)) {
                continue;
            }
            $type = is_string($block['type'] ?? null) ? $block['type'] : '';
            if (in_array($type, self::PRO_BLOCK_TYPES, true)) {
                $found[$type] = true;
            }
            foreach (['blocks', 'children'] as $nested) {
                if (is_array($block[$nested] ?? null)) {
                    foreach (self::proBlockTypesIn($block[$nested]) as $inner) {
                        $found[$inner] = true;
                    }
                }
            }
        }

        return array_keys($found);
    }

    /**
     * The theme keys whose submitted value differs from the default.
     *
     * @param array<string,mixed> $theme
     * @return list<string>
     */
    public static function customisedThemeKeys(array $theme): array
    {
        $changed = [];
        foreach (self::defaultThemeValues() as $key => $default) {
            if (!array_key_exists($key, $theme) || $theme[$key] === null || $theme[$key] === '') {
                continue;
            }
            $value = $theme[$key];
            $same = is_int($default)
                ? is_numeric($value) && (int) $value === $default
                : is_scalar($value) && strtolower(trim((string) $value)) === strtolower((string) $default);
            if (!$same) {
                $changed[] = $key;
            }
        }

        return $changed;
    }

    /**
     * Starter visual blueprint structure: the editor's default document, without the Pro blocks where the edition lacks them.
     *
     * @return array<string,mixed>
     */
    public static function getDefaultBlueprint(): array
    {
        $blueprint = self::fullBlueprint();
        if (!Edition::can('visual_builder_pro_blocks')) {
            // The starting point of an edition without the Pro blocks holds core blocks only.
            $blueprint['blocks'] = array_values(array_filter(
                $blueprint['blocks'],
                static fn (array $block): bool => !in_array($block['type'], self::PRO_BLOCK_TYPES, true),
            ));
        }

        return $blueprint;
    }

    /**
     * @return array<string,mixed>
     */
    private static function fullBlueprint(): array
    {
        return [
            'theme' => [
                'backdrop_color' => '#0f172a',
                'card_color' => '#ffffff',
                'accent_color' => '#4f46e5',
                'text_color' => '#334155',
                'font_family' => 'sans',
                'preheader' => 'Explore our latest updates and announcements.',
                'container_width' => self::DEFAULT_CONTAINER_WIDTH,
            ],
            'blocks' => [
                [
                    'id' => 'b_header',
                    'type' => 'header',
                    'data' => [
                        'logo_url' => '',
                        'logo_text' => 'MARBLESEND',
                        'logo_width' => 140,
                        'align' => 'center',
                        'bg_color' => '#ffffff',
                        'padding_top' => 28,
                        'padding_bottom' => 16,
                    ],
                ],
                [
                    'id' => 'b_hero',
                    'type' => 'hero',
                    'data' => [
                        'image_url' => '',
                        'headline' => 'Design Emails That Convert',
                        'subhead' => 'Visual drag-and-drop creation with bulletproof Outlook compatibility, zero build steps, and automatic dark mode support.',
                        'button_text' => 'Explore Features',
                        'button_url' => 'https://example.com',
                        'bg_color' => '#f8fafc',
                        'text_color' => '#0f172a',
                        'align' => 'center',
                    ],
                ],
                [
                    'id' => 'b_text',
                    'type' => 'text',
                    'data' => [
                        'content' => 'Hello {{first_name}},<br><br>We are excited to share what we have been building. Every email is compiled into a lightweight fluid-hybrid table structure that displays flawlessly across desktop, mobile, and webmail clients.',
                        'font_size' => 15,
                        'line_height' => 1.6,
                        'color' => '#334155',
                        'align' => 'left',
                    ],
                ],
                [
                    'id' => 'b_button',
                    'type' => 'button',
                    'data' => [
                        'text' => 'Read Full Story',
                        'url' => 'https://example.com/story',
                        'bg_color' => '#4f46e5',
                        'text_color' => '#ffffff',
                        'align' => 'center',
                        'border_radius' => 8,
                        'size' => 'standard',
                        'full_width' => false,
                    ],
                ],
                [
                    'id' => 'b_divider',
                    'type' => 'divider',
                    'data' => [
                        'style' => 'solid',
                        'color' => '#e2e8f0',
                        'height' => 24,
                    ],
                ],
                [
                    'id' => 'b_footer',
                    'type' => 'footer',
                    'data' => [
                        'custom_text' => 'You received this email because you subscribed to our newsletter.',
                        'address' => 'MarbleSend Studio, 123 Tech Avenue',
                        'include_unsubscribe' => true,
                        'include_preferences' => true,
                    ],
                ],
            ],
        ];
    }

    /**
     * Compiles builder JSON into responsive HTML and plain text.
     *
     * @param array<string,mixed> $builderJson
     * @return array{html: string, text: string}
     */
    public function compile(array $builderJson, string $baseUrl = ''): array
    {
        $theme = is_array($builderJson['theme'] ?? null) ? $builderJson['theme'] : [];
        $blocks = is_array($builderJson['blocks'] ?? null) ? $builderJson['blocks'] : [];

        $backdropColor = $this->sanitizeColor((string) ($theme['backdrop_color'] ?? '#0f172a'), '#0f172a');
        $cardColor = $this->sanitizeColor((string) ($theme['card_color'] ?? '#ffffff'), '#ffffff');
        $accentColor = $this->sanitizeColor((string) ($theme['accent_color'] ?? '#4f46e5'), '#4f46e5');
        $textColor = $this->sanitizeColor((string) ($theme['text_color'] ?? '#334155'), '#334155');
        $containerWidth = max(400, min(800, (int) ($theme['container_width'] ?? self::DEFAULT_CONTAINER_WIDTH)));
        $preheader = trim((string) ($theme['preheader'] ?? ''));

        $fontFamilyKey = (string) ($theme['font_family'] ?? 'sans');
        $fontFamilyCss = match ($fontFamilyKey) {
            'serif' => 'Georgia, Cambria, "Times New Roman", Times, serif',
            'mono' => 'ui-monospace, "Cascadia Mono", "Segoe UI Mono", Menlo, Monaco, Consolas, monospace',
            default => '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif',
        };

        // Render Blocks
        $renderedBlocks = [];
        $plainTextLines = [];

        if ($preheader !== '') {
            $plainTextLines[] = $preheader;
            $plainTextLines[] = '';
        }

        foreach ($blocks as $block) {
            if (!is_array($block)) {
                continue;
            }
            $type = (string) ($block['type'] ?? '');
            $data = is_array($block['data'] ?? null) ? $block['data'] : [];

            $rendered = $this->renderBlock($type, $data, $theme, $accentColor, $fontFamilyCss, $baseUrl);
            if ($rendered['html'] !== '') {
                $renderedBlocks[] = $rendered['html'];
            }
            if ($rendered['text'] !== '') {
                $plainTextLines[] = $rendered['text'];
            }
        }

        $bodyContent = implode("\n", $renderedBlocks);

        // Preheader snippet with hidden whitespace hack
        $preheaderHtml = '';
        if ($preheader !== '') {
            $safePreheader = htmlspecialchars($preheader, ENT_QUOTES, 'UTF-8');
            $padding = str_repeat('&#847;&zwnj;&nbsp;', 120);
            $preheaderHtml = <<<HTML
    <!-- Hidden Preheader -->
    <div style="display:none;font-size:1px;color:#ffffff;line-height:1px;max-height:0px;max-width:0px;opacity:0;overflow:hidden;mso-hide:all;">
        {$safePreheader}
        {$padding}
    </div>
HTML;
        }

        $html = <<<HTML
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="color-scheme" content="light dark" />
    <meta name="supported-color-schemes" content="light dark" />
    <title></title>
    <!--[if mso]>
    <noscript>
        <xml>
            <o:OfficeDocumentSettings>
                <o:PixelsPerInch>96</o:PixelsPerInch>
            </o:OfficeDocumentSettings>
        </xml>
    </noscript>
    <![endif]-->
    <style type="text/css">
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; border-collapse: collapse; }
        img { -ms-interpolation-mode: bicubic; border: 0; height: auto; line-height: 100%; outline: none; text-decoration: none; display: block; max-width: 100%; }
        body { height: 100% !important; margin: 0 !important; padding: 0 !important; width: 100% !important; background-color: {$backdropColor}; font-family: {$fontFamilyCss}; }
        @media only screen and (max-width: 620px) {
            .email-container { width: 100% !important; max-width: 100% !important; }
            .col-stack { display: block !important; width: 100% !important; max-width: 100% !important; box-sizing: border-box !important; }
            .mobile-p-4 { padding-left: 16px !important; padding-right: 16px !important; }
            .mobile-full-img { width: 100% !important; height: auto !important; }
        }
    </style>
</head>
<body style="margin: 0; padding: 0; background-color: {$backdropColor};">
{$preheaderHtml}
    <!-- Backdrop Table -->
    <table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation" style="background-color: {$backdropColor};">
        <tr>
            <td align="center" style="padding: 24px 8px 36px 8px;">
                <!--[if (gte mso 9)|(IE)]>
                <table align="center" border="0" cellspacing="0" cellpadding="0" width="{$containerWidth}">
                <tr>
                <td align="center" valign="top" width="{$containerWidth}">
                <![endif]-->
                <table border="0" cellpadding="0" cellspacing="0" width="100%" class="email-container" role="presentation" style="max-width: {$containerWidth}px; background-color: {$cardColor}; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 16px rgba(0,0,0,0.12);">
                    <tr>
                        <td style="font-family: {$fontFamilyCss}; color: {$textColor}; font-size: 15px; line-height: 1.6;">
{$bodyContent}
                        </td>
                    </tr>
                </table>
                <!--[if (gte mso 9)|(IE)]>
                </td>
                </tr>
                </table>
                <![endif]-->
            </td>
        </tr>
    </table>
</body>
</html>
HTML;

        $plainText = trim(implode("\n\n", array_filter($plainTextLines, static fn ($l) => trim($l) !== '')));

        return [
            'html' => $html,
            'text' => $plainText,
        ];
    }

    /**
     * @param array<string,mixed> $data
     * @param array<string,mixed> $theme
     * @return array{html: string, text: string}
     */
    private function renderBlock(string $type, array $data, array $theme, string $accentColor, string $fontFamily, string $baseUrl): array
    {
        return match ($type) {
            'header' => $this->renderHeaderBlock($data, $baseUrl),
            'hero' => $this->renderHeroBlock($data, $accentColor, $baseUrl),
            'heading' => $this->renderHeadingBlock($data),
            'text' => $this->renderTextBlock($data),
            'image' => $this->renderImageBlock($data, $baseUrl),
            'button' => $this->renderButtonBlock($data, $accentColor),
            'columns' => $this->renderColumnsBlock($data, $accentColor, $baseUrl),
            'divider' => $this->renderDividerBlock($data),
            'footer' => $this->renderFooterBlock($data),
            default => ['html' => '', 'text' => ''],
        };
    }

    /**
     * @param array<string,mixed> $data
     * @return array{html: string, text: string}
     */
    private function renderHeaderBlock(array $data, string $baseUrl): array
    {
        $logoUrl = $this->resolveUrl((string) ($data['logo_url'] ?? ''), $baseUrl);
        $logoText = trim((string) ($data['logo_text'] ?? ''));
        $width = max(40, min(400, (int) ($data['logo_width'] ?? 140)));
        $align = in_array($data['align'] ?? '', ['left', 'center', 'right'], true) ? (string) $data['align'] : 'center';
        $bgColor = $this->sanitizeColor((string) ($data['bg_color'] ?? '#ffffff'), '#ffffff');
        $paddingTop = max(8, min(64, (int) ($data['padding_top'] ?? 24)));
        $paddingBottom = max(8, min(64, (int) ($data['padding_bottom'] ?? 16)));

        $logoHtml = '';
        if ($logoUrl !== '') {
            $logoHtml = '<img src="' . htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars($logoText !== '' ? $logoText : 'Logo', ENT_QUOTES, 'UTF-8') . '" width="' . $width . '" style="width:' . $width . 'px;max-width:100%;height:auto;margin:' . ($align === 'center' ? '0 auto' : '0') . ';" />';
        } elseif ($logoText !== '') {
            $logoHtml = '<span style="font-size:20px;font-weight:bold;letter-spacing:1px;color:#0f172a;">' . htmlspecialchars($logoText, ENT_QUOTES, 'UTF-8') . '</span>';
        }

        if ($logoHtml === '') {
            return ['html' => '', 'text' => ''];
        }

        $html = <<<HTML
<!-- Block: Header -->
<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation" style="background-color: {$bgColor};">
    <tr>
        <td align="{$align}" style="padding: {$paddingTop}px 24px {$paddingBottom}px 24px;">
            {$logoHtml}
        </td>
    </tr>
</table>
HTML;

        return ['html' => $html, 'text' => $logoText];
    }

    /**
     * @param array<string,mixed> $data
     * @return array{html: string, text: string}
     */
    private function renderHeroBlock(array $data, string $accentColor, string $baseUrl): array
    {
        $imageUrl = $this->resolveUrl((string) ($data['image_url'] ?? ''), $baseUrl);
        $headline = trim((string) ($data['headline'] ?? ''));
        $subhead = trim((string) ($data['subhead'] ?? ''));
        $btnText = trim((string) ($data['button_text'] ?? ''));
        $btnUrl = $this->resolveLink((string) ($data['button_url'] ?? ''));
        $bgColor = $this->sanitizeColor((string) ($data['bg_color'] ?? '#f8fafc'), '#f8fafc');
        $textColor = $this->sanitizeColor((string) ($data['text_color'] ?? '#0f172a'), '#0f172a');
        $align = in_array($data['align'] ?? '', ['left', 'center'], true) ? (string) $data['align'] : 'center';

        $imgHtml = '';
        if ($imageUrl !== '') {
            $imgHtml = '<div style="margin-bottom:20px;"><img src="' . htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') . '" alt="Hero" class="mobile-full-img" style="width:100%;max-width:100%;height:auto;border-radius:8px;" /></div>';
        }

        $headHtml = $headline !== '' ? '<h1 style="margin:0 0 12px 0;font-size:26px;font-weight:800;line-height:1.25;color:' . $textColor . ';">' . htmlspecialchars($headline, ENT_QUOTES, 'UTF-8') . '</h1>' : '';
        $subHtml = $subhead !== '' ? '<p style="margin:0 0 20px 0;font-size:16px;line-height:1.55;color:#475569;">' . htmlspecialchars($subhead, ENT_QUOTES, 'UTF-8') . '</p>' : '';

        $btnHtml = '';
        if ($btnText !== '' && $btnUrl !== '') {
            $btnHtml = $this->renderBulletproofButton($btnText, $btnUrl, $accentColor, '#ffffff', $align, 8);
        }

        $html = <<<HTML
<!-- Block: Hero -->
<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation" style="background-color: {$bgColor}; border-bottom: 1px solid #e2e8f0;">
    <tr>
        <td align="{$align}" style="padding: 32px 24px;" class="mobile-p-4">
            {$imgHtml}
            {$headHtml}
            {$subHtml}
            {$btnHtml}
        </td>
    </tr>
</table>
HTML;

        $textParts = array_filter([$headline, $subhead, ($btnText !== '' ? "{$btnText}: {$btnUrl}" : '')]);

        return ['html' => $html, 'text' => implode("\n", $textParts)];
    }

    /**
     * @param array<string,mixed> $data
     * @return array{html: string, text: string}
     */
    private function renderHeadingBlock(array $data): array
    {
        $text = trim((string) ($data['text'] ?? ''));
        if ($text === '') {
            return ['html' => '', 'text' => ''];
        }

        $level = in_array($data['level'] ?? '', ['h1', 'h2', 'h3'], true) ? (string) $data['level'] : 'h2';
        $align = in_array($data['align'] ?? '', ['left', 'center', 'right'], true) ? (string) $data['align'] : 'left';
        $color = $this->sanitizeColor((string) ($data['color'] ?? '#0f172a'), '#0f172a');

        $fontSize = match ($level) {
            'h1' => '26px',
            'h3' => '17px',
            default => '21px',
        };

        $safeText = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $html = <<<HTML
<!-- Block: Heading -->
<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation">
    <tr>
        <td align="{$align}" style="padding: 16px 24px 6px 24px;" class="mobile-p-4">
            <h2 style="margin: 0; font-size: {$fontSize}; font-weight: 700; line-height: 1.3; color: {$color};">{$safeText}</h2>
        </td>
    </tr>
</table>
HTML;

        return ['html' => $html, 'text' => $text];
    }

    /**
     * @param array<string,mixed> $data
     * @return array{html: string, text: string}
     */
    private function renderTextBlock(array $data): array
    {
        $content = (string) ($data['content'] ?? '');
        if (trim($content) === '') {
            return ['html' => '', 'text' => ''];
        }

        $fontSize = max(12, min(24, (int) ($data['font_size'] ?? 15)));
        $lineHeight = max(1.2, min(2.2, (float) ($data['line_height'] ?? 1.6)));
        $align = in_array($data['align'] ?? '', ['left', 'center', 'right'], true) ? (string) $data['align'] : 'left';
        $color = $this->sanitizeColor((string) ($data['color'] ?? '#334155'), '#334155');

        // Allow basic formatting tags and template placeholders
        $cleanContent = $this->sanitizeRichText($content);

        $html = <<<HTML
<!-- Block: Text -->
<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation">
    <tr>
        <td align="{$align}" style="padding: 10px 24px; font-size: {$fontSize}px; line-height: {$lineHeight}; color: {$color};" class="mobile-p-4">
            {$cleanContent}
        </td>
    </tr>
</table>
HTML;

        $text = strip_tags($content);

        return ['html' => $html, 'text' => $text];
    }

    /**
     * @param array<string,mixed> $data
     * @return array{html: string, text: string}
     */
    private function renderImageBlock(array $data, string $baseUrl): array
    {
        $src = $this->resolveUrl((string) ($data['src'] ?? ''), $baseUrl);
        if ($src === '') {
            return ['html' => '', 'text' => ''];
        }

        $alt = trim((string) ($data['alt'] ?? ''));
        $widthPct = max(20, min(100, (int) ($data['width_pct'] ?? 100)));
        $borderRadius = max(0, min(32, (int) ($data['border_radius'] ?? 8)));
        $align = in_array($data['align'] ?? '', ['left', 'center', 'right'], true) ? (string) $data['align'] : 'center';
        $linkUrl = $this->resolveLink((string) ($data['link_url'] ?? ''));

        $safeSrc = htmlspecialchars($src, ENT_QUOTES, 'UTF-8');
        $safeAlt = htmlspecialchars($alt, ENT_QUOTES, 'UTF-8');

        $imgTag = '<img src="' . $safeSrc . '" alt="' . $safeAlt . '" class="mobile-full-img" style="width:' . $widthPct . '%;max-width:100%;height:auto;border-radius:' . $borderRadius . 'px;margin:' . ($align === 'center' ? '0 auto' : '0') . ';" />';

        if ($linkUrl !== '') {
            $safeLink = htmlspecialchars($linkUrl, ENT_QUOTES, 'UTF-8');
            $imgTag = '<a href="' . $safeLink . '" target="_blank" style="text-decoration:none;">' . $imgTag . '</a>';
        }

        $html = <<<HTML
<!-- Block: Image -->
<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation">
    <tr>
        <td align="{$align}" style="padding: 12px 24px;" class="mobile-p-4">
            {$imgTag}
        </td>
    </tr>
</table>
HTML;

        return ['html' => $html, 'text' => ($alt !== '' ? "[Image: {$alt}]" : '')];
    }

    /**
     * @param array<string,mixed> $data
     * @return array{html: string, text: string}
     */
    private function renderButtonBlock(array $data, string $defaultAccent): array
    {
        $text = trim((string) ($data['text'] ?? 'Click Here'));
        $url = $this->resolveLink((string) ($data['url'] ?? '#'));
        if ($url === '') {
            $url = '#'; // an unsafe or missing address never becomes a working link
        }
        $bgColor = $this->sanitizeColor((string) ($data['bg_color'] ?? $defaultAccent), $defaultAccent);
        $textColor = $this->sanitizeColor((string) ($data['text_color'] ?? '#ffffff'), '#ffffff');
        $align = in_array($data['align'] ?? '', ['left', 'center', 'right'], true) ? (string) $data['align'] : 'center';
        $radius = max(0, min(32, (int) ($data['border_radius'] ?? 8)));
        $fullWidth = (bool) ($data['full_width'] ?? false);

        if ($text === '') {
            return ['html' => '', 'text' => ''];
        }

        $buttonMarkup = $this->renderBulletproofButton($text, $url, $bgColor, $textColor, $align, $radius, $fullWidth);

        $html = <<<HTML
<!-- Block: Button -->
<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation">
    <tr>
        <td align="{$align}" style="padding: 16px 24px;" class="mobile-p-4">
            {$buttonMarkup}
        </td>
    </tr>
</table>
HTML;

        return ['html' => $html, 'text' => "{$text}: {$url}"];
    }

    /**
     * @param array<string,mixed> $data
     * @return array{html: string, text: string}
     */
    private function renderColumnsBlock(array $data, string $accentColor, string $baseUrl): array
    {
        $col1 = is_array($data['col1'] ?? null) ? $data['col1'] : [];
        $col2 = is_array($data['col2'] ?? null) ? $data['col2'] : [];

        $col1Html = $this->renderSingleColumn($col1, $accentColor, $baseUrl);
        $col2Html = $this->renderSingleColumn($col2, $accentColor, $baseUrl);

        $html = <<<HTML
<!-- Block: 2 Columns Responsive -->
<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation">
    <tr>
        <td style="padding: 12px 16px;" class="mobile-p-4">
            <table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation">
                <tr>
                    <td class="col-stack" width="50%" valign="top" style="padding: 8px;">
                        {$col1Html}
                    </td>
                    <td class="col-stack" width="50%" valign="top" style="padding: 8px;">
                        {$col2Html}
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
HTML;

        $textParts = [];
        if (!empty($col1['title'])) {
            $textParts[] = (string) $col1['title'] . ': ' . ((string) ($col1['text'] ?? ''));
        }
        if (!empty($col2['title'])) {
            $textParts[] = (string) $col2['title'] . ': ' . ((string) ($col2['text'] ?? ''));
        }

        return ['html' => $html, 'text' => implode("\n", $textParts)];
    }

    /**
     * @param array<string,mixed> $col
     */
    private function renderSingleColumn(array $col, string $accentColor, string $baseUrl): string
    {
        $title = trim((string) ($col['title'] ?? ''));
        $text = trim((string) ($col['text'] ?? ''));
        $img = $this->resolveUrl((string) ($col['image_url'] ?? ''), $baseUrl);
        $btnText = trim((string) ($col['button_text'] ?? ''));
        $btnUrl = $this->resolveLink((string) ($col['button_url'] ?? ''));

        $imgHtml = '';
        if ($img !== '') {
            $imgHtml = '<div style="margin-bottom:10px;"><img src="' . htmlspecialchars($img, ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '" style="width:100%;height:auto;border-radius:6px;" /></div>';
        }

        $titleHtml = $title !== '' ? '<h3 style="margin:0 0 6px 0;font-size:16px;font-weight:700;color:#0f172a;">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h3>' : '';
        $textHtml = $text !== '' ? '<p style="margin:0 0 10px 0;font-size:14px;line-height:1.5;color:#475569;">' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</p>' : '';
        $btnHtml = '';
        if ($btnText !== '' && $btnUrl !== '') {
            $btnHtml = '<a href="' . htmlspecialchars($btnUrl, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;font-size:13px;font-weight:600;color:' . $accentColor . ';text-decoration:none;">' . htmlspecialchars($btnText, ENT_QUOTES, 'UTF-8') . ' &rarr;</a>';
        }

        return <<<HTML
<div style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px;">
    {$imgHtml}
    {$titleHtml}
    {$textHtml}
    {$btnHtml}
</div>
HTML;
    }

    /**
     * @param array<string,mixed> $data
     * @return array{html: string, text: string}
     */
    private function renderDividerBlock(array $data): array
    {
        $style = (string) ($data['style'] ?? 'solid');
        $color = $this->sanitizeColor((string) ($data['color'] ?? '#e2e8f0'), '#e2e8f0');
        $height = max(8, min(64, (int) ($data['height'] ?? 24)));

        $lineStyle = match ($style) {
            'dashed' => "border-top: 1px dashed {$color};",
            'spacer' => 'border-top: none;',
            default => "border-top: 1px solid {$color};",
        };

        $html = <<<HTML
<!-- Block: Divider -->
<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation">
    <tr>
        <td style="padding: 0 24px;" class="mobile-p-4">
            <table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation">
                <tr>
                    <td height="{$height}" style="height: {$height}px; font-size: 1px; line-height: 1px; {$lineStyle}">&nbsp;</td>
                </tr>
            </table>
        </td>
    </tr>
</table>
HTML;

        return ['html' => $html, 'text' => '---'];
    }

    /**
     * @param array<string,mixed> $data
     * @return array{html: string, text: string}
     */
    private function renderFooterBlock(array $data): array
    {
        $customText = trim((string) ($data['custom_text'] ?? ''));
        $address = trim((string) ($data['address'] ?? ''));
        $includeUnsub = (bool) ($data['include_unsubscribe'] ?? true);
        $includePref = (bool) ($data['include_preferences'] ?? true);

        $links = [];
        if ($includeUnsub) {
            $links[] = '<a href="{{unsubscribe_link}}" style="color:#64748b;text-decoration:underline;">Unsubscribe</a>';
        }
        if ($includePref) {
            $links[] = '<a href="{{preferences_link}}" style="color:#64748b;text-decoration:underline;">Manage Preferences</a>';
        }

        $linksHtml = !empty($links) ? '<div style="margin-top:8px;">' . implode(' &bull; ', $links) . '</div>' : '';
        $customHtml = $customText !== '' ? '<p style="margin:0 0 6px 0;">' . htmlspecialchars($customText, ENT_QUOTES, 'UTF-8') . '</p>' : '';
        $addressHtml = $address !== '' ? '<p style="margin:0;">' . htmlspecialchars($address, ENT_QUOTES, 'UTF-8') . '</p>' : '';

        $html = <<<HTML
<!-- Block: Footer -->
<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation" style="background-color: #f1f5f9; border-top: 1px solid #e2e8f0;">
    <tr>
        <td align="center" style="padding: 24px 20px; font-size: 12px; line-height: 1.5; color: #64748b; text-align: center;" class="mobile-p-4">
            {$customHtml}
            {$addressHtml}
            {$linksHtml}
        </td>
    </tr>
</table>
HTML;

        $textParts = array_filter([$customText, $address, ($includeUnsub ? 'Unsubscribe: {{unsubscribe_link}}' : ''), ($includePref ? 'Preferences: {{preferences_link}}' : '')]);

        return ['html' => $html, 'text' => implode("\n", $textParts)];
    }

    /**
     * Outlook Bulletproof VML + Responsive CSS Button generator.
     */
    private function renderBulletproofButton(
        string $text,
        string $url,
        string $bgColor,
        string $textColor,
        string $align = 'center',
        int $radius = 8,
        bool $fullWidth = false,
    ): string {
        $safeUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
        $safeText = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $btnHeight = 44;
        $btnWidth = max(160, min(400, (int) (mb_strlen($text) * 11 + 44)));
        $arcSize = max(0, min(50, (int) ($radius * 2.2)));

        $displayStyle = $fullWidth ? 'display:block;width:100%;' : 'display:inline-block;';

        return <<<HTML
<!--[if mso]>
<v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" xmlns:w="urn:schemas-microsoft-com:office:word" href="{$safeUrl}" style="height:{$btnHeight}px;v-text-anchor:middle;width:{$btnWidth}px;" arcsize="{$arcSize}%" stroke="f" fillcolor="{$bgColor}">
<w:anchorlock/>
<center style="color:{$textColor};font-family:sans-serif;font-size:15px;font-weight:bold;">{$safeText}</center>
</v:roundrect>
<![endif]-->
<!--[if !mso]><!-->
<a href="{$safeUrl}" target="_blank" style="{$displayStyle}background-color:{$bgColor};color:{$textColor};font-family:sans-serif;font-size:15px;font-weight:700;line-height:{$btnHeight}px;text-align:center;text-decoration:none;padding:0 24px;border-radius:{$radius}px;-webkit-text-size-adjust:none;box-sizing:border-box;">
{$safeText}
</a>
<!--<![endif]-->
HTML;
    }

    /** URL of an image (img src, logo, hero): web images only. */
    private function resolveUrl(string $url, string $baseUrl): string
    {
        return $this->safeUrl($url, $baseUrl, true);
    }

    /** URL of a link (button, image link, column button): web, mail and phone links only. */
    private function resolveLink(string $url, string $baseUrl = ''): string
    {
        return $this->safeUrl($url, $baseUrl, false);
    }

    /**
     * The only gate a URL passes on its way into the HTML. Builder JSON comes from the editor, or from anyone who can
     * call the API, and the result is mailed to every subscriber, so a scheme is accepted only from an allow-list:
     * http(s) everywhere, mailto: and tel: for links, data:image/(png|jpeg|gif|webp) for images, a {{merge tag}}
     * (resolved per recipient at send time), an in-page #anchor and a root-relative path. Anything else, such as
     * javascript:, vbscript:, data:text/html, data:image/svg+xml, file: or a protocol-relative //host, becomes ''.
     */
    private function safeUrl(string $url, string $baseUrl, bool $image): string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return '';
        }

        // Browsers ignore tabs, newlines and other control characters inside a scheme ("java\tscript:"): judge the URL
        // without them, but output the original.
        $probe = preg_replace('/[\x00-\x20\x7f]+/', '', $trimmed) ?? '';
        if ($probe === '') {
            return '';
        }

        if (preg_match('/^\{\{\s*[a-z0-9_.]+\s*\}\}[\w\-\/?#=&%.~+@]*$/i', $probe) === 1) {
            return $trimmed;
        }
        if ($probe[0] === '#') {
            return $image ? '' : $trimmed;
        }
        if (str_starts_with($probe, '//')) {
            return '';
        }
        if ($probe[0] === '/') {
            return $baseUrl !== '' ? rtrim($baseUrl, '/') . $trimmed : $trimmed;
        }
        if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $probe, $m) !== 1) {
            return '';
        }

        $scheme = strtolower($m[1]);
        if ($scheme === 'http' || $scheme === 'https') {
            return $trimmed;
        }
        if (!$image && ($scheme === 'mailto' || $scheme === 'tel')) {
            return $trimmed;
        }
        if ($image && $scheme === 'data' && preg_match('#^data:image/(?:png|jpe?g|gif|webp);base64,[a-z0-9+/=]+$#i', $probe) === 1) {
            return $trimmed;
        }

        return '';
    }

    /**
     * Rich text of the text block: the allow-listed tags of strip_tags() keep their attributes, which let
     * onmouseover=, onclick= and href="javascript:..." through. Every tag is rebuilt here with only the attributes
     * that make sense in an email (links with a safe href, title, target=_blank; a few harmless style properties).
     * Anything that is not a well-formed allowed tag is escaped.
     */
    private function sanitizeRichText(string $html): string
    {
        $stripped = strip_tags($html, '<b><strong><i><em><u><a><p><br><ul><ol><li><span>');
        $tags = [];
        $withTokens = preg_replace_callback(
            '/<(\/?)([a-z][a-z0-9]*)((?:\s+[^\s=>\/]+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+))?)*)\s*\/?>/i',
            function (array $m) use (&$tags): string {
                $tag = strtolower($m[2]);
                if ($m[1] === '/') {
                    $tags[] = '</' . $tag . '>';

                    return "\x01" . (count($tags) - 1) . "\x02";
                }

                $out = '<' . $tag;
                preg_match_all('/([^\s=>\/]+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+)))?/', $m[3], $attrs, PREG_SET_ORDER);
                foreach ($attrs as $a) {
                    $name = strtolower($a[1]);
                    $raw = $a[2] ?? '';
                    $raw = $raw !== '' ? $raw : (($a[3] ?? '') !== '' ? $a[3] : ($a[4] ?? ''));
                    // Entities are decoded first: href="&#106;avascript:..." is the same URL to a browser.
                    $value = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');

                    if ($tag === 'a' && $name === 'href') {
                        $href = $this->resolveLink($value);
                        if ($href !== '') {
                            $out .= ' href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '"';
                        }
                    } elseif ($tag === 'a' && $name === 'title') {
                        $out .= ' title="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"';
                    } elseif ($tag === 'a' && $name === 'target' && strtolower($value) === '_blank') {
                        $out .= ' target="_blank"';
                    } elseif ($name === 'style') {
                        $style = $this->sanitizeInlineStyle($value);
                        if ($style !== '') {
                            $out .= ' style="' . htmlspecialchars($style, ENT_QUOTES, 'UTF-8') . '"';
                        }
                    }
                }
                $tags[] = $out . '>';

                return "\x01" . (count($tags) - 1) . "\x02";
            },
            $stripped,
        ) ?? '';

        // Whatever angle bracket is left did not belong to a well-formed allowed tag.
        $escaped = str_replace(['<', '>'], ['&lt;', '&gt;'], $withTokens);

        return preg_replace_callback('/\x01(\d+)\x02/', static fn (array $m): string => $tags[(int) $m[1]] ?? '', $escaped) ?? '';
    }

    private function sanitizeInlineStyle(string $style): string
    {
        $allowed = ['color', 'background-color', 'font-size', 'font-weight', 'font-style', 'text-decoration', 'text-align', 'line-height', 'letter-spacing'];
        $kept = [];
        foreach (explode(';', $style) as $declaration) {
            $parts = explode(':', $declaration, 2);
            if (count($parts) !== 2) {
                continue;
            }
            $property = strtolower(trim($parts[0]));
            $value = trim($parts[1]);
            if (in_array($property, $allowed, true)
                && preg_match('/^(?:[#a-z0-9%.,\s\-]+|rgba?\([0-9.,\s%]+\))$/i', $value) === 1) {
                $kept[] = $property . ':' . $value;
            }
        }

        return implode(';', $kept);
    }

    private function sanitizeColor(string $color, string $default): string
    {
        $trimmed = trim($color);
        if (preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $trimmed)) {
            return $trimmed;
        }

        return $default;
    }
}
