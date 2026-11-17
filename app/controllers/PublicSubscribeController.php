<?php

declare(strict_types=1);

namespace App\Controllers;

final class PublicSubscribeController
{
    /**
     * @param array<string,string> $params
     */
    public function handle(array $params): void
    {
        if (isset($params['slug'])) {
            $_GET['p'] = $params['slug'];
        }
        require __DIR__ . '/../../public/subscribe.php';
    }
}
