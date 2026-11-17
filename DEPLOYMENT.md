# MarbleSend — Shared Hosting Deployment Guide

> **MarbleSend** is designed specifically to run reliably on shared hosting (cPanel, Hostinger, DirectAdmin, Plesk, etc.) without requiring SSH access, Docker, Composer, or build tools on the server.

---

## Quick start: what to have ready

Five things, ten minutes. The installer checks most of them for you and explains what to fix, so you do not have to get everything perfect first.

1. **A domain or subdomain whose document root is the `public` folder** of MarbleSend (see §2). Create it *before* you upload anything: many control panels cannot change the document root of an existing subdomain.
2. **PHP 8.2 or newer** with the extensions in §1. If your panel lists `sodium` as off, switch it on; the license step needs it.
3. **An empty database and a database user** (§3, step 1). Write down the exact names, including any account prefix.
4. **Your license:** the License Key from your purchase email, or your Envato purchase code.
5. **Access to Cron Jobs** in your panel, or a web-cron service (§4). The installer's last page shows the exact line to paste.

Then upload the ZIP into the parent of `public/`, extract it with the File Manager, and open `https://yourdomain.com/migrate-web.php?setup=1`.

---

## 1. System Requirements

Ensure your hosting environment meets the following specifications:

- **PHP Version:** PHP 8.2 or higher (8.2 is the version the automated tests run on)
- **Database:** MySQL 8.0+ or MariaDB 10.6+
- **Required PHP Extensions:**
  - `pdo_mysql` (Database connectivity)
  - `openssl` (AES-256-GCM credential encryption)
  - `mbstring` (Multilingual / UTF-8 string operations)
  - `json` (Payload encoding/decoding)
  - `curl` (External requests & RSS feeds)
  - `simplexml` (RSS & Atom XML parsing)
  - `sodium` (verifies your license's digital signature — **some hosts ship it disabled**; enable it on the control panel's PHP extensions page, otherwise the license step of the installer cannot succeed)
- **Optional PHP Extensions:**
  - `intl` (Enhanced international date/time formatting)

---

## 2. Folder Layout (read this before uploading)

MarbleSend keeps its code and its secrets **outside** the folder the web server serves. Only `public/` is web-facing:

```
your-folder/                     # NOT served by the web server
├── app/                         # application code + app/config/config.php (secrets)
├── storage/                     # logs and worker state (must be writable)
├── migrations/                  # database migrations
├── vendor-lite/                 # bundled PHPMailer
├── worker.php                   # cron entry point
├── migrate.php                  # CLI migration tool
├── .htaccess                    # safety net — keep it
└── public/                      # <-- the DOCUMENT ROOT of your domain or subdomain
    ├── index.php
    ├── migrate-web.php          # web installer
    ├── cron.php                 # fallback cron endpoint
    ├── subscribe.php, confirm.php, unsubscribe.php, track/
    └── assets/                  # pre-compiled CSS/JS
```

**The recommended layout keeps `app/` outside the document root.** If `app/` does sit inside it (for example when everything was uploaded into `public_html`), the installer does not guess: it places a harmless test file in each protected folder and tries to open it through your own domain. The installation continues only if every attempt is refused. If a test file can be opened, or if your server does not let the installer test its own domain, the installer stops and tells you why. "Could not check" is never treated as "safe", because `app/config/config.php` holds your database password and encryption key.

How to set it up:

1. **Create the domain or subdomain first, with its document root pointing at `your-folder/public`** (for example `msend/public`). Many control panels cannot change a document root afterwards — Hostinger's hPanel, for instance, only offers *Delete* for an existing subdomain — so decide the folder before you upload anything. cPanel, Plesk and DirectAdmin let you choose the document root when you create an addon domain or subdomain.
2. Upload the release ZIP into `your-folder/` (the parent of `public/`) and use the File Manager's **Extract**, so that `public/` ends up as the document root and `app/`, `storage/`, `migrations/` … sit next to it. Do not use a "deploy static site" feature: those replace the whole target folder.
3. Make `storage/` and `app/config/` writable (see §6).

If your plan can only serve `public_html` and cannot create a domain or subdomain with its own folder, you can still try the single-folder layout: upload everything, keep the bundled `.htaccess` files, and run the installer. It will only complete if the security test above proves your server really refuses to serve `app/`, `storage/` and `migrations/` (some servers ignore `.htaccess`; nginx, for example, does). You can repeat the test any time after installing.

---

## 3. Step-by-Step Web Installation

1. **Prepare the database.** In your control panel (**MySQL Databases**) create a database and a user with all privileges on it. Note the exact names: hosts usually add an account prefix (for example `u123456789_msend`).
2. **Have your license ready.** The installer asks for your Purchase Code (Envato) or License Key and activates it as its last action, so the server must be able to reach `https://api.marblesend.com` over HTTPS (the server check tests this).
3. **Open the installer:**
   `https://yourdomain.com/migrate-web.php?setup=1`
   (`https://yourdomain.com/campaign/migrate-web.php?setup=1` for a subfolder installation). **Keep `?setup=1`** — without it the page answers "Not found.". Before MarbleSend is installed, opening the site's normal address redirects you to the installer automatically.
4. **The installer is a short wizard with eight steps.** Each step is checked on the server, so steps cannot be skipped, and you can go back at any time. A half-finished wizard expires after two hours.
   1. **Language:** the language of the installer and the admin interface (21 available).
   2. **Server check:** before it asks you for anything, the installer tests your hosting (PHP version, required extensions such as `sodium`, writable `storage/` and `app/config/` folders, memory, disk space, the connection to the license server) and tells you in plain words what to fix. You cannot continue while an item shows *Fix needed*. *Could not check* is shown when a server type cannot answer; it is never treated as passed.
   3. **License:** your Envato purchase code or License Key. It is verified when the installation finishes; if it is rejected you are brought back to this step with everything else kept.
   4. **Database:** host (`localhost` on most shared hosting; the public server name some panels show only works for *remote* connections), the database name, user and password exactly as created in step 1. The connection is tested before you can continue, and the message says what to check.
   5. **Admin account:** email, password (at least 12 characters) and timezone.
   6. **Encryption key:** the key that protects your saved SMTP, AI and webhook credentials is shown **before** anything is installed. Copy it or download it as a `.txt` file and keep it outside this server, then tick the box. If it is ever lost, those credentials cannot be recovered.
   7. **Security check:** see §2. With `app/` outside the document root there is nothing to test; otherwise the installer places harmless test files in the private folders and tries to open them through your domain. **Install MarbleSend** is available only when the result is *Safe*.
   8. **Finish:** the installer creates the tables, saves your settings in `app/config/config.php` and shows the cron line for §4, with the PHP path detected from your server when possible. Copy it before you leave the page.
5. **After the wizard:** sign in; **Settings** shows whether the cron job is running. Pressing Refresh or re-sending the last step cannot install twice.
6. Reload `migrate-web.php?setup=1`: it must now refuse ("already installed"). If the database is temporarily unreachable later, the installer stays locked (HTTP 503) instead of offering to overwrite your configuration.

---

## 3b. Alternative: install with install.php

If your license comes from a channel that allows it, you can skip the zip: the purchase page offers a single file, `install.php`. Always download a fresh copy: an old copy may not know the publisher's current signing key.

1. Upload `install.php` to the folder your domain serves (for the recommended layout, the folder named `public`; its parent folder must be writable). The folder must not contain a placeholder page from your host (`index.html`, `default.php`, …).
2. Open `https://yourdomain.com/install.php` and enter your license code. The page downloads the current release from the license server, checks it against the publisher's signature, unpacks it (the files of `public/` into this folder, everything else into the parent folder, or all into this folder when it is not named `public`), removes itself and sends you to the setup wizard of section 3.
3. It never overwrites a file that differs from the release. If it lists files that already exist, move or delete them and run it again; a run that was cut off continues where it stopped, without downloading again.

Each license may download a limited number of times per day. If the page says the limit is reached, nothing was installed: try again the next day. `install.php` is not offered for licenses whose updates are downloaded from the place of purchase; install those with the zip as described above. The page is in English.

---

## 4. Setting Up the Background Worker (Cron)

To automatically dispatch email queues, execute scheduled newsletters, and poll RSS feeds, set up a cron job that triggers every minute.

### Method 1: cPanel / Server Cron (CLI — Recommended)

1. In cPanel, go to **Cron Jobs**.
2. Select Common Settings: **Once Per Minute (`* * * * *`)**.
3. Command:
   ```bash
   /usr/local/bin/php /home/username/your-folder/worker.php > /dev/null 2>&1
   ```
   *(Replace `/usr/local/bin/php` with your host's PHP 8.2+ CLI binary path — for example `/usr/bin/ea-php82` on cPanel, or `/opt/alt/php83/usr/bin/php` on Hostinger, where the number follows the PHP version set for that domain — and use the real path of `worker.php`, which sits in `your-folder/`, **not** in `public/`.)*
4. To confirm it works, create the job once **without** `> /dev/null 2>&1` and read its output: you should see a line like `worker.php: processed=0 schedulesRun=0 duration=0.02s`. Then add the redirect back. **Settings → System** shows the worker as *Active* once it has run.

### Where to add it at popular hosts

Copy the line from **Settings → System → Cron Job Command** (it already holds the right folder and PHP) and add it as a job that runs **every minute**. Menu names change from time to time; the in-app guide (**Settings → System → Step-by-step setup guide**, also under *Docs → Worker*) has the same steps in your language. What each host documents:

| Host | Where | Shortest interval the host documents |
|---|---|---|
| Hostinger (hPanel) | Websites → Dashboard → Cron Jobs; set *Type* to *Custom* and paste the line into *Command to run*. Times are UTC. | Not stated. The Single plan allows 2 cron jobs; Premium and higher have no limit. |
| Namecheap | cPanel → Advanced → Cron Jobs | Every 5 minutes, and at most 5 cron jobs, on shared servers. |
| Bluehost | Portal → Websites → Manage Site → Advanced → Cron Jobs → Manage → Add Cron | Every 15 minutes on shared hosting (one help page says 5). |
| HostGator | Customer Portal → Websites → Manage Site → Advanced → Cron Jobs → Manage → Add Cron, or cPanel → Advanced → Cron Jobs | Not stated. |
| GoDaddy | Linux Hosting → Manage → cPanel Admin → Cron Jobs | Not stated. |
| DreamHost | Panel → Cron Jobs → Add New Cron Job (the user must be an SFTP or shell user) | The panel offers at most 12 different minutes per hour, so every 5 minutes at best. Pacific time. |
| SiteGround | Site Tools → Devs → Cron Jobs | Not stated; the examples use presets such as *Twice Per Hour*. |

This table reflects what each host's help pages said in October 2026; check your own Cron Jobs page. If your plan cannot run a job every minute, use Method 2: it is not a hosting cron job, so the limit does not apply.

### Method 2: Web Cron / Ping Service (HTTP Fallback)

If your host does not allow CLI crons, limits them to every few minutes, or terminates CLI scripts prematurely:
1. Go to **Settings → System** in your MarbleSend dashboard.
2. Copy the **Web-Cron URL** (it contains your secret `CRON_TOKEN`; keep it private):
   `https://yourdomain.com/cron.php?token=YOUR_CRON_TOKEN`
3. Set up an external uptime/cron monitor (e.g. Cron-Job.org, UptimeRobot, or EasyCron) to send a `GET` request to that URL every minute.
4. Use Method 1 **or** Method 2, not both.

### Checking that it works: Site Health

**Settings → System → Site Health** lists what is ready and what needs attention, in plain words: whether the worker has run in the last five minutes, whether a sending profile exists, whether two-factor sign-in is on, whether the admin area uses HTTPS, whether private files can be opened from the internet, PHP version and extensions, disk space and the connection to the license server. Each row says *Passed*, *Review*, *Fix needed* or *Could not check*; *Could not check* is never counted as ready. The two checks that reach out over the network (the private-files test and the license-server connection) run when you press **Run check** or **Run all checks again**, and the page remembers their last result. The private-files test is the same one the installer runs, so you can repeat it any time your hosting setup changes. The worker row shows its last heartbeat, so it is also how you confirm that the cron line from this section works.

---

## 5. Post-Installation Configuration

1. **Verify Worker Heartbeat:**
   - Navigate to **Settings → System**.
   - Confirm that the **Worker Status** shows **Active** with a green pulse and a recent execution timestamp.

2. **Add an SMTP Profile:**
   - Go to **Settings → SMTP Profiles**.
   - Click **+ Add SMTP Profile**.
   - Enter your SMTP credentials (Amazon SES, SendGrid, Mailgun, Postmark, Brevo, or cPanel Exim relay).
   - Click **Test Connection** to send a test email and verify delivery.

3. **API Keys (Headless & Integrations):**
   - Go to **Settings → API & Webhooks**.
   - Generate an API key with desired scopes (`contacts:write`, `campaigns:send`, `schedules:manage`) for WordPress plugins or external forms.

---

## 6. Permissions & Troubleshooting

| Directory / File | Recommended Permissions | Purpose |
|------------------|-------------------------|---------|
| `storage/` | `0755` (or `0775`) | Log files and worker state |
| `app/config/config.php` | `0644` (or `0600`) | Encrypted configuration |
| `public/` (document root) | `0755` | Static assets and web entrypoints |
| `.php` files | `0644` | PHP execution |

### Common Issues:
- **"Not found." when opening the installer:** the URL needs `?setup=1` — `/migrate-web.php?setup=1`.
- **"…could be opened from the internet" or "…could not confirm that your private files are protected":** the installer's security test failed or was blocked. Make the domain's document root `your-folder/public` with `app/` beside it (§2), then run the installer again. Wait a minute if it reports too many security checks.
- **"Could not connect…" / the database messages in step 2:** on shared hosting the host is normally `localhost`; use the full prefixed database and user names; make sure the user is assigned to that database in the control panel.
- **Installer says it is locked / HTTP 503:** an installation already exists but its database could not be reached. Check the database server and the credentials in `app/config/config.php`, then reload. Delete `app/config/config.php` only if you really want to reinstall from scratch.
- **License step fails:** enable the `sodium` PHP extension and check that the server can reach `https://api.marblesend.com`.
- **HTTP 429 with an empty page:** it comes from the hosting provider's CDN, not from MarbleSend. If the hostname is proxied through Cloudflare in front of the host's own CDN, switch that DNS record to *DNS only* (grey cloud). Avoid repeatedly reloading while it clears.
- **Content-Security-Policy header replaced by the host:** some hosts (Hostinger's *HTTP→HTTPS redirect* feature) overwrite the header with `upgrade-insecure-requests`. MarbleSend also embeds the same policy in a `<meta>` tag, so protection remains; turning that panel-level redirect off lets the full header through (MarbleSend redirects to HTTPS itself).
- **404 Not Found on routes:** Ensure Apache `mod_rewrite` is enabled and the `.htaccess` file in `public/` is intact.
- **Worker inactive in Settings:** Verify that the cron job command points to PHP 8.2+ CLI and that `worker.php` has readable permissions.
- **Email rate limiting:** Adjust the *Rate Limit (seconds per email)* in your SMTP Profile to stay within your provider's sending rate limit.

---

## 7. Activating Your License

The installer activates your license during setup. If you need to do it again (for example after moving to a new domain), open **Settings → License → Activate** and enter the Purchase Code (Envato) or the License Key (direct purchase) you received at checkout. Both are accepted in the same field.

If activation fails, note the exact error message and contact support. Do not try to work around it by editing the database directly: a license record that was changed by hand is detected and treated as invalid.

Updating to a newer version is described in the next section.

---

## 7b. Updating MarbleSend

**Settings → License → Check for updates** shows whether a newer version is available and links to the changelog. A banner appears on the dashboard as well. Depending on where you bought MarbleSend, a new version reaches you in one of two ways:

- **From inside MarbleSend.** If the banner (or the Changelog page, or Settings → License) offers **Update now**, open it and follow the steps: confirm your password, let MarbleSend download and check the update, confirm that you have a database backup when the update changes the database, and install. The download is checked against the publisher's signature before anything is changed. Every file that is replaced is first copied to `storage/backup-<version>-<time>/` (the three newest backups are kept). If something goes wrong, the previous version is put back automatically. Changes already made to the database cannot be undone; they are written to keep working with the previous version.
- **By download.** If there is no **Update now** button, download the new version from the place where you bought MarbleSend, back up your files and your database, replace the program files (`app`, `public`, `migrations`, `vendor-lite`, `worker.php`, `migrate.php`) with the new ones, keep `app/config/config.php` and the `storage` folder, and run `php migrate.php` when the release notes mention database changes. Run it straight after replacing the files: until it has finished, pages that use the new database tables or columns can show an error.

What the in-app update needs: the PHP `zip` extension, folders and files in the program folders that the web server may change, free disk space for the download and the backup, and a recovery key (below). While files are replaced, which usually takes less than a minute, your site shows a "being updated" page and scheduled sending pauses.

### The recovery key and the recovery page

Installations created from this version on have a `RECOVERY_TOKEN` line in `app/config/config.php`. An older installation does not: the Update page then shows a line to add to that file (before the closing bracket). Keep the key somewhere safe. The Update page also shows it, together with the recovery address, before it changes anything.

### If an update is interrupted

If your site keeps showing "MarbleSend is being updated" for more than a few minutes, open `https://your-domain/recover.php`:

- If the update stopped halfway, press **Restore the previous version**. No key is needed.
- If the files were replaced but the update was not finished, enter the recovery key as well.
- The page restores the files from the backup made before the update and opens your site again.

As a last resort, when the recovery page cannot be opened, delete the file `storage/maintenance.json` with your hosting file manager. This only removes the notice; it does not repair anything. Use it only if you know that your files are complete (for example after restoring them from your own backup), because the site will otherwise run with a mixture of old and new files.

---

## 8. Optional: WordPress Forms Plugin

MarbleSend Forms is a companion WordPress plugin, distributed separately from this package. Download `marblesend-forms.zip` from **Settings → License** in MarbleSend, or directly from https://marblesend.com/download/marblesend-forms.zip. It adds signup forms to a WordPress site and sends each submission to your MarbleSend installation through its REST API. It never touches your MarbleSend database.

1. In WordPress: **Plugins → Add New → Upload Plugin**, choose `marblesend-forms.zip` as downloaded (do not unzip it), install and activate.
2. Open **Settings → MarbleSend Forms** and fill in:
   - **MarbleSend Site URL:** the public URL of your MarbleSend installation.
   - **API Key:** create one in MarbleSend under **Settings → API & Webhooks** with only the `contacts:write` scope. This key never needs to send campaigns or manage schedules.
3. Click **Test Connection**. It should report `Connected — scopes: contacts:write`.
4. Add the form to a page or post with the `[marblesend_form]` shortcode, the "MarbleSend Subscribe Form" widget, or the matching Gutenberg block.

---

## 9. Optional: AI Copywriting

AI Copywriting (**Settings → AI Providers**, then the AI Assist panel in Templates) is optional and Bring-Your-Own-Key: MarbleSend does not bundle or resell AI provider access, and nothing in the application requires it. Add a provider (base URL, API key and at least one model ID), click **Test Provider**, then use **AI Assist** inside a template. Check every generated draft, and send yourself a test email, before using it in a campaign.

---

## 10. Notes for Common Hosting Setups

These notes describe where the settings from the earlier sections usually live. Panels change; the names below are the ones they most often use.

### Hostinger (hPanel)
- **Create the site first, with its own folder.** When you add the domain or subdomain, choose a custom folder that ends in `public` (for example `msend/public`) and upload the ZIP into its parent (`msend/`). hPanel does not let you change the document root of an existing subdomain afterwards; the only way is to delete the subdomain and create it again.
- **Database host is `localhost`.** The `srv…hstgr.io` name shown for the database only works for remote connections. Database and user names carry an account prefix such as `u123456789_`.
- **PHP version and extensions** are on the PHP configuration page of the website; turn `sodium` on if it is off.
- **Cron:** in hPanel open *Websites → Dashboard → Cron Jobs*, set *Type* to *Custom* and paste the line from **Settings → System** into *Command to run*, scheduled every minute (hPanel times are UTC). The installer's last page and Settings → System detect the PHP command-line path (for example `/opt/alt/php83/usr/bin/php`) and show the full line. The Single plan allows 2 cron jobs.
- **HTTPS redirect option:** see the Content-Security-Policy item in §6.

### cPanel
- **Add-on domain or subdomain:** the *Document Root* field is editable when you create it. Set it to your folder's `public`.
- **PHP version and extensions:** *Select PHP Version* → *Extensions*.
- **Cron Jobs:** add the line from the installer's last page with the schedule *every minute*.

### Plesk, DirectAdmin and similar panels
Set the document root in the domain's hosting settings to `public`, create the database and user in the database section, and add the cron line in the scheduled-tasks section.

### Cloudflare in front of your hosting
- Keep the hostname of the admin area **DNS only** (grey cloud) if you see empty `429` pages (§6). Email-related records (DKIM, autoconfig) must never be proxied.
- Prefer SSL mode **Full** or **Full (strict)**. With **Flexible**, the hop between Cloudflare and your server is plain HTTP. MarbleSend recognises that the visitor used HTTPS, so it keeps working, but that last hop is not encrypted.

### Servers other than Apache or LiteSpeed (nginx, for example)
`.htaccess` files are ignored there, so the folder layout is the only protection: the document root **must** be `public`. If the installer's security check reports that private files can be opened, or cannot confirm they are protected, fix the document root first.

### What the installer's messages mean

| Message (short) | What it means | What to do |
|---|---|---|
| PHP version too old | The server runs PHP older than 8.2 | Change the PHP version in your panel |
| Missing PHP extensions (`sodium`) | The extension that verifies your license is off | Turn it on in the panel's PHP extensions page |
| `storage/` or `app/config/` not writable | The web server cannot write there | Set permissions to `755` or `775` (§6) |
| Cannot reach the license server | Outgoing HTTPS from your server is blocked or DNS fails | Ask your host to allow outgoing connections |
| Database connection failed | Wrong host, name, user or password | Use `localhost`, the full prefixed names, and check the user is assigned to the database |
| Private files could be opened from the internet | The web root contains `app/`, `storage/` or `migrations/` | Make the document root `public` and run the installer again |
| Could not confirm private files are protected | The server did not let the installer test its own domain | Same fix; it is not treated as safe |

After installation, **Settings → System → Site Health** repeats these checks whenever you want.
