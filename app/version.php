<?php

declare(strict_types=1);

// Single source of truth for the installed application version.
// Rewritten by tools/release.py when a release is cut — do not edit by hand.
// Lives under app/ (not a root VERSION file) because both the buyer zip and
// delta deploys ship app/ and public/ only.
return [
    'version' => '1.10.5',
    'released' => '2026-12-01',
];
