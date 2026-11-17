<?php

declare(strict_types=1);

// Double opt-in confirmation screen & action.
// GET only ever previews state — the actual status flip happens on POST,
// which requires an explicit button click (Edge Case: a link
// scanner/prefetcher hitting GET must never auto-confirm).

require_once __DIR__ . '/../app/bootstrap.php';

use App\Lib\ClientIp;
use App\Lib\Db;
use App\Lib\I18n;
use App\Lib\Url;
use App\Services\DoubleOptInService;

$token = trim((string) ($_POST['token'] ?? $_GET['token'] ?? ''));
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$resendRequested = $isPost && (string) ($_POST['action'] ?? '') === 'resend';

$state = 'not_found';
$resendMessage = null;

if (Db::isConfigured()) {
    try {
        if ($isPost && !$resendRequested) {
            $ip = ClientIp::get(); // behind Cloudflare/a proxy REMOTE_ADDR is the proxy, not the subscriber
            $result = DoubleOptInService::confirm($token, $ip);
            $state = $result['ok'] ? 'confirmed' : ($result['reason'] ?? 'not_found');
        } elseif ($resendRequested) {
            $lookup = DoubleOptInService::lookupByToken($token);

            if (($lookup['state'] ?? null) === 'expired' && isset($lookup['contact_id'])) {
                $resend = DoubleOptInService::resend((int) $lookup['contact_id']);
                $resendMessage = $resend['ok'] ? 'sent' : ($resend['reason'] ?? 'failed');
            }

            $state = 'expired';
        } else {
            $lookup = DoubleOptInService::lookupByToken($token);
            $state = $lookup['found'] ? (string) $lookup['state'] : 'not_found';
        }
    } catch (\Throwable) {
        $state = 'not_found';
    }
}
?>
<!DOCTYPE html>
<html class="dark" lang="<?= htmlspecialchars(I18n::locale(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
<head>
    <meta charset="utf-8">
    <?= \App\Lib\SecurityHeaders::metaTag() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="/marblesend-icon.png">
    <title><?= htmlspecialchars(__('confirm.title'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> | MarbleSend</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(Url::asset('/assets/app.css'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
</head>
<body class="bg-surface-dim text-on-surface antialiased flex items-center justify-center min-h-screen relative overflow-hidden font-sans p-4">
    <div class="absolute -top-40 -right-40 w-96 h-96 bg-primary/5 rounded-full blur-[120px] pointer-events-none"></div>
    <div class="absolute -bottom-40 -left-40 w-96 h-96 bg-secondary/5 rounded-full blur-[120px] pointer-events-none"></div>

    <main class="relative z-10 w-full max-w-md">
        <div class="bg-surface-container border border-outline-variant rounded-2xl p-8 text-center flex flex-col items-center gap-6 shadow-2xl">
            <div class="flex items-center gap-3">
                <div class="w-8 h-10 text-primary shrink-0">
                    <svg viewBox="0 0 82 118" class="w-full h-full" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                        <path d="M 0,16 C 0,7.16 7.16,0 16,0 L 66,0 C 72.5,0 77.5,4.5 79.5,10.5 L 0,44.5 Z" />
                        <path d="M 0,53.5 L 33,34.5 V 66 L 82,12 V 102 C 82,110.84 74.84,118 66,118 H 16 C 7.16,118 0,110.84 0,102 Z" />
                    </svg>
                </div>
                <span class="font-bold text-xl tracking-tight text-white">MarbleSend</span>
            </div>

            <div class="flex flex-col items-center gap-3">
                <div class="w-16 h-16 rounded-full bg-primary/10 border border-primary/20 flex items-center justify-center mb-1 text-primary">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                </div>

                <?php if ($state === 'ready'): ?>
                    <h1 class="text-2xl font-bold text-on-surface"><?= htmlspecialchars(__('confirm.ready.heading'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
                    <p class="text-on-surface-variant text-sm leading-relaxed"><?= htmlspecialchars(__('confirm.ready.body'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <form method="post" class="w-full mt-2">
                        <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                        <button type="submit" class="w-full py-3.5 px-6 rounded-lg bg-primary hover:brightness-110 active:scale-[0.98] text-white font-bold text-sm shadow-lg shadow-primary/20 transition-all">
                            <?= htmlspecialchars(__('confirm.ready.button'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </button>
                    </form>
                <?php elseif ($state === 'confirmed'): ?>
                    <h1 class="text-2xl font-bold text-on-surface"><?= htmlspecialchars(__('confirm.confirmed.heading'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
                    <p class="text-on-surface-variant text-sm leading-relaxed"><?= htmlspecialchars(__('confirm.confirmed.body'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <?php elseif ($state === 'expired'): ?>
                    <h1 class="text-2xl font-bold text-on-surface"><?= htmlspecialchars(__('confirm.expired.heading'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
                    <p class="text-on-surface-variant text-sm leading-relaxed"><?= htmlspecialchars(__('confirm.expired.body'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <?php if ($resendMessage === 'sent'): ?>
                        <p class="text-secondary text-xs font-semibold"><?= htmlspecialchars(__('confirm.resend.sent'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <?php elseif ($resendMessage === 'rate_limited'): ?>
                        <p class="text-error text-xs font-semibold"><?= htmlspecialchars(__('confirm.resend.rate_limited'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <?php else: ?>
                        <form method="post" class="w-full mt-2">
                            <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            <input type="hidden" name="action" value="resend">
                            <button type="submit" class="w-full py-3.5 px-6 rounded-lg bg-primary hover:brightness-110 active:scale-[0.98] text-white font-bold text-sm shadow-lg shadow-primary/20 transition-all">
                                <?= htmlspecialchars(__('confirm.resend.button'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                            </button>
                        </form>
                    <?php endif; ?>
                <?php elseif ($state === 'already_handled'): ?>
                    <h1 class="text-2xl font-bold text-on-surface"><?= htmlspecialchars(__('confirm.already.heading'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
                    <p class="text-on-surface-variant text-sm leading-relaxed"><?= htmlspecialchars(__('confirm.already.body'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <?php else: ?>
                    <h1 class="text-2xl font-bold text-on-surface"><?= htmlspecialchars(__('confirm.not_found.heading'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
                    <p class="text-on-surface-variant text-sm leading-relaxed"><?= htmlspecialchars(__('confirm.not_found.body'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <?php endif; ?>
            </div>

            <div class="w-full pt-4 border-t border-outline-variant/40">
                <p class="text-xs uppercase tracking-widest text-outline font-mono">MarbleSend</p>
            </div>
        </div>
    </main>
</body>
</html>
