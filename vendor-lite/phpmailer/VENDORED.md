# PHPMailer 6.9.3 (vendored)

Source: https://github.com/PHPMailer/PHPMailer/archive/refs/tags/v6.9.3.zip
License: LGPL-2.1 (see `LICENSE` in this directory — kept per Envato distribution requirements).

Only `src/PHPMailer.php`, `src/SMTP.php`, and `src/Exception.php` are vendored — the
three classes actually used for SMTP sending (`MailerFactory.php`). OAuth,
DSN, and POP3-before-SMTP support are intentionally omitted (unused by this project).

Autoloaded via `app/autoload.php`'s `PHPMailer\PHPMailer\` → `vendor-lite/phpmailer/src/`
mapping — not installed via Composer, and never present as a Composer dependency in
production.

To upgrade: download the new tagged release zip, replace the three `src/*.php` files
and `LICENSE` above, update this note's version number.
