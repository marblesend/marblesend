# Security policy

## Reporting a vulnerability

Please report a suspected vulnerability privately and do not open a public issue.

Send the report to: SECURITY_CONTACT_PENDING

Include the version, a description of the problem, the steps to reproduce it, and what an attacker could do with it. Remove any real passwords, keys or personal data from what you send.

## What to expect

- We acknowledge a report within a few working days.
- We investigate, and tell you whether we consider it a vulnerability.
- When a fix is released, the release notes say that it is a security update. They do not describe how to exploit the problem.
- We ask that you give us reasonable time to fix a problem before you disclose it.

## Supported versions

Security fixes are made for the latest release of the current major version. Update from Settings, then License, or replace the files with the latest package.

## Your own installation

- Keep `app/config/config.php` private. It holds the database login and the key that protects the credentials stored in your database.
- Serve the application with the `public/` folder as the document root and over HTTPS.
- Never share the encryption key, the cron token or the recovery key.
