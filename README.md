# iRedMailu-greylist-ui

A self-hosted web interface for **[iRedMail](https://www.iredmail.org/)**: the complete **mail log** with spam and virus diagnostics, the **mail queue**, **greylisting**, and **encrypted remote backups** of the whole server.

The open-source edition of iRedAdmin has no greylisting settings, no mail log and no queue management, so these tasks normally mean reading log files and typing commands. This UI covers them in the browser and signs you in with your existing **iRedAdmin global administrator** account.

![Mail log](docs/screenshots/mail.png)

## Features

### Mail

- **Mail log:** every message the server received, sent or refused, with a chart, quick filters (incoming, outgoing, internal, spam, rejected, delayed…), any time range, and search by address, subject, message ID, queue ID, IP address or server answer. The list updates live.
- **Message details:** the complete path of a message through Postfix, Amavis and Dovecot, the answer of the destination server, the folder it was stored in, encryption, sign-in, and how long each step took.
- **Spam diagnostics:** the score against the limits of your server, and every SpamAssassin rule that matched, with its points and a description.
- **Virus check:** the result, the name of the virus or the banned attachment, and the quarantine ID.
- **Queue:** all waiting messages with the reason of the delay. Send now, hold, release, requeue or delete one message, the selected ones, or send or delete all. The headers of a queued message can be shown. Every operation is recorded with the user who asked for it.
- **Queue history:** every message that already left the queue, with its result, time in the queue and number of attempts. Clear one message, the selected ones or the whole history. The messages stay in the mail log.
- **Server log:** the raw lines of Postfix, Amavis, ClamAV, Dovecot delivery and iRedAPD, searchable and live. A line links to its message.
- **History:** messages stay in the history for as long as you choose in the settings (1 year by default). The logs that are still on the server are imported on the first start.

### Greylisting

- **Server-wide switch** to turn greylisting on or off for the whole server.
- **Rules:** turn greylisting on or off per recipient (`@domain.com`, `user@domain.com`) and per sender (domain, address, IP or CIDR network). Priorities are set exactly as iRedAPD expects them.
- **Exceptions:** IP addresses, networks and senders that are never greylisted, optionally only for selected recipients.
- **SPF domains:** trusted domains whose SPF-listed servers skip greylisting. Click a domain for a live SPF analysis: its record, how includes resolve, where each address is stored, and a plain explanation of why a domain has 0 addresses of its own. **Resolve now** stores the addresses at once, the same way the hourly cron job does.
- **Reverse DNS:** block or allow sending servers by their reverse DNS name.
- **Delayed mail:** what greylisting is holding right now, plus the senders that already passed. Click a message for its details: a timeline of when the retry is accepted and when the record expires, the server's reverse DNS, a checklist of why it was delayed (exceptions, trusted domains, the sender's live SPF record), and one-click fixes.

### Backups

- **Everything in one file:** all databases with their users, all mailboxes, configuration, certificates, DKIM keys, the queue, and the list of packages. The file is encrypted with your password (AES-256).
- **Places:** a folder, SFTP, SCP, FTPS, FTP and Windows shares (SMB), up to 20 at once, with SSH keys, client certificates and server verification.
- **Schedule:** every day or week, with automatic removal of old backups and a regular check that the newest one can be restored.
- **Restore:** from the browser by parts, or with one command on a new empty server. See [Backups and disaster recovery](#backups-and-disaster-recovery).

### General

- **Live search** in every list (press `/` to focus, `Esc` to clear).
- **Online updates:** check for new versions in the settings and install them from the browser. Every release is signed, and the signature is verified before anything is installed.
- **English and Czech** interface (English by default).
- **Dark UI** with in-app confirmation dialogs.

| Spam diagnostics | Queue |
| --- | --- |
| ![Message details](docs/screenshots/message.png) | ![Queue](docs/screenshots/queue.png) |
| **Server log** | **Greylisting rules** |
| ![Server log](docs/screenshots/log.png) | ![Rules](docs/screenshots/rules.png) |
| **Delayed message details** | **SPF domain details** |
| ![Delayed message](docs/screenshots/delayed-detail.png) | ![SPF domain](docs/screenshots/domain-detail.png) |
| **Delayed mail** | **SPF domains** |
| ![Delayed mail](docs/screenshots/pending.png) | ![SPF domains](docs/screenshots/domains.png) |
| **Sign in** | **Exceptions** |
| ![Sign in](docs/screenshots/login.png) | ![Exceptions](docs/screenshots/wl.png) |
| **Backups** | |
| ![Backups](docs/screenshots/backups.png) | |
| **Search** | **Confirmation** |
| ![Search](docs/screenshots/search.png) | ![Confirmation](docs/screenshots/confirm.png) |

## Requirements

- iRedMail **1.8.x** with the **MariaDB/MySQL** backend (OpenLDAP and PostgreSQL backends are not supported)
- Nginx web server (the iRedMail default)
- AlmaLinux 9 (other RHEL 9 compatible distributions such as Rocky Linux 9 should work, but are untested)
- PHP-FPM with `pdo_mysql`, as installed by iRedMail
- Python 3 with `python3-PyMySQL`, as installed by iRedMail
- Mail logs in `/var/log/maillog`, `/var/log/dovecot/lda.log` and `/var/log/iredapd/iredapd.log` (the iRedMail defaults)
- Root access with a working `/root/.my.cnf`, which iRedMail creates during installation
- `curl` and `openssl` (part of the base system), and outgoing HTTPS for online updates

Developed against iRedMail 1.8.11 (iRedAPD 6.4, iRedAdmin 2.8.1, MariaDB 10.5, PHP 8.2) on AlmaLinux 9.9.

## Installation

Download the package from [`release/`](release/) on the mail server and run the installer as root:

```bash
VERSION=1.3.0
curl -fLO https://raw.githubusercontent.com/falco81/iRedMailu-greylist-ui/main/release/iRedMailu-greylist-ui-$VERSION.tar.gz
tar xzf iRedMailu-greylist-ui-$VERSION.tar.gz
cd iRedMailu-greylist-ui-$VERSION
sudo bash install.sh
```

Open `https://<your-mail-host>/greylist/` and sign in with an iRedAdmin global administrator account, for example `postmaster@example.com`.

By default, only private IPv4 networks (`10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`) can open the page. To allow other networks, including IPv6, pass them in `ALLOW`:

```bash
sudo ALLOW="192.168.1.0/24 2001:db8:1::/64" bash install.sh
```

### Installer options

| Command | Purpose |
| --- | --- |
| `bash install.sh` | Installs the application. Safe to run again, for example after an iRedMail upgrade. |
| `bash install.sh --upgrade` | Offline upgrade of an existing installation to the version in the unpacked package. |
| `bash install.sh --help` | Shows the options. |

The installer never checks the release signature. See [Updating](#updating) for the reason.

### What the installer does

| Step | Result |
| --- | --- |
| Database user | Creates `greylistui@localhost` with a random password and only the privileges listed under [Security](#security). |
| Configuration | Writes `/etc/greylist-ui/config.php`, readable by root and the php-fpm group only. |
| Mail history | Creates the database `greylistui` and its user `greylistuilog@localhost`, whose random password is in `/etc/greylist-ui/maillog.cnf`, readable by root only. |
| Mail log service | Installs `/usr/local/sbin/greylist-ui-maillog` and starts `greylist-ui-maillog.service`. |
| Backup service | Installs `/usr/local/sbin/greylist-ui-backup`, starts `greylist-ui-backup.service`, and installs the packages `openssh-clients` and `samba-client` when they are missing. |
| Application | Copies `index.php`, `mail.php`, `backup.php` and `backup.js` to `/opt/www/greylist/`. |
| Web state | Creates `/var/lib/greylist-ui/`, owned by the php-fpm user, for login throttling and update requests. |
| Updater | Installs `/usr/local/sbin/greylist-ui-update`, the units `greylist-ui-update.path` and `greylist-ui-update.service`, the public release key `/etc/greylist-ui/release.pub`, and creates `/var/lib/greylist-ui-update/`. |
| Allowed networks | Writes `/etc/nginx/greylist-allow.conf`. |
| Nginx | Installs `/etc/nginx/templates/greylist.tmpl` and includes it in `sites-available/00-default-ssl.conf`, then runs `nginx -t` and reloads Nginx. |

The installer is safe to run again. It keeps the database password, the secret key and the allowed networks (unless you pass `ALLOW`), and updates only the application, the updater and the privileges. If any step fails, all files it replaced are restored.

## Updating

### Online, from the browser

1. Open **Settings** and click **Check for updates**.
2. The page lists every newer version with its release notes.
3. Click **Install**. The page shows the progress and reloads when the update is done.

Online updates are available from version 1.1.0. Upgrade older installations once [from the command line](#offline-from-the-command-line).

The **Update location** in the settings is the address of the folder with `index.json` and the packages. The default is:

```text
https://raw.githubusercontent.com/falco81/iRedMailu-greylist-ui/main/release
```

Change it if the releases move. Any HTTPS server that serves the content of `release/` works. GitHub caches these files, so a new version can take about 5 minutes to appear.

### Online, from the command line

```bash
sudo greylist-ui-update --check
sudo greylist-ui-update --update
```

`--update 1.2.3` installs a specific version. The signature checks are the same as in the browser.

### Offline, from the command line

Copy the package to the server, then:

```bash
tar xzf iRedMailu-greylist-ui-<version>.tar.gz
cd iRedMailu-greylist-ui-<version>
sudo bash install.sh --upgrade
```

This path does not check the signature and also installs the release key from the package. It therefore always works, even after the release keys were replaced. It can also install an older version. Use only packages from a source you trust. To check a package yourself with the key that is already installed:

```bash
sudo openssl dgst -sha256 -verify /etc/greylist-ui/release.pub -signature iRedMailu-greylist-ui-<version>.tar.gz.sig iRedMailu-greylist-ui-<version>.tar.gz
```

### How online updates are protected

- The web interface cannot change the application. It writes a request to `/var/lib/greylist-ui/`, and systemd starts `greylist-ui-update` as root.
- The updater verifies the signature of `index.json`, of the package, and of `SHA256SUMS` inside the package, which lists every file. It uses RSA-4096 with SHA-256 and the key in `/etc/greylist-ui/release.pub`, which only root can change.
- Nothing from a package runs before all of these checks pass.
- Online updates install only versions newer than the installed one, so an old release cannot be forced on the server.
- If the installation fails, the previous files are restored and the log is shown in the settings.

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

## How the mail log works

The service `greylist-ui-maillog` runs as root, because only root can read the mail logs and manage the queue. It follows the logs, joins the lines that belong to one message and stores them in the `greylistui` database. The web interface can only read that database.

- **Queue operations:** the web interface adds a request to the table `queue_action`, and the service runs `postsuper` or `postqueue`. Only the fixed operations of the queue page are possible, and only with IDs of messages that are in the queue.
- **Time range:** history starts with the oldest log that is on the server when the service starts for the first time.
- **Virus check:** the mail log only contains the final result of Amavis, not the name of the scanner.
- **Privacy:** the history contains addresses, subjects and IP addresses of all users, for as long as you set in the settings. It does not contain the content of messages.

## Backups and disaster recovery

1. Open **Backups** and set a password. **Keep it somewhere else than on this server.** Without it nobody can open the backups.
2. Add a place, click **Try**, and confirm the key or certificate of the server when it is asked for. Use at least one place outside this server.
3. Choose how often backups are made, then click **Back up now** and **Try the newest**.

### What is in a backup

| Part | Contents |
| --- | --- |
| Databases | Every database, each in its own SQL dump, and the database users with their rights. |
| Mail | All mailboxes and Sieve filters. |
| System | `/etc`, `/root`, `/home`, `/opt`, `/srv`, `/usr/local`, `/var/www`, `/var/lib`, `/var/spool`, files in `/usr` that belong to no package, and the lists of packages, users and services. |
| Yours | Folders entered in **Other folders**, and `/var/log` when **Logs too** is on. |

Packages, virus signatures and caches are not included, they are downloaded again. Network drives and other backups are skipped.

A backup is built on the disk with the most free space, either in `/var/lib/greylist-ui-backup` or in a local folder used as a place. It needs about as much free space as the finished file has. The backup stops when less than 512 MB would remain, so it never fills the disk of the mail server.

### Restore on a running server

Use **Backups there** or **Restore from a file**, or the command line:

```bash
sudo /usr/local/sbin/greylist-ui-backup restore FILE --yes
```

Databases and configuration are replaced, mailboxes only get back the messages they miss. The databases and the configuration from before are saved to `/var/lib/greylist-ui-backup/before-restore`, and are returned when a service does not start. The queue, network, disks and boot settings, and the `root` account of the database are left alone.

### Build the server again after a disaster

Install a minimal system of the same major version with internet access, and do **not** install iRedMail. Copy the backup there and run as root:

```bash
dnf -y install python3 openssl tar gzip
```

```bash
openssl enc -d -aes-256-cbc -pbkdf2 -iter 600000 -md sha256 -in FILE | tar xz iRedMail-backup/greylist-ui-backup
```

```bash
python3 iRedMail-backup/greylist-ui-backup restore FILE --new-server --yes
```

It adds the users, installs the packages, and restores the databases, configuration and mail. Then restart the server. When its IP address is a new one, change your DNS records. Messages that were waiting in the queue are put on hold, because they may have been delivered after the backup was made. Release them on the page **Queue**.

The same instructions are stored next to every backup as `...-RESTORE.md`. The file can also be opened without this program, with `openssl` and `tar`.

### Protection of backups

- The file is encrypted while it is being made. It never touches the disk in plain form.
- The work is done by a service that runs as root. The web application reaches it only through a local socket, and the service checks the password of a global administrator by itself. A compromised PHP process alone cannot read or restore a backup.
- Passwords and private keys of the places are in `/var/lib/greylist-ui-backup/state.json`, readable by root only. A copy is inside the encrypted backup, so that a restored server continues with its backups.
- When the address of a place changes, its password has to be entered again. The key or certificate of a server must match the confirmed one.

## Security

- **Network restriction:** Nginx allows only the networks in `greylist-allow.conf`.
- **Sign-in:** only active iRedAdmin **global administrators** can sign in. This is either a separate admin account with `ALL` in `vmail.domain_admins`, or a mailbox with `isglobaladmin = 1`. Ordinary mail users, domain admins and disabled accounts are rejected.
- **Password hashes:** the same schemes as iRedAdmin are verified: `SSHA512`, `SSHA`, `SHA512`, `SSHA256`, `PLAIN-MD5`, `PLAIN`, and the crypt formats (`CRYPT`, `MD5-CRYPT`, `SHA256-CRYPT`, `SHA512-CRYPT`, `BLF-CRYPT`/bcrypt). `CRAM-MD5` and `NTLM` hashes are not supported.
- **Sessions:** a signed cookie (HMAC-SHA256), valid for 8 hours. The signature includes the stored password hash, so a password change in iRedAdmin signs the user out. Cookies are `Secure`, `HttpOnly` and `SameSite`.
- **Brute force:** 5 failed sign-ins from one IP lock it out for 15 minutes. Successful and failed sign-ins are logged with the prefix `greylist-ui:` to the PHP-FPM log in `/var/log/php-fpm/`.
- **Updates:** see [How online updates are protected](#how-online-updates-are-protected).
- **Mail log and queue:** see [How the mail log works](#how-the-mail-log-works).
- **Backups:** see [Protection of backups](#protection-of-backups).
- **CSRF:** every form carries an HMAC token, and cross-site requests are rejected using `Sec-Fetch-Site`.
- **Headers:** strict Content Security Policy, `X-Frame-Options: DENY`, `no-store` caching.

### Database privileges

The `greylistui` database user can only touch what the UI needs:

| Table | Privileges |
| --- | --- |
| `iredapd.greylisting` | SELECT, INSERT, UPDATE, DELETE |
| `iredapd.greylisting_whitelists` | SELECT, INSERT, UPDATE, DELETE |
| `iredapd.greylisting_whitelist_domains` | SELECT, INSERT, DELETE |
| `iredapd.greylisting_whitelist_domain_spf` | SELECT, INSERT, DELETE |
| `iredapd.wblist_rdns` | SELECT, INSERT, UPDATE, DELETE |
| `iredapd.greylisting_tracking` | SELECT, UPDATE, DELETE |
| `vmail.admin` | SELECT on `username`, `password`, `active` |
| `vmail.mailbox` | SELECT on `username`, `password`, `active`, `isglobaladmin` |
| `vmail.domain_admins` | SELECT on `username`, `domain`, `active` |
| `greylistui.*` (mail history) | SELECT |
| `greylistui.queue_action` | INSERT on `ts`, `user`, `action`, `ids` |
| `greylistui.queue_cleared` | INSERT |
| `greylistui.setting` | INSERT, UPDATE |

It cannot read the content of messages, change accounts or read any other column of the `vmail` database.

## How it works with iRedAPD

The UI writes to the same tables that `greylisting_admin.py` uses, and iRedAPD reads them on every SMTP session, so changes apply immediately with no restart.

- **Priorities** follow iRedAPD's `ACCOUNT_PRIORITIES`: address 100, IP 80, CIDR 70, domain 60, subdomain 50, catch-all 0.
- **SPF domains** are stored in `greylisting_whitelist_domains`. iRedMail's cron job `spf_to_greylist_whitelists.py` runs at minute 2 of every hour and stores their addresses in `greylisting_whitelist_domain_spf` with the comment `AUTO-UPDATE: <domain>`. A domain without an SPF record gets its MX hosts instead.
- **Why a domain shows 0 addresses:** the cron job stores each address only once. Domains that share a provider (for example several domains that include Google or Microsoft) list the same servers, so the first domain gets them and the others keep 0 of their own. The details panel shows which domain holds each address. Other reasons: the domain was added after the last run, or it has neither SPF nor MX records.
- **Resolve now** in the domain details does what the cron job does for that one domain: it deletes the domain's old entries, stores the addresses that are not stored yet, and clears pending greylisting entries for those IPs. The SPF lookup follows iRedAPD's rules (`ip4`, `ip6`, `a`, `mx`, `include`, `redirect`, A records only, at most 20 DNS lookups). `exists`, `ptr` and prefix lengths on `a`/`mx` are shown as ignored.
- **Delayed message details** run the SPF check live from the mail server, the same way iRedAPD's `GREYLISTING_BYPASS_SPF` does. A sender domain without an SPF record can never bypass greylisting.
- **Allow IP** (or **Allow this server** in the details) adds the IP to `greylisting_whitelists` and marks its pending entries as passed, so the sender's next retry is accepted.
- **Reverse DNS** entries (`wblist_rdns`) are used by iRedAPD's `wblist_rdns` plugin for **all** incoming mail, not only for greylisting.

## Uninstall

```bash
sudo bash uninstall.sh
```

This removes the application, its configuration, the Nginx include, the allow list, the database users, the mail history and the settings of the backups. Your greylisting settings in the `iredapd` database and finished backups in all places are kept.

## Troubleshooting

| Symptom | Check |
| --- | --- |
| `403 Forbidden` | Your IP is not in `/etc/nginx/greylist-allow.conf`. |
| `502 Bad Gateway` | PHP-FPM is not running: `systemctl status php-fpm`. |
| Blank page or HTTP 500 | `grep greylist-ui /var/log/php-fpm/*.log` and `journalctl -u php-fpm`. |
| Sign-in always fails | The account must be an active global admin. Check it with `SELECT username, isglobaladmin, active FROM vmail.mailbox WHERE username = 'postmaster@example.com';` |
| "Too many failed attempts" | Wait 15 minutes, or delete the files in `/var/lib/greylist-ui/`. |
| "The updater did not start" | `systemctl status greylist-ui-update.path`, then run `install.sh` again. |
| An update fails | The log is in the settings, in `/var/lib/greylist-ui-update/update.log` and in `journalctl -u greylist-ui-update`. |
| "The signature is not valid" | The files are damaged, or the release keys were replaced. In the second case upgrade once with `bash install.sh --upgrade`. |
| The UI disappeared after an iRedMail upgrade | Run `install.sh` again. |
| The mail log is empty or old | `systemctl status greylist-ui-maillog` and `journalctl -u greylist-ui-maillog`. |
| "The backup service does not answer" | `systemctl status greylist-ui-backup` and `journalctl -u greylist-ui-backup`. |
| An SPF domain shows **0 addresses** | Click it. The panel says whether it is covered by another domain, waiting for the cron job, or has nothing to resolve. |
| SPF details are empty for every domain | PHP cannot resolve DNS. Check `/etc/resolv.conf` on the server. |

## Files

| File | Purpose |
| --- | --- |
| `index.php` | The web application, no dependencies. |
| `mail.php` | Its mail log, queue and server log pages. |
| `backup.php`, `backup.js` | Its page Backups. |
| `greylist-ui-backup` | Service and command that makes, sends, checks and restores backups. |
| `greylist-ui-maillog` | Service that reads the mail logs and runs the queue operations. |
| `greylist.tmpl` | Nginx location block. |
| `install.sh` | Installer and offline upgrade. |
| `uninstall.sh` | Removal script. |
| `greylist-ui-update` | Online updater, run by systemd or from the command line. |
| `systemd/` | Units of the updater, the mail log service and the backup service. |
| `release.pub` | Public release key. |
| `release/` | Signed packages and `index.json`, the list of versions. |
| `tools/build-release.sh` | Builds and signs a release. |

## Making a release

Every change of the application is released as a new version.

1. Set `APP_VERSION` in `index.php` and `VERSION=` in this file, and describe the changes in `CHANGELOG.md`.
2. Build and sign the release. The private key must be stored outside the repository:

   ```bash
   bash tools/build-release.sh /path/to/release-private.pem
   ```

3. Commit and push the changes together with `release/`.

The script refuses to run if a private key is inside the repository, if the key does not match `release.pub`, or if the version was already released.

### Replacing the release keys

1. Create a new pair outside the repository:

   ```bash
   openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:4096 -out release-private.pem
   openssl pkey -in release-private.pem -pubout -out release-public.pem
   ```

2. Copy `release-public.pem` to `release.pub` in the repository and make a release with the new private key.
3. Upgrade every server once with `bash install.sh --upgrade`. Online updates work again afterwards, with the new key.

## License

[MIT](LICENSE.md)

This project is not affiliated with or endorsed by the iRedMail project.
