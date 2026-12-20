# MarbleSend Community: Installation Guide

MarbleSend Community runs on ordinary PHP shared hosting (cPanel, Hostinger, DirectAdmin, Plesk and similar) or in Docker. It needs no license key, and the server needs no Composer, Node or build step.

---

## Quick start: what to have ready

1. **A domain or subdomain whose document root is the `public` folder** of MarbleSend (see §2). Create it *before* you upload anything: many control panels cannot change the document root of an existing subdomain.
2. **PHP 8.2 or newer** with the extensions in §1.
3. **An empty database and a database user** (§3, step 1). Write down the exact names, including any account prefix.
4. **Access to Cron Jobs** in your panel, or a web-cron service (§4). The installer's last page shows the exact line to paste.

Then upload the zip into the parent of `public/`, extract it with the File Manager, and open `https://yourdomain.com/migrate-web.php?setup=1`. To use Docker instead, see §3c.

---

## 1. System Requirements

- **PHP:** 8.2 or newer.
- **Database:** MySQL 8.0 or newer, or MariaDB 10.6 or newer.
- **Required PHP extensions:** `pdo_mysql`, `openssl`, `mbstring`, `json`, `curl`, `simplexml` and `sodium`. Some hosts ship `sodium` switched off; turn it on in the control panel's PHP extensions page.
- **Recommended:** `zip`, needed to install updates from the Update page (§7).
- **Optional:** `intl`, for better international date and time formatting.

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
├── migrate.php                  # command-line migration tool
├── .htaccess                    # safety net, keep it
└── public/                      # <-- the DOCUMENT ROOT of your domain or subdomain
    ├── index.php
    ├── migrate-web.php          # web installer
    ├── cron.php                 # web-cron endpoint
    ├── recover.php              # recovery page for an interrupted update
    └── assets/                  # pre-built CSS and JavaScript
```

How to set it up:

1. **Create the domain or subdomain first, with its document root pointing at `your-folder/public`** (for example `msend/public`). Hostinger's hPanel, for instance, cannot change the document root of an existing subdomain. cPanel, Plesk and DirectAdmin let you choose it when you create an addon domain or subdomain.
2. Upload the zip into `your-folder/` (the parent of `public/`) and use the File Manager's **Extract**, so that `public/` ends up as the document root and `app/`, `storage/`, `migrations/` sit next to it. Do not use a "deploy static site" feature: those replace the whole target folder.
3. Make `storage/` and `app/config/` writable (see §6).

If your plan can only serve `public_html`, you can still try the single-folder layout: upload everything, keep the bundled `.htaccess` files, and run the installer. It completes only if its security test proves that your server refuses to serve `app/`, `storage/` and `migrations/`. Some servers ignore `.htaccess` (nginx, for example). "Could not check" is never treated as safe, because `app/config/config.php` holds your database password and encryption key.

---

## 3. Step-by-Step Web Installation

1. **Prepare the database.** In your control panel (**MySQL Databases**) create a database and a user with all privileges on it. Hosts usually add an account prefix (for example `u123456789_msend`).
2. **Open the installer:** `https://yourdomain.com/migrate-web.php?setup=1` (`https://yourdomain.com/campaign/migrate-web.php?setup=1` for a subfolder installation). **Keep `?setup=1`**: without it the page answers "Not found.". Before MarbleSend is installed, opening the site's normal address redirects you to the installer.
3. **Follow the wizard.** Each step is checked on the server, so steps cannot be skipped, and you can go back at any time. A half-finished wizard expires after two hours.
   1. **Language** of the installer and the admin interface.
   2. **Server check:** PHP version, extensions, writable `storage/` and `app/config/`, memory and disk space, in plain words. You cannot continue while an item shows *Fix needed*.
   3. **License:** leave it empty and continue. MarbleSend Community needs no license. If you already bought a Pro license, you can enter its key here.
   4. **Database:** host (`localhost` on most shared hosting; the public server name some panels show only works for remote connections), the database name, user and password exactly as created in step 1. The connection is tested before you can continue.
   5. **Admin account:** email, password (at least 12 characters) and timezone.
   6. **Encryption key:** the key that protects your saved SMTP and AI credentials is shown **before** anything is installed. Copy it or download it, keep it outside this server, then tick the box. If it is ever lost, those credentials cannot be recovered.
   7. **Security check:** see §2. **Install MarbleSend** is available only when the result is *Safe*.
   The installer then creates the tables, saves your settings in `app/config/config.php` and shows the cron line for §4. Copy it before you leave the page.
4. **After the wizard:** sign in. **Settings → System** shows whether the cron job is running. Reloading `migrate-web.php?setup=1` must now answer "already installed".

A Community installation does not contact MarbleSend while it is installed.

### 3b. Installing from the repository

Clone the repository onto your server, point the document root at `public/`, make `storage/` and `app/config/` writable, and open `https://yourdomain.com/migrate-web.php?setup=1`.

### 3c. Installing with Docker

```
export MARBLESEND_DB_PASSWORD='a long random password'
docker compose up -d
```

This starts the application, a worker that runs every minute, and a MariaDB database. Open `http://localhost:8080/migrate-web.php?setup=1`; set `MARBLESEND_PORT` before starting to use another port. The port listens on this machine only (127.0.0.1), so the setup wizard is not reachable from the network before you finish it. Put a reverse proxy with HTTPS in front of it, or set `MARBLESEND_BIND=0.0.0.0` to open it to the network. In the database step use host `db`, database `marblesend`, user `marblesend` and the password you chose. The worker container replaces §4. The application files and the database live on named volumes, so updates installed from the Update page survive `docker compose up -d --force-recreate`.

To send real campaigns, serve the installation on a public domain over HTTPS (for example behind a reverse proxy) and run the installer on that address: the links in your emails use the address the installation was set up with.

### 3d. Docker platforms and hosting panels

**Locking the setup wizard.** When the installation is reachable on a public address before you finish the setup (a Docker hosting platform, for example), set the environment variable `MARBLESEND_SETUP_TOKEN` to a long random value. The setup wizard then asks for that value first and shows nothing else until it is typed. Without the variable the wizard opens as usual.

**Behind a proxy that ends HTTPS.** The setup wizard reads the `X-Forwarded-Proto` header, so an installation behind such a proxy is set up with its `https://` address. The application works only over HTTPS: give it a domain with a certificate before you sign in.

**Installing without the wizard.** A hosting panel that collects the details in its own form can run the installer from the command line. The details are read as JSON from standard input, never from the command line, so no password shows in the process list:

```
php migrate.php --install < details.json
```

`details.json` holds `app_url` (the full `https://` address), `db_host`, `db_name`, `db_user`, `db_pass`, `admin_email` and `admin_password` (12 characters or more), and optionally `language` (default `en`), `timezone` (default `UTC`). The command prints one line of JSON: `{"ok":true,...}`, or `"ok":false` with an `error` code and a `message`; it exits with 0 on success. It refuses to run on an installation that is already complete. It checks and installs exactly what the wizard does, except that it cannot show the encryption key: the first time the administrator signs in, MarbleSend shows the key once and asks them to confirm they saved it.

---

## 4. Setting Up the Background Worker (Cron)

Campaigns are sent by a worker that must run every minute.

### Method 1: Server cron (recommended)

1. In your panel, open **Cron Jobs** and choose **Once Per Minute (`* * * * *`)**.
2. Paste the line from the installer's last page, or from **Settings → System → Cron Job Command**. It looks like:
   ```bash
   /usr/local/bin/php /home/username/your-folder/worker.php > /dev/null 2>&1
   ```
   The PHP path depends on the host (for example `/usr/bin/ea-php82` on cPanel or `/opt/alt/php83/usr/bin/php` on Hostinger), and `worker.php` sits in `your-folder/`, **not** in `public/`.
3. To confirm it works, create the job once **without** `> /dev/null 2>&1` and read its output: you should see a line like `worker.php: processed=0 schedulesRun=0 duration=0.02s`. **Settings → System** shows the worker as *Active* once it has run.

Some shared hosting plans allow a job only every 5 or 15 minutes. If yours does, use Method 2.

### Method 2: Web cron

1. In **Settings → System**, copy the **Web-Cron URL** (`https://yourdomain.com/cron.php?token=...`). It contains a secret; keep it private.
2. Let an external cron or uptime service send a `GET` request to it every minute.
3. Use Method 1 **or** Method 2, not both.

### Site Health

**Settings → System → Site Health** lists what is ready and what needs attention: whether the worker has run in the last five minutes, whether a sending profile exists, whether two-factor sign-in is on, whether the admin area uses HTTPS, whether private files can be opened from the internet, PHP version and extensions, and disk space. *Could not check* is never counted as ready.

---

## 5. After Installation

1. **Check the worker** in **Settings → System**.
2. **Add an SMTP profile** in **Settings → SMTP**, then use the test button to send yourself an email.
3. **Optional: API keys.** In **Settings → API & Webhooks**, create a key with only the scopes it needs, for example `contacts:write` for a signup form or the [MarbleSend Forms](https://wordpress.org/plugins/marblesend-forms/) plugin for WordPress.
4. **Optional: AI writing assistant.** Add your own provider in **Settings → AI Providers** (base URL, API key and a model ID). MarbleSend does not resell AI access, and nothing requires it. Check every generated draft before you send it.

---

## 6. Permissions & Troubleshooting

| Directory / File | Recommended Permissions | Purpose |
|------------------|-------------------------|---------|
| `storage/` | `0755` (or `0775`) | Log files and worker state |
| `app/config/config.php` | `0644` (or `0600`) | Configuration |
| `public/` (document root) | `0755` | Static assets and web entry points |
| `.php` files | `0644` | PHP execution |

- **"Not found." when opening the installer:** the address needs `?setup=1`.
- **"...could be opened from the internet" or "...could not confirm that your private files are protected":** make the document root `your-folder/public` with `app/` beside it (§2), then run the installer again.
- **Database connection failed:** use `localhost` on shared hosting, the full prefixed database and user names, and check that the user is assigned to the database.
- **Installer locked / HTTP 503:** an installation exists but its database could not be reached. Check the database server and `app/config/config.php`, then reload. Delete `app/config/config.php` only if you really want to reinstall from scratch.
- **Missing PHP extension:** turn it on in the panel's PHP extensions page.
- **404 on pages:** make sure Apache `mod_rewrite` is on and `public/.htaccess` is intact.
- **Worker inactive:** check that the cron line uses PHP 8.2 or newer and the real path of `worker.php`.
- **HTTP 429 with an empty page:** it comes from the hosting provider's CDN, not from MarbleSend. If Cloudflare proxies the hostname in front of the host's own CDN, set that DNS record to *DNS only*.

---

## 7. Cloud Add-ons and Updates

### Connecting (optional, free)

In **Settings → License**, choose **Connect Cloud Add-ons (Free)**. Nothing is sent to MarbleSend before you press it. Connecting sends the address of your installation, and MarbleSend checks that you control that address. After that the installation confirms its free key about once a month and checks for new versions (you can turn that check off on the Changelog page). Connecting lets the Update page offer new versions, and lets you buy prepaid packs for relay sending and AI credits. Without it everything else keeps working.

### Updating from the Update page (connected installations)

Open the Update page and follow the steps: confirm your password, let MarbleSend download and check the update, confirm that you have a database backup when the update changes the database, and install. The package is checked against the publisher's signature before anything changes. Every replaced file is first copied to `storage/backup-<version>-<time>/` (the three newest backups are kept), and if something goes wrong the previous version is put back automatically. Database changes cannot be undone; they are written to keep working with the previous version. It needs the `zip` extension, program folders the web server may change, free disk space for the download and the backup, and the recovery key that the Update page shows.

### Updating by download

Back up your files and your database. Replace the program files (`app`, `public`, `migrations`, `vendor-lite`, `worker.php`, `migrate.php`) with the ones from the newest package, keep `app/config/config.php` and the `storage` folder, and open `https://yourdomain.com/migrate-web.php?setup=1` once (or run `php migrate.php`) so the database is brought up to date. Do it straight after replacing the files. If you installed from the repository, run `git pull` and then do the same.

### If an update is interrupted

If your site keeps showing "MarbleSend is being updated" for more than a few minutes, open `https://yourdomain.com/recover.php`. If the update stopped halfway, press **Restore the previous version**; if the files were replaced but the update was not finished, enter the recovery key as well. As a last resort, when the recovery page cannot be opened, delete `storage/maintenance.json` with your file manager. That only removes the notice, so do it only when you know your files are complete.

---

## 8. Upgrading to Pro

Enter your Pro license key in **Settings → License** and choose **Activate & Upgrade to Pro**, then install the Pro package from the Update page. Your settings, contacts, campaigns and templates stay as they are, and `app/config/config.php` is not changed. After the upgrade the folder holds the Pro files: update it from the Update page, not with `git pull`.

---

## 9. Notes for Common Hosting Setups

### Hostinger (hPanel)
- Choose a custom folder that ends in `public` when you add the domain or subdomain, and upload the zip into its parent.
- The database host is `localhost`; the `srv...hstgr.io` name only works for remote connections. Names carry an account prefix such as `u123456789_`.
- PHP version and extensions are on the website's PHP configuration page.
- Cron: *Websites → Dashboard → Cron Jobs*, *Type* set to *Custom*, the line from **Settings → System** in *Command to run*, every minute (times are UTC).
- If the panel's *HTTP→HTTPS redirect* replaces the Content-Security-Policy header, MarbleSend keeps the same policy in a `<meta>` tag; turning that panel redirect off lets the full header through, and MarbleSend redirects to HTTPS itself.

### cPanel
Set the *Document Root* to your folder's `public` when you create the addon domain or subdomain, choose extensions under *Select PHP Version → Extensions*, and add the cron line under *Cron Jobs* with the schedule *every minute*.

### Plesk, DirectAdmin and similar panels
Set the document root in the domain's hosting settings to `public`, create the database and user in the database section, and add the cron line in the scheduled-tasks section.

### Cloudflare in front of your hosting
Keep the admin hostname *DNS only* if you see empty `429` pages, and never proxy email records (DKIM, autoconfig). Prefer SSL mode **Full** or **Full (strict)**: with **Flexible** the hop between Cloudflare and your server is plain HTTP.

### nginx and other servers that ignore `.htaccess`
The folder layout is the only protection there: the document root **must** be `public`.
