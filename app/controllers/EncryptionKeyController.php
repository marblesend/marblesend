<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Config;
use App\Lib\Db;
use App\Lib\EncryptionKeyNotice;
use App\Lib\Url;

/**
 * GET/POST /settings/encryption-key: shows the encryption key once after an installation that skipped the wizard's
 * key screen (EncryptionKeyNotice). With no notice pending every action goes to the dashboard and shows nothing.
 */
final class EncryptionKeyController
{
    /**
     * @param array<string,string> $params
     */
    public function show(array $params): void
    {
        if (!EncryptionKeyNotice::pending(Db::pdo())) {
            $this->toDashboard();

            return;
        }

        header('Cache-Control: no-store, max-age=0');
        $encryptionKey = (string) Config::get('ENCRYPTION_KEY', '');
        $notConfirmed = ($_GET['unconfirmed'] ?? '') === '1';
        $activeNav = 'settings';
        $pageTitle = __('keynotice.title');
        $contentView = __DIR__ . '/../views/encryption_key.php';

        require __DIR__ . '/../views/layout.php';
    }

    /**
     * @param array<string,string> $params
     */
    public function download(array $params): void
    {
        if (!EncryptionKeyNotice::pending(Db::pdo())) {
            $this->toDashboard();

            return;
        }

        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="marblesend-encryption-key.txt"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store, max-age=0');
        echo "MarbleSend encryption key\n\n" . (string) Config::get('ENCRYPTION_KEY', '') . "\n";
    }

    /**
     * @param array<string,string> $params
     */
    public function confirm(array $params): void
    {
        $pdo = Db::pdo();
        if (EncryptionKeyNotice::pending($pdo)) {
            if (($_POST['key_saved'] ?? '') !== '1') {
                header('Location: ' . Url::to(EncryptionKeyNotice::PATH . '?unconfirmed=1'), true, 303);

                return;
            }
            EncryptionKeyNotice::clear($pdo);
        }

        $this->toDashboard();
    }

    private function toDashboard(): void
    {
        header('Location: ' . Url::to('/dashboard'), true, 303);
    }
}
