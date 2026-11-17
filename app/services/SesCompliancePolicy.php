<?php

declare(strict_types=1);

namespace App\Services;

use App\Lib\Db;

/**
 * Obligations that apply while this installation sends through the managed SES relay
 * (a `marblesend_ses` SMTP profile exists). They restate the commitments made to Amazon SES:
 * double opt-in is enforced by the software (not by policy), public sign-up needs bot protection
 * that fails closed, imports carry an explicit permission attestation, and campaigns must be able
 * to carry an unsubscribe link. Installations that never use the SES relay are unaffected.
 *
 * "Enforced" = any marblesend_ses profile exists (not only the default one), so adding a second
 * profile or switching the default cannot be used to sidestep the rules.
 */
final class SesCompliancePolicy
{
    public static function isEnforced(): bool
    {
        if (!Db::isConfigured()) {
            return false;
        }

        $stmt = Db::pdo()->query("SELECT 1 FROM cm_smtp_profiles WHERE provider_type = 'marblesend_ses' LIMIT 1");

        return $stmt !== false && $stmt->fetchColumn() !== false;
    }

    /**
     * Whether a NEW contact must go through double opt-in. While enforced, an API/public
     * submission can never opt out of it (`double_opt_in:false` is ignored). A signed-in admin
     * adding a contact by hand is the account owner attesting to their own list and keeps the
     * existing default; every other source follows the request, else the installation default.
     */
    public static function requireOptIn(string $consentSource, ?bool $requested, bool $installationDefault): bool
    {
        if ($consentSource !== 'manual' && self::isEnforced()) {
            return true;
        }

        if ($requested !== null) {
            return $requested;
        }

        return $consentSource === 'manual' ? false : $installationDefault;
    }
}
