<?php

declare(strict_types=1);

// Public Unsubscribe Endpoint & Confirmation Screen.
// Renders in the installation default language (I18n initialized in bootstrap).

require_once __DIR__ . '/../app/bootstrap.php';

use App\Lib\ClientIp;
use App\Lib\ContactStatus;
use App\Lib\Db;
use App\Lib\Edition;
use App\Lib\ProHooks;
use App\Lib\RateLimiter;
use App\Lib\Url;

// The address carries the subscriber's token: never cache it, never send it on in a Referer, never index it.
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Referrer-Policy: no-referrer');
    header('X-Robots-Tag: noindex, nofollow');
}

// Token guessing: after 30 unknown tokens in 10 minutes an address gets 429 for everything, even a right guess.
// Only misses count, so a mail gateway that follows thousands of real links is never throttled.
$missKey = 'unsub_miss:' . ClientIp::get();
if (($_POST['token'] ?? $_GET['token'] ?? '') !== '' && Db::isConfigured() && RateLimiter::isExceeded($missKey, 30, 600)) {
    http_response_code(429);
    header('Retry-After: 600');
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Too many requests';
    exit(0);
}

$token = trim((string) ($_POST['token'] ?? $_GET['token'] ?? ''));
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
// RFC 8058 one-click clients POST `List-Unsubscribe=One-Click`; the browser
// confirmation form does not send that field.
$isOneClick = $isPost && isset($_POST['List-Unsubscribe']);

$contactEmail = null;
$unsubscribed = false;
$preferencesSaved = false;
$publicGroups = [];
$memberGroupIds = [];
$action = trim((string) ($_POST['action'] ?? ''));

// State changes ONLY on POST. A GET (link scanner, prefetcher, corporate mail
// gateway) merely previews, mirroring confirm.php — otherwise scanners would
// silently unsubscribe real contacts.
if ($token !== '' && Db::isConfigured()) {
    try {
        $pdo = Db::pdo();
        $stmt = $pdo->prepare('SELECT id, email, status FROM cm_contacts WHERE unsubscribe_token = :token LIMIT 1');
        $stmt->execute(['token' => $token]);
        $contact = $stmt->fetch();

        if ($contact === false) {
            RateLimiter::hit($missKey, 30, 600);
        }

        if ($contact !== false) {
            $contactId = (int) $contact['id'];
            $contactEmail = (string) $contact['email'];

            // Group preferences are part of the preference center. Without it the page does not read the groups at all,
            // so it can neither show nor reveal which groups a recipient belongs to, and it only unsubscribes.
            $memStmt = $pdo->prepare('SELECT group_id FROM cm_contact_groups WHERE contact_id = :cid');
            if (Edition::can('preference_center')) {
                $grpStmt = $pdo->query('SELECT id, name, description FROM cm_groups WHERE is_public = 1 ORDER BY name ASC');
                $publicGroups = $grpStmt ? $grpStmt->fetchAll() : [];

                $memStmt->execute(['cid' => $contactId]);
                $memberGroupIds = array_map('intval', $memStmt->fetchAll(\PDO::FETCH_COLUMN));
            }

            if ($isPost) {
                if ($isOneClick || $action === 'unsubscribe_all' || ($action === '' && empty($publicGroups))) {
                    ContactStatus::unsubscribe($contactId);
                    $unsubscribed = true;
                } elseif ($action === 'save_preferences' && !empty($publicGroups)) {
                    $selectedRaw = is_array($_POST['groups'] ?? null) ? $_POST['groups'] : [];
                    $publicGroupIds = array_map('intval', array_column($publicGroups, 'id'));
                    $selectedPublicGroupIds = array_intersect(array_map('intval', $selectedRaw), $publicGroupIds);

                    // Group changes, reactivation and the audit row are ONE unit: a failure must not leave the
                    // subscriber half-updated (it used to apply the groups, then fail on the audit insert).
                    $pdo->beginTransaction();

                    $before = $memberGroupIds;

                    // Add/remove ONLY public groups — private groups are strictly untouched
                    foreach ($publicGroupIds as $pgId) {
                        if (in_array($pgId, $selectedPublicGroupIds, true)) {
                            $pdo->prepare('INSERT IGNORE INTO cm_contact_groups (contact_id, group_id) VALUES (:cid, :gid)')
                                ->execute(['cid' => $contactId, 'gid' => $pgId]);
                        } else {
                            $pdo->prepare('DELETE FROM cm_contact_groups WHERE contact_id = :cid AND group_id = :gid')
                                ->execute(['cid' => $contactId, 'gid' => $pgId]);
                        }
                    }

                    // Refresh memberGroupIds after change
                    $memStmt->execute(['cid' => $contactId]);
                    $memberGroupIds = array_map('intval', $memStmt->fetchAll(\PDO::FETCH_COLUMN));

                    // An unsubscribed contact that picks at least one list is back on the list (fresh soft-bounce count).
                    // Only "unsubscribed": a suppressed address (bounce, complaint) is never reactivated from here.
                    $reactivated = (string) $contact['status'] === 'unsubscribed' && $selectedPublicGroupIds !== [];
                    if ($reactivated) {
                        ContactStatus::reactivate($contactId);
                    }

                    // Audit log
                    $pdo->prepare('INSERT INTO cm_contact_audit (contact_id, event, reason, created_at) VALUES (:cid, :event, :reason, NOW())')
                        ->execute([
                            'cid' => $contactId,
                            'event' => 'preferences_updated',
                            'reason' => 'Saved group preferences in preference center',
                        ]);

                    $pdo->commit();
                    $preferencesSaved = true;

                    // The rules engine hears about real membership changes (it never breaks this page).
                    foreach (array_diff($memberGroupIds, $before) as $gid) {
                        ProHooks::dispatchRule('contact.group_added', $contactId, ['group_id' => $gid, 'source' => 'preference_center']);
                    }
                    foreach (array_diff($before, $memberGroupIds) as $gid) {
                        ProHooks::dispatchRule('contact.group_removed', $contactId, ['group_id' => $gid, 'source' => 'preference_center']);
                    }
                }
            }
        }
    } catch (\Throwable $e) {
        // The page stays usable on a DB error, but the failure must leave a trace: the missing `actor` column was
        // swallowed here silently for a whole development cycle. No contact data goes into the log line.
        if (isset($pdo) && $pdo instanceof \PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[unsubscribe.php] ' . $e::class . ': ' . $e->getMessage());
    }
}

if ($isOneClick) {
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Unsubscribed successfully';
    exit(0);
}

$needsConfirmation = !$isPost && $contactEmail !== null;

// Mask email for display: e.g. j***n@example.com
$maskedEmail = '';
if ($contactEmail !== null) {
    $parts = explode('@', $contactEmail);
    $local = $parts[0] ?? '';
    $domain = $parts[1] ?? '';
    if (strlen($local) <= 2) {
        $maskedLocal = substr($local, 0, 1) . '***';
    } else {
        $maskedLocal = substr($local, 0, 1) . '***' . substr($local, -1);
    }
    $maskedEmail = $maskedLocal . '@' . $domain;
}
?>
<!DOCTYPE html>
<html class="dark" lang="<?= htmlspecialchars(\App\Lib\I18n::locale(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
<head>
    <meta charset="utf-8">
    <?= \App\Lib\SecurityHeaders::metaTag() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="/marblesend-icon.png">
    <title><?= htmlspecialchars(__('unsubscribe.title'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> | MarbleSend</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(Url::asset('/assets/app.css'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
</head>
<body class="bg-surface-dim text-on-surface antialiased flex items-center justify-center min-h-screen relative overflow-hidden font-sans p-4">
    <!-- Atmospheric background elements -->
    <div class="absolute -top-40 -right-40 w-96 h-96 bg-primary/5 rounded-full blur-[120px] pointer-events-none"></div>
    <div class="absolute -bottom-40 -left-40 w-96 h-96 bg-secondary/5 rounded-full blur-[120px] pointer-events-none"></div>

    <main class="relative z-10 w-full <?= $publicGroups !== [] ? 'max-w-lg' : 'max-w-md' ?>">
        <div class="bg-surface-container border border-outline-variant rounded-2xl p-6 sm:p-8 flex flex-col gap-6 shadow-2xl <?= $publicGroups !== [] ? 'text-left' : 'text-center items-center' ?>">
            <!-- Brand Logo -->
            <div class="flex items-center gap-3 <?= $publicGroups !== [] ? 'justify-center w-full' : '' ?>">
                <div class="w-8 h-10 text-primary shrink-0">
                    <svg viewBox="0 0 82 118" class="w-full h-full" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                        <path d="M 0,16 C 0,7.16 7.16,0 16,0 L 66,0 C 72.5,0 77.5,4.5 79.5,10.5 L 0,44.5 Z" />
                        <path d="M 0,53.5 L 33,34.5 V 66 L 82,12 V 102 C 82,110.84 74.84,118 66,118 H 16 C 7.16,118 0,110.84 0,102 Z" />
                    </svg>
                </div>
                <span class="font-bold text-xl tracking-tight text-white">MarbleSend</span>
            </div>

            <?php if ($publicGroups !== []): ?>
                <?php if ($unsubscribed): ?>
                    <div class="text-center flex flex-col items-center gap-3 w-full py-4">
                        <div class="w-14 h-14 rounded-full bg-primary/10 border border-primary/20 flex items-center justify-center text-primary">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <h1 class="text-xl font-bold text-on-surface"><?= htmlspecialchars(__('unsubscribe.heading'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
                        <p class="text-on-surface-variant text-sm leading-relaxed"><?= htmlspecialchars(__('unsubscribe.success_message', ['email' => $maskedEmail]), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    </div>
                <?php else: ?>
                    <div class="flex flex-col gap-1.5 text-center">
                        <h1 class="text-xl font-bold text-on-surface"><?= htmlspecialchars(__('unsubscribe.preferences.title'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
                        <p class="text-on-surface-variant text-xs leading-relaxed">
                            <?= htmlspecialchars(__('unsubscribe.preferences.desc', ['email' => $maskedEmail]), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </p>
                    </div>

                    <?php if ($preferencesSaved): ?>
                        <div class="p-3 rounded-xl bg-secondary/10 border border-secondary/30 text-secondary text-xs flex items-center gap-2">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span><?= htmlspecialchars(__('unsubscribe.preferences.saved'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= htmlspecialchars(Url::to('/unsubscribe.php'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="space-y-4">
                        <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="save_preferences">

                        <div class="space-y-2 max-h-60 overflow-y-auto custom-scrollbar pr-1">
                            <?php foreach ($publicGroups as $pg): ?>
                                <?php $checked = in_array((int) $pg['id'], $memberGroupIds, true); ?>
                                <label class="flex items-start gap-3 p-3 rounded-xl bg-surface-container-low hover:bg-surface-container-high border border-outline-variant/60 cursor-pointer transition-colors">
                                    <input type="checkbox" name="groups[]" value="<?= (int) $pg['id'] ?>" <?= $checked ? 'checked' : '' ?>
                                           class="w-4 h-4 mt-0.5 rounded bg-surface-container border-outline-variant text-primary focus:ring-0 shrink-0">
                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs font-bold text-white"><?= htmlspecialchars((string) $pg['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                                        <?php if (!empty($pg['description'])): ?>
                                            <p class="text-[11px] text-on-surface-variant mt-0.5 leading-normal"><?= htmlspecialchars((string) $pg['description'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                                        <?php endif; ?>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <button type="submit" class="w-full py-2.5 rounded-xl bg-primary text-on-primary-container font-bold text-xs shadow-md hover:brightness-110 transition">
                            <?= htmlspecialchars(__('unsubscribe.preferences.save_btn'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </button>
                    </form>

                    <div class="pt-3 border-t border-outline-variant/40 text-center">
                        <form method="post" action="<?= htmlspecialchars(Url::to('/unsubscribe.php'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            <input type="hidden" name="action" value="unsubscribe_all">
                            <button type="submit" class="text-xs text-outline hover:text-error transition underline">
                                <?= htmlspecialchars(__('unsubscribe.preferences.unsubscribe_all_btn'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <!-- Content -->
                <div class="flex flex-col items-center gap-3">
                    <div class="w-16 h-16 rounded-full bg-primary/10 border border-primary/20 flex items-center justify-center mb-1 text-primary">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                    <h1 class="text-2xl font-bold text-on-surface"><?= htmlspecialchars(__($needsConfirmation ? 'unsubscribe.confirm_heading' : 'unsubscribe.heading'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>

                    <?php if ($needsConfirmation): ?>
                        <p class="text-on-surface-variant text-sm leading-relaxed">
                            <?= htmlspecialchars(__('unsubscribe.confirm_message', ['email' => $maskedEmail]), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </p>
                        <form method="post" action="<?= htmlspecialchars(Url::to('/unsubscribe.php'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="mt-2">
                            <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            <button type="submit" class="px-6 py-3 rounded-lg bg-primary text-on-primary font-bold text-sm hover:brightness-110 transition">
                                <?= htmlspecialchars(__('email.footer.unsubscribe'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                            </button>
                        </form>
                    <?php elseif ($unsubscribed && $maskedEmail !== ''): ?>
                        <p class="text-on-surface-variant text-sm leading-relaxed">
                            <?= htmlspecialchars(__('unsubscribe.success_message', ['email' => $maskedEmail]), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </p>
                    <?php else: ?>
                        <p class="text-on-surface-variant text-sm leading-relaxed">
                            <?= htmlspecialchars(__('unsubscribe.neutral_message'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Visual Anchor -->
            <div class="w-full pt-4 border-t border-outline-variant/40 text-center">
                <p class="text-xs uppercase tracking-widest text-outline font-mono">
                    MarbleSend
                </p>
            </div>
        </div>

        <div class="mt-6 text-center">
            <p class="text-xs text-outline italic">
                <?= htmlspecialchars(__('unsubscribe.subtext'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
            </p>
        </div>
    </main>
</body>
</html>
