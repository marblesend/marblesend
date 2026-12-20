# MarbleSend Community

MarbleSend Community is a self-hosted email marketing application. You keep your contacts, your campaigns and your sending credentials on your own server: manage contacts and groups, design emails, send campaigns through your own SMTP service, and read opens and clicks. It runs on ordinary PHP hosting, with no Composer, Node or build step on the server.

It is free software under the GNU Affero General Public License, version 3 (see `LICENSE` and `NOTICE.md`).

[Live demo](https://demo.marblesend.com) · [Install guide](https://marblesend.com/en/install-guide/) · [Documentation](https://marblesend.com/en/docs/) · [Releases](https://github.com/marblesend/marblesend/releases) · [Compare with Pro](https://marblesend.com/en/community/)

![Sending a campaign: choose a template, confirm 20 recipients, then read the report](https://marblesend.com/assets/img/community/community-send-campaign.gif)

![Writing a campaign: the HTML editor, a live preview and the recipient list](https://marblesend.com/assets/img/community/composer.png)

![A finished campaign: sent, opened and clicked counts, and the recipients](https://marblesend.com/assets/img/community/campaign-report.png)

The recording and screenshots show the Community edition on a test install with sample contacts. A `PRO` badge marks a feature that only Pro has.

## Try it first

The [live demo](https://demo.marblesend.com) runs MarbleSend Pro, so it also shows features that Community does not have. The sign-in details are on its login page. It is one shared installation that resets about every 3 hours, so do not enter real personal data.

## What you need

- PHP 8.2 or newer with these extensions: `pdo_mysql`, `openssl`, `mbstring`, `json`, `curl`, `simplexml` and `sodium`. `zip` is needed to install updates from the Update page, and `intl` is optional.
- MariaDB 10.6 or newer, or MySQL 8.0 or newer.
- A domain or subdomain whose document root is the `public` folder, served over HTTPS.
- A cron job that runs `php worker.php` every minute (the setup wizard shows the exact line), or a web-cron service that calls the address the wizard shows.

## Install

Pick one.

**Docker.** Set a database password, start the containers and open the setup wizard:

```
export MARBLESEND_DB_PASSWORD='a long random password'
docker compose up -d
```

Then open `http://localhost:8080/migrate-web.php?setup=1`. The port listens on this machine only (127.0.0.1): put a reverse proxy with HTTPS in front of it, or set `MARBLESEND_BIND=0.0.0.0` to open it to the network. The database host is `db`, the database name and user are `marblesend`. The application files and the database are on named volumes, so updates made from the Update page survive `docker compose up -d --force-recreate`.

**From this repository.** Clone it onto your server, point the document root at `public/`, make sure `storage/` and `app/config/` are writable by the web server, and open `https://your-domain/migrate-web.php?setup=1`.

**From the zip package.** Download `marblesend-ce-<version>.zip` from the latest release on the Releases page of this repository, upload it next to the `public` folder, extract it, and open the same setup address. Once you connect the installation to Cloud Add-ons (free), newer signed packages are offered on the Update page.

The wizard checks your server, asks for the database login, creates the tables and the administrator account, and writes `app/config/config.php`. `DEPLOYMENT.md` explains every step, including shared hosting and Docker.

## Community and Pro

| | Community | Pro |
|---|---|---|
| Contacts, groups, tags, CSV import and export, personal-data export | Yes | Yes |
| Hosted sign-up pages and API for the [MarbleSend Forms](https://wordpress.org/plugins/marblesend-forms/) WordPress plugin | Yes | Yes |
| Email editor: HTML code editor and the core visual blocks | Yes | Yes |
| Broadcast campaigns with open and click tracking | Yes | Yes |
| AI writing assistant with your own provider key | Yes | Yes |
| Two-factor sign-in (authenticator app) and the in-app updater | Yes | Yes |
| Cloud Add-ons: relay sending and AI credits, bought as packs | Yes | Yes |
| Hero and Columns blocks, theme customizer, Focus Studio, media library, premium templates, duplicate template | No | Yes |
| Preview an email with the data of your real contacts | No | Yes |
| Negative targeting, A/B tests, resend to unopened, link scanner | No | Yes |
| Preference center, groups built from a campaign report, list housekeeping | No | Yes |
| Drip autoresponders, automation rules, scheduled newsletters and feed or post digests | No | Yes |
| Live open and click map, deliverability checker | No | Yes |
| Passkey sign-in, outbound webhooks | No | Yes |
| Removing the "Powered by MarbleSend" line | No | Yes |
| Free starter credits for Cloud Add-ons | No | Yes |

## Cloud Add-ons

Community installations can connect to Cloud Add-ons from Settings, then License. Connecting is optional and free: it sends the address of your installation to the license server and returns a free key. Nothing is sent before you press the button. With it you can buy relay sending and AI credit packs. Without it, everything else keeps working and you use your own SMTP service.

## Upgrade to Pro

Enter your Pro license key in Settings, then License, and choose "Activate & Upgrade to Pro". Then open the Update page and install the Pro package. Your settings, contacts, campaigns and templates stay as they are, and the configuration file is not touched.

After you upgrade, this folder holds the Pro files and is no longer updated with `git pull`. Update it from the Update page instead.

## Updating Community

From the Update page (it needs the installation to be connected to Cloud Add-ons, which is free; an unconnected installation asks nothing of MarbleSend), or replace the files with the newest package and open the setup address once so that the database is brought up to date. If you installed from this repository, run `git pull` and then open the setup address once so that the database is brought up to date.

## If you change the code

The GNU Affero General Public License also covers use over a network. If you run a modified version, the people who use it through the network, including the visitors of your public sign-up pages, must be offered the source code of your modified version, for example through a link on those pages. Running the program unchanged needs nothing extra. Renaming rules for a modified version you distribute are in `TRADEMARK.md`.

## Support

Community bug reports go to this repository's Issues page. Replies are best-effort, with no fixed response time, so please search the existing issues first. Direct email support belongs to Pro licenses. The full policy is on the [support page](https://marblesend.com/en/support/).

## Project continuity

Your mailing list does not depend on a hosted service staying online.

- Your contacts, groups, templates, campaigns and logs live in your own database on your own server, and you can export your audience to CSV at any time.
- The full Community source code is published here under the GNU Affero General Public License, so anyone can read it, back it up or fork it.
- Every official release package carries an Ed25519 signature that the updater checks before it installs anything. Each release stays on the Releases page with its SHA-256, so you can keep the zip files in your own backups.
- Cloud Add-ons are optional. Without them you send through any standard SMTP service and update by downloading the newest package.

## Contributing and security

See `CONTRIBUTING.md` for how to report a bug or suggest a change, `SECURITY.md` for reporting a vulnerability, and `TRADEMARK.md` for the use of the name and logo.
