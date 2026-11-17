<?php

declare(strict_types=1);

namespace App\Controllers;

final class DocsController
{
    /**
     * GET /docs — Redirects to canonical documentation on marblesend.com.
     * Accessible publicly (without login) as well as by authenticated admins.
     *
     * @param array<string,string> $params
     */
    public function index(array $params): void
    {
        if (!empty($_GET['lang']) && is_string($_GET['lang'])) {
            $code = \App\Lib\I18n::resolveLocaleCode($_GET['lang']);
            \App\Lib\I18n::init($code);
        }

        $anchor = !empty($_GET['anchor']) && is_string($_GET['anchor']) ? '#' . ltrim($_GET['anchor'], '#') : '';
        header('Location: ' . \App\Lib\Url::doc($anchor), true, 302);
        exit;
    }
}
