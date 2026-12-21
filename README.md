# iRedAPD Greylisting UI

A small, self-hosted web interface for managing **greylisting in [iRedMail](https://www.iredmail.org/)**.

The open-source edition of iRedAdmin has no greylisting settings, so greylisting is normally managed with `greylisting_admin.py` on the command line or directly in SQL. This UI covers the day-to-day tasks in the browser and signs you in with your existing **iRedAdmin global administrator** account.

![Rules](docs/screenshots/rules.png)

## Features

- **Server-wide switch** to turn greylisting on or off for the whole server.
- **Rules:** turn greylisting on or off per recipient (`@domain.com`, `user@domain.com`) and per sender (domain, address, IP or CIDR network). Priorities are set exactly as iRedAPD expects them.
- **Exceptions:** IP addresses, networks and senders that are never greylisted, optionally only for selected recipients.
- **SPF domains:** trusted domains whose SPF-listed servers skip greylisting, with the number of addresses already resolved for each domain.
- **Reverse DNS:** block or allow sending servers by their reverse DNS name.
- **Delayed mail:** what greylisting is holding right now, with one click to let a sender's IP through.
- **Live search** in every list (press `/` to focus, `Esc` to clear).
- **English and Czech** interface (English by default).
- **Dark UI** with in-app confirmation dialogs.

| Sign in | Delayed mail |
| --- | --- |
| ![Sign in](docs/screenshots/login.png) | ![Delayed mail](docs/screenshots/pending.png) |
| **Search** | **Confirmation** |
| ![Search](docs/screenshots/search.png) | ![Confirmation](docs/screenshots/confirm.png) |

## Requirements

- iRedMail **1.8.x** with the **MariaDB/MySQL** backend (OpenLDAP and PostgreSQL backends are not supported)
- Nginx web server (the iRedMail default)
- AlmaLinux 9 (other RHEL 9 compatible distributions such as Rocky Linux 9 should work, but are untested)
- PHP-FPM with `pdo_mysql`, as installed by iRedMail
- Root access with a working `/root/.my.cnf`, which iRedMail creates during installation

Developed against iRedMail 1.8.11 (iRedAPD 6.4, iRedAdmin 2.8.1, MariaDB 10.5, PHP 8.2) on AlmaLinux 9.9.

## Installation

On the mail server, as root:

```bash
git clone https://github.com/falco81/iRedMailu-greylist-ui.git
cd iRedMailu-greylist-ui
sudo bash install.sh
```

Without git, download the archive instead:

```bash
curl -fL -o greylist-ui.tar.gz https://github.com/falco81/iRedMailu-greylist-ui/archive/refs/heads/main.tar.gz
tar xzf greylist-ui.tar.gz
cd iRedMailu-greylist-ui-main
sha256sum -c SHA256SUMS
sudo bash install.sh
```

Open `https://<your-mail-host>/greylist/` and sign in with an iRedAdmin global administrator account, for example `postmaster@example.com`.

By default, only private IPv4 networks (`10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`) can open the page. To allow other networks, including IPv6, pass them in `ALLOW`:

```bash
sudo ALLOW="192.168.1.0/24 2001:db8:1::/64" bash install.sh
```

### What the installer does

| Step | Result |
| --- | --- |
| Database user | Creates `greylistui@localhost` with a random password and only the privileges listed under [Security](#security). |
| Configuration | Writes `/etc/greylist-ui/config.php`, readable by root and the php-fpm group only. |
| Application | Copies `index.php` to `/opt/www/greylist/`. |
| Login throttling | Creates `/var/lib/greylist-ui/`, owned by the php-fpm user. |
| Allowed networks | Writes `/etc/nginx/greylist-allow.conf`. |
| Nginx | Installs `/etc/nginx/templates/greylist.tmpl` and includes it in `sites-available/00-default-ssl.conf`, then runs `nginx -t` and reloads Nginx. If the test fails, the previous configuration is restored. |

The installer is safe to run again. It keeps the database password, the secret key and the allowed networks (unless you pass `ALLOW`), and updates only the application and the privileges.

## Updating

```bash
cd iRedMailu-greylist-ui
git pull
sudo bash install.sh
```

Then reload the page with `Ctrl+F5`.

**After upgrading iRedMail**, run `install.sh` again. The iRedMail upgrade can overwrite `00-default-ssl.conf`, which removes the include for this UI.

## Changing the allowed networks

Edit `/etc/nginx/greylist-allow.conf`, one `allow` line per network:

```nginx
allow 127.0.0.1;
allow ::1;
allow 192.168.1.0/24;
allow 2001:db8:1::/64;
```

Then apply it:

```bash
sudo nginx -t && sudo systemctl reload nginx
```

Every other address gets `403 Forbidden`.

## Security

- **Network restriction:** Nginx allows only the networks in `greylist-allow.conf`.
- **Sign-in:** only active iRedAdmin **global administrators** can sign in. This is either a separate admin account with `ALL` in `vmail.domain_admins`, or a mailbox with `isglobaladmin = 1`. Ordinary mail users, domain admins and disabled accounts are rejected.
- **Password hashes:** the same schemes as iRedAdmin are verified: `SSHA512`, `SSHA`, `SHA512`, `SSHA256`, `PLAIN-MD5`, `PLAIN`, and the crypt formats (`CRYPT`, `MD5-CRYPT`, `SHA256-CRYPT`, `SHA512-CRYPT`, `BLF-CRYPT`/bcrypt). `CRAM-MD5` and `NTLM` hashes are not supported.
- **Sessions:** a signed cookie (HMAC-SHA256), valid for 8 hours. The signature includes the stored password hash, so a password change in iRedAdmin signs the user out. Cookies are `Secure`, `HttpOnly` and `SameSite`.
- **Brute force:** 5 failed sign-ins from one IP lock it out for 15 minutes. Successful and failed sign-ins are logged with the prefix `greylist-ui:` to the PHP-FPM log in `/var/log/php-fpm/`.
- **CSRF:** every form carries an HMAC token, and cross-site requests are rejected using `Sec-Fetch-Site`.
- **Headers:** strict Content Security Policy, `X-Frame-Options: DENY`, `no-store` caching.

### Database privileges

The `greylistui` database user can only touch what the UI needs:

| Table | Privileges |
| --- | --- |
| `iredapd.greylisting` | SELECT, INSERT, UPDATE, DELETE |
| `iredapd.greylisting_whitelists` | SELECT, INSERT, UPDATE, DELETE |
| `iredapd.greylisting_whitelist_domains` | SELECT, INSERT, DELETE |
| `iredapd.greylisting_whitelist_domain_spf` | SELECT, DELETE |
| `iredapd.wblist_rdns` | SELECT, INSERT, UPDATE, DELETE |
| `iredapd.greylisting_tracking` | SELECT, UPDATE |
| `vmail.admin` | SELECT on `username`, `password`, `active` |
| `vmail.mailbox` | SELECT on `username`, `password`, `active`, `isglobaladmin` |
| `vmail.domain_admins` | SELECT on `username`, `domain`, `active` |

It cannot read mail, change accounts or read any other column of the `vmail` database.

## How it works with iRedAPD

The UI writes to the same tables that `greylisting_admin.py` uses, and iRedAPD reads them on every SMTP session, so changes apply immediately with no restart.

- **Priorities** follow iRedAPD's `ACCOUNT_PRIORITIES`: address 100, IP 80, CIDR 70, domain 60, subdomain 50, catch-all 0.
- **SPF domains** are stored in `greylisting_whitelist_domains`. Their addresses are filled in by iRedMail's hourly cron job `spf_to_greylist_whitelists.py`, so a new domain shows **waiting** until the next run. To resolve it right away:

  ```bash
  python3 /opt/iredapd/tools/spf_to_greylist_whitelists.py
  ```

  Removing a domain also deletes its resolved addresses.
- **Allow IP** in *Delayed mail* adds the IP to `greylisting_whitelists` and marks its pending entries as passed, so the sender's next retry is accepted.
- **Reverse DNS** entries (`wblist_rdns`) are used by iRedAPD's `wblist_rdns` plugin for **all** incoming mail, not only for greylisting.

## Uninstall

```bash
sudo bash uninstall.sh
```

This removes the application, its configuration, the Nginx include, the allow list and the database user. Your greylisting settings in the `iredapd` database are kept.

## Troubleshooting

| Symptom | Check |
| --- | --- |
| `403 Forbidden` | Your IP is not in `/etc/nginx/greylist-allow.conf`. |
| `502 Bad Gateway` | PHP-FPM is not running: `systemctl status php-fpm`. |
| Blank page or HTTP 500 | `grep greylist-ui /var/log/php-fpm/*.log` and `journalctl -u php-fpm`. |
| Sign-in always fails | The account must be an active global admin. Check it with `SELECT username, isglobaladmin, active FROM vmail.mailbox WHERE username = 'postmaster@example.com';` |
| "Too many failed attempts" | Wait 15 minutes, or delete the files in `/var/lib/greylist-ui/`. |
| The UI disappeared after an iRedMail upgrade | Run `install.sh` again. |
| An SPF domain stays **waiting** | Run `spf_to_greylist_whitelists.py <domain>` by hand and read its output. Some domains publish SPF records the tool cannot resolve. |

## Files

| File | Purpose |
| --- | --- |
| `index.php` | The whole application: one PHP file, no dependencies. |
| `greylist.tmpl` | Nginx location block. |
| `install.sh` | Installer and updater. |
| `uninstall.sh` | Removal script. |
| `SHA256SUMS` | Checksums of the files above. |

## License

[MIT](LICENSE.md)

This project is not affiliated with or endorsed by the iRedMail project.
